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
        Schema::create('agroklimat_forecasts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id')->index();
            $table->unsignedBigInteger('subdistrict_id')->default(0)->index();
            $table->string('kecamatan', 100)->index();
            $table->string('desa', 100)->nullable()->index();
            $table->decimal('latitude', 10, 6);
            $table->decimal('longitude', 10, 6);
            $table->date('tanggal_ramalan')->index();
            
            // Parameter Agroklimat Harian
            $table->decimal('curah_hujan_mm', 6, 2)->default(0);
            $table->tinyInteger('peluang_hujan_persen')->default(0);
            $table->decimal('suhu_min', 4, 1)->nullable();
            $table->decimal('suhu_max', 4, 1)->nullable();
            $table->decimal('suhu_rata', 4, 1)->nullable();
            $table->tinyInteger('kelembapan_rata_persen')->default(0);
            $table->decimal('evapotranspirasi_mm', 5, 2)->nullable();
            $table->decimal('kecepatan_angin_kmh', 5, 2)->nullable();
            
            // Indeks Peringatan Dini Lingkungan OPT
            $table->enum('indikator_cuaca_opt', ['kondusif_hama', 'normal', 'kering_ekstrem'])->default('normal')->index();
            $table->timestamps();

            $table->unique(['district_id', 'subdistrict_id', 'tanggal_ramalan'], 'uniq_agroklimat_wilayah_tgl');
            $table->index(['tanggal_ramalan', 'indikator_cuaca_opt']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agroklimat_forecasts');
    }
};
