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
        // 1. Tabel Kelompok Tani (farmer_groups)
        if (!Schema::hasTable('farmer_groups')) {
            Schema::create('farmer_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('gapoktan')->nullable();
                $table->string('subsektor')->nullable();
                $table->unsignedBigInteger('id_subdistrict')->nullable();
                $table->text('address')->nullable();
                $table->string('coordinate')->nullable();
                $table->timestamps();
            });
        }

        // 2. Tambahan kolom di tabel farmers
        Schema::table('farmers', function (Blueprint $table) {
            if (!Schema::hasColumn('farmers', 'desil')) {
                $table->integer('desil')->nullable()->after('farmer_group');
            }
            if (!Schema::hasColumn('farmers', 'subsektor')) {
                $table->string('subsektor')->nullable()->after('desil');
            }
            if (!Schema::hasColumn('farmers', 'komoditas_mt1')) {
                $table->string('komoditas_mt1')->nullable()->after('subsektor');
            }
            if (!Schema::hasColumn('farmers', 'komoditas_mt2')) {
                $table->string('komoditas_mt2')->nullable()->after('komoditas_mt1');
            }
            if (!Schema::hasColumn('farmers', 'komoditas_mt3')) {
                $table->string('komoditas_mt3')->nullable()->after('komoditas_mt2');
            }
        });

        // 3. Tambahan kolom user_id di tabel subdistricts
        Schema::table('subdistricts', function (Blueprint $table) {
            if (!Schema::hasColumn('subdistricts', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('name');
            }
        });

        // 3b. Tambahan kolom year di tabel programs
        Schema::table('programs', function (Blueprint $table) {
            if (!Schema::hasColumn('programs', 'year')) {
                $table->integer('year')->nullable()->after('name');
            }
        });

        // 4. Tabel Batas Wilayah Desa Spasial (subdistrict_boundaries)
        if (!Schema::hasTable('subdistrict_boundaries')) {
            Schema::create('subdistrict_boundaries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subdistrict_id')->nullable();
                $table->string('district_name')->nullable();
                $table->string('village_name')->nullable();
                $table->longText('geojson')->nullable();
                $table->timestamps();
            });
        }

        // 5. Tabel Data Kemiskinan Terpadu (DTSEN)
        if (!Schema::hasTable('DTSEN')) {
            Schema::create('DTSEN', function (Blueprint $table) {
                $table->id();
                $table->string('nik')->index();
                $table->string('name')->nullable();
                $table->string('district')->nullable();
                $table->string('subdistrict')->nullable();
                $table->integer('age')->nullable();
                $table->integer('desil')->nullable();
                $table->timestamps();
            });
        }

        // 6. Tabel Lahan Baku Sawah / LP2B (lp2b_2026)
        if (!Schema::hasTable('lp2b_2026')) {
            Schema::create('lp2b_2026', function (Blueprint $table) {
                $table->id();
                $table->string('village_name')->nullable();
                $table->string('district_name')->nullable();
                $table->longText('geojson')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lp2b_2026');
        Schema::dropIfExists('lbs_2026');
        Schema::dropIfExists('DTSEN');
        Schema::dropIfExists('subdistrict_boundaries');
        Schema::dropIfExists('farmer_groups');
    }
};
