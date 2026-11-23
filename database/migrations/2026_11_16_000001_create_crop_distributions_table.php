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
        Schema::create('crop_distributions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id')->nullable()->index();
            $table->string('kecamatan', 100)->index();
            $table->smallInteger('tahun')->index();
            $table->tinyInteger('bulan')->index();
            $table->string('musim_tanam', 10)->index(); // MT1, MT2, MT3
            $table->string('kategori_komoditas', 50)->index(); // Padi Sawah, Hortikultura, Palawija, Bero / Non-Tanam
            $table->string('komoditi', 100)->index();
            $table->decimal('luas_ha', 12, 2)->default(0);
            $table->decimal('mean_ndvi', 5, 3)->default(0);
            $table->decimal('mean_lswi', 5, 3)->default(0);
            $table->boolean('water_flooding_detected')->default(false)->index();
            $table->string('phenology_curve_type', 60)->default('Bell-Curve Simetris');
            $table->decimal('confidence_score', 5, 2)->default(90.00);
            $table->integer('estimasi_petani')->default(0);
            $table->string('status_data', 30)->default('HISTORIS_SATELIT')->index(); // HISTORIS_SATELIT, PROYEKSI_FAS_MODEL
            $table->timestamps();

            $table->index(['tahun', 'bulan']);
            $table->index(['kecamatan', 'tahun']);
            $table->index(['kategori_komoditas', 'tahun']);
            $table->index(['tahun', 'musim_tanam', 'kategori_komoditas']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crop_distributions');
    }
};
