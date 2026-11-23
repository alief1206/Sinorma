<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel Master Kios Pengecer Resmi PIHC
        if (!Schema::hasTable('retail_kiosks')) {
            Schema::create('retail_kiosks', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->unsignedBigInteger('id_district')->nullable()->index();
                $table->unsignedBigInteger('id_subdistrict')->nullable()->index();
                $table->text('address')->nullable();
                $table->string('distributor')->nullable();
                $table->string('coordinate')->nullable();
                $table->timestamps();
            });

            // Spatial point
            \DB::statement('ALTER TABLE retail_kiosks ADD COLUMN geom POINT NULL');
        }

        // 2. Perkaya tabel farmer_allocations dengan tahun dan kuota pupuk per MT
        Schema::table('farmer_allocations', function (Blueprint $table) {
            if (!Schema::hasColumn('farmer_allocations', 'year')) {
                $table->unsignedSmallInteger('year')->default(2026)->after('farmer_group_id')->index();
            }
            if (!Schema::hasColumn('farmer_allocations', 'kiosk_code')) {
                $table->string('kiosk_code', 50)->nullable()->after('farmer_group_name')->index();
                $table->string('kiosk_name')->nullable()->after('kiosk_code');
            }
            if (!Schema::hasColumn('farmer_allocations', 'luas_mt1')) {
                $table->double('luas_mt1')->default(0)->after('komoditas_mt1');
                $table->double('urea_mt1')->default(0)->after('luas_mt1');
                $table->double('npk_mt1')->default(0)->after('urea_mt1');
                $table->double('organik_mt1')->default(0)->after('npk_mt1');
                $table->double('za_mt1')->default(0)->after('organik_mt1');
                $table->double('npk_formula_mt1')->default(0)->after('za_mt1');
            }
            if (!Schema::hasColumn('farmer_allocations', 'luas_mt2')) {
                $table->double('luas_mt2')->default(0)->after('komoditas_mt2');
                $table->double('urea_mt2')->default(0)->after('luas_mt2');
                $table->double('npk_mt2')->default(0)->after('urea_mt2');
                $table->double('organik_mt2')->default(0)->after('npk_mt2');
                $table->double('za_mt2')->default(0)->after('organik_mt2');
                $table->double('npk_formula_mt2')->default(0)->after('za_mt2');
            }
            if (!Schema::hasColumn('farmer_allocations', 'luas_mt3')) {
                $table->double('luas_mt3')->default(0)->after('komoditas_mt3');
                $table->double('urea_mt3')->default(0)->after('luas_mt3');
                $table->double('npk_mt3')->default(0)->after('urea_mt3');
                $table->double('organik_mt3')->default(0)->after('npk_mt3');
                $table->double('za_mt3')->default(0)->after('organik_mt3');
                $table->double('npk_formula_mt3')->default(0)->after('za_mt3');
            }
            if (!Schema::hasColumn('farmer_allocations', 'total_urea')) {
                $table->double('total_urea')->default(0)->after('npk_formula_mt3');
                $table->double('total_npk')->default(0)->after('total_urea');
                $table->double('total_organik')->default(0)->after('total_npk');
                $table->double('total_za')->default(0)->after('total_organik');
            }
        });

        // Add composite index if not exists
        try {
            Schema::table('farmer_allocations', function (Blueprint $table) {
                $table->index(['year', 'farmer_id'], 'idx_fa_year_farmer');
                $table->index(['year', 'kiosk_code'], 'idx_fa_year_kiosk');
            });
        } catch (\Throwable $e) {}

        // 3. Tabel Transaksi Realisasi Penebusan Bulanan e-VerVal / iPubers
        if (!Schema::hasTable('fertilizer_redemptions')) {
            Schema::create('fertilizer_redemptions', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_id', 50)->unique();
                $table->string('transaction_no', 100)->nullable();
                $table->string('nik', 20)->index();
                $table->unsignedBigInteger('farmer_id')->nullable()->index();
                $table->string('kiosk_code', 50)->index();
                $table->unsignedSmallInteger('year')->index();
                $table->unsignedTinyInteger('month')->index();
                $table->date('redemption_date')->nullable()->index();
                $table->double('urea')->default(0);
                $table->double('npk')->default(0);
                $table->double('organik')->default(0);
                $table->double('za')->default(0);
                $table->double('sp36')->default(0);
                $table->double('npk_formula')->default(0);
                $table->unsignedTinyInteger('redemption_type')->default(1);
                $table->string('representative_nik', 20)->nullable();
                $table->text('proof_url')->nullable();
                $table->string('status', 50)->default('approved');
                $table->timestamps();

                $table->index(['nik', 'year'], 'idx_fr_nik_year');
                $table->index(['kiosk_code', 'year', 'month'], 'idx_fr_kiosk_year_month');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fertilizer_redemptions');
        Schema::table('farmer_allocations', function (Blueprint $table) {
            $table->dropIndex('idx_fa_year_farmer');
            $table->dropIndex('idx_fa_year_kiosk');
            $table->dropColumn([
                'year', 'kiosk_code', 'kiosk_name',
                'luas_mt1', 'urea_mt1', 'npk_mt1', 'organik_mt1', 'za_mt1', 'npk_formula_mt1',
                'luas_mt2', 'urea_mt2', 'npk_mt2', 'organik_mt2', 'za_mt2', 'npk_formula_mt2',
                'luas_mt3', 'urea_mt3', 'npk_mt3', 'organik_mt3', 'za_mt3', 'npk_formula_mt3',
                'total_urea', 'total_npk', 'total_organik', 'total_za'
            ]);
        });
        Schema::dropIfExists('retail_kiosks');
    }
};
