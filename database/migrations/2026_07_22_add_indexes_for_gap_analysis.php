<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Indeks untuk tabel farmers
        Schema::table('farmers', function (Blueprint $table) {
            $table->index(['id_subdistrict', 'desil'], 'farmers_id_subdistrict_desil_idx');
            $table->index('subsektor', 'farmers_subsektor_idx');
            $table->index('komoditas_mt1', 'farmers_komoditas_mt1_idx');
            $table->index('komoditas_mt2', 'farmers_komoditas_mt2_idx');
            $table->index('komoditas_mt3', 'farmers_komoditas_mt3_idx');
        });

        // Indeks untuk tabel subdistricts
        Schema::table('subdistricts', function (Blueprint $table) {
            $table->index('id_district', 'subdistricts_id_district_idx');
        });

        // Indeks untuk tabel subdistrict_boundaries
        Schema::table('subdistrict_boundaries', function (Blueprint $table) {
            $table->index('subdistrict_id', 'subdistrict_boundaries_subdistrict_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->dropIndex('farmers_id_subdistrict_desil_idx');
            $table->dropIndex('farmers_subsektor_idx');
            $table->dropIndex('farmers_komoditas_mt1_idx');
            $table->dropIndex('farmers_komoditas_mt2_idx');
            $table->dropIndex('farmers_komoditas_mt3_idx');
        });

        Schema::table('subdistricts', function (Blueprint $table) {
            $table->dropIndex('subdistricts_id_district_idx');
        });

        Schema::table('subdistrict_boundaries', function (Blueprint $table) {
            $table->dropIndex('subdistrict_boundaries_subdistrict_id_idx');
        });
    }
};