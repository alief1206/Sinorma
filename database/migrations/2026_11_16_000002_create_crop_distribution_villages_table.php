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
        Schema::create('crop_distribution_villages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subdistrict_id')->index();
            $table->unsignedBigInteger('district_id')->index();
            $table->string('kecamatan', 100)->index();
            $table->string('desa', 100)->index();
            $table->unsignedSmallInteger('tahun')->index();
            $table->unsignedTinyInteger('bulan');
            $table->string('musim_tanam', 10)->index(); // MT1, MT2, MT3
            $table->string('kategori_komoditas', 50)->index(); // Padi Sawah, Hortikultura, Palawija
            $table->string('komoditi', 150);
            $table->decimal('luas_ha', 10, 2);
            $table->decimal('mean_ndvi', 5, 3);
            $table->decimal('mean_lswi', 5, 3);
            $table->boolean('water_flooding_detected')->default(false);
            $table->string('phenology_curve_type', 100)->default('Bell-Curve Simetris');
            $table->decimal('confidence_score', 5, 2)->default(90.00);
            $table->unsignedInteger('estimasi_petani')->default(0);
            $table->string('status_data', 50)->default('HISTORIS_SATELIT');
            $table->timestamps();

            // Compound indexes untuk query cepat filter dashboard & spasial
            $table->index(['tahun', 'musim_tanam', 'kategori_komoditas'], 'idx_cdv_year_season_cat');
            $table->index(['district_id', 'subdistrict_id'], 'idx_cdv_dist_subdist');
            $table->index(['kecamatan', 'desa'], 'idx_cdv_kec_desa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crop_distribution_villages');
    }
};
