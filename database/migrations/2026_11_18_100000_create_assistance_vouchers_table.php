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
        if (!Schema::hasTable('assistance_vouchers')) {
            Schema::create('assistance_vouchers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('voucher_code', 50)->unique()->index(); // PUPUK-XXXX-XXXX atau TRK-XXXX-XXXX
                $table->unsignedBigInteger('farmer_id')->nullable()->index();
                $table->enum('voucher_type', ['PUPUK_SUBSIDI', 'PEMINJAMAN_TRAKTOR'])->index();
                
                // Relasi konteks: ID farmer_allocations ATAU ID alsintan_reports
                $table->unsignedBigInteger('reference_id')->nullable()->index();
                $table->string('item_name'); // Nama pupuk / traktor
                
                // Parameter peminjaman / kuota
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->decimal('quantity', 10, 2)->default(0); // kg atau luas olah tanah Ha
                $table->string('unit_satuan', 20)->default('kg');
                $table->string('target_location')->nullable(); // Kios Resmi atau Pangkalan Poktan BPP
                $table->string('coordinate')->nullable();     // Geotag lahan sawah pemohon
                
                // Status siklus transaksi
                $table->enum('status', [
                    'ACTIVE',     // Siap ditebus / dibooking
                    'IN_USE',     // Sedang dipinjam (khusus traktor)
                    'REDEEMED',   // Sudah ditebus di kios (khusus pupuk)
                    'COMPLETED',  // Selesai dikembalikan & dilaporkan (traktor)
                    'CANCELLED',  // Dibatalkan
                    'EXPIRED'     // Kedaluwarsa
                ])->default('ACTIVE')->index();

                // Keamanan Kriptografi & Audit Trail
                $table->string('signature_hash', 100); // Token HMAC-SHA256
                $table->unsignedInteger('printed_count')->default(0);
                $table->timestamp('printed_at')->nullable();

                // Rekaman Penebusan / Serah Terima Lapangan
                $table->timestamp('redeemed_at')->nullable();
                $table->string('bukti_foto')->nullable();
                $table->text('catatan_transaksi')->nullable();
                $table->string('ip_address', 45)->nullable();
                
                $table->timestamps();

                $table->foreign('farmer_id')->references('id')->on('farmers')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assistance_vouchers');
    }
};
