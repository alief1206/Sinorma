<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel spasial_infrastruktur_irigasi menyimpan data aset fisik dan jaringan irigasi
     * dari Dinas PU Pengairan Kabupaten Banyuwangi (11 Wilayah KORSDA).
     */
    public function up(): void
    {
        Schema::create('spasial_infrastruktur_irigasi', function (Blueprint $table) {
            $table->id();
            $table->string('korsda', 50)->index()->comment('Wilayah KORSDA (Singojuruh, Rogojampi, Kabat, dll)');
            $table->string('kategori_aset', 50)->index()->comment('bangunan_utama, sadap_bagi, pelengkap, saluran, aset_pa');
            $table->string('nama_di', 100)->nullable()->index()->comment('Nama Daerah Irigasi (D.I), misal: D.I Karangdoro');
            $table->string('nama_objek', 150)->index()->comment('Nama titik bangunan / ruas saluran');
            $table->decimal('elevasi_mdpl', 8, 2)->nullable()->comment('Ketinggian mdpl survei GPS');
            $table->string('tipe_geometri', 30)->comment('Point, LineString');

            // Geometri spasial native MySQL dengan SRID 4326 (WGS 84)
            $table->geometry('geom', 4326)->comment('Geometri spasial native MySQL');
            $table->spatialIndex('geom');

            // GeoJSON mentah untuk Leaflet frontend
            $table->json('geojson')->nullable()->comment('Raw geometri GeoJSON');
            $table->json('properties')->nullable()->comment('Seluruh metadata mentah DBF / KML');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spasial_infrastruktur_irigasi');
    }
};
