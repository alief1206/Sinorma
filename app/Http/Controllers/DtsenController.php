<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DtsenController extends Controller
{
    public function index(): View
    {
        $user = FuncController::getUser();

        return view('dashboard.dtsen_kemiskinan', compact('user'));
    }

    public function districtOptions(): JsonResponse
    {
        $rows = Cache::remember('dtsen_district_options', 86400, function () {
            return DB::table('districts')
                ->select('id', 'name')
                ->orderBy('name')
                ->get();
        });

        return response()->json([
            'status' => true,
            'data' => $rows,
        ]);
    }

    public function mismatchTop(Request $request): JsonResponse
    {
        $user = FuncController::getUser();
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $districtId = (int) $user->id_district;
        }
        $cacheKey = 'dtsen_mismatchtop_' . ($districtId ? (string) $districtId : 'all');

        $data = Cache::remember($cacheKey, 86400, function () use ($districtId) {
            return DB::table('farmers as f')
                ->leftJoin('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->leftJoin('districts as d', 'd.id', '=', 's.id_district')
                ->whereNotNull('f.nik')
                ->where('f.nik', '!=', '')
                ->when($districtId, fn ($q) => $q->where('d.id', $districtId))
                ->groupBy('d.id', 'd.name')
                ->selectRaw('
                    d.id as district_id,
                    d.name as district_name,
                    COUNT(DISTINCT f.nik) as total_farmers_nik,
                    COUNT(DISTINCT CASE
                        WHEN EXISTS (SELECT 1 FROM DTSEN dt WHERE dt.nik = f.nik)
                        THEN f.nik END
                    ) as overlap_nik
                ')
                ->orderByRaw('(COUNT(DISTINCT f.nik) - COUNT(DISTINCT CASE WHEN EXISTS (SELECT 1 FROM DTSEN dt WHERE dt.nik = f.nik) THEN f.nik END)) DESC')
                ->limit(10)
                ->get()
                ->map(function ($r) {
                    $r->farmers_only_nik = (int) $r->total_farmers_nik - (int) $r->overlap_nik;
                    return $r;
                });
        });

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function miniStats(Request $request): JsonResponse
    {
        $user = FuncController::getUser();
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $districtId = (int) $user->id_district;
        }
        $cacheKey = 'dtsen_ministats_' . ($districtId ? (string) $districtId : 'all');

        $data = Cache::remember($cacheKey, 86400, function () use ($districtId) {
            $farmerBase = DB::table('farmers as f')
                ->leftJoin('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->leftJoin('districts as d', 'd.id', '=', 's.id_district')
                ->whereNotNull('f.nik')
                ->where('f.nik', '!=', '')
                ->when($districtId, fn ($q) => $q->where('d.id', $districtId));

            // Cache total distinct NIK DTSEN global selama 24 jam agar tidak full table scan 1.78M baris
            $totalDtsenNik = Cache::remember('dtsen_total_distinct_nik_global', 86400, function () {
                return DB::table('DTSEN')
                    ->whereNotNull('nik')
                    ->where('nik', '!=', '')
                    ->distinct()
                    ->count('nik');
            });

            $totalFarmerNik = (clone $farmerBase)->distinct()->count('f.nik');

            $overlapNik = (clone $farmerBase)
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('DTSEN as dt')
                        ->whereColumn('dt.nik', 'f.nik');
                })
                ->distinct()
                ->count('f.nik');

            $farmersOnlyNik = max($totalFarmerNik - $overlapNik, 0);

            return [
                'total_dtsen_nik' => $totalDtsenNik,
                'total_farmers_nik' => $totalFarmerNik,
                'overlap_nik' => $overlapNik,
                'farmers_only_nik' => $farmersOnlyNik,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function checkNik(Request $request): JsonResponse
    {
        $request->validate([
            'nik' => ['required', 'regex:/^\d{16}$/'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus 16 digit angka.',
        ]);

        $nik = $request->input('nik');
        $user = FuncController::getUser();

        \Illuminate\Support\Facades\Log::info('DTSEN NIK lookup', [
            'user_id' => $user?->id,
            'role' => $user?->role,
            'nik_masked' => substr($nik, 0, 6) . '******' . substr($nik, -4),
            'ip' => $request->ip(),
        ]);

        $dtsen = DB::table('DTSEN')
            ->select('id', 'nik', 'name', 'district', 'subdistrict', 'age', 'desil')
            ->where('nik', $nik)
            ->first();

        $farmer = Farmer::with(['subdistrict.district', 'farmerGroup'])
            ->where('nik', $nik)
            ->first();

        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $allowedDistrict = DB::table('districts')->where('id', (int) $user->id_district)->value('name');
            $farmerDistrictId = ($farmer && $farmer->subdistrict) ? (int) $farmer->subdistrict->id_district : null;
            $dtsenDistrict = $dtsen ? mb_strtolower(trim((string) $dtsen->district), 'UTF-8') : null;
            $allowedDistrictLower = mb_strtolower(trim((string) $allowedDistrict), 'UTF-8');

            if ($farmer && $farmerDistrictId !== (int) $user->id_district) {
                return response()->json([
                    'status' => false,
                    'message' => 'Anda tidak memiliki hak akses memeriksa NIK di luar wilayah tugas Anda.',
                ], 403);
            }
            if (!$farmer && $dtsen && $allowedDistrictLower !== '' && $dtsenDistrict !== $allowedDistrictLower) {
                return response()->json([
                    'status' => false,
                    'message' => 'Anda tidak memiliki hak akses memeriksa NIK di luar wilayah tugas Anda.',
                ], 403);
            }
        }

        $helps = [];
        if ($farmer) {
            $helps = DB::table('data_helps as dh')
                ->leftJoin('programs as p', 'p.id', '=', 'dh.program_id')
                ->select('dh.year', 'p.name as program_name', 'dh.unit', 'dh.satuan', 'dh.status')
                ->where('dh.farmer_id', $farmer->id)
                ->orderByDesc('dh.year')
                ->get();
        }

        $syncStatus = match (true) {
            $dtsen && $farmer => 'overlap',
            $dtsen && ! $farmer => 'dtsen_only',
            ! $dtsen && $farmer => 'farmers_only',
            default => 'not_found',
        };

        return response()->json([
            'status' => true,
            'data' => [
                'sync_status' => $syncStatus,
                'nik' => $nik,
                'dtsen' => $dtsen,
                'farmer' => $farmer ? [
                    'id' => $farmer->id,
                    'name' => $farmer->name,
                    'nik' => $farmer->nik,
                    'farmer_group' => $farmer->farmerGroup->name ?? $farmer->farmer_group,
                    'subsektor' => $farmer->subsektor,
                    'land_area' => $farmer->land_area,
                    'desil' => $farmer->desil,
                    'district' => $farmer->subdistrict->district->name ?? null,
                    'subdistrict' => $farmer->subdistrict->name ?? null,
                ] : null,
                'helps' => $helps,
            ],
        ]);
    }
}