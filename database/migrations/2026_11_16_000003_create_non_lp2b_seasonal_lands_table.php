<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Membuat tabel poligon detail dan ringkasan desa untuk Lahan Pertanian Semusim Non-LP2B.
     */
    public function up(): void
    {
        // 1. TABEL DETAIL BIDANG LAHAN SEMUSIM NON-LP2B
        if (!Schema::hasTable('non_lp2b_seasonal_lands')) {
            Schema::create('non_lp2b_seasonal_lands', function (Blueprint $table) {
                $table->id();
                $table->string('source_table', 50)->index();
                $table->unsignedBigInteger('source_id')->index();
                $table->unsignedBigInteger('subdistrict_id')->nullable()->index();
                $table->unsignedBigInteger('district_id')->nullable()->index();
                $table->string('district_name', 100)->index();
                $table->string('village_name', 100)->index();
                $table->string('tipe_lahan', 50)->index(); // sawah_non_lp2b, lcp2b_cadangan, ladang_tegalan, kebun_campuran
                $table->string('kategori_label', 100);
                $table->double('luas_ha')->default(0);
                $table->string('tingkat_kerentanan', 20)->default('TINGGI')->index(); // TINGGI, SEDANG
                $table->string('faktor_kerentanan', 255)->nullable();
                $table->string('komoditas_dominan', 150)->nullable();
                $table->double('centroid_lat')->nullable();
                $table->double('centroid_lng')->nullable();
                $table->longText('geojson')->nullable();
                $table->timestamps();
            });

            // Tambahkan kolom native GEOMETRY & SPATIAL KEY
            DB::statement('ALTER TABLE non_lp2b_seasonal_lands ADD geom GEOMETRY NOT NULL');
            DB::statement('ALTER TABLE non_lp2b_seasonal_lands ADD SPATIAL KEY idx_non_lp2b_geom (geom)');
        }

        // 2. TABEL RINGKASAN REKAPITULASI TINGKAT DESA (217 DESA / KELURAHAN)
        if (!Schema::hasTable('non_lp2b_desa_summaries')) {
            Schema::create('non_lp2b_desa_summaries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subdistrict_id')->index();
                $table->unsignedBigInteger('district_id')->index();
                $table->string('district_name', 100)->index();
                $table->string('village_name', 100)->index();
                $table->double('luas_sawah_non_lp2b')->default(0);
                $table->integer('bidang_sawah_non_lp2b')->default(0);
                $table->double('luas_lcp2b')->default(0);
                $table->integer('bidang_lcp2b')->default(0);
                $table->double('luas_ladang_tegalan')->default(0);
                $table->integer('bidang_ladang_tegalan')->default(0);
                $table->double('total_luas_non_lp2b')->default(0);
                $table->integer('total_bidang_non_lp2b')->default(0);
                $table->double('luas_lp2b_resmi')->default(0);
                $table->double('persentase_non_lp2b')->default(0); // Rasio Non-LP2B terhadap total lahan semusim desa
                $table->string('tingkat_kerentanan_dominan', 20)->default('TINGGI');
                $table->string('komoditas_utama', 150)->nullable();
                $table->double('centroid_lat')->nullable();
                $table->double('centroid_lng')->nullable();
                $table->longText('geojson')->nullable();
                $table->timestamps();
            });

            DB::statement('ALTER TABLE non_lp2b_desa_summaries ADD geom GEOMETRY NOT NULL');
            DB::statement('ALTER TABLE non_lp2b_desa_summaries ADD SPATIAL KEY idx_non_lp2b_desa_geom (geom)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('non_lp2b_seasonal_lands');
        Schema::dropIfExists('non_lp2b_desa_summaries');
    }
};
