<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubdistrictBoundary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FarmerGapAnalysisController extends Controller
{
    /**
     * Display a listing of the gap analysis resource.
     * Menggunakan caching 15 menit per kombinasi parameter query.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        $restrictedDistrictId = ($user && (int) $user->role === 2 && !empty($user->id_district))
            ? (int) $user->id_district
            : null;

        $normalizedKeyParams = [
            'desil_band'       => (string) $request->input('desil_band', ''),
            'desil_categories' => $this->csvString($request->input('desil_categories')),
            'subsektor'        => $this->csvString($request->input('subsektor')),
            'komoditas_mt1'    => $this->csvString($request->input('komoditas_mt1')),
            'komoditas_mt2'    => $this->csvString($request->input('komoditas_mt2')),
            'komoditas_mt3'    => $this->csvString($request->input('komoditas_mt3')),
            'id_districts'     => $restrictedDistrictId ? [$restrictedDistrictId] : $this->csvInt($request->input('id_districts')),
            'id_subdistricts'  => $this->csvInt($request->input('id_subdistricts')),
            'sample_limit'     => max(1, min((int) $request->input('sample_limit', 25), 50)),
            'restricted_dist'  => $restrictedDistrictId,
        ];

        $cacheKey = 'fga_v2_' . md5(json_encode($normalizedKeyParams));

        $payload = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($request, $restrictedDistrictId) {
            return $this->buildPayload($request, $restrictedDistrictId);
        });

        return response()->json($payload);
    }

    /**
     * Logic utama pemrosesan data analisis gap petani & peta spasial.
     */
    private function buildPayload(Request $request, ?int $restrictedDistrictId = null): array
    {
        $desilBand        = $request->input('desil_band');              // Fallback legacy "rendah|menengah|tinggi"
        // 3a) Tambah input baru desil_categories (Multi-select)
        $desilCategories  = $this->csvString($request->input('desil_categories'));
        $subsektors       = $this->csvString($request->input('subsektor'));
        $mt1Arr           = $this->csvString($request->input('komoditas_mt1'));
        $mt2Arr           = $this->csvString($request->input('komoditas_mt2'));
        $mt3Arr           = $this->csvString($request->input('komoditas_mt3'));
        $districtIds      = $restrictedDistrictId ? [$restrictedDistrictId] : $this->csvInt($request->input('id_districts'));
        $subIdsIn         = $this->csvInt($request->input('id_subdistricts'));
        $sampleLimit      = max(1, min((int) $request->input('sample_limit', 25), 50));

        // Fallback mapping dari parameter desil_band lama jika desil_categories tidak diisi
        if (empty($desilCategories) && $desilBand) {
            if ($desilBand === 'rendah')   $desilCategories = ['kategori_1'];
            if ($desilBand === 'menengah') $desilCategories = ['kategori_2', 'kategori_3'];
            if ($desilBand === 'tinggi')   $desilCategories = ['kategori_4'];
        }

        // Base query
        $base = DB::table('farmers as f')
            ->join('subdistricts as sd', 'sd.id', '=', 'f.id_subdistrict')
            ->join('districts as d', 'd.id', '=', 'sd.id_district')
            ->leftJoin('farmer_groups as fg', 'fg.id', '=', 'f.farmer_group_id')
            ->whereNotNull('f.id_subdistrict');

        // 3b) Terapkan filter kategori desil multi-select via helper
        $this->applyDesilCategoryFilter($base, $desilCategories);

        if (!empty($subsektors))  $base->whereIn('f.subsektor', $subsektors);
        if (!empty($mt1Arr))      $base->whereIn('f.komoditas_mt1', $mt1Arr);
        if (!empty($mt2Arr))      $base->whereIn('f.komoditas_mt2', $mt2Arr);
        if (!empty($mt3Arr))      $base->whereIn('f.komoditas_mt3', $mt3Arr);
        if (!empty($districtIds)) $base->whereIn('sd.id_district', $districtIds);
        if (!empty($subIdsIn))    $base->whereIn('sd.id', $subIdsIn);

        // Summary
        $sumQ = clone $base;
        $sum = $sumQ->selectRaw('
                COUNT(*) AS total_petani, 
                AVG(f.desil) AS avg_desil,
                SUM(CASE WHEN f.desil IN (1,2,3) THEN 1 ELSE 0 END) AS total_rendah
            ')->first();

        $totalPetani = (int) ($sum->total_petani ?? 0);
        $totalRendah = (int) ($sum->total_rendah ?? 0);
        $pctRendah   = $totalPetani > 0 ? round(($totalRendah / $totalPetani) * 100, 2) : 0;

        $mt1Dom = $this->modus($base, 'f.komoditas_mt1', $totalPetani);
        $mt2Dom = $this->modus($base, 'f.komoditas_mt2', $totalPetani);
        $mt3Dom = $this->modus($base, 'f.komoditas_mt3', $totalPetani);

        // Agg per desa
        $aggQ = clone $base;
        $aggs = $aggQ->selectRaw('
                sd.id AS subdistrict_id, sd.name AS desa, d.name AS kecamatan,
                COUNT(*) AS total_petani,
                AVG(f.desil) AS avg_desil,
                SUM(CASE WHEN f.desil IN (1,2,3) THEN 1 ELSE 0 END) AS total_rendah
            ')
            ->groupBy('sd.id', 'sd.name', 'd.name')
            ->orderByDesc('total_petani')
            ->get();

        $subIds = $aggs->pluck('subdistrict_id')->toArray();

        // Grouping & Merging Boundary MultiPolygon per subdistrict_id
        $boundaries = SubdistrictBoundary::whereIn('subdistrict_id', $subIds)
            ->orderBy('id')
            ->get()
            ->groupBy('subdistrict_id')
            ->map(function ($rows) {
                $mergedCoords = [];
                foreach ($rows as $row) {
                    $g = $row->getDecodedGeojsonAttribute();
                    if (!$g) continue;
                    if (($g['type'] ?? null) === 'MultiPolygon') {
                        foreach ($g['coordinates'] as $poly) {
                            $mergedCoords[] = $poly;
                        }
                    } elseif (($g['type'] ?? null) === 'Polygon') {
                        $mergedCoords[] = $g['coordinates'];
                    }
                }
                if (empty($mergedCoords)) return null;
                return ['type' => 'MultiPolygon', 'coordinates' => $mergedCoords];
            })
            ->filter();

        $data = [];
        foreach ($aggs as $agg) {
            $sid = (int) $agg->subdistrict_id;
            $b   = $boundaries->get($sid);
            $jml = (int) $agg->total_petani;
            $rn  = (int) $agg->total_rendah;
            $pct = $jml > 0 ? round(($rn / $jml) * 100, 2) : 0;

            // Hex Color Oranye (#F59E0B)
            $color = $pct > 50 ? '#DC2626' : ($pct >= 25 ? '#F59E0B' : '#10B981');

            $sampQ = clone $base;
            $sampQ->where('sd.id', $sid);
            $samples = $sampQ->select(
                    'f.id', 'f.name', 'f.nik', 'f.desil', 'f.subsektor',
                    'f.komoditas_mt1 as mt1', 'f.komoditas_mt2 as mt2', 'f.komoditas_mt3 as mt3',
                    'f.land_area', 'fg.name as poktan'
                )
                ->inRandomOrder()->limit($sampleLimit)->get();

            // Hitung centroid dari geometri gabungan
            $centroid = $this->centroid($b);
            $sampArr = [];
            foreach ($samples as $r) {
                [$lat, $lng] = $this->jitter($centroid['lat'], $centroid['lng']);
                $rawNik = (string) ($r->nik ?? '');
                $maskedNik = strlen($rawNik) >= 10
                    ? substr($rawNik, 0, 6) . str_repeat('*', max(0, strlen($rawNik) - 10)) . substr($rawNik, -4)
                    : ($rawNik !== '' ? '****' : '-');
                $sampArr[] = [
                    'id'        => (int) $r->id,
                    'name'      => $r->name,
                    'nik'       => $maskedNik,
                    'poktan'    => $r->poktan ?: '-',
                    'desil'     => $r->desil !== null ? (int) $r->desil : null,
                    'subsector' => $r->subsektor ?: '-',
                    'mt1'       => $r->mt1 ?: '-',
                    'mt2'       => $r->mt2 ?: '-',
                    'mt3'       => $r->mt3 ?: '-',
                    'land_area' => $r->land_area !== null ? round((float) $r->land_area, 2) : 0,
                    'lat'       => $lat,
                    'lng'       => $lng,
                ];
            }

            // 3c) Panggil modusPerDesa dengan desilCategories
            $pola = $this->modusPerDesa($sid, $desilCategories, $subsektors, $mt1Arr, $mt2Arr, $mt3Arr);

            // Bangun GeoJSON Feature
            $feature = null;
            if ($b) {
                $feature = [
                    'type'       => 'Feature',
                    'properties' => [
                        'subdistrict_id'     => $sid,
                        'kecamatan'          => $agg->kecamatan,
                        'desa'               => $agg->desa,
                        'total_petani'       => $jml,
                        'avg_desil'          => round((float) $agg->avg_desil, 2),
                        'total_desil_rendah' => $rn,
                        'pct_desil_rendah'   => $pct,
                        'status_color'       => $color,
                        'pola_tanam'         => $pola,
                    ],
                    'geometry'   => $b,
                ];
            }

            $data[] = [
                'boundary_id'        => null,
                'subdistrict_id'     => $sid,
                'kecamatan'          => $agg->kecamatan,
                'desa'               => $agg->desa,
                'total_petani'       => $jml,
                'avg_desil'          => round((float) $agg->avg_desil, 2),
                'total_desil_rendah' => $rn,
                'pct_desil_rendah'   => $pct,
                'status_color'       => $color,
                'pola_tanam'         => $pola,
                'geojson'            => $feature,
                'sample_farmers'     => $sampArr,
            ];
        }

        // Dropdown distinct values
        $dropdowns = [];
        foreach (['subsektor', 'komoditas_mt1', 'komoditas_mt2', 'komoditas_mt3'] as $col) {
            $dropdowns[$col] = DB::table('farmers')
                ->whereNotNull($col)
                ->where($col, '!=', '')
                ->distinct()
                ->orderBy($col)
                ->pluck($col)
                ->filter()
                ->values();
        }

        return [
            'status'  => 'success',
            'summary' => [
                'total_petani'       => $totalPetani,
                'total_desil_rendah' => $totalRendah,
                'pct_desil_rendah'   => $pctRendah,
                'avg_desil'          => round((float) ($sum->avg_desil ?? 0), 2),
                'mt1_dominant'       => $mt1Dom,
                'mt2_dominant'       => $mt2Dom,
                'mt3_dominant'       => $mt3Dom,
            ],
            'dropdown_values' => $dropdowns,
            'data'            => $data,
        ];
    }

    // Helper CSV untuk ID/Integer (Kecamatan / Desa)
    private function csvInt($raw): array
    {
        if ($raw === null || $raw === '') return [];
        return array_filter(array_map('intval', array_map('trim', explode(',', $raw))));
    }

    // Helper CSV untuk String/Teks (Subsektor / Komoditas)
    private function csvString($raw): array
    {
        if ($raw === null || $raw === '') return [];
        return array_filter(array_map('trim', explode(',', $raw)));
    }

    private function modus($base, string $col, int $total): string
    {
        $c = clone $base;
        $row = $c->selectRaw("$col AS k, COUNT(*) AS j")
            ->whereNotNull($col)
            ->where($col, '!=', '')
            ->groupBy($col)
            ->orderByDesc('j')
            ->first();
        if (!$row || !$row->k) return '-';
        $pct = $total > 0 ? round(((int) $row->j / $total) * 100) : 0;
        return strtoupper($row->k) . " ($pct%)";
    }

    // 3c) Signature modusPerDesa diubah untuk menerima $desilCategories
    private function modusPerDesa(int $sid, array $desilCategories, $subsektor, $mt1, $mt2, $mt3): array
    {
        $q = DB::table('farmers as f')
            ->join('subdistricts as sd', 'sd.id', '=', 'f.id_subdistrict')
            ->where('sd.id', $sid);

        $this->applyDesilCategoryFilter($q, $desilCategories);

        if (!empty($subsektor)) $q->whereIn('f.subsektor', $subsektor);
        if (!empty($mt1)) $q->whereIn('f.komoditas_mt1', $mt1);
        if (!empty($mt2)) $q->whereIn('f.komoditas_mt2', $mt2);
        if (!empty($mt3)) $q->whereIn('f.komoditas_mt3', $mt3);

        return [
            'mt1' => $this->singleModus($q, 'f.komoditas_mt1'),
            'mt2' => $this->singleModus($q, 'f.komoditas_mt2'),
            'mt3' => $this->singleModus($q, 'f.komoditas_mt3'),
        ];
    }

    private function singleModus($q, string $col): string
    {
        $c = clone $q;
        $row = $c->selectRaw("$col AS k, COUNT(*) AS j")
            ->whereNotNull($col)
            ->where($col, '!=', '')
            ->groupBy($col)
            ->orderByDesc('j')
            ->first();
        return $row && $row->k ? strtoupper($row->k) : '-';
    }

    // 3d) Helper baru untuk memfilter kategori desil
    private function applyDesilCategoryFilter($query, array $categories): void
    {
        if (empty($categories)) return;

        $map = [
            'kategori_1' => [1, 3],
            'kategori_2' => [4, 5],
            'kategori_3' => [6, 7],
            'kategori_4' => [8, 10],
        ];

        $query->where(function ($w) use ($categories, $map) {
            foreach (array_unique($categories) as $cat) {
                if (!isset($map[$cat])) continue;
                [$min, $max] = $map[$cat];
                $w->orWhereBetween('f.desil', [$min, $max]);
            }
        });
    }

    private function centroid(?array $g): array
    {
        if (!$g) return ['lat' => -8.21, 'lng' => 114.30];

        $points = [];
        $type = $g['type'] ?? null;

        if ($type === 'Polygon') {
            $ring = $g['coordinates'][0] ?? [];
            foreach ($ring as $p) $points[] = $p;
        } elseif ($type === 'MultiPolygon') {
            foreach ($g['coordinates'] as $poly) {
                $ring = $poly[0] ?? [];
                foreach ($ring as $p) $points[] = $p;
            }
        }

        if (empty($points)) return ['lat' => -8.21, 'lng' => 114.30];

        $sx = 0;
        $sy = 0;
        foreach ($points as $p) {
            $sx += $p[0];
            $sy += $p[1];
        }
        $n = count($points);
        return ['lng' => $sx / $n, 'lat' => $sy / $n];
    }

    private function jitter(float $lat, float $lng): array
    {
        $dl = mt_rand(-200, 200) / 100000;  // ±0.002°
        $dt = mt_rand(-200, 200) / 100000;
        return [$lat + $dt, $lng + $dl];
    }
}