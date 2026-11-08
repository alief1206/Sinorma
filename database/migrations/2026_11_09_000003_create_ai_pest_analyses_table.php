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
        Schema::create('ai_pest_analyses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id')->nullable()->index();
            $table->string('kecamatan', 100)->nullable()->index();
            $table->smallInteger('tahun')->index();
            $table->tinyInteger('bulan')->index();
            $table->enum('risk_level', ['safe', 'warning', 'danger'])->default('safe')->index();
            $table->string('dominant_opt', 100)->nullable();
            $table->decimal('attack_area_ha', 10, 2)->default(0);
            $table->decimal('controlled_area_ha', 10, 2)->default(0);
            $table->decimal('control_ratio', 5, 2)->default(0);
            $table->text('executive_summary');
            $table->json('mitigation_recommendations')->nullable();
            $table->json('weather_context')->nullable();
            $table->string('trigger_type', 20)->default('cron'); // 'cron' or 'manual'
            $table->timestamps();

            $table->index(['tahun', 'bulan']);
            $table->index(['district_id', 'tahun', 'bulan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_pest_analyses');
    }
};
