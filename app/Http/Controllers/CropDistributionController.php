<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Services\CopernicusCdseService;
use App\Services\CropDistributionService;
use App\Services\ParcelCropHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CropDistributionController extends Controller
{
    protected CropDistributionService $service;
    protected CopernicusCdseService $cdseService;
    protected ParcelCropHistoryService $parcelService;

    public function __construct(
        CropDistributionService $service,
        CopernicusCdseService $cdseService,
        ParcelCropHistoryService $parcelService
    ) {
        $this->service = $service;
        $this->cdseService = $cdseService;
        $this->parcelService = $parcelService;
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

        $safeSeason = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $season) ?: 'ALL';
        $safeDistrict = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $district);

        $filename = $isDrillDown
            ? "sebaran_komoditas_desa_{$safeDistrict}_{$year}_{$safeSeason}.csv"
            : "sebaran_komoditas_banyuwangi_{$year}_{$safeSeason}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $sanitizeCsv = function ($val): string {
            $str = (string) ($val ?? '');
            if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
                return "'" . $str;
            }
            return $str;
        };

        return response()->stream(function () use ($analysis, $isDrillDown, $year, $season, $district, $sanitizeCsv) {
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
                        $sanitizeCsv($season),
                        $sanitizeCsv($district),
                        $sanitizeCsv($v['desa']),
                        $sanitizeCsv($v['dominant']['name']),
                        $sanitizeCsv($v['horti_utama']),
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
                        $sanitizeCsv($v['phenology_pattern']),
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
                        $sanitizeCsv($season),
                        $sanitizeCsv($r['kecamatan']),
                        $sanitizeCsv($r['subsektor']),
                        $sanitizeCsv($r['horti_utama']),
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
                        $sanitizeCsv($r['phenology_pattern']),
                        $r['estimasi_petani'],
                    ]);
                }
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Endpoint API Analisis Poligon Digitasi Lahan Petani.
     * Model Default: Smart Spatial Match ke 33.896 Bidang Fisik (LP2B + Non-LP2B) & Fallback CDSE.
     * Opsi 2: Toggle Paksa Live Query Satelit Copernicus CDSE.
     */
    public function analyzeParcel(Request $request): JsonResponse
    {
        // Guard waktu eksekusi khusus kueri Live Satelit CDSE agar tidak terhenti oleh batas default 30s PHP
        @set_time_limit(90);

        $polygon = $request->input('polygon');
        $forceLive = filter_var($request->input('force_live', false), FILTER_VALIDATE_BOOLEAN);

        if (!$polygon || !is_array($polygon)) {
            return response()->json([
                'success' => false,
                'message' => 'Format poligon spasial tidak valid. Silakan gambar petak lahan di peta.',
            ], 422);
        }

        // Normalisasi format poligon GeoJSON
        $geom = $polygon['geometry'] ?? $polygon;
        $coordinates = $geom['coordinates'] ?? [];
        if (empty($coordinates)) {
            return response()->json([
                'success' => false,
                'message' => 'Koordinat batas lahan tidak ditemukan.',
            ], 422);
        }

        // 1. Hitung Geometri Meta (Luas Ha, Luas m2, Centroid)
        $geomMeta = $this->parcelService->calculateGeometryMeta($coordinates);
        if ($geomMeta['area_ha'] < 0.005) {
            return response()->json([
                'success' => false,
                'message' => 'Luas lahan terlalu kecil (kurang dari 50 m²). Gambarlah minimal 1 petak sawah utuh.',
            ], 422);
        }

        // 2. Selalu uji spasial ke 33.896 Bidang Fisik (LP2B & Non-LP2B) sebagai Geofence / Cadastre Guardrail
        $matchedParcel = $this->parcelService->matchPhysicalParcel($geom, $geomMeta['lat'], $geomMeta['lng']);

        // SKENARIO A: Cocok dengan Bidang Fisik & Mode Cepat (Default: Cache Instan)
        if ($matchedParcel && !$forceLive) {
            $profile = $this->parcelService->buildParcelProfile($matchedParcel, $geomMeta);
            $profile['is_in_agricultural_cadastre'] = true;
            $profile['cadastre_warning']            = null;

            return response()->json([
                'success'     => true,
                'mode'        => 'CACHE_BIDANG_FISIK',
                'badge_class' => 'badge-success',
                'badge_text'  => '🟢 Terverifikasi Database Bidang Fisik (Instan)',
                'message'     => 'Berhasil mencocokkan bidang lahan dengan basis data fisik: ' . $matchedParcel['status_label'],
                'data'        => $profile,
            ]);
        }

        // SKENARIO B: Opsi 2 (Toggle Paksa Live CDSE Aktif) ATAU Lahan di Luar Database Master (Auto-Fallback)
        $isInCadastre = !empty($matchedParcel);
        $cadastreWarning = null;

        if (!$isInCadastre) {
            $cadastreWarning = 'Perhatian: Bidang ini berada di luar basis data 33.896 bidang baku pertanian (LP2B & Non-LP2B) Banyuwangi. Kemungkinan merupakan fasilitas umum (seperti lapangan sepak bola/olahraga), pekarangan terbuka, atau padang rumput. Fluktuasi kurva spektral di bawah murni membaca pantulan klorofil vegetasi aktual di lokasi.';
        }

        if ($geomMeta['area_ha'] > 1000) {
            return response()->json([
                'success'               => false,
                'error_type'            => 'POLYGON_TOO_LARGE',
                'can_fallback_database' => $isInCadastre,
                'message'               => 'Luas poligon (' . number_format($geomMeta['area_ha'], 1, ',', '.') . ' Ha) terlalu besar untuk kueri Live Satelit tingkat petak (batas maks. 1.000 Ha). Perkecil area digitasi menjadi blok sawah yang lebih spesifik.',
            ], 422);
        }

        $districtName = $matchedParcel['district_name'] ?? 'Banyuwangi';
        $parcelContext = [
            'district_name'    => $districtName,
            'village_name'     => $matchedParcel['village_name'] ?? 'Banyuwangi',
            'tipe_lahan'       => $matchedParcel['tipe_lahan'] ?? ($isInCadastre ? 'Sawah Semusim' : 'Fasum / Lahan Terbuka Non-Pertanian'),
            'is_in_cadastre'   => $isInCadastre,
            'district_profile' => $isInCadastre ? $this->parcelService->getDistrictProfile($districtName) : null,
        ];

        $analysis = $this->cdseService->analyzePolygonFull($coordinates, $parcelContext);

        // Jangan lakukan silent fallback ke angka palsu apabila Live Satelit CDSE gagal
        if (empty($analysis['is_live_satellite'])) {
            $statusCode = (int)($analysis['error_status_code'] ?? 502);
            if ($statusCode < 400 || $statusCode >= 600) {
                $statusCode = 502;
            }

            return response()->json([
                'success'               => false,
                'error_type'            => $forceLive ? 'CDSE_LIVE_FAILED' : 'CDSE_FALLBACK_FAILED',
                'can_fallback_database' => $isInCadastre,
                'message'               => $analysis['live_error'] ?? 'Gagal menarik data spektral aktual dari satelit Copernicus CDSE.',
            ], $statusCode);
        }

        // Gabungkan metadata spasial & Guardrail Flag
        $analysis['measured_area_ha']            = $geomMeta['area_ha'];
        $analysis['measured_area_m2']            = $geomMeta['area_m2'];
        $analysis['centroid_lat']                = $geomMeta['lat'];
        $analysis['centroid_lng']                = $geomMeta['lng'];
        $analysis['district_name']               = $parcelContext['district_name'];
        $analysis['village_name']                = $parcelContext['village_name'];
        $analysis['is_in_agricultural_cadastre'] = $isInCadastre;
        $analysis['cadastre_warning']            = $cadastreWarning;

        if ($isInCadastre) {
            $analysis['status_label']     = $matchedParcel['status_label'];
            $analysis['kerentanan_label'] = $matchedParcel['kerentanan_label'];
            $analysis['tipe_lahan']       = $matchedParcel['tipe_lahan'];
        } else {
            $analysis['status_label']     = 'Di Luar Peta Baku Pertanian (Fasum / Lapangan / Terbuka)';
            $analysis['kerentanan_label'] = 'Non-Lahan Pertanian Terdaftar';
            $analysis['tipe_lahan']       = 'Fasilitas Umum / Lapangan Terbuka';
        }

        $modeLabel = $forceLive ? 'LIVE_CDSE_FORCED' : 'FALLBACK_CDSE';
        $badgeText = '🔵 Terverifikasi Live Satelit Sentinel-2 (Copernicus CDSE)';
        $badgeClass = 'badge-primary';

        return response()->json([
            'success'     => true,
            'mode'        => $modeLabel,
            'badge_class' => $badgeClass,
            'badge_text'  => $badgeText,
            'message'     => 'Analisis spektral aktual berhasil ditarik dari Copernicus Data Space Ecosystem (CDSE).',
            'data'        => $analysis,
        ]);
    }

    /**
     * Tampilan Laporan Resmi Cetak (PDF / Print-Ready) Diagnosis Lahan Petani.
     */
    public function reportParcel(Request $request): View
    {
        $payload = $request->input('report_data');
        $data = json_decode((string)$payload, true) ?: [];

        return view('dashboard.crop_distribution.report', compact('data'));
    }
}
