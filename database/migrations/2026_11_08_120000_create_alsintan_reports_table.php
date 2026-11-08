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
        if (!Schema::hasTable('alsintan_reports')) {
            Schema::create('alsintan_reports', function (Blueprint $table) {
                $table->id();
                // Relasi opsional jika unit terdaftar di data_bantuan / aset
                $table->unsignedBigInteger('bantuan_id')->nullable()->index();
                
                // Identitas Unit & Wilayah
                $table->string('alsintan_name');           // Nama/Jenis Alsintan (misal: Traktor Roda 4, Pompa Air 3 Dim, dll)
                $table->string('kelompok_tani');           // Nama Poktan Penerima / Pengelola
                $table->string('kecamatan');
                $table->string('desa');
                
                // Parameter Pemanfaatan (Adopsi Form Standar DITA Kementan)
                $table->date('start_date');                // Tanggal Awal Penggunaan
                $table->date('end_date');                  // Tanggal Akhir Penggunaan
                $table->decimal('total_area', 8, 2);       // Total Area Dikerjakan (Satuan Ha)
                $table->enum('condition', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->default('Baik');
                $table->text('maintenance_done');          // Perawatan yang Telah Dilakukan
                $table->text('description')->nullable();   // Keterangan Tambahan
                $table->date('report_date');               // Tanggal Kirim Laporan
                $table->text('user_and_location');         // Pengguna dan Lokasi Kerja Unit
                $table->decimal('rental_fee', 12, 2)->nullable(); // Biaya Peminjaman (Rp/Ha)
                
                // Validasi Fisik & Bukti
                $table->string('evidence_photo')->nullable(); // Foto Dokumentasi Fisik Unit / Pekerjaan
                $table->string('coordinate')->nullable();     // Geotagging GPS (-8.xxxx, 114.xxxx)
                $table->enum('status_verifikasi', ['Pending', 'Terverifikasi', 'Ditolak'])->default('Terverifikasi');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alsintan_reports');
    }
};
