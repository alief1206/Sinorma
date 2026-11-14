<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Hapus tabel sampah lbs_2026 (134 MB) yang tidak lagi digunakan sistem.
     * Seluruh query LBS/LP2B sudah beralih menggunakan tabel lp2b_2026.
     */
    public function up(): void
    {
        Schema::dropIfExists('lbs_2026');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak perlu di-restore karena data redundan dengan lp2b_2026
    }
};
