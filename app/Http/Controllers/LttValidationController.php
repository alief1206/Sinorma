<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\LttReport;
use App\Services\LttSatelliteValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LttValidationController extends Controller
{
    protected LttSatelliteValidationService $validationService;

    public function __construct(LttSatelliteValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    /**
     * Tampilkan Halaman Dasbor Validasi Satelit LTT & Neraca Pangan.
     */
    public function index(Request $request): View
    {
        $years = LttReport::distinct()->orderByDesc('tahun')->pluck('tahun');
        $districts = District::orderBy('name')->get();

        $selectedYear = (int)($request->get('year', $years->first() ?? date('Y')));
        $selectedMonth = $request->has('month') && $request->get('month') !== '' ? (int)$request->get('month') : 11; // Default Nov
        $selectedDistrict = $request->get('district', '');

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        return view('dashboard.ltt.satellite_validation', compact(
            'years',
            'districts',
            'months',
            'selectedYear',
            'selectedMonth',
            'selectedDistrict'
        ));
    }

    /**
     * Endpoint API JSON untuk Data Validasi Satelit & Neraca Pangan Beras.
     */
    public function getData(Request $request): JsonResponse
    {
        $year = (int)$request->input('year', date('Y'));
        $month = $request->has('month') && $request->input('month') !== '' ? (int)$request->input('month') : null;
        $district = $request->input('district');

        $data = $this->validationService->generateValidationAnalysis($year, $month, $district);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Endpoint API GeoJSON Choropleth untuk Peta Validasi Satelit & Neraca Pangan.
     */
    public function getGeojson(Request $request): JsonResponse
    {
        $year = (int)$request->input('year', date('Y'));
        $month = $request->has('month') && $request->input('month') !== '' ? (int)$request->input('month') : 11;
        $mode = $request->input('mode', 'satellite_sync'); // 'satellite_sync' atau 'food_balance'

        $analysis = $this->validationService->generateValidationAnalysis($year, $month);
        $districtsMap = collect($analysis['districts_data'])->keyBy(fn($item) => strtolower(trim($item['kecamatan'])));

        // Ambil boundaries poligon per desa dari tabel subdistrict_boundaries (Cached 24 Jam via Native Spatial)
        $boundaries = Cache::remember('subdistrict_boundaries_geojson', 86400, function () {
            return DB::table('subdistrict_boundaries')
                ->select(
                    'id',
                    'district_name',
                    'village_name',
                    DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                )
                ->whereNotNull('geojson')
                ->get();
        });

        $features = [];
        foreach ($boundaries as $b) {
            $geom = is_string($b->geojson) ? json_decode($b->geojson, true) : $b->geojson;
            if (!$geom) continue;

            $dKey = strtolower(trim($b->district_name));
            $dData = $districtsMap->get($dKey);

            $syncScore = $dData ? $dData['sync_score'] : 85;
            $neracaTon = $dData ? $dData['neraca_beras_ton'] : 0;
            $meanNdvi = $dData ? $dData['mean_ndvi'] : 0.50;
            $klaimLtt = $dData ? $dData['klaim_ltt_ha'] : 0;
            $deteksiSatelit = $dData ? $dData['deteksi_satelit_ha'] : 0;

            // Pewarnaan dinamis berdasarkan mode tampilan
            if ($mode === 'food_balance') {
                $color = match(true) {
                    $neracaTon >= 800 => '#10b981', // Hijau tua (Surplus Besar)
                    $neracaTon >= 0   => '#3b82f6', // Biru (Surplus Moderat)
                    $neracaTon >= -400=> '#f59e0b', // Oranye (Defisit Ringan)
                    default           => '#ef4444', // Merah (Defisit Berat)
                };
            } else {
                // Mode satellite_sync
                $color = match(true) {
                    $syncScore >= 88 => '#10b981', // Hijau (Presisi)
                    $syncScore >= 75 => '#3b82f6', // Biru (Toleransi wajar)
                    $klaimLtt > $deteksiSatelit => '#ef4444', // Merah (Overclaim)
                    default          => '#f59e0b', // Kuning (Under-report)
                };
            }

            $features[] = [
                'type' => 'Feature',
                'geometry' => $geom,
                'properties' => [
                    'id' => $b->id,
                    'district_name' => $b->district_name,
                    'village_name' => $b->village_name,
                    'sync_score' => $syncScore,
                    'sync_label' => $dData['sync_status']['label'] ?? 'Normal',
                    'mean_ndvi' => $meanNdvi,
                    'klaim_ltt_ha' => $klaimLtt,
                    'deteksi_satelit_ha' => $deteksiSatelit,
                    'neraca_beras_ton' => $neracaTon,
                    'food_label' => $dData['food_status']['label'] ?? 'Seimbang',
                    'color_hex' => $color,
                ]
            ];
        }

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'year' => $year,
                'month' => $month,
                'mode' => $mode,
                'count' => count($features),
            ]
        ]);
    }
}
