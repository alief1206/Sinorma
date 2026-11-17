<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Services\CropDistributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CropDistributionController extends Controller
{
    protected CropDistributionService $service;

    public function __construct(CropDistributionService $service)
    {
        $this->service = $service;
    }

    /**
     * Halaman Utama Modul Sebaran Komoditas Tanaman (NDVI & LSWI 2020 - 2026).
     * Mendukung tampilan Makro Kabupaten dan Drill-Down Mikro Desa.
     */
    public function index(Request $request): View
    {
        $years = $this->service->getYears();
        $seasons = $this->service->getSeasons();
        $categories = $this->service->getCategories();
        $districts = District::orderBy('name')->get();

        $selectedYear = (int)$request->input('year', 2026);
        $selectedSeason = $request->input('season', 'ALL');
        $selectedCategory = $request->input('category', 'ALL');
        if (!in_array($selectedCategory, ['ALL', 'Padi Sawah', 'Hortikultura', 'Palawija'])) {
            $selectedCategory = 'ALL';
        }
        $selectedDistrict = $request->input('district', '');
        $selectedDesa = $request->input('desa', '');

        $subdistricts = $this->service->getSubdistrictsForDistrict($selectedDistrict);

        $analysis = $this->service->getDistributionAnalysis(
            $selectedYear,
            $selectedSeason,
            $selectedCategory,
            $selectedDistrict,
            $selectedDesa
        );

        $phenologyCurve = $this->service->getPhenologyCurveData();

        return view('dashboard.crop_distribution.index', compact(
            'years',
            'seasons',
            'categories',
            'districts',
            'subdistricts',
            'selectedYear',
            'selectedSeason',
            'selectedCategory',
            'selectedDistrict',
            'selectedDesa',
            'analysis',
            'phenologyCurve'
        ));
    }

    /**
     * Endpoint API JSON untuk reload data dinamis / filter asynchronous.
     */
    public function getData(Request $request): JsonResponse
    {
        $year = (int)$request->input('year', 2026);
        $season = $request->input('season', 'ALL');
        $category = $request->input('category', 'ALL');
        if (!in_array($category, ['ALL', 'Padi Sawah', 'Hortikultura', 'Palawija'])) {
            $category = 'ALL';
        }
        $district = $request->input('district', '');
        $desa = $request->input('desa', '');

        $analysis = $this->service->getDistributionAnalysis($year, $season, $category, $district, $desa);

        return response()->json([
            'success' => true,
            'data'    => $analysis,
        ]);
    }

    /**
     * Endpoint API GeoJSON untuk Peta Choropleth Sebaran Komoditas.
     * Otomatis mengembalikan poligon per desa jika parameter district diisi.
     */
    public function getGeojson(Request $request): JsonResponse
    {
        $year = (int)$request->input('year', 2026);
        $season = $request->input('season', 'ALL');
        $category = $request->input('category', 'ALL');
        if (!in_array($category, ['ALL', 'Padi Sawah', 'Hortikultura', 'Palawija'])) {
            $category = 'ALL';
        }
        $district = $request->input('district', '');
        $desa = $request->input('desa', '');

        $geojson = $this->service->getGeojson($year, $season, $category, $district, $desa);

        return response()->json($geojson);
    }

    /**
     * Endpoint API Poligon Lahan Semusim Non-LP2B & LCP2B (Sawah Non-LP2B + Tegalan/Ladang).
     * Mendukung level 217 Desa (Makro Kabupaten) atau detail parcel jika filter Kecamatan dipilih.
     */
    public function getNonLp2bGeojson(Request $request): JsonResponse
    {
        $district = $request->input('district', null);
        $geojson = $this->service->getNonLp2bGeojson(!empty($district) ? $district : null);

        return response()->json($geojson);
    }

    /**
     * Endpoint API Cascading Dropdown: Ambil daftar Desa berdasarkan Kecamatan.
     */
    public function getSubdistricts(Request $request): JsonResponse
    {
        $district = $request->input('district', '');
        $list = $this->service->getSubdistrictsForDistrict($district);

        return response()->json([
            'success'      => true,
            'subdistricts' => $list,
        ]);
    }

    /**
     * Endpoint API Kurva Spektral Fenologi 12 Bulan (Chart.js).
     */
    public function getPhenologyCurve(): JsonResponse
    {
        $data = $this->service->getPhenologyCurveData();

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * Ekspor Data Sebaran Komoditas ke format CSV / Spreadsheet.
     * Otomatis mengekspor data tingkat Desa jika filter Kecamatan dipilih.
     */
    public function export(Request $request): StreamedResponse
    {
        $year = (int)$request->input('year', 2026);
        $season = $request->input('season', 'ALL');
        $category = $request->input('category', 'ALL');
        if (!in_array($category, ['ALL', 'Padi Sawah', 'Hortikultura', 'Palawija'])) {
            $category = 'ALL';
        }
        $district = $request->input('district', '');
        $desa = $request->input('desa', '');

        $analysis = $this->service->getDistributionAnalysis($year, $season, $category, $district, $desa);
        $isDrillDown = !empty($district);

        $filename = $isDrillDown
            ? "sebaran_komoditas_desa_{$district}_{$year}_{$season}.csv"
            : "sebaran_komoditas_banyuwangi_{$year}_{$season}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($analysis, $isDrillDown, $year, $season, $district) {
            $handle = fopen('php://output', 'w');

            if ($isDrillDown) {
                // Ekspor Tingkat Desa
                fputcsv($handle, [
                    'Tahun', 'Musim Tanam', 'Kecamatan', 'Desa / Kelurahan', 'Komoditas Dominan', 'Komoditas Hortikultura Utama',
                    'Luas Total (Ha)', 'Luas Padi (Ha)', 'Luas Hortikultura (Ha)', 'Luas Palawija (Ha)',
                    'Persentase Padi (%)', 'Persentase Hortikultura (%)', 'Persentase Palawija (%)',
                    'Mean NDVI', 'Mean LSWI', 'Sinyal Genangan', 'Pola Fenologi', 'Estimasi Petani', 'Akurasi (%)'
                ]);

                foreach ($analysis['villages'] as $v) {
                    fputcsv($handle, [
                        $year,
                        $season,
                        $district,
                        $v['desa'],
                        $v['dominant']['name'],
                        $v['horti_utama'],
                        $v['luas_total_ha'],
                        $v['luas_padi_ha'],
                        $v['luas_horti_ha'],
                        $v['luas_palawija_ha'],
                        $v['padi_pct'],
                        $v['horti_pct'],
                        $v['palawija_pct'],
                        $v['mean_ndvi'],
                        $v['mean_lswi'],
                        $v['flooding_detected'] ? 'Terdeteksi (Genangan Sawah)' : 'Bebas Genangan (Kering/Mulsa)',
                        $v['phenology_pattern'],
                        $v['estimasi_petani'],
                        $v['confidence_score'],
                    ]);
                }
            } else {
                // Ekspor Tingkat Kecamatan
                fputcsv($handle, [
                    'Tahun', 'Musim Tanam', 'Kecamatan', 'Subsektor Dominan', 'Komoditas Hortikultura Utama',
                    'Luas Total (Ha)', 'Luas Padi (Ha)', 'Luas Hortikultura (Ha)', 'Luas Palawija (Ha)',
                    'Persentase Padi (%)', 'Persentase Hortikultura (%)', 'Persentase Palawija (%)',
                    'Mean NDVI', 'Mean LSWI', 'Sinyal Genangan', 'Pola Fenologi', 'Estimasi Petani',
                ]);

                foreach ($analysis['districts'] as $r) {
                    fputcsv($handle, [
                        $year,
                        $season,
                        $r['kecamatan'],
                        $r['subsektor'],
                        $r['horti_utama'],
                        $r['luas_total_ha'],
                        $r['luas_padi_ha'],
                        $r['luas_horti_ha'],
                        $r['luas_palawija_ha'],
                        $r['padi_pct'],
                        $r['horti_pct'],
                        $r['palawija_pct'],
                        $r['mean_ndvi'],
                        $r['mean_lswi'],
                        $r['flooding_detected'] ? 'Terdeteksi' : 'Tidak Terdeteksi (Kering/Mulsa)',
                        $r['phenology_pattern'],
                        $r['estimasi_petani'],
                    ]);
                }
            }

            fclose($handle);
        }, 200, $headers);
    }
}
