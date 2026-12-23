<?php

namespace App\Services;

use App\Models\AssistanceVoucher;
use App\Models\Dtsen;
use App\Models\Farmer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VoucherSecurityService
{
    public const MAX_SUBSIDIZED_LAND_AREA_HA = 2.0;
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

    /**
     * Resolusi peringkat Desil kesejahteraan petani (master farmers fallback ke tabel DTSEN)
     */
    public static function resolveDesil(?int $farmerDesil, ?string $nik): ?int
    {
        if ($farmerDesil !== null && $farmerDesil >= 1 && $farmerDesil <= 10) {
            return $farmerDesil;
        }

        if ($nik) {
            try {
                $dtsenTable = Dtsen::getTableName();
                if (Schema::hasTable($dtsenTable)) {
                    $dtsenDesil = DB::table($dtsenTable)->where('nik', trim($nik))->value('desil');
                    if (is_numeric($dtsenDesil)) {
                        $val = (int) $dtsenDesil;
                        if ($val >= 1 && $val <= 10) {
                            return $val;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika tabel DTSEN belum tersedia pada lingkungan pengujian
            }
        }

        return null;
    }

    /**
     * Klasifikasi Desil berdasarkan kebijakan P3KE/DTSEN & skema intervensi Dinas Pertanian
     */
    public static function classifyDesil(?int $desil): array
    {
        return match (true) {
            $desil !== null && $desil >= 1 && $desil <= 2 => [
                'desil'        => $desil,
                'tier'         => 'PRIORITAS_UTAMA_DESIL_1_2',
                'label'        => "Desil {$desil} (Sangat Miskin / Kemiskinan Ekstrem)",
                'eligible'     => true,
                'scheme'       => 'Prioritas Mutlak Subsidi Penuh & Bantuan Saprodi Gratis / Fasilitasi KUR Mikro Tani',
                'capital_note' => 'Prioritas Desil 1-2: Direkomendasikan program pupuk organik gratis/APBD atau fasilitas talangan KUR Mikro Tani untuk mengatasi keterbatasan modal tebus.',
            ],
            $desil !== null && $desil >= 3 && $desil <= 4 => [
                'desil'        => $desil,
                'tier'         => 'PRIORITAS_UTAMA_DESIL_3_4',
                'label'        => "Desil {$desil} (Hampir / Rentan Miskin)",
                'eligible'     => true,
                'scheme'       => 'Prioritas Utama Kuota Pupuk Bersubsidi Penuh (e-RDKK)',
                'capital_note' => null,
            ],
            $desil !== null && $desil >= 5 && $desil <= 7 => [
                'desil'        => $desil,
                'tier'         => 'AKSES_TERBATAS_DESIL_5_7',
                'label'        => "Desil {$desil} (Menengah)",
                'eligible'     => true,
                'scheme'       => 'Akses Bersyarat Kuota Wilayah (Luas Lahan <= 2 Ha, Peringkat Setelah Desil 1-4)',
                'capital_note' => null,
            ],
            $desil !== null && $desil >= 8 && $desil <= 10 => [
                'desil'        => $desil,
                'tier'         => 'EKSKLUSI_NON_SUBSIDI',
                'label'        => "Desil {$desil} (Menengah ke Atas / Non-Subsidi)",
                'eligible'     => false,
                'scheme'       => 'Dieksklusi dari Subsidi (Wajib Menggunakan Pupuk Komersial Non-Subsidi)',
                'capital_note' => null,
            ],
            default => [
                'desil'        => null,
                'tier'         => 'TERDAFTAR_ERDKK_NON_DTSEN',
                'label'        => 'Belum Terpetakan di DTSEN',
                'eligible'     => true,
                'scheme'       => 'Terverifikasi e-RDKK (Menunggu Pemutakhiran Desil DTSEN oleh PPL)',
                'capital_note' => null,
            ],
        };
    }

    /**
     * Evaluasi menyeluruh kelayakan penerbitan E-Voucher Pupuk Bersubsidi:
     * 1. Validasi Desil Kesejahteraan (Eksklusi Desil 8-10)
     * 2. Validasi Status Subsidi Poktan (is_subsidized pada farmer_allocations)
     * 3. Validasi Batas Maksimal Luas Lahan (<= 2.0 Ha sesuai e-RDKK)
     * 4. Perhitungan Sisa Kuota Riil e-RDKK dikurangi realisasi tebus i-Pubers
     */
    public static function evaluateSubsidyEligibility(Farmer $farmer): array
    {
        $desil = self::resolveDesil($farmer->desil, $farmer->nik);
        $desilInfo = self::classifyDesil($desil);

        $baseResult = [
            'eligible'        => false,
            'reason'          => null,
            'desil'           => $desil,
            'desil_info'      => $desilInfo,
            'registered_area' => 0.0,
            'year'            => (int) date('Y'),
            'reference_id'    => null,
            'kiosk_code'      => null,
            'kiosk_name'      => null,
            'item_name'       => null,
            'total_kg'        => 0.0,
            'quota_breakdown' => [],
        ];

        // 1. Cek Eksklusi Desil 8-10
        if (!$desilInfo['eligible']) {
            $baseResult['reason'] = "Pengajuan ditolak! Berdasarkan pemadanan data kesejahteraan (DTSEN/P3KE), NIK Anda masuk dalam kategori {$desilInfo['label']}. Sesuai regulasi subsidi pertanian, kelompok ini diarahkan menggunakan pupuk komersial non-subsidi.";
            return $baseResult;
        }

        // 2. Cek Alokasi Subsidi e-RDKK pada farmer_allocations
        $allocations = $farmer->relationLoaded('allocations')
            ? $farmer->allocations
            : $farmer->allocations()->get();

        $latestYear = $allocations->max('year');
        if ($latestYear) {
            $baseResult['year'] = (int) $latestYear;
        }

        $yearAllocs = $latestYear
            ? $allocations->where('year', $latestYear)
            : $allocations;

        $subsidizedAllocs = $yearAllocs->filter(fn ($a) => $a->is_subsidized !== false && (int) ($a->is_subsidized ?? 1) === 1);

        if ($allocations->isNotEmpty() && $subsidizedAllocs->isEmpty()) {
            $baseResult['reason'] = 'Pengajuan ditolak! NIK Anda hanya tercatat pada kelompok non-subsidi (KWT/KTH/Peternakan) dan tidak memiliki hak alokasi pupuk bersubsidi e-RDKK.';
            return $baseResult;
        }

        // 3. Validasi Luas Lahan (Wajib > 0 dan <= 2.0 Ha)
        $allocArea = $subsidizedAllocs->isNotEmpty() ? (float) $subsidizedAllocs->sum('land_area') : 0.0;
        $registeredArea = $allocArea > 0
            ? $allocArea
            : (float) ($farmer->total_land_area ?: $farmer->land_area ?: 0);
        $baseResult['registered_area'] = round($registeredArea, 3);

        if ($registeredArea <= 0) {
            $baseResult['reason'] = 'Pengajuan ditolak! Luas lahan garapan Anda pada data e-RDKK bernilai 0 Ha. Untuk petani penggarap/penyakap Desil 1-4, silakan ajukan pemutakhiran Surat Keterangan Garapan melalui PPL setempat.';
            return $baseResult;
        }

        if ($registeredArea > self::MAX_SUBSIDIZED_LAND_AREA_HA) {
            $baseResult['reason'] = 'Pengajuan ditolak! Total luas lahan garapan terdaftar Anda (' . round($registeredArea, 2) . ' Ha) melebihi batas maksimal regulasi penerima pupuk bersubsidi (maksimal 2,00 Ha). Pemilik lahan di atas 2 Ha wajib menggunakan pupuk komersial non-subsidi.';
            return $baseResult;
        }

        $firstSubsidized = $subsidizedAllocs->first();
        $baseResult['reference_id'] = optional($firstSubsidized)->id;
        $kioskAlloc = $subsidizedAllocs->first(fn ($a) => !empty($a->kiosk_code));
        $baseResult['kiosk_code'] = optional($kioskAlloc)->kiosk_code;
        $baseResult['kiosk_name'] = optional($kioskAlloc)->kiosk_name;

        // 4. Hitung Sisa Kuota Riil dari farmer_allocations dikurangi realisasi fertilizer_redemptions
        $allocQuota = [
            'urea'    => (float) $subsidizedAllocs->sum('total_urea'),
            'npk'     => (float) $subsidizedAllocs->sum('total_npk'),
            'organik' => (float) $subsidizedAllocs->sum('total_organik'),
            'za'      => (float) $subsidizedAllocs->sum('total_za'),
        ];

        $hasExplicitQuota = array_sum($allocQuota) > 0;
        if ($hasExplicitQuota) {
            $redeemed = ['urea' => 0.0, 'npk' => 0.0, 'organik' => 0.0, 'za' => 0.0];
            try {
                if (Schema::hasTable('fertilizer_redemptions')) {
                    $redRow = DB::table('fertilizer_redemptions')
                        ->where(function ($q) use ($farmer) {
                            $q->where('farmer_id', $farmer->id)->orWhere('nik', $farmer->nik);
                        })
                        ->when($latestYear, fn ($q) => $q->where('year', $latestYear))
                        ->selectRaw('COALESCE(SUM(urea),0) as urea, COALESCE(SUM(npk),0) as npk, COALESCE(SUM(organik),0) as organik, COALESCE(SUM(za),0) as za')
                        ->first();
                    if ($redRow) {
                        $redeemed = [
                            'urea'    => (float) $redRow->urea,
                            'npk'     => (float) $redRow->npk,
                            'organik' => (float) $redRow->organik,
                            'za'      => (float) $redRow->za,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika tabel redemptions belum tersedia
            }

            $remaining = [];
            foreach ($allocQuota as $type => $amt) {
                $remaining[$type] = max(0.0, round($amt - $redeemed[$type], 1));
            }
            $totalKg = array_sum($remaining);

            if ($totalKg <= 0) {
                $baseResult['reason'] = "Seluruh kuota pupuk bersubsidi e-RDKK Anda tahun {$baseResult['year']} telah habis ditebus berdasarkan catatan transaksi i-Pubers.";
                return $baseResult;
            }
        } else {
            // Fallback estimasi standar e-RDKK jika kolom tonase detail belum diimpor
            $remaining = [
                'urea'    => (float) max(25, round($registeredArea * 250, 0)),
                'npk'     => (float) max(20, round($registeredArea * 200, 0)),
                'organik' => 0.0,
                'za'      => 0.0,
            ];
            $totalKg = array_sum($remaining);
        }

        $labels = ['urea' => 'Urea', 'npk' => 'NPK Phonska', 'organik' => 'Organik', 'za' => 'ZA'];
        $parts = [];
        foreach ($remaining as $key => $qty) {
            if ($qty > 0) {
                $parts[] = "{$labels[$key]} ({$qty} kg)";
            }
        }

        $baseResult['eligible'] = true;
        $baseResult['total_kg'] = round($totalKg, 1);
        $baseResult['quota_breakdown'] = $remaining;
        $baseResult['item_name'] = 'Pupuk Bersubsidi: ' . implode(', ', $parts);

        return $baseResult;
    }
}
