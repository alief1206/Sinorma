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
        if (!Schema::hasTable('lp2b_2026')) {
            Schema::create('lp2b_2026', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subdistrict_id')->nullable();
                $table->string('district_name')->nullable();
                $table->string('village_name')->nullable();
                $table->string('lbs', 50)->nullable();
                $table->string('lp2b', 50)->nullable();
                $table->double('luas')->nullable();
                $table->longText('geojson');
                $table->timestamps();

                $table->index('district_name', 'idx_lp2b_district_name');
                $table->index('subdistrict_id', 'idx_lp2b_subdistrict_id');
                $table->index('lp2b', 'idx_lp2b_status');
                $table->index('lbs', 'idx_lp2b_lbs');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lp2b_2026');
    }
};
