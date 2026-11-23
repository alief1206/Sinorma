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
        Schema::create('district_fertilizer_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id');
            $table->year('year');
            $table->string('stage', 50)->default('final'); // 'semula', 'realokasi_4', 'final'
            $table->string('sk_number')->nullable();
            $table->decimal('urea_ton', 12, 2)->default(0);
            $table->decimal('npk_ton', 12, 2)->default(0);
            $table->decimal('npk_kakao_ton', 12, 2)->default(0);
            $table->decimal('organik_ton', 12, 2)->default(0);
            $table->decimal('za_ton', 12, 2)->default(0);
            $table->decimal('total_ton', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('district_id')->references('id')->on('districts')->onDelete('cascade');
            $table->unique(['district_id', 'year', 'stage'], 'uidx_dfa_dist_year_stage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('district_fertilizer_allocations');
    }
};
