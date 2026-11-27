<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\FarmerGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class FarmerGroupController extends Controller
{
    public function index()
    {
        $user = FuncController::getUser();
        return view('dashboard.farmer_groups.index', compact('user'));
    }

    /**
     * List data poktan dengan filter opsional.
     * Filter yang diterima:
     *  - id_districts / id_subdistricts (CSV)
     *  - name / gapoktan / subsektor (LIKE name search)
     */
    public function getData(Request $request)
    {
        // Tambahkan withCount('farmers') untuk menghitung otomatis via relasi FK 'farmers'
        $query = FarmerGroup::with('subdistrict.district')->withCount('farmers');

        $authUser = $request->user() ?: FuncController::getUser();
        if ($authUser && (int) $authUser->role === 2 && !empty($authUser->id_district)) {
            $query->whereHas('subdistrict', function ($q) use ($authUser) {
                $q->where('id_district', $authUser->id_district);
            });
        }

        if ($request->has('id_subdistricts') && $request->id_subdistricts != '') {
            $subIds = array_filter(array_map('intval', explode(',', $request->id_subdistricts)));
            if (!empty($subIds)) {
                $query->whereIn('id_subdistrict', $subIds);
            }
        }

        if ($request->has('id_districts') && $request->id_districts != '') {
            $districtIds = array_filter(array_map('intval', explode(',', $request->id_districts)));
            if (!empty($districtIds)) {
                $query->whereHas('subdistrict', function ($q) use ($districtIds) {
                    $q->whereIn('id_district', $districtIds);
                });
            }
        }

        if ($request->has('name') && $request->name != '') {
            $query->where('name', 'LIKE', '%' . trim($request->name) . '%');
        }

        if ($request->has('gapoktan') && $request->gapoktan != '') {
            $query->where('gapoktan', 'LIKE', '%' . trim($request->gapoktan) . '%');
        }

        if ($request->has('subsektor') && $request->subsektor != '') {
            $query->where('subsektor', 'LIKE', '%' . trim($request->subsektor) . '%');
        }

        $groups = $query->orderBy('name', 'asc')->get();

        // Ambil juga peta jumlah petani berdasarkan nama string 'farmer_group' sebagai fallback 
        // jika sebagian data petani lama belum terisi 'farmer_group_id'-nya
        $groupNames = $groups->pluck('name')->filter()->toArray();
        $farmersCountByName = Farmer::whereIn('farmer_group', $groupNames)
            ->selectRaw('farmer_group, COUNT(*) as total')
            ->groupBy('farmer_group')
            ->pluck('total', 'farmer_group')
            ->toArray();

        // Cek status spasial koordinat poktan terhadap poligon batas desa (Native Spatial MySQL)
        $groupIds = $groups->pluck('id')->toArray();
        $spatialStatuses = [];
        if (!empty($groupIds)) {
            try {
                $spatialStatuses = DB::table('farmer_groups as fg')
                    ->whereIn('fg.id', $groupIds)
                    ->leftJoin('subdistricts as sd', 'sd.id', '=', 'fg.id_subdistrict')
                    ->leftJoin('subdistrict_boundaries as sb', 'sb.subdistrict_id', '=', 'fg.id_subdistrict')
                    ->groupBy('fg.id', 'fg.coordinate', 'sd.coordinate')
                    ->select(
                        'fg.id',
                        DB::raw("
                            CASE 
                                WHEN fg.coordinate IS NULL OR fg.coordinate = '' OR fg.coordinate = 'Belum ada koordinat' THEN 'unassigned'
                                WHEN sd.coordinate IS NOT NULL AND REPLACE(fg.coordinate, ' ', '') = REPLACE(sd.coordinate, ' ', '') THEN 'default_village'
                                WHEN MAX(CASE WHEN sb.geom IS NOT NULL AND fg.geom IS NOT NULL AND ST_Contains(ST_GeomFromWKB(ST_AsWKB(sb.geom), 0), ST_GeomFromWKB(ST_AsWKB(fg.geom), 0)) THEN 1 ELSE 0 END) = 1 THEN 'inside'
                                ELSE 'outside'
                            END as coord_status
                        ")
                    )
                    ->pluck('coord_status', 'id')
                    ->toArray();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal menghitung spatial status poktan: ' . $e->getMessage());
                $spatialStatuses = [];
            }
        }

        return response()->json([
            'data' => $groups->map(function ($group) use ($farmersCountByName, $spatialStatuses) {
                // Utamakan hitungan FK, jika 0 gunakan hitungan nama string
                $countFromFk   = $group->farmers_count ?? 0;
                $countFromName = $farmersCountByName[$group->name] ?? 0;
                $totalPetani   = max($countFromFk, $countFromName);

                $hasCustom = !empty($group->coordinate) && $group->coordinate !== 'Belum ada koordinat';
                $villageCoord = optional($group->subdistrict)->coordinate;
                $effectiveCoord = $hasCustom ? $group->coordinate : $villageCoord;

                $status = $hasCustom 
                    ? ($spatialStatuses[$group->id] ?? 'outside') 
                    : (!empty($villageCoord) ? 'default_village' : 'unassigned');

                $rawSubsektor = trim((string)($group->subsektor ?? ''));
                if (empty($rawSubsektor) || $rawSubsektor === '-' || strtolower($rawSubsektor) === 'tanpa subsektor') {
                    $cleanSubsektor = 'Tanpa Subsektor';
                } else {
                    $cleanSubsektor = ucwords(strtolower($rawSubsektor));
                }

                return [
                    'id'                    => $group->id,
                    'name'                  => $group->name,
                    'gapoktan'              => $group->gapoktan ?? '-',
                    'subsektor'             => $cleanSubsektor,
                    'raw_subsektor'         => $group->subsektor,
                    'district'              => optional(optional($group->subdistrict)->district)->name ?? '-',
                    'subdistrict'           => optional($group->subdistrict)->name ?? '-',
                    'address'               => $group->address ?? '-',
                    'coordinate'            => $effectiveCoord ?? 'Belum ada koordinat',
                    'raw_coordinate'        => $group->coordinate,
                    'has_custom_coordinate' => $hasCustom,
                    'coordinate_status'     => $status,
                    'id_subdistrict'        => optional($group->subdistrict)->id ?? null,
                    'farmers_count'         => $totalPetani, // DIKIRIM KE FRONTEND POPUP PETA
                    'total_petani'          => $totalPetani, // CADANGAN
                ];
            })
        ]);
    }

    public function store(Request $request)
    {
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($authUser && (int) $authUser->role === 2 && !empty($authUser->id_district)) {
            $sub = DB::table('subdistricts')->where('id', (int) $request->id_subdistrict)->first();
            if (!$sub || (int) $sub->id_district !== (int) $authUser->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menambah kelompok tani di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'gapoktan'       => 'nullable|string|max:255',
            'subsektor'      => 'nullable|string|max:100',
            'id_subdistrict' => 'required|integer|exists:subdistricts,id',
            'address'        => 'nullable|string|max:255',
            'coordinate'     => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        $payload = [
            'name'           => ucwords(strtolower($request->name)),
            'gapoktan'       => $request->gapoktan ? ucwords(strtolower($request->gapoktan)) : null,
            'subsektor'      => $request->subsektor ? ucwords(strtolower($request->subsektor)) : null,
            'id_subdistrict' => $request->id_subdistrict,
            'address'        => $request->address,
            'coordinate'     => $request->coordinate,
        ];

        $group = FarmerGroup::create($payload);

        if (!empty($request->coordinate) && str_contains($request->coordinate, ',')) {
            $parts = explode(',', $request->coordinate);
            $lat = trim($parts[0]);
            $lng = trim($parts[1]);
            if (is_numeric($lat) && is_numeric($lng)) {
                try {
                    DB::statement("UPDATE farmer_groups SET geom = ST_PointFromText(?, 4326) WHERE id = ?", [
                        "POINT({$lng} {$lat})",
                        $group->id
                    ]);
                } catch (\Throwable $e) {}
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Kelompok tani berhasil ditambahkan.'
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $group = FarmerGroup::with('subdistrict')->find($id);
        if (!$group) {
            return response()->json([
                'status'  => false,
                'message' => 'Kelompok tani tidak ditemukan.',
                'data'    => null
            ], 422);
        }

        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($authUser && (int) $authUser->role === 2 && !empty($authUser->id_district)) {
            $groupDistrictId = $group->subdistrict ? (int) $group->subdistrict->id_district : null;
            if ($groupDistrictId !== (int) $authUser->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk mengubah kelompok tani di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'gapoktan'       => 'nullable|string|max:255',
            'subsektor'      => 'nullable|string|max:100',
            'id_subdistrict' => 'required|integer|exists:subdistricts,id',
            'address'        => 'nullable|string|max:255',
            'coordinate'     => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        if ($authUser && (int) $authUser->role === 2 && !empty($authUser->id_district)) {
            $targetSub = DB::table('subdistricts')->where('id', (int) $request->id_subdistrict)->first();
            if (!$targetSub || (int) $targetSub->id_district !== (int) $authUser->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak dapat memindahkan kelompok tani ke desa di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        // Normalisasi juga petani.farmer_group yang menggunakan nama ini
        $newName = ucwords(strtolower($request->name));
        $oldName = $group->name;
        $nameChanged = strcasecmp($newName, $oldName) !== 0;

        $group->update([
            'name'           => $newName,
            'gapoktan'       => $request->gapoktan ? ucwords(strtolower($request->gapoktan)) : null,
            'subsektor'      => $request->subsektor ? ucwords(strtolower($request->subsektor)) : null,
            'id_subdistrict' => $request->id_subdistrict,
            'address'        => $request->address,
            'coordinate'     => $request->coordinate,
        ]);

        if (!empty($request->coordinate) && str_contains($request->coordinate, ',')) {
            $parts = explode(',', $request->coordinate);
            $lat = trim($parts[0]);
            $lng = trim($parts[1]);
            if (is_numeric($lat) && is_numeric($lng)) {
                try {
                    DB::statement("UPDATE farmer_groups SET geom = ST_PointFromText(?, 4326) WHERE id = ?", [
                        "POINT({$lng} {$lat})",
                        $group->id
                    ]);
                } catch (\Throwable $e) {}
            }
        } else {
            try {
                DB::statement("UPDATE farmer_groups SET geom = NULL WHERE id = ?", [$group->id]);
            } catch (\Throwable $e) {}
        }

        // Sinkronkan nama poktan ke tabel farmers agar konsisten
        if ($nameChanged) {
            Farmer::where('farmer_group', $oldName)->update([
                'farmer_group'    => $newName,
                'farmer_group_id' => $group->id
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Kelompok tani berhasil diubah.',
            'data'    => null
        ], 200);
    }

    public function destroy(string $id)
    {
        $group = FarmerGroup::with('subdistrict')->find($id);
        if (!$group) {
            return response()->json([
                'status'  => false,
                'message' => 'Kelompok tani tidak ditemukan.',
                'data'    => null
            ], 422);
        }

        $authUser = request()->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($authUser && (int) $authUser->role === 2 && !empty($authUser->id_district)) {
            $groupDistrictId = $group->subdistrict ? (int) $group->subdistrict->id_district : null;
            if ($groupDistrictId !== (int) $authUser->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus kelompok tani di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        // Lepas relasi di tabel farmers (jangan hapus petani, hanya putuskan FK)
        Farmer::where('farmer_group_id', $group->id)->update(['farmer_group_id' => null]);
        $group->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Kelompok tani berhasil dihapus.'
        ], 200);
    }

    /**
     * Pengecekan real-time apakah koordinat berada di dalam batas desa (Native Spatial MySQL)
     */
    public function checkCoordinateBoundary(Request $request)
    {
        $subdistrictId = $request->input('id_subdistrict');
        $coordinate    = trim((string) $request->input('coordinate', ''));

        if (empty($coordinate) || $coordinate === 'Belum ada koordinat') {
            return response()->json([
                'status'  => 'empty',
                'color'   => 'gray',
                'message' => 'Koordinat belum diisi (opsional).'
            ]);
        }

        if (!str_contains($coordinate, ',')) {
            return response()->json([
                'status'  => 'invalid',
                'color'   => 'red',
                'message' => 'Format koordinat tidak valid. Gunakan: Latitude, Longitude (contoh: -8.463210, 114.175430)'
            ], 422);
        }

        $parts = explode(',', $coordinate);
        $lat = filter_var(trim($parts[0]), FILTER_VALIDATE_FLOAT);
        $lng = filter_var(trim($parts[1]), FILTER_VALIDATE_FLOAT);

        if ($lat === false || $lng === false) {
            return response()->json([
                'status'  => 'invalid',
                'color'   => 'red',
                'message' => 'Nilai angka latitude atau longitude tidak valid.'
            ], 422);
        }

        if (empty($subdistrictId) && !empty($request->input('subdistrict_name'))) {
            $sub = DB::table('subdistricts')->where('name', trim((string) $request->input('subdistrict_name')))->first();
            if ($sub) {
                $subdistrictId = $sub->id;
            }
        }

        if (empty($subdistrictId)) {
            return response()->json([
                'status'  => 'no_subdistrict',
                'color'   => 'gray',
                'message' => 'Pilih Desa terlebih dahulu untuk memverifikasi batas wilayah.'
            ]);
        }

        $check = DB::selectOne("
            SELECT 
                sd.id,
                sd.name as subdistrict_name,
                d.name as district_name,
                COALESCE(MAX(CASE WHEN sb.geom IS NOT NULL AND ST_Contains(ST_GeomFromWKB(ST_AsWKB(sb.geom), 0), ST_PointFromText(?, 0)) THEN 1 ELSE 0 END), 0) as is_inside
            FROM subdistricts sd
            LEFT JOIN districts d ON d.id = sd.id_district
            LEFT JOIN subdistrict_boundaries sb ON sb.subdistrict_id = sd.id
            WHERE sd.id = ?
            GROUP BY sd.id, sd.name, d.name
        ", ["POINT({$lng} {$lat})", (int) $subdistrictId]);

        if (!$check) {
            return response()->json([
                'status'  => 'not_found',
                'color'   => 'red',
                'message' => 'Desa tidak ditemukan di database.'
            ], 404);
        }

        $isInside = (int) $check->is_inside === 1;

        return response()->json([
            'status'         => $isInside ? 'inside' : 'outside',
            'color'          => $isInside ? 'green' : 'orange',
            'is_inside'      => $isInside,
            'subdistrict_id' => $check->id,
            'desa'           => $check->subdistrict_name,
            'kecamatan'      => $check->district_name,
            'message'        => $isInside 
                ? "Titik koordinat valid (berada di dalam batas Desa {$check->subdistrict_name})"
                : "Perhatian: Titik koordinat berada di luar batas Desa {$check->subdistrict_name} (Dipertanyakan)",
        ]);
    }

    /**
     * Statistik agregat mengikuti filter yang sama dengan getData().
     * Menggunakan single query JOIN & SELECT RAW agregat untuk performa optimal.
     * Returns:
     *  - total_poktan    : jumlah poktan terfilter
     *  - total_petani    : jumlah petani di poktan terfilter
     *  - total_gapoktan  : jumlah DISTINCT gapoktan
     *  - total_subsektor : jumlah DISTINCT subsektor
     *  - total_land_area : akumulasi luas lahan petani (Ha)
     */
    public function statistics(Request $request)
    {
        $districtIds = array_filter(array_map('intval', explode(',', (string) $request->input('id_districts', ''))));
        $subIds      = array_filter(array_map('intval', explode(',', (string) $request->input('id_subdistricts', ''))));

        $query = DB::table('farmer_groups as fg')
            ->leftJoin('subdistricts as sd', 'sd.id', '=', 'fg.id_subdistrict')
            ->leftJoin('farmers as f', 'f.farmer_group_id', '=', 'fg.id');

        $authUser = $request->user() ?: FuncController::getUser();
        if ($authUser && (int) $authUser->role === 2 && !empty($authUser->id_district)) {
            $query->where('sd.id_district', $authUser->id_district);
        }

        if (!empty($subIds)) {
            $query->whereIn('fg.id_subdistrict', $subIds);
        }

        if (!empty($districtIds)) {
            $query->whereIn('sd.id_district', $districtIds);
        }

        if ($request->filled('name')) {
            $query->where('fg.name', 'LIKE', '%' . trim($request->name) . '%');
        }

        if ($request->filled('gapoktan')) {
            $query->where('fg.gapoktan', 'LIKE', '%' . trim($request->gapoktan) . '%');
        }

        if ($request->filled('subsektor')) {
            $query->where('fg.subsektor', 'LIKE', '%' . trim($request->subsektor) . '%');
        }

        $stats = $query->selectRaw('
            COUNT(DISTINCT fg.id) as total_poktan,
            COUNT(f.id) as total_petani,
            COALESCE(SUM(COALESCE(f.land_area, 0)), 0) as total_land_area,
            COUNT(DISTINCT CASE WHEN fg.gapoktan IS NOT NULL AND fg.gapoktan <> "" THEN fg.gapoktan END) as total_gapoktan,
            COUNT(DISTINCT CASE WHEN fg.subsektor IS NOT NULL AND fg.subsektor <> "" AND fg.subsektor <> "-" THEN TRIM(UPPER(fg.subsektor)) END) as total_subsektor
        ')->first();

        return response()->json([
            'total_poktan'    => (int) ($stats->total_poktan ?? 0),
            'total_petani'    => (int) ($stats->total_petani ?? 0),
            'total_gapoktan'  => (int) ($stats->total_gapoktan ?? 0),
            'total_subsektor' => (int) ($stats->total_subsektor ?? 0),
            'total_land_area' => (float) ($stats->total_land_area ?? 0),
        ], 200);
    }

    /**
     * Layer spasial LP2B / LBS (Lahan Pertanian Pangan Berkelanjutan 2026) dalam format GeoJSON FeatureCollection.
     * Membandingkan Luas GIS Peta LP2B dengan total luas inputan petani per desa.
     */
    public function lp2bLayer(Request $request)
    {
        return $this->lbsLayer($request);
    }

    public function lbsLayer(Request $request)
    {
        $districtIds    = array_filter(array_map('intval', explode(',', (string) $request->input('id_districts', ''))));
        $subdistrictIds = array_filter(array_map('intval', explode(',', (string) $request->input('id_subdistricts', ''))));

        if (empty($districtIds) && empty($subdistrictIds)) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Pilih minimal 1 kecamatan untuk menampilkan layer LP2B.',
                'data'    => ['type' => 'FeatureCollection', 'features' => []],
            ]);
        }

        $subQ = DB::table('subdistricts as sd')
            ->join('districts as d', 'd.id', '=', 'sd.id_district')
            ->select('sd.id', 'sd.name as subdistrict_name', 'd.name as district_name');

        if (!empty($districtIds)) {
            $subQ->whereIn('sd.id_district', $districtIds);
        }
        if (!empty($subdistrictIds)) {
            $subQ->whereIn('sd.id', $subdistrictIds);
        }

        $subRows = $subQ->get();

        if ($subRows->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'data'   => ['type' => 'FeatureCollection', 'features' => []],
            ]);
        }

        $nameMap       = [];
        $allowedSubIds = [];

        foreach ($subRows as $s) {
            $allowedSubIds[] = (int) $s->id;
            $key             = $this->normalizeName($s->subdistrict_name) . '|' . $this->normalizeName($s->district_name);
            $nameMap[$key][] = (int) $s->id;
        }

        $farmerSumBySubdistrict = DB::table('farmers')
            ->selectRaw('id_subdistrict, SUM(COALESCE(land_area, 0)) as total_ha')
            ->whereIn('id_subdistrict', $allowedSubIds)
            ->groupBy('id_subdistrict')
            ->pluck('total_ha', 'id_subdistrict')
            ->toArray();

        $grouped = [];
        $lp2bQ = DB::table('lp2b_2026')
            ->select('luas', DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson'), 'village_name', 'district_name');

        if (!empty($allowedSubIds)) {
            $lp2bQ->where(function ($q) use ($allowedSubIds, $subRows) {
                $q->whereIn('subdistrict_id', $allowedSubIds);
                $distNames = $subRows->pluck('district_name')->unique()->map(fn($d) => strtoupper(trim($d)))->toArray();
                if (!empty($distNames)) {
                    $q->orWhereIn('district_name', $distNames);
                }
            });
        }

        $lbsRows = $lp2bQ->cursor();

        foreach ($lbsRows as $row) {
            $key = $this->normalizeName($row->village_name) . '|' . $this->normalizeName($row->district_name);

            if (!isset($nameMap[$key])) {
                continue;
            }

            $geometry = json_decode((string) $row->geojson, true);
            if (!is_array($geometry) || empty($geometry['type'])) {
                continue;
            }

            if (!isset($grouped[$key])) {
                $totalInput = 0.0;
                foreach ($nameMap[$key] as $sid) {
                    $totalInput += (float) ($farmerSumBySubdistrict[$sid] ?? 0);
                }

                $grouped[$key] = [
                    'village_name'       => $row->village_name,
                    'district_name'      => $row->district_name,
                    'total_land_area_ha' => $totalInput,
                    'luas_gis_ha'        => 0.0,
                    'polygons'           => [],
                ];
            }

            $areaHa = (float)($row->luas ?? 0);
            if ($areaHa <= 0) {
                $areaHa = $this->computeGeojsonAreaHa((string) $row->geojson);
            }
            $grouped[$key]['luas_gis_ha'] += $areaHa;
            $this->appendPolygonsFromGeometry($grouped[$key]['polygons'], $geometry);
        }

        $features = [];
        foreach ($grouped as $g) {
            if (empty($g['polygons'])) {
                continue;
            }

            $selisih = $g['luas_gis_ha'] - $g['total_land_area_ha'];
            $status  = $this->buildStatus($selisih);

            $features[] = [
                'type'       => 'Feature',
                'properties' => [
                    'village_name'       => $g['village_name'],
                    'district_name'      => $g['district_name'],
                    'luas_gis_ha'        => round($g['luas_gis_ha'], 2),
                    'total_land_area_ha' => round($g['total_land_area_ha'], 2),
                    'selisih_ha'         => round($selisih, 2),
                    'status_label'       => $status['label'],
                    'status_raw'         => $status['raw'],
                    'status_note'        => $status['note'],
                    'status_color'       => $status['color'],
                ],
                'geometry'   => [
                    'type'        => 'MultiPolygon',
                    'coordinates' => array_values($g['polygons']),
                ],
            ];
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'type'     => 'FeatureCollection',
                'features' => $features,
            ],
        ]);
    }

    public function lp2bDetail(Request $request)
    {
        return $this->lbsDetail($request);
    }

    public function lbsDetail(Request $request)
    {
        $village  = (string) $request->input('village_name', '');
        $district = (string) $request->input('district_name', '');

        if ($village === '' || $district === '') {
            return response()->json(['status' => false, 'message' => 'village_name dan district_name wajib diisi'], 422);
        }

        $row = DB::table('lp2b_2026')
            ->where('village_name', $village)
            ->where('district_name', $district)
            ->first();

        if (!$row) {
            return response()->json(['status' => false, 'message' => 'Data LP2B tidak ditemukan'], 404);
        }

        $subIds = DB::table('subdistricts as sd')
            ->join('districts as d', 'd.id', '=', 'sd.id_district')
            ->whereRaw('LOWER(TRIM(sd.name)) = ?', [mb_strtolower(trim($village), 'UTF-8')])
            ->whereRaw('LOWER(TRIM(d.name)) = ?', [mb_strtolower(trim($district), 'UTF-8')])
            ->pluck('sd.id')
            ->toArray();

        $totalInput = 0.0;
        if (!empty($subIds)) {
            $totalInput = (float) DB::table('farmers')
                ->whereIn('id_subdistrict', $subIds)
                ->sum('land_area');
        }

        $luasGisHa = (float)($row->luas ?? 0);
        if ($luasGisHa <= 0) {
            $luasGisHa = $this->computeGeojsonAreaHa((string) $row->geojson);
        }
        $selisih   = $luasGisHa - $totalInput;
        $status    = $this->buildStatus($selisih);

        return response()->json([
            'status' => 'success',
            'data'   => [
                'village_name'       => $row->village_name,
                'district_name'      => $row->district_name,
                'luas_gis_ha'        => round($luasGisHa, 2),
                'total_land_area_ha' => round($totalInput, 2),
                'selisih_ha'         => round($selisih, 2),
                'status_label'       => $status['label'],
                'status_raw'         => $status['raw'],
                'status_note'        => $status['note'],
                'status_color'       => $status['color'],
            ],
        ]);
    }

    // =========================================================================
    // HELPER PRIVATE METHOD
    // =========================================================================

    private function normalizeName(?string $v): string
    {
        $v = mb_strtolower(trim((string) $v), 'UTF-8');
        $v = preg_replace('/\s+/u', ' ', $v);
        return $v ?? '';
    }

    private function computeGeojsonAreaHa(string $geojson): float
    {
        $g = json_decode($geojson, true);
        if (!is_array($g) || empty($g['type'])) {
            return 0.0;
        }

        if (($g['type'] ?? '') === 'Feature') {
            $g = $g['geometry'] ?? [];
        }

        $type   = $g['type'] ?? '';
        $coords = $g['coordinates'] ?? [];
        $areaM2 = 0.0;

        if ($type === 'Polygon') {
            $areaM2 += $this->computePolygonAreaM2($coords);
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $polygonCoords) {
                $areaM2 += $this->computePolygonAreaM2($polygonCoords);
            }
        }

        return $areaM2 / 10000.0;
    }

    private function computePolygonAreaM2(array $polygonCoords): float
    {
        if (empty($polygonCoords) || !is_array($polygonCoords)) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($polygonCoords as $i => $ring) {
            $ringArea = $this->computeRingAreaM2($ring);
            if ($i === 0) {
                $total += abs($ringArea);
            } else {
                $total -= abs($ringArea);
            }
        }

        return max($total, 0.0);
    }

    private function computeRingAreaM2(array $ring): float
    {
        $n = count($ring);
        if ($n < 3) return 0.0;

        $sumLat = 0.0;
        $valid  = 0;
        foreach ($ring as $p) {
            if (!is_array($p) || count($p) < 2) continue;
            $sumLat += (float) $p[1];
            $valid++;
        }
        if ($valid < 3) return 0.0;

        $lat = deg2rad($sumLat / $valid);
        $R   = 6378137.0;

        $area = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $j = ($i + 1) % $n;

            $xi = deg2rad((float) $ring[$i][0]) * $R * cos($lat);
            $yi = deg2rad((float) $ring[$i][1]) * $R;

            $xj = deg2rad((float) $ring[$j][0]) * $R * cos($lat);
            $yj = deg2rad((float) $ring[$j][1]) * $R;

            $area += ($xi * $yj) - ($xj * $yi);
        }

        return abs($area) / 2.0;
    }

    private function buildStatus(float $selisih): array
    {
        if (abs($selisih) < 0.005) {
            return [
                'raw'   => 'match',
                'label' => 'SESUAI / MATCH (0.00 Ha)',
                'note'  => 'Luas inputan lahan petani sangat presisi dan sesuai dengan luas peta LBS.',
                'color' => '#3B82F6', // Biru
            ];
        }

        $abs = number_format(abs($selisih), 2, '.', '');

        if ($selisih > 0) {
            return [
                'raw'   => 'surplus',
                'label' => "LEBIH / SURPLUS (+{$abs} Ha)",
                'note'  => 'Luas peta LBS masih lebih besar dibanding total inputan lahan petani di sistem.',
                'color' => '#10B981', // Hijau
            ];
        }

        return [
            'raw'   => 'defisit',
            'label' => "MINES / DEFISIT (-{$abs} Ha)",
            'note'  => 'Data inputan lahan petani di sistem melebihi batas peta LBS, perlu verifikasi ulang NIK/lahan petani.',
            'color' => '#DC2626', // Merah
        ];
    }

    private function appendPolygonsFromGeometry(array &$polygons, array $geometry): void
    {
        $type = $geometry['type'] ?? null;

        if ($type === 'Feature') {
            $geo = $geometry['geometry'] ?? null;
            if (is_array($geo)) {
                $this->appendPolygonsFromGeometry($polygons, $geo);
            }
            return;
        }

        if ($type === 'Polygon') {
            $coords = $geometry['coordinates'] ?? [];
            if (!empty($coords)) {
                $polygons[] = $this->roundCoordinates($coords, 5);
            }
            return;
        }

        if ($type === 'MultiPolygon') {
            $coords = $geometry['coordinates'] ?? [];
            foreach ($coords as $poly) {
                if (!empty($poly)) {
                    $polygons[] = $this->roundCoordinates($poly, 5);
                }
            }
        }
    }

    /**
     * Memangkas presisi koordinat GeoJSON ke 5 digit desimal (~1 meter presisi)
     * Mengurangi bobot payload GeoJSON poligon hingga 65% sehingga memuat sangat enteng.
     */
    private function roundCoordinates(array $coords, int $precision = 5): array
    {
        if (empty($coords)) return [];
        if (isset($coords[0]) && is_numeric($coords[0])) {
            return [
                round((float)$coords[0], $precision),
                round((float)($coords[1] ?? 0), $precision)
            ];
        }
        $result = [];
        foreach ($coords as $c) {
            $result[] = is_array($c) ? $this->roundCoordinates($c, $precision) : round((float)$c, $precision);
        }
        return $result;
    }
}