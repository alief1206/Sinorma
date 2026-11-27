<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FarmerGroup;
use App\Models\SubdistrictBoundary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GapAnalysisController extends Controller
{
    /**
     * GET /api/gap-analysis/by-village
     *
     * Query params (semua optional):
     *   - program_id      : filter bantuan per program (single id, legacy)
     *   - program_ids     : filter bantuan multi-program (CSV)
     *   - year            : filter bantuan per tahun
     *   - district_id     : filter per kecamatan (single id, legacy)
     *   - id_districts    : CSV kecamatan (multi)
     *   - id_subdistricts : CSV desa (multi)
     *   - poktan_status   : all|sudah|belum → filter poktan view
     */
    public function byVillage(Request $request)
    {
        $programId = $request->filled('program_id') ? (int) $request->input('program_id') : null;
        $year      = $request->filled('year')       ? (int) $request->input('year')       : null;

        // Multi program support (CSV → array) + backward-compat single program_id
        $programIdsArr = [];
        if ($request->filled('program_ids')) {
            $programIdsArr = array_filter(array_map('intval', explode(',', $request->input('program_ids'))));
        } elseif ($programId !== null) {
            $programIdsArr = [$programId];
        }
        $programIdsArr = array_values(array_unique($programIdsArr));

        // Multi kecamatan (CSV → array) + backward-compat single district_id
        $districtIdsArr = [];
        if ($request->filled('id_districts')) {
            $districtIdsArr = array_filter(array_map('intval', explode(',', $request->input('id_districts'))));
        } elseif ($request->filled('district_id')) {
            $districtIdsArr = [(int) $request->input('district_id')];
        }
        $districtIdsArr = array_values(array_unique($districtIdsArr));

        // Multi desa (CSV → array)
        $subDistrictIdsArr = [];
        if ($request->filled('id_subdistricts')) {
            $subDistrictIdsArr = array_filter(array_map('intval', explode(',', $request->input('id_subdistricts'))));
        }
        $subDistrictIdsArr = array_values(array_unique($subDistrictIdsArr));

        // Status poktan: all|sudah|belum (backward: only_unassisted=1 → belum)
        $poktanStatus = strtolower(trim((string) $request->input('poktan_status', 'all')));
        if (!in_array($poktanStatus, ['all', 'sudah', 'belum'], true)) {
            $poktanStatus = 'all';
        }
        $onlyUnassisted = ($poktanStatus === 'belum') || filter_var($request->input('only_unassisted'), FILTER_VALIDATE_BOOLEAN);

        try {
            // ========================================================
            // STEP 1: Ambil daftar desa (boundaries)
            // ========================================================
            $boundaries = DB::table('subdistrict_boundaries as sb')
                ->leftJoin('subdistricts as s', 's.id', '=', 'sb.subdistrict_id')
                ->leftJoin('districts as d', 'd.id', '=', 's.id_district')
                // Multi kecamatan
                ->when(!empty($districtIdsArr), fn($q) => $q->whereIn('d.id', $districtIdsArr))
                // Multi desa
                ->when(!empty($subDistrictIdsArr), fn($q) => $q->whereIn('sb.subdistrict_id', $subDistrictIdsArr))
                ->select(
                    'sb.id                    as boundary_id',
                    'sb.subdistrict_id',
                    'sb.district_name',
                    'sb.village_name',
                    DB::raw('COALESCE(ST_AsGeoJSON(sb.geom), sb.geojson) as geojson'),
                    's.id_district            as district_id_fk',
                    'd.name                   as district_name_fk'
                )
                ->orderBy('sb.village_name')
                ->get();

            if ($boundaries->isEmpty()) {
                return response()->json([
                    'status'  => true,
                    'message' => 'Tidak ada data boundary desa ditemukan.',
                    'data'    => [],
                    'meta'    => [
                        'programId'         => $programId,
                        'programIds'        => $programIdsArr,
                        'year'              => $year,
                        'districtIds'       => $districtIdsArr,
                        'subDistrictIds'    => $subDistrictIdsArr,
                        'poktanStatus'      => $poktanStatus,
                        'onlyUnassisted'    => $onlyUnassisted,
                    ],
                ], 200);
            }

            // ========================================================
            // STEP 2: SUBQUERY A — Total Poktan per Desa (Filtered)
            // ========================================================
            $poktanPerDesa = DB::table('farmer_groups as fg')
                ->leftJoin('subdistricts as s', 's.id', '=', 'fg.id_subdistrict')
                ->select('fg.id_subdistrict', DB::raw('COUNT(*) as total'))
                ->whereNotNull('fg.id_subdistrict')
                ->when(!empty($districtIdsArr), fn($q) => $q->whereIn('s.id_district', $districtIdsArr))
                ->when(!empty($subDistrictIdsArr), fn($q) => $q->whereIn('fg.id_subdistrict', $subDistrictIdsArr))
                ->groupBy('fg.id_subdistrict')
                ->pluck('total', 'fg.id_subdistrict')
                ->toArray();

            // ========================================================
            // STEP 3: SUBQUERY B — Total Petani per Desa (NIK) (Filtered)
            // ========================================================
            $petaniPerDesa = DB::table('farmers as f')
                ->leftJoin('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->select('f.id_subdistrict', DB::raw('COUNT(*) as total'))
                ->whereNotNull('f.id_subdistrict')
                ->when(!empty($districtIdsArr), fn($q) => $q->whereIn('s.id_district', $districtIdsArr))
                ->when(!empty($subDistrictIdsArr), fn($q) => $q->whereIn('f.id_subdistrict', $subDistrictIdsArr))
                ->groupBy('f.id_subdistrict')
                ->pluck('total', 'f.id_subdistrict')
                ->toArray();

            // ========================================================
            // STEP 4: SUBQUERY C — Poktan Sudah Dapat Bantuan (Filtered)
            // ========================================================
            $poktanSudah = DB::table('farmer_groups as fg')
                ->join('subdistricts as s', 's.id', '=', 'fg.id_subdistrict')
                ->join('farmers as f', 'f.farmer_group_id', '=', 'fg.id')
                ->join('data_helps as dh', 'dh.farmer_id', '=', 'f.id')
                ->whereNotNull('fg.id_subdistrict')
                ->when(!empty($districtIdsArr), fn($q) => $q->whereIn('s.id_district', $districtIdsArr))
                ->when(!empty($programIdsArr), fn($q) => $q->whereIn('dh.program_id', $programIdsArr))
                ->when($year,                  fn($q) => $q->where('dh.year', $year))
                ->when(!empty($subDistrictIdsArr), fn($q) => $q->whereIn('fg.id_subdistrict', $subDistrictIdsArr))
                ->groupBy('fg.id_subdistrict')
                ->select('fg.id_subdistrict', DB::raw('COUNT(DISTINCT fg.id) as total'))
                ->pluck('total', 'fg.id_subdistrict')
                ->toArray();

            // ========================================================
            // STEP 5: SUBQUERY D — Petani Sudah Dapat Bantuan (NIK) (Filtered)
            // ========================================================
            $petaniSudah = DB::table('farmers as f')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->join('data_helps as dh', 'dh.farmer_id', '=', 'f.id')
                ->whereNotNull('f.id_subdistrict')
                ->when(!empty($districtIdsArr), fn($q) => $q->whereIn('s.id_district', $districtIdsArr))
                ->when(!empty($programIdsArr), fn($q) => $q->whereIn('dh.program_id', $programIdsArr))
                ->when($year,                  fn($q) => $q->where('dh.year', $year))
                ->when(!empty($subDistrictIdsArr), fn($q) => $q->whereIn('f.id_subdistrict', $subDistrictIdsArr))
                ->groupBy('f.id_subdistrict')
                ->select('f.id_subdistrict', DB::raw('COUNT(DISTINCT f.id) as total'))
                ->pluck('total', 'f.id_subdistrict')
                ->toArray();

            // ========================================================
            // STEP 6: SUBQUERY E — Poktan dengan Rincian Program Bantuan
            // ========================================================
            $poktanListQuery = DB::table('farmer_groups as fg')
                ->leftJoin('subdistricts as s', 's.id', '=', 'fg.id_subdistrict')
                ->leftJoin('farmers as f', 'f.farmer_group_id', '=', 'fg.id')
                ->leftJoin('data_helps as dh', function ($join) use ($programIdsArr, $year) {
                    $join->on('dh.farmer_id', '=', 'f.id');
                    if (!empty($programIdsArr)) {
                        $join->whereIn('dh.program_id', $programIdsArr);
                    }
                    if ($year) {
                        $join->where('dh.year', $year);
                    }
                })
                ->leftJoin('programs as p', 'p.id', '=', 'dh.program_id')
                ->whereNotNull('fg.id_subdistrict')
                ->whereNotNull('fg.coordinate')
                ->where('fg.coordinate', '!=', '')
                ->when(!empty($districtIdsArr), fn($q) => $q->whereIn('s.id_district', $districtIdsArr))
                ->when(!empty($subDistrictIdsArr), fn($q) => $q->whereIn('fg.id_subdistrict', $subDistrictIdsArr))
                ->select(
                    'fg.id              as poktan_id',
                    'fg.id_subdistrict',
                    'fg.name            as poktan_name',
                    'fg.gapoktan',
                    'fg.subsektor',
                    'fg.coordinate',
                    'p.name             as program_name',
                    DB::raw('COUNT(dh.id) as total_bantuan_diterima')
                )
                ->groupBy('fg.id', 'fg.id_subdistrict', 'fg.name', 'fg.gapoktan', 'fg.subsektor', 'fg.coordinate', 'p.name')
                ->orderBy('fg.name');

            $rawPoktanData = $poktanListQuery->get();
            $poktanGrouped = $rawPoktanData->groupBy('id_subdistrict');

            // ========================================================
            // STEP 7: Bentuk response per desa
            // ========================================================
            $features = $boundaries->map(function ($b) use ($poktanPerDesa, $petaniPerDesa, $poktanSudah, $petaniSudah, $poktanGrouped, $poktanStatus) {
                $sid = (int) $b->subdistrict_id;

                $totalPoktan   = (int) ($poktanPerDesa[$sid] ?? 0);
                $totalPetani   = (int) ($petaniPerDesa[$sid] ?? 0);
                $poktanBantuan = (int) ($poktanSudah[$sid] ?? 0);
                $petaniBantuan = (int) ($petaniSudah[$sid] ?? 0);

                $poktanBelum   = max(0, $totalPoktan - $poktanBantuan);
                $petaniBelum   = max(0, $totalPetani - $petaniBantuan);

                $poktanPct = $totalPoktan > 0 ? round(($poktanBelum / $totalPoktan) * 100, 2) : 0;
                $petaniPct = $totalPetani > 0 ? round(($petaniBelum / $totalPetani) * 100, 2) : 0;

                // Hitung ratio cakupan bantuan (Coverage Ratio)
                $coverageRatio = $totalPoktan > 0 ? round(($poktanBantuan / $totalPoktan) * 100, 2) : 0;

                // Penetapan warna berdasarkan poktan belum %
                if ($totalPoktan === 0) {
                    $statusColor = '#9CA3AF';        // Abu-abu (no poktan)
                    $category    = 'Tanpa Data';
                } elseif ($poktanPct > 60) {
                    $statusColor = '#DC2626';        // Merah pekat
                    $category    = 'Prioritas Tinggi';
                } elseif ($poktanPct >= 30) {
                    $statusColor = '#F59E0B';        // Kuning/Oranye
                    $category    = 'Sedang';
                } else {
                    $statusColor = '#10B981';        // Hijau
                    $category    = 'Coverage Baik';
                }

                $decodedGeojson = $b->geojson ? json_decode($b->geojson, true) : null;

                // Grouping ulang per Poktan untuk mengomposisi riwayat program
                $poktans = collect($poktanGrouped[$sid] ?? [])
                    ->groupBy('poktan_id')
                    ->map(function ($items) {
                        $first = $items->first();
                        
                        $programsHistory = [];
                        $totalFrequency = 0;

                        foreach ($items as $item) {
                            if (!empty($item->program_name) && $item->total_bantuan_diterima > 0) {
                                $programsHistory[] = [
                                    'program_name' => $item->program_name,
                                    'count'        => (int) $item->total_bantuan_diterima,
                                ];
                                $totalFrequency += (int) $item->total_bantuan_diterima;
                            }
                        }

                        $hasBantuan = $totalFrequency > 0;
                        $coord = $this->sanitizeCoordinate($first->coordinate);

                        return [
                            'id'                => (int) $first->poktan_id,
                            'name'              => $first->poktan_name,
                            'gapoktan'          => $first->gapoktan,
                            'subsector'         => $first->subsektor,
                            'coordinate'        => $coord,
                            'has_bantuan'       => $hasBantuan,
                            'total_frequency'   => $totalFrequency,
                            'programs_received' => $programsHistory,
                        ];
                    })
                    ->filter(function ($p) use ($poktanStatus) {
                        if ($p['coordinate'] === null) return false;
                        if ($poktanStatus === 'all')   return true;
                        if ($poktanStatus === 'belum') return !$p['has_bantuan'];
                        if ($poktanStatus === 'sudah') return  $p['has_bantuan'];
                        return true;
                    })
                    ->values()
                    ->toArray();

                return [
                    'boundary_id'                  => (int) $b->boundary_id,
                    'subdistrict_id'               => $sid,
                    'kecamatan'                    => $b->district_name ?: ($b->district_name_fk ?: '-'),
                    'desa'                         => $b->village_name ?: '-',
                    'district_id'                  => (int) ($b->district_id_fk ?? 0),
                    'total_poktan'                 => $totalPoktan,
                    'poktan_sudah_bantuan'         => $poktanBantuan,
                    'poktan_belum_bantuan'         => $poktanBelum,
                    'unassisted_percentage'        => $poktanPct,
                    'total_petani'                 => $totalPetani,
                    'petani_sudah_bantuan'         => $petaniBantuan,
                    'petani_belum_bantuan'         => $petaniBelum,
                    'petani_unassisted_percentage' => $petaniPct,
                    'status_color'                 => $statusColor,
                    'category'                     => $category,
                    'coverage_ratio'               => $coverageRatio,
                    'geojson'                      => $decodedGeojson,
                    'farmer_groups'                => $poktans,
                ];
            })->values();

            return response()->json([
                'status'  => true,
                'message' => 'Berhasil mengambil data gap analysis.',
                'data'    => $features,
                'meta'    => [
                    'total_desa'                 => $features->count(),
                    'total_poktan_overall'       => array_sum($poktanPerDesa),
                    'total_poktan_sudah_bantuan' => array_sum($poktanSudah),
                    'filters' => [
                        'program_id'      => $programId,
                        'program_ids'     => $programIdsArr,
                        'year'            => $year,
                        'id_districts'    => $districtIdsArr,
                        'id_subdistricts' => $subDistrictIdsArr,
                        'poktan_status'   => $poktanStatus,
                    ],
                ],
            ], 200);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal menghitung gap analysis: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal menghitung gap analysis.',
                'data'    => [],
            ], 500);
        }
    }

    // ========================================================
    // 🛡️ SANITIZER KOORDINAT
    // ========================================================
    private function sanitizeCoordinate(?string $raw): ?string
    {
        if ($raw === null) return null;
        $coord = trim($raw);
        if ($coord === '') return null;

        $coord = preg_replace('/\s+/', ' ', $coord);
        $coord = preg_replace('/^([-+]?\d+(?:\.\d+)?)\.\s+([-+]?\d+(?:\.\d+)?)$/', '$1, $2', $coord);
        $coord = preg_replace('/\s*\.\s*\.\s*/', '. ', $coord);
        $coord = preg_replace('/,{2,}/', ',', $coord);
        $coord = str_replace([';', '|'], ',', $coord);

        if (strpos($coord, ',') === false && preg_match('/^[-+]?\d+(?:\.\d+)?\s+[-+]?\d+(?:\.\d+)?$/', $coord)) {
            $coord = preg_replace('/\s+/', ', ', $coord, 1);
        }

        $coord = trim($coord, " \t\n\r\x0B,.");
        $coord = preg_replace('/,\s*/', ', ', $coord);

        $valid = '/^[-+]?([1-8]?\d(\.\d+)?|90(\.0+)?),\s*[-+]?(180(\.0+)?|((1[0-7]\d)|([1-9]?\d))(\.\d+)?)$/';
        return preg_match($valid, $coord) ? $coord : null;
    }
}