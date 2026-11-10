<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel spasial_jenis_tanah menyimpan 15 Satuan Peta Tanah (SPT) Kabupaten Banyuwangi
     * berdasarkan Peta Jenis Tanah HIMAHITA Fakultas Pertanian Universitas Jember & BBDLP Kementan.
     */
    public function up(): void
    {
        Schema::create('spasial_jenis_tanah', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('spt')->unique()->comment('Nomor Satuan Peta Tanah (1 s/d 15)');
            $table->string('nama_tanah', 100)->index()->comment('Klasifikasi USDA: Typic Eutrudepts, Typic Hapludands, dll.');
            $table->string('ordo_tanah', 50)->index()->comment('Ordo Tanah: Inceptisols, Andisols, Vertisols, Entisols');
            $table->decimal('luas_ha', 10, 2)->comment('Luas dalam hektar sesuai legenda resmi');
            $table->decimal('luas_persen', 5, 2)->comment('Persentase luas terhadap total wilayah daratan');
            $table->string('tekstur_tanah', 100)->nullable()->comment('Tekstur: Lempung, Lempung Berpasir, Lempung Liat, Pasir');
            $table->string('drainase', 50)->nullable()->comment('Drainase: Baik, Agak Cepat, Agak Terhambat, Terhambat');
            $table->string('kesuburan_alami', 50)->nullable()->comment('Tingkat kesuburan alami: Sangat Tinggi, Tinggi, Sedang, Rendah');
            $table->text('karakteristik')->nullable()->comment('Sifat fisik, kimia, dan morfologi tanah');
            $table->text('kesesuaian_tanaman')->nullable()->comment('Komoditas pertanian & perkebunan yang cocok');
            $table->text('rekomendasi_pengelolaan')->nullable()->comment('Rekomendasi pemupukan dan tata kelola air');
            $table->text('wilayah_sebaran')->nullable()->comment('Kecamatan dan sentra pertanian dominan');
            $table->string('warna_hex', 10)->default('#8B5A2B')->comment('Kode warna hex untuk visualisasi peta Leaflet');

            // Geometri spasial native MySQL EPSG:4326
            $table->geometry('geom', 4326)->comment('Poligon spasial native MySQL WGS84');
            $table->spatialIndex('geom');

            // GeoJSON mentah untuk Leaflet frontend
            $table->json('geojson')->nullable()->comment('Raw geometri GeoJSON untuk Leaflet');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spasial_jenis_tanah');
    }
};
