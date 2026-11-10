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
        Schema::create('spasial_tutupan_lahan_big', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 50)->index(); // 'perkebunan', 'ladang', 'tanaman_campur'
            $table->string('nama', 150)->index();     // e.g. '[BIG] Lahan Perkebunan'
            $table->string('fcode', 50)->nullable()->index();
            $table->string('remark', 100)->nullable();
            $table->double('luas_ha')->nullable();
            $table->string('warna_hex', 20)->nullable();
            $table->string('sumber', 100)->default('Badan Informasi Geospasial (BIG) RBI 1:25.000');
            $table->text('keterangan')->nullable();
            $table->json('properties')->nullable();
            
            // Kolom geometri WGS84 EPSG:4326 NOT NULL untuk SPATIAL INDEX InnoDB
            $table->geometry('geom', 4326);
            $table->spatialIndex('geom');

            // GeoJSON string untuk rendering langsung di Leaflet
            $table->longText('geojson');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spasial_tutupan_lahan_big');
    }
};
