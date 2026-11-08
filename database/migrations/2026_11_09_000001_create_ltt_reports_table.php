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
        Schema::create('ltt_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id')->nullable()->index();
            $table->string('kecamatan', 100)->index();
            $table->string('komoditi', 100)->index();
            $table->date('periode_bulan')->index();
            $table->smallInteger('tahun')->index();
            $table->tinyInteger('bulan')->index();
            $table->decimal('luas_tanam_ha', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['kecamatan', 'periode_bulan']);
            $table->index(['tahun', 'bulan']);
            $table->index(['komoditi', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ltt_reports');
    }
};
