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
        Schema::create('opt_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('district_id')->nullable()->index();
            $table->unsignedBigInteger('subdistrict_id')->nullable()->index();
            $table->smallInteger('tahun')->index();
            $table->tinyInteger('bulan')->index();
            $table->tinyInteger('periode')->default(1)->index();
            $table->string('musim_tanam', 50)->nullable()->index();
            $table->string('kabupaten', 100)->default('Banyuwangi');
            $table->string('kecamatan', 100)->index();
            $table->string('desa', 100)->nullable()->index();
            $table->string('komoditas', 100)->index();
            $table->string('varietas', 100)->nullable();
            $table->smallInteger('umur_hst')->nullable()->default(0);
            $table->decimal('luas_tanam', 12, 2)->default(0);
            $table->string('opt', 100)->index();
            $table->decimal('ltsr', 10, 2)->default(0)->comment('Luas Terserang Ringan (Ha)');
            $table->decimal('ltss', 10, 2)->default(0)->comment('Luas Terserang Sedang (Ha)');
            $table->decimal('ltsb', 10, 2)->default(0)->comment('Luas Terserang Berat (Ha)');
            $table->decimal('ltsp', 10, 2)->default(0)->comment('Luas Terserang Puso (Ha)');
            $table->decimal('ltsj', 10, 2)->default(0)->comment('Luas Terserang Jumlah (Ha)');
            $table->decimal('kimia', 10, 2)->default(0)->comment('Pengendalian Kimia (Ha)');
            $table->decimal('hayati', 10, 2)->default(0)->comment('Pengendalian Hayati (Ha)');
            $table->decimal('eradikasi', 10, 2)->default(0)->comment('Pengendalian Eradikasi (Ha)');
            $table->decimal('cara_lain', 10, 2)->default(0)->comment('Pengendalian Cara Lain (Ha)');
            $table->decimal('jumlah_pengendali', 10, 2)->default(0)->comment('Total Pengendalian (Ha)');
            $table->timestamps();

            $table->index(['tahun', 'bulan', 'kecamatan']);
            $table->index(['opt', 'tahun']);
            $table->index(['komoditas', 'tahun']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opt_reports');
    }
};
