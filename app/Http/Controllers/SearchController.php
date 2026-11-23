<?php

namespace App\Http\Controllers;

use App\Models\AssistanceVoucher;
use App\Models\Farmer;
use App\Models\FarmerAllocation;
use App\Services\VoucherSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SearchController extends Controller
{
    /**
     * Pencarian Data Petani Publik Berdasarkan NIK
     * Dilengkapi alokasi e-RDKK & status E-Voucher aktif
     */
    public function searchByNik(Request $request): JsonResponse
    {
        $request->validate([
            'nik' => 'required|numeric',
        ]);

        $data = Farmer::with([
            'subdistrict.district',
            'dataHelps.program',
            'allocations',
            'farmerGroup'
        ])
        ->where('nik', $request->nik)
        ->first();

        if ($data) {
            $bantuan = $data->dataHelps->map(function ($dataHelp) {
                return $dataHelp->program ? $dataHelp->program->name : '-';
            })->filter(fn($val) => $val !== '-')->values();

            $maxArea = (float)($data->total_land_area ?: $data->land_area ?: 0);

            // Ringkasan Alokasi Komoditas & Pupuk
            $allocationsSummary = $data->allocations->map(function ($alloc) {
                return [
                    'id'                => $alloc->id,
                    'subsektor'         => $alloc->subsektor,
                    'farmer_group_name' => $alloc->farmer_group_name,
                    'land_area'         => $alloc->land_area,
                    'komoditas_mt1'     => $alloc->komoditas_mt1,
                    'komoditas_mt2'     => $alloc->komoditas_mt2,
                    'komoditas_mt3'     => $alloc->komoditas_mt3,
                    'is_subsidized'     => $alloc->is_subsidized ?? 1,
                ];
            });

            // Cek apakah sudah memiliki E-Voucher Pupuk Aktif
            $activeVoucher = AssistanceVoucher::where('farmer_id', $data->id)
                ->where('voucher_type', 'PUPUK_SUBSIDI')
                ->latest()
                ->first();

            $voucherData = null;
            if ($activeVoucher) {
                $voucherData = [
                    'voucher_code'   => $activeVoucher->voucher_code,
                    'item_name'      => $activeVoucher->item_name,
                    'quantity'       => $activeVoucher->quantity . ' ' . $activeVoucher->unit_satuan,
                    'status'         => $activeVoucher->status,
                    'signature_hash' => $activeVoucher->signature_hash,
                    'redeemed_at'    => optional($activeVoucher->redeemed_at)->format('d M Y H:i'),
                    'can_redeem'     => ($activeVoucher->status === 'ACTIVE'),
                ];
            }

            return response()->json([
                'success'           => true,
                'name'              => $data->name,
                'masked_nik'        => VoucherSecurityService::maskNik($data->nik),
                'farmer_group'      => $data->farmer_group ?: optional($data->farmerGroup)->name,
                'subdistricts'      => optional($data->subdistrict)->name,
                'districts'         => optional(optional($data->subdistrict)->district)->name,
                'district_id'       => optional($data->subdistrict)->id_district,
                'subdistrict_id'    => $data->id_subdistrict,
                'land_area'         => $data->land_area,
                'total_land_area'   => $maxArea,
                'max_allowed_area'  => $maxArea,
                'bantuan'           => $bantuan,
                'allocations'       => $allocationsSummary,
                'has_allocations'   => $allocationsSummary->count() > 0,
                'active_voucher'    => $voucherData,
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Data NIK tidak ditemukan dalam pangkalan data resmi e-RDKK Kabupaten Banyuwangi.'
            ]);
        }
    }

    /**
     * Penerbitan Mandiri E-Voucher Pupuk Bersubsidi oleh Petani
     * (POST /layanan-mandiri/generate-voucher-pupuk)
     */
    public function generatePublicVoucher(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nik'  => 'required|numeric',
            'name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $farmer = Farmer::with(['subdistrict.district', 'allocations', 'farmerGroup'])
            ->where('nik', $request->nik)
            ->first();

        if (!$farmer) {
            return response()->json([
                'status'  => false,
                'message' => 'NIK tidak terdaftar dalam pangkalan data e-RDKK Kabupaten Banyuwangi.',
            ], 404);
        }

        // Validasi kesesuaian Nama jika disediakan oleh pemohon
        if ($request->filled('name')) {
            $inputName = trim(strtolower($request->name));
            $dbName    = trim(strtolower($farmer->name));
            similar_text($inputName, $dbName, $percent);
            $contains = str_contains($dbName, $inputName) || str_contains($inputName, $dbName);
            if ($percent < 35 && !$contains) {
                return response()->json([
                    'status'  => false,
                    'message' => "Nama yang Anda masukkan ('{$request->name}') tidak cocok dengan nama pemegang NIK di e-RDKK. Mohon ketik nama lengkap sesuai KTP.",
                ], 422);
            }
        }

        // Cek jika sudah memiliki voucher aktif
        $existing = AssistanceVoucher::where('farmer_id', $farmer->id)
            ->where('voucher_type', 'PUPUK_SUBSIDI')
            ->latest()
            ->first();

        if ($existing) {
            if ($existing->status === 'ACTIVE') {
                return response()->json([
                    'status'  => true,
                    'message' => 'E-Voucher pupuk bersubsidi Anda sudah aktif dan siap digunakan!',
                    'voucher' => $this->formatVoucherPayload($existing, $farmer),
                ]);
            } elseif ($existing->status === 'REDEEMED') {
                $tgl = optional($existing->redeemed_at)->format('d M Y H:i') ?? '-';
                return response()->json([
                    'status'  => false,
                    'message' => "Kuota pupuk subsidi untuk NIK ini sudah ditebus pada {$tgl} di {$existing->catatan_transaksi}.",
                ], 422);
            }
        }

        // Hitung estimasi jatah pupuk berdasarkan luas lahan sah (standar e-RDKK)
        $totalArea = (float)($farmer->total_land_area ?: $farmer->land_area ?: 0.5);
        $ureaKg    = max(25, round($totalArea * 250, 0)); // Dosis standar ~250 kg/Ha
        $npkKg     = max(20, round($totalArea * 200, 0)); // Dosis standar ~200 kg/Ha
        $totalKg   = $ureaKg + $npkKg;
        $itemName  = "Pupuk Bersubsidi: Urea ({$ureaKg} kg) & NPK Phonska ({$npkKg} kg)";

        $voucherCode = VoucherSecurityService::generateCode('PUPUK_SUBSIDI');
        $desaName    = optional($farmer->subdistrict)->name ?? 'Banyuwangi';
        $kecName     = optional(optional($farmer->subdistrict)->district)->name ?? 'Banyuwangi';
        $poktanName  = $farmer->farmer_group ?: (optional($farmer->farmerGroup)->name ?? 'Kelompok Tani');
        $targetLoc   = "Kios Resmi Desa {$desaName}, Kec. {$kecName} - Poktan {$poktanName}";

        $signature = VoucherSecurityService::generateSignature(
            $voucherCode,
            $farmer->id,
            'PUPUK_SUBSIDI',
            $targetLoc
        );

        $voucher = AssistanceVoucher::create([
            'voucher_code'      => $voucherCode,
            'farmer_id'         => $farmer->id,
            'voucher_type'      => 'PUPUK_SUBSIDI',
            'reference_id'      => optional($farmer->allocations->first())->id,
            'item_name'         => $itemName,
            'start_date'        => now()->toDateString(),
            'end_date'          => now()->addMonths(3)->toDateString(),
            'quantity'          => $totalKg,
            'unit_satuan'       => 'kg',
            'target_location'   => $targetLoc,
            'coordinate'        => null,
            'status'            => 'ACTIVE',
            'signature_hash'    => $signature,
            'catatan_transaksi' => 'Diterbitkan mandiri oleh Petani via Portal SILILA / SINORMA TANI.',
            'ip_address'        => $request->ip(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'E-Voucher pupuk bersubsidi berhasil diterbitkan! Silakan simpan barcode ini untuk ditebus di kios.',
            'voucher' => $this->formatVoucherPayload($voucher, $farmer),
        ], 201);
    }

    /**
     * Format Payload Respons E-Voucher untuk Tampilan Barcode & Slip
     */
    private function formatVoucherPayload(AssistanceVoucher $voucher, Farmer $farmer): array
    {
        return [
            'voucher_code'      => $voucher->voucher_code,
            'farmer_name'       => $farmer->name,
            'masked_nik'        => VoucherSecurityService::maskNik($farmer->nik),
            'farmer_group'      => $farmer->farmer_group ?: optional($farmer->farmerGroup)->name,
            'desa'              => optional($farmer->subdistrict)->name,
            'kecamatan'         => optional(optional($farmer->subdistrict)->district)->name,
            'item_name'         => $voucher->item_name,
            'quantity'          => $voucher->quantity . ' ' . $voucher->unit_satuan,
            'target_location'   => $voucher->target_location,
            'start_date'        => optional($voucher->start_date)->format('d M Y'),
            'end_date'          => optional($voucher->end_date)->format('d M Y'),
            'signature_hash'    => $voucher->signature_hash,
            'status'            => $voucher->status,
            'created_at'        => optional($voucher->created_at)->format('d M Y H:i'),
            'barcode_value'     => $voucher->voucher_code,
            'qr_data'           => $voucher->voucher_code . '|' . $voucher->signature_hash,
        ];
    }

    /**
     * Halaman Web Scanner Penebusan E-Voucher untuk Pemilik Kios Resmi
     */
    public function kioskScanPage()
    {
        return view('public.kios_scan');
    }
}
