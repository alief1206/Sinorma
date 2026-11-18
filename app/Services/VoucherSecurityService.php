<?php

namespace App\Services;

use App\Models\AssistanceVoucher;
use Illuminate\Support\Str;

class VoucherSecurityService
{
    /**
     * Generate Kode Voucher Acak CSPRNG Unik
     */
    public static function generateCode(string $type = 'PUPUK_SUBSIDI'): string
    {
        $prefix = ($type === 'PEMINJAMAN_TRAKTOR') ? 'TRK' : 'PUPUK';
        $randomPart = strtoupper(Str::random(4) . '-' . Str::random(4));
        
        return "{$prefix}-{$randomPart}";
    }

    /**
     * Hitung Signature Digital HMAC-SHA256 Anti-Pemalsuan
     */
    public static function generateSignature(string $voucherCode, int|string|null $farmerId = null, string $type = 'PUPUK_SUBSIDI', ?string $extra = null): string
    {
        $secretKey = config('app.key') ?: 'sinorma-tani-secret-salt-2026';
        $farmerStr = (string) ($farmerId ?? 'MANDIRI');
        $payload = "{$voucherCode}|{$farmerStr}|{$type}|" . ($extra ?? 'BANYUWANGI_AGRICULTURE');

        return hash_hmac('sha256', $payload, $secretKey);
    }

    /**
     * Verifikasi Keabsahan Signature Digital Token QR Code
     */
    public static function verify(AssistanceVoucher $voucher, string $token): bool
    {
        $expectedSignature = self::generateSignature(
            $voucher->voucher_code,
            $voucher->farmer_id,
            $voucher->voucher_type,
            $voucher->target_location
        );

        return hash_equals($expectedSignature, $token) && hash_equals($voucher->signature_hash, $token);
    }

    /**
     * Masking Nomor NIK untuk Kepatuhan UU Perlindungan Data Pribadi (UU PDP)
     */
    public static function maskNik(?string $nik): string
    {
        if (!$nik || strlen($nik) < 8) {
            return '****************';
        }

        return substr($nik, 0, 4) . str_repeat('*', strlen($nik) - 6) . substr($nik, -2);
    }
}
