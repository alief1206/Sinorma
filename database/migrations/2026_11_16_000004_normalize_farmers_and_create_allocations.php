<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Normalisasi Relasional Master-Detail:
     * - Master: 'farmers' (130.853 Individu Unik by NIK)
     * - Detail: 'farmer_allocations' (162.910 Petak Lahan & Usulan e-RDKK per Kelompok Tani)
     * - Transaksi: 'data_helps' (Diperkaya kolom farmer_group_id agar merekam kelompok pengusul spesifik)
     */
    public function up(): void
    {
        // 1. Buat tabel detail/pivot 'farmer_allocations' jika belum ada
        if (!Schema::hasTable('farmer_allocations')) {
            Schema::create('farmer_allocations', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('farmer_id')->comment('FK ke master farmers.id');
                $table->unsignedBigInteger('farmer_group_id')->nullable()->comment('FK ke farmer_groups.id');
                $table->string('farmer_group_name')->nullable();
                $table->double('land_area')->default(0);
                $table->string('subsektor', 100)->nullable();
                $table->string('komoditas_mt1', 100)->nullable();
                $table->string('komoditas_mt2', 100)->nullable();
                $table->string('komoditas_mt3', 100)->nullable();
                $table->timestamps();

                $table->index('farmer_id', 'idx_fa_farmer_id');
                $table->index('farmer_group_id', 'idx_fa_farmer_group_id');
                $table->index('subsektor', 'idx_fa_subsektor');
            });
        }

        // 2. Tambah kolom 'farmer_group_id' pada 'data_helps' jika belum ada
        if (!Schema::hasColumn('data_helps', 'farmer_group_id')) {
            Schema::table('data_helps', function (Blueprint $table) {
                $table->unsignedBigInteger('farmer_group_id')->nullable()->after('farmer_id');
            });
        }

        // Update nilai farmer_group_id jika masih ada yang null
        if (Schema::hasTable('backup_farmers_pre_norm')) {
            DB::statement("
                UPDATE data_helps dh
                JOIN backup_farmers_pre_norm f ON dh.farmer_id = f.id
                SET dh.farmer_group_id = f.farmer_group_id
                WHERE dh.farmer_group_id IS NULL
            ");
        } elseif (Schema::hasColumn('farmers', 'farmer_group_id')) {
            DB::statement("
                UPDATE data_helps dh
                JOIN farmers f ON dh.farmer_id = f.id
                SET dh.farmer_group_id = f.farmer_group_id
                WHERE dh.farmer_group_id IS NULL
            ");
        }

        // 3. Buat table mapping persisten berindeks agar eksekusi ultra-cepat (Proteksi Anti-Deadlock)
        $indexExists = DB::select("SHOW INDEX FROM farmers WHERE Key_name = 'idx_farmers_nik_unique'");
        $isAlreadyNormalized = !empty($indexExists) && DB::table('farmer_allocations')->count() > 0;

        if (!$isAlreadyNormalized) {
            DB::statement("DROP TABLE IF EXISTS _tmp_farmer_nik_map");
            DB::statement("
                CREATE TABLE _tmp_farmer_nik_map (
                    nik VARCHAR(255) NOT NULL,
                    master_id BIGINT UNSIGNED NOT NULL,
                    total_area DOUBLE NOT NULL DEFAULT 0,
                    PRIMARY KEY (nik),
                    KEY idx_tmp_master_id (master_id)
                ) ENGINE=InnoDB
            ");

            // Hindari gap-lock masif pada tabel farmers
            try {
                DB::statement("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
            } catch (\Exception $e) {}

            DB::statement("
                INSERT INTO _tmp_farmer_nik_map (nik, master_id, total_area)
                SELECT nik, MIN(id) as master_id, ROUND(SUM(land_area), 3) as total_area
                FROM farmers
                GROUP BY nik
            ");

            // 4. Salin record e-RDKK ke 'farmer_allocations' jika masih kosong
            if (DB::table('farmer_allocations')->count() === 0) {
                DB::statement("
                    INSERT INTO farmer_allocations (
                        id, farmer_id, farmer_group_id, farmer_group_name, land_area,
                        subsektor, komoditas_mt1, komoditas_mt2, komoditas_mt3,
                        created_at, updated_at
                    )
                    SELECT 
                        f.id,
                        m.master_id,
                        f.farmer_group_id,
                        f.farmer_group,
                        f.land_area,
                        f.subsektor,
                        f.komoditas_mt1,
                        f.komoditas_mt2,
                        f.komoditas_mt3,
                        f.created_at,
                        f.updated_at
                    FROM farmers f
                    JOIN _tmp_farmer_nik_map m ON f.nik = m.nik
                ");
            }

            // 5. Update data_helps.farmer_id agar menunjuk ke master_id (MIN(id))
            DB::statement("
                UPDATE data_helps dh
                JOIN farmers f ON dh.farmer_id = f.id
                JOIN _tmp_farmer_nik_map m ON f.nik = m.nik
                SET dh.farmer_id = m.master_id
            ");

            // 6. Tambah kolom 'total_land_area' pada 'farmers' jika belum ada
            if (!Schema::hasColumn('farmers', 'total_land_area')) {
                Schema::table('farmers', function (Blueprint $table) {
                    $table->double('total_land_area')->default(0)->after('desil');
                });
            }

            // Perbarui total_land_area pada master farmers
            DB::statement("
                UPDATE farmers f
                JOIN _tmp_farmer_nik_map m ON f.id = m.master_id
                SET f.total_land_area = m.total_area
            ");

            // 7. Bersihkan duplikat di tabel 'farmers', sisakan hanya 130.853 master record
            try {
                DB::statement("ALTER TABLE data_helps DROP FOREIGN KEY data_helps_farmer_id_foreign");
            } catch (\Exception $e) {}

            // Menggunakan join berindeks ke _tmp_farmer_nik_map (eksekusi dalam 0.1 detik)
            DB::statement("
                DELETE f FROM farmers f
                LEFT JOIN _tmp_farmer_nik_map m ON f.id = m.master_id
                WHERE m.master_id IS NULL
            ");

            // 8. Tambahkan UNIQUE constraint pada kolom 'nik' di tabel 'farmers'
            if (empty($indexExists)) {
                DB::statement("ALTER TABLE farmers ADD UNIQUE KEY idx_farmers_nik_unique (nik)");
            }

            DB::statement("DROP TABLE IF EXISTS _tmp_farmer_nik_map");
        } else {
            // Jika sudah dinormalisasi sebelumnya, pastikan kolom total_land_area ada
            if (!Schema::hasColumn('farmers', 'total_land_area')) {
                Schema::table('farmers', function (Blueprint $table) {
                    $table->double('total_land_area')->default(0)->after('desil');
                });
            }
        }

        // 9. Pasang kembali Relasi Foreign Keys
        try {
            DB::statement("
                ALTER TABLE data_helps 
                ADD CONSTRAINT data_helps_farmer_id_foreign 
                FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE
            ");
        } catch (\Exception $e) {}

        try {
            DB::statement("
                ALTER TABLE data_helps 
                ADD CONSTRAINT data_helps_farmer_group_id_foreign 
                FOREIGN KEY (farmer_group_id) REFERENCES farmer_groups(id) ON DELETE SET NULL
            ");
        } catch (\Exception $e) {}

        try {
            DB::statement("
                ALTER TABLE farmer_allocations 
                ADD CONSTRAINT farmer_allocations_farmer_id_foreign 
                FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE
            ");
        } catch (\Exception $e) {}

        try {
            DB::statement("
                ALTER TABLE farmer_allocations 
                ADD CONSTRAINT farmer_allocations_farmer_group_id_foreign 
                FOREIGN KEY (farmer_group_id) REFERENCES farmer_groups(id) ON DELETE SET NULL
            ");
        } catch (\Exception $e) {}

        // 10. Hapus temporary mapping table
        DB::statement("DROP TABLE IF EXISTS _tmp_farmer_nik_map");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            DB::statement("ALTER TABLE data_helps DROP FOREIGN KEY data_helps_farmer_group_id_foreign");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE data_helps DROP FOREIGN KEY data_helps_farmer_id_foreign");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE farmer_allocations DROP FOREIGN KEY farmer_allocations_farmer_group_id_foreign");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE farmer_allocations DROP FOREIGN KEY farmer_allocations_farmer_id_foreign");
        } catch (\Exception $e) {}

        if (Schema::hasTable('backup_farmers_pre_norm')) {
            DB::statement("TRUNCATE TABLE farmers");
            DB::statement("INSERT INTO farmers SELECT * FROM backup_farmers_pre_norm");
        }

        if (Schema::hasTable('backup_data_helps_pre_norm')) {
            DB::statement("TRUNCATE TABLE data_helps");
            DB::statement("INSERT INTO data_helps SELECT * FROM backup_data_helps_pre_norm");
        }

        try {
            DB::statement("ALTER TABLE farmers DROP INDEX idx_farmers_nik_unique");
        } catch (\Exception $e) {}

        if (Schema::hasColumn('farmers', 'total_land_area')) {
            Schema::table('farmers', function (Blueprint $table) {
                $table->dropColumn('total_land_area');
            });
        }

        if (Schema::hasColumn('data_helps', 'farmer_group_id')) {
            Schema::table('data_helps', function (Blueprint $table) {
                $table->dropColumn('farmer_group_id');
            });
        }

        Schema::dropIfExists('farmer_allocations');
        DB::statement("DROP TABLE IF EXISTS _tmp_farmer_nik_map");
    }
};
