<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel spasial_lingkungan_pertanian menyimpan 9 layer data spasial lingkungan
     * dari WebGIS BAGOS Banyuwangi via endpoint WFS GeoServer.
     */
    public function up(): void
    {
        Schema::create('spasial_lingkungan_pertanian', function (Blueprint $table) {
            $table->id();
            $table->string('kategori_layer', 50)->index()->comment('Kategori: danau, waduk, sungai_besar, sungai_kecil, ketinggian, das, geologi, morfologi, sumber_mata_air');
            $table->bigInteger('gid_original')->nullable()->index()->comment('GID / ID asli dari GeoServer BAGOS');
            $table->string('nama', 255)->nullable()->index()->comment('Nama fitur / objek geografis');
            $table->string('jenis', 100)->nullable()->comment('Jenis / klasifikasi fitur spasial');
            $table->text('keterangan')->nullable()->comment('Informasi tambahan: debit, formasi geologi, elevasi/interval, morfologi, sumber data');
            $table->json('properties')->nullable()->comment('Metadata GeoJSON asli dari GeoServer');

            // Di MySQL InnoDB, kolom dengan SPATIAL INDEX wajib NOT NULL.
            // Mendukung Point, LineString/MultiLineString, Polygon/MultiPolygon (WGS84 EPSG:4326).
            $table->geometry('geom', 4326)->comment('Geometri spasial native MySQL dengan SRID 4326');
            $table->spatialIndex('geom');

            // GeoJSON murni untuk rendering instan di Leaflet.js frontend
            $table->json('geojson')->nullable()->comment('Raw geometri GeoJSON untuk leaflet frontend');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spasial_lingkungan_pertanian');
    }
};
