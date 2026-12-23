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
                'eligibility'       => VoucherSecurityService::evaluateSubsidyEligibility($data),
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

        // Cek jika sudah memiliki voucher aktif (atau sudah ditebus)
        $existing = AssistanceVoucher::where('farmer_id', $farmer->id)
            ->where('voucher_type', 'PUPUK_SUBSIDI')
            ->latest()
            ->first();

        // Evaluasi kelayakan Desil DTSEN, Batas Maksimal 2 Ha, Status Subsidi Poktan, & Sisa Kuota Riil
        $eligibility = VoucherSecurityService::evaluateSubsidyEligibility($farmer);
        if (!$eligibility['eligible']) {
            return response()->json([
                'status'     => false,
                'message'    => $eligibility['reason'],
                'desil_info' => $eligibility['desil_info'],
            ], 422);
        }

        if ($existing) {
            if ($existing->status === 'ACTIVE') {
                if ($existing->end_date && now()->startOfDay()->gt($existing->end_date)) {
                    $existing->update(['status' => 'EXPIRED']);
                } else {
                    return response()->json([
                        'status'  => true,
                        'message' => 'E-Voucher pupuk bersubsidi Anda sudah aktif dan siap digunakan!',
                        'voucher' => $this->formatVoucherPayload($existing, $farmer, $eligibility),
                    ]);
                }
            } elseif ($existing->status === 'REDEEMED') {
                $tgl = optional($existing->redeemed_at)->format('d M Y H:i') ?? '-';
                return response()->json([
                    'status'  => false,
                    'message' => "Kuota pupuk subsidi untuk NIK ini sudah ditebus pada {$tgl} di {$existing->catatan_transaksi}.",
                ], 422);
            }
        }

        $totalKg  = $eligibility['total_kg'];
        $itemName = $eligibility['item_name'];

        $voucherCode = VoucherSecurityService::generateCode('PUPUK_SUBSIDI');
        $desaName    = optional($farmer->subdistrict)->name ?? 'Banyuwangi';
        $kecName     = optional(optional($farmer->subdistrict)->district)->name ?? 'Banyuwangi';
        $poktanName  = $farmer->farmer_group ?: (optional($farmer->farmerGroup)->name ?? 'Kelompok Tani');
        $kiosTarget  = $eligibility['kiosk_name']
            ? "{$eligibility['kiosk_name']}" . ($eligibility['kiosk_code'] ? " ({$eligibility['kiosk_code']})" : '')
            : "Kios Resmi Desa {$desaName}, Kec. {$kecName}";
        $targetLoc   = "{$kiosTarget} - Poktan {$poktanName}";

        $signature = VoucherSecurityService::generateSignature(
            $voucherCode,
            $farmer->id,
            'PUPUK_SUBSIDI',
            $targetLoc
        );

        $desilLabel = $eligibility['desil_info']['label'] ?? '-';
        $voucher = AssistanceVoucher::create([
            'voucher_code'      => $voucherCode,
            'farmer_id'         => $farmer->id,
            'voucher_type'      => 'PUPUK_SUBSIDI',
            'reference_id'      => $eligibility['reference_id'],
            'item_name'         => $itemName,
            'start_date'        => now()->toDateString(),
            'end_date'          => now()->addMonths(3)->toDateString(),
            'quantity'          => $totalKg,
            'unit_satuan'       => 'kg',
            'target_location'   => $targetLoc,
            'coordinate'        => null,
            'status'            => 'ACTIVE',
            'signature_hash'    => $signature,
            'catatan_transaksi' => "Diterbitkan mandiri oleh Petani ({$desilLabel}, Lahan: {$eligibility['registered_area']} Ha).",
            'ip_address'        => $request->ip(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'E-Voucher pupuk bersubsidi berhasil diterbitkan! Silakan simpan barcode ini untuk ditebus di kios.',
            'voucher' => $this->formatVoucherPayload($voucher, $farmer, $eligibility),
        ], 201);
    }

    /**
     * Format Payload Respons E-Voucher untuk Tampilan Barcode & Slip
     */
    private function formatVoucherPayload(AssistanceVoucher $voucher, Farmer $farmer, ?array $eligibility = null): array
    {
        $eligibility ??= VoucherSecurityService::evaluateSubsidyEligibility($farmer);
        $desilInfo = $eligibility['desil_info'];

        return [
            'voucher_code'      => $voucher->voucher_code,
            'farmer_name'       => $farmer->name,
            'masked_nik'        => VoucherSecurityService::maskNik($farmer->nik),
            'farmer_group'      => $farmer->farmer_group ?: optional($farmer->farmerGroup)->name,
            'desa'              => optional($farmer->subdistrict)->name,
            'kecamatan'         => optional(optional($farmer->subdistrict)->district)->name,
            'registered_area'   => $eligibility['registered_area'],
            'desil'             => $desilInfo['desil'],
            'desil_label'       => $desilInfo['label'],
            'scheme_tier'       => $desilInfo['tier'],
            'scheme_label'      => $desilInfo['scheme'],
            'capital_note'      => $desilInfo['capital_note'],
            'kiosk_code'        => $eligibility['kiosk_code'],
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
