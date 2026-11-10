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
        Schema::table('spasial_lingkungan_pertanian', function (Blueprint $table) {
            $table->string('kelompok_tema', 50)->nullable()->after('kategori_layer')->index()->comment('Kelompok tematik: hidrologi, topografi, geologi');
            $table->string('tipe_geometri', 30)->nullable()->after('properties')->comment('Tipe geometri: Point, MultiPoint, LineString, MultiLineString, Polygon, MultiPolygon');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spasial_lingkungan_pertanian', function (Blueprint $table) {
            $table->dropIndex(['kelompok_tema']);
            $table->dropColumn(['kelompok_tema', 'tipe_geometri']);
        });
    }
};
