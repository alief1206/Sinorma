<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CopernicusCdseService
{
    protected string $clientId;
    protected string $clientSecret;
    protected string $tokenUrl;
    protected string $statUrl;

    public function __construct()
    {
        $this->clientId = (string)config('services.copernicus_cdse.client_id');
        $this->clientSecret = (string)config('services.copernicus_cdse.client_secret');
        $this->tokenUrl = (string)config('services.copernicus_cdse.token_url');
        $this->statUrl = (string)config('services.copernicus_cdse.stat_url');
    }

    /**
     * Dapatkan OAuth2 Access Token dari Copernicus Data Space Ecosystem (CDSE).
     * Token di-cache selama 25 menit (token TTL resmi 30 menit).
     */
    public function getAccessToken(): ?string
    {
        if (empty($this->clientId) || empty($this->clientSecret)) {
            Log::warning('Copernicus CDSE Client ID or Secret is not configured.');
            return null;
        }

        return Cache::remember('cdse_oauth_token_' . substr(md5($this->clientId), 0, 8), 1500, function () {
            try {
                $response = Http::withoutVerifying()
                    ->asForm()
                    ->timeout(12)
                    ->post($this->tokenUrl, [
                        'grant_type'    => 'client_credentials',
                        'client_id'     => $this->clientId,
                        'client_secret' => $this->clientSecret,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    return $data['access_token'] ?? null;
                }

                Log::error('CDSE Token request failed: ' . $response->body());
                return null;
            } catch (\Throwable $e) {
                Log::error('CDSE Token exception: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Hitung dimensi grid piksel (width x height) berbasis ukuran geodesik poligon.
     * Menargetkan resolusi 10m/piksel untuk petak sawah normal dan membatasi ukuran grid
     * agar tidak melanggar batas 1500m/piksel maupun dimensi maksimum API CDSE.
     */
    public function computeGridDimensions(array $polygonCoordinates): array
    {
        $ring = $polygonCoordinates[0] ?? [];
        if (count($ring) < 3) {
            return ['width' => 10, 'height' => 10, 'pixel_size_m' => 10.0, 'bbox_width_m' => 100.0, 'bbox_height_m' => 100.0];
        }

        $lngs = array_map(fn($pt) => (float)$pt[0], $ring);
        $lats = array_map(fn($pt) => (float)$pt[1], $ring);

        $minLng = min($lngs);
        $maxLng = max($lngs);
        $minLat = min($lats);
        $maxLat = max($lats);

        $midLat = ($minLat + $maxLat) / 2.0;
        $widthM = max(10.0, ($maxLng - $minLng) * 111320.0 * max(0.1, cos(deg2rad($midLat))));
        $heightM = max(10.0, ($maxLat - $minLat) * 110540.0);

        $width = (int)max(2, min(512, ceil($widthM / 10.0)));
        $height = (int)max(2, min(512, ceil($heightM / 10.0)));

        $effectivePixelSize = round(max($widthM / $width, $heightM / $height), 1);

        return [
            'width'         => $width,
            'height'        => $height,
            'pixel_size_m'  => $effectivePixelSize,
            'bbox_width_m'  => round($widthM, 1),
            'bbox_height_m' => round($heightM, 1),
        ];
    }

    /**
     * Ambil statistik deret waktu NDVI & LSWI Sentinel-2 L2A via CDSE Statistical API
     * lengkap dengan cloud/shadow masking berbasis band SCL (Scene Classification Layer).
     */
    public function fetchTimeSeries(
        array $polygonCoordinates,
        ?string $from = null,
        ?string $to = null,
        string $interval = 'P15D'
    ): array {
        $token = $this->getAccessToken();
        if (!$token) {
            return [
                'success'     => false,
                'status_code' => 401,
                'message'     => 'Gagal mengautentikasi ke server Copernicus CDSE. Periksa kredensial API atau koneksi internet.',
                'timeline'    => [],
            ];
        }

        $nowUtc = Carbon::now('UTC');
        $to = $to ?: $nowUtc->copy()->endOfDay()->toIso8601String();
        $from = $from ?: $nowUtc->copy()->subYears(4)->startOfMonth()->toIso8601String();

        $grid = $this->computeGridDimensions($polygonCoordinates);
        if ($grid['pixel_size_m'] > 1400.0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => 'Poligon terlalu lebar/luas (' . round($grid['bbox_width_m'] / 1000, 1) . ' km) sehingga melampaui batas resolusi piksel maksimum Sentinel-2 CDSE (1.500 m/piksel). Perkecil area digitasi menjadi blok petak sawah.',
                'timeline'    => [],
            ];
        }

        // Evalscript v3: hitung NDVI & LSWI dari BOA Reflectance dengan masking awan/bayangan SCL
        $evalscript = <<<'EOD'
//VERSION=3
function setup() {
  return {
    input: [{
      bands: ["B04", "B08", "B11", "SCL", "dataMask"],
      units: ["REFLECTANCE", "REFLECTANCE", "REFLECTANCE", "DN", "DN"]
    }],
    output: [
      { id: "ndvi", bands: 1, sampleType: "FLOAT32" },
      { id: "lswi", bands: 1, sampleType: "FLOAT32" },
      { id: "dataMask", bands: 1 }
    ]
  };
}
function evaluatePixel(samples) {
  let scl = samples.SCL;
  // Kecualikan no-data (0), saturated (1), cloud shadow (3), cloud med/high (8,9), cirrus (10), snow (11)
  let isClear = samples.dataMask === 1 && ![0, 1, 3, 8, 9, 10, 11].includes(scl);
  if (!isClear) {
    return { ndvi: [0], lswi: [0], dataMask: [0] };
  }
  let ndviDenom = samples.B08 + samples.B04;
  let lswiDenom = samples.B08 + samples.B11;
  if (ndviDenom <= 0.0001 || lswiDenom <= 0.0001) {
    return { ndvi: [0], lswi: [0], dataMask: [0] };
  }
  let ndvi = (samples.B08 - samples.B04) / ndviDenom;
  let lswi = (samples.B08 - samples.B11) / lswiDenom;
  return {
    ndvi: [ndvi],
    lswi: [lswi],
    dataMask: [1]
  };
}
EOD;

        $payload = [
            'input' => [
                'bounds' => [
                    'geometry' => [
                        'type'        => 'Polygon',
                        'coordinates' => $polygonCoordinates,
                    ],
                ],
                'data' => [
                    [
                        'type'       => 'sentinel-2-l2a',
                        'dataFilter' => [
                            'timeRange' => [
                                'from' => $from,
                                'to'   => $to,
                            ],
                            'maxCloudCoverage' => 75,
                        ],
                    ],
                ],
            ],
            'aggregation' => [
                'timeRange' => [
                    'from' => $from,
                    'to'   => $to,
                ],
                'aggregationInterval' => [
                    'of' => $interval,
                ],
                'evalscript' => $evalscript,
                'width'      => $grid['width'],
                'height'     => $grid['height'],
            ],
        ];

        try {
            $response = Http::withoutVerifying()
                ->withToken($token)
                ->timeout(45)
                ->post($this->statUrl, $payload);

            if ($response->successful()) {
                $raw = $response->json();
                $timeline = $this->parseStatisticalResponse($raw['data'] ?? []);
                return [
                    'success'      => true,
                    'status_code'  => 200,
                    'message'      => 'Berhasil menarik ' . count($timeline) . ' observasi spektral Sentinel-2 bebas awan dari Copernicus CDSE.',
                    'timeline'     => $timeline,
                    'raw_count'    => count($raw['data'] ?? []),
                    'grid'         => $grid,
                ];
            }

            $body = $response->body();
            Log::warning('CDSE Statistical API error (' . $response->status() . '): ' . $body);
            $decoded = $response->json();
            $apiReason = $decoded['error']['message'] ?? ('HTTP ' . $response->status());

            return [
                'success'     => false,
                'status_code' => $response->status(),
                'message'     => 'Copernicus CDSE menolak permintaan (' . $response->status() . '): ' . $apiReason,
                'timeline'    => [],
            ];
        } catch (\Throwable $e) {
            Log::error('CDSE fetchTimeSeries exception: ' . $e->getMessage());
            return [
                'success'     => false,
                'status_code' => 504,
                'message'     => 'Gangguan jaringan / timeout saat menghubungi Copernicus CDSE: ' . $e->getMessage(),
                'timeline'    => [],
            ];
        }
    }

    /**
     * Parsing array respon statistik CDSE menjadi time-series kurva yang bersih dan terverifikasi bebas awan.
     */
    protected function parseStatisticalResponse(array $dataPoints): array
    {
        $timeline = [];

        foreach ($dataPoints as $dp) {
            $from = $dp['interval']['from'] ?? null;
            if (!$from) {
                continue;
            }

            $dateLabel = substr($from, 0, 10);
            $ndviStats = $dp['outputs']['ndvi']['bands']['B0']['stats'] ?? [];
            $lswiStats = $dp['outputs']['lswi']['bands']['B0']['stats'] ?? [];

            $ndviMean = $ndviStats['mean'] ?? null;
            $lswiMean = $lswiStats['mean'] ?? null;
            $sampleCount = (int)($ndviStats['sampleCount'] ?? 0);
            $noDataCount = (int)($ndviStats['noDataCount'] ?? 0);
            $validCount = max(0, $sampleCount - $noDataCount);

            // Abaikan interval jika tidak ada piksel valid atau >85% tertutup awan
            if ($ndviMean === null || !is_numeric($ndviMean) || $validCount < 1) {
                continue;
            }
            if ($sampleCount > 0 && ($validCount / $sampleCount) < 0.15) {
                continue;
            }

            $ndvi = round(max(-0.2, min(0.95, (float)$ndviMean)), 3);
            $lswi = is_numeric($lswiMean) ? round(max(-0.5, min(0.85, (float)$lswiMean)), 3) : 0.0;

            $timeline[] = [
                'date'         => $dateLabel,
                'ndvi'         => $ndvi,
                'lswi'         => $lswi,
                'sample_count' => $validCount,
            ];
        }

        usort($timeline, fn($a, $b) => strcmp($a['date'], $b['date']));

        return $timeline;
    }

    /**
     * Analisis komprehensif hingga hari ini berbasis data asli Copernicus CDSE.
     * Tidak memalsukan angka kurva maupun matriks musim jika data live tersedia atau gagal.
     */
    public function analyzePolygonFull(array $polygonCoordinates, array $parcelContext = []): array
    {
        $nowUtc = Carbon::now('UTC');
        $fromDate = $nowUtc->copy()->subYears(4)->startOfMonth()->toIso8601String();
        $toDate = $nowUtc->copy()->endOfDay()->toIso8601String();

        // Cache singkat (30 menit) per poligon & tanggal agar klik ulang / cetak PDF instan dan hemat kuota CDSE
        $cacheKey = 'cdse_live_4y_' . md5(json_encode($polygonCoordinates) . '|' . $nowUtc->format('Y-m-d'));
        $liveResult = Cache::get($cacheKey);
        if (!$liveResult) {
            // 1. Panggil Live Sentinel-2 CDSE 4 tahun penuh s/d hari ini (interval P15D)
            $liveResult = $this->fetchTimeSeries($polygonCoordinates, $fromDate, $toDate, 'P15D');
            if (!empty($liveResult['success']) && !empty($liveResult['timeline'])) {
                Cache::put($cacheKey, $liveResult, 1800);
            }
        }

        if (!$liveResult['success']) {
            return [
                'is_live_satellite' => false,
                'live_error'        => $liveResult['message'] ?? 'Gagal terhubung ke layanan Copernicus CDSE.',
                'error_status_code' => $liveResult['status_code'] ?? 502,
            ];
        }

        $liveTimeline = $liveResult['timeline'] ?? [];
        if (empty($liveTimeline)) {
            return [
                'is_live_satellite' => false,
                'live_error'        => 'Satelit Sentinel-2 tidak menemukan observasi bebas awan pada poligon ini dalam rentang waktu yang diminta. Coba geser batas poligon atau ulangi beberapa saat lagi.',
                'error_status_code' => 422,
            ];
        }

        // 2. Hitung indikator terkini dari observasi terbaru yang valid
        $latestPoint = end($liveTimeline);
        $latestDate = $latestPoint['date'];
        $latestCarbon = Carbon::parse($latestDate, 'UTC');
        $daysSinceLastObs = (int)$latestCarbon->diffInDays($nowUtc);

        // Gunakan rata-rata maks 2 observasi terakhir dalam 25 hari terakhir dari citra terakhir agar representatif
        $recentCutoff = $latestCarbon->copy()->subDays(25)->format('Y-m-d');
        $recentSlice = array_values(array_filter($liveTimeline, fn($pt) => $pt['date'] >= $recentCutoff));
        if (empty($recentSlice)) {
            $recentSlice = [$latestPoint];
        }

        $recentNdvi = round(array_sum(array_column($recentSlice, 'ndvi')) / count($recentSlice), 3);
        $recentLswi = round(array_sum(array_column($recentSlice, 'lswi')) / count($recentSlice), 3);

        $dataFreshness = [
            'latest_date'          => $latestDate,
            'latest_date_formatted'=> $latestCarbon->translatedFormat('d M Y'),
            'days_ago'             => $daysSinceLastObs,
            'is_cloud_stale'       => $daysSinceLastObs > 21,
            'total_observations'   => count($liveTimeline),
            'first_date'           => $liveTimeline[0]['date'],
            'pixel_size_m'         => $liveResult['grid']['pixel_size_m'] ?? 10.0,
        ];

        // 3. Deteksi fase tanam aktual, komoditas spektral, perkiraan tanam & perkiraan panen
        $currentCropStatus = $this->detectCurrentCropStatus($liveTimeline, $parcelContext, $nowUtc);

        // 4. Susun Matriks Riwayat Musim Tanam dari data aktual satelit (bukan template)
        $seasonsData = $this->buildHistoricalSeasonsMatrix($liveTimeline, $nowUtc);

        return [
            'is_live_satellite'        => true,
            'source_label'             => 'Copernicus Sentinel-2 L2A Live API (Bebas Awan SCL)',
            'mean_recent_ndvi'         => $recentNdvi,
            'mean_recent_lswi'         => $recentLswi,
            'latest_observation_ndvi'  => $latestPoint['ndvi'],
            'latest_observation_lswi'  => $latestPoint['lswi'],
            'flooding_detected'        => $recentLswi >= 0.25,
            'data_freshness'           => $dataFreshness,
            'current_crop_status'      => $currentCropStatus,
            'crop_history'             => $seasonsData['history'],
            'chart_timeline'           => $liveTimeline,
            'live_samples_count'       => count($liveTimeline),
            'rotation_pattern'         => $seasonsData['rotation_pattern'],
            'rotations_summary'        => $seasonsData['summary'],
            'agronomic_recommendation' => $this->buildAgronomicRecommendation($currentCropStatus, $seasonsData['summary'], $parcelContext),
        ];
    }

    /**
     * Deteksi siklus tanam aktif saat ini dari observasi 180 hari terakhir.
     * Menentukan awal tanam (Start of Season / SOS) dari kurva aktual tanpa bergantung kalender MT baku.
     */
    protected function detectCurrentCropStatus(array $timeline, array $parcelContext, Carbon $nowUtc): array
    {
        $windowStart = $nowUtc->copy()->subDays(180)->format('Y-m-d');
        $windowPts = array_values(array_filter($timeline, fn($pt) => $pt['date'] >= $windowStart));
        if (empty($windowPts)) {
            $windowPts = array_slice($timeline, -6);
        }

        $latest = end($windowPts);
        $latestNdvi = $latest['ndvi'];
        $latestLswi = $latest['lswi'];
        $latestDate = $latest['date'];
        $count = count($windowPts);

        $districtName = $parcelContext['district_name'] ?? 'Banyuwangi';
        $profile = $parcelContext['district_profile'] ?? null;
        $isInCadastre = $parcelContext['is_in_cadastre'] ?? true;

        $regionalRef = null;
        if ($isInCadastre && $profile) {
            $regionalRef = 'Referensi wilayah Kec. ' . $districtName . ': dominan ' . ($profile['subsektor'] ?? 'Pangan') . ' (' . ($profile['horti_main'] ?? 'Padi / Palawija') . ')';
        } elseif (!$isInCadastre) {
            $regionalRef = 'Poligon di luar basis data LP2B/Non-LP2B; pantulan berasal dari tutupan vegetasi aktual di lokasi.';
        }

        // Hitung tren 2-3 observasi terakhir
        $prevIdx = max(0, $count - 3);
        $ndviSlope = round($latestNdvi - $windowPts[$prevIdx]['ndvi'], 3);
        $maxNdviInWindow = max(array_column($windowPts, 'ndvi'));
        $maxLswiInWindow = max(array_column($windowPts, 'lswi'));

        // Kasus 1: Lahan saat ini bera / terbuka / baru panen kering
        if ($latestNdvi < 0.28 && $latestLswi < 0.22 && $ndviSlope <= 0.04) {
            return [
                'has_active_crop'       => false,
                'spectral_class'        => 'Bera / Lahan Terbuka',
                'detected_commodity'    => 'Bera / Lahan Kering / Pascapanen',
                'growth_phase'          => 'Bera / Persiapan Lahan',
                'hst'                   => null,
                'sos_date'              => null,
                'planting_date_label'   => 'Belum ada siklus tanam aktif',
                'harvest_window_label'  => '-',
                'cycle_notes'           => 'NDVI terkini rendah (' . $latestNdvi . ') & LSWI kering (' . $latestLswi . ') per ' . Carbon::parse($latestDate)->translatedFormat('d M Y') . '.',
                'regional_reference'    => $regionalRef,
                'confidence_badge'      => 'Observasi Spektral Langsung',
            ];
        }

        // Kasus 2: Lahan sedang fase pelumpuran / olah tanah basah (genangan awal tanam padi)
        if ($latestNdvi < 0.36 && $latestLswi >= 0.24) {
            return [
                'has_active_crop'       => true,
                'spectral_class'        => 'Padi Sawah',
                'detected_commodity'    => 'Indikasi Padi Sawah (Olah Tanah / Tanam Awal)',
                'growth_phase'          => 'Olah Tanah / Tanam Awal (Genangan)',
                'hst'                   => 7,
                'sos_date'              => $latestDate,
                'planting_date_label'   => '± ' . Carbon::parse($latestDate)->translatedFormat('d M Y') . ' (Baru mulai)',
                'harvest_window_label'  => '± ' . Carbon::parse($latestDate)->addDays(105)->translatedFormat('d M') . ' – ' . Carbon::parse($latestDate)->addDays(115)->translatedFormat('d M Y'),
                'cycle_notes'           => 'Sinyal genangan air/lumpur kuat terdeteksi (LSWI ' . $latestLswi . ', NDVI ' . $latestNdvi . ').',
                'regional_reference'    => $regionalRef,
                'confidence_badge'      => 'Terdeteksi Sinyal Genangan Awal',
            ];
        }

        // Kasus 3: Vegetasi aktif -> cari titik Start of Season (SOS) dalam 180 hari terakhir
        $sosIndex = null;
        $hasFloodingSignature = false;

        // 3a. Cari trough NDVI terendah dalam 150 hari terakhir sebelum atau menuju puncak terkini
        $searchCutoff = $nowUtc->copy()->subDays(155)->format('Y-m-d');
        $minNdvi = 99.0;
        $minIdx = null;
        for ($i = 0; $i < $count; $i++) {
            if ($windowPts[$i]['date'] < $searchCutoff) {
                continue;
            }
            if ($windowPts[$i]['ndvi'] < $minNdvi) {
                $minNdvi = $windowPts[$i]['ndvi'];
                $minIdx = $i;
            }
        }

        // Cek apakah ada kenaikan bermakna (>= 0.12) setelah titik minimum tersebut
        $hasClearRise = ($minIdx !== null && ($maxNdviInWindow - $minNdvi) >= 0.14 && $minNdvi <= 0.48);

        if ($hasClearRise) {
            $sosIndex = $minIdx;

            // Cek sinyal genangan/pelumpuran di sekitar SOS (-15 hari s/d +25 hari dari minIdx)
            $floodCheckStart = max(0, $minIdx - 2);
            $floodCheckEnd = min($count - 1, $minIdx + 2);
            for ($j = $floodCheckStart; $j <= $floodCheckEnd; $j++) {
                $pt = $windowPts[$j];
                if ($pt['lswi'] >= 0.25 && ($pt['lswi'] >= ($pt['ndvi'] - 0.08) || $pt['ndvi'] <= 0.42)) {
                    $hasFloodingSignature = true;
                    // Jika titik genangan lebih awal sedikit dan masih bagian dari fase tanam, pakai sbg awal tanam
                    if ($j < $sosIndex && $pt['ndvi'] <= 0.42) {
                        $sosIndex = $j;
                    }
                    break;
                }
            }
        }

        // Cek juga apakah LSWI tinggi saat ini atau selama puncak vegetatif (indikasi sawah irigasi)
        if (!$hasFloodingSignature && ($latestLswi >= 0.30 || $maxLswiInWindow >= 0.35)) {
            $hasFloodingSignature = true;
        }

        // Evaluasi durasi plato tinggi jika tidak ada lembah tanam yang tertangkap
        if ($sosIndex === null) {
            $commodityLabel = $hasFloodingSignature
                ? 'Indikasi Padi Sawah (Kanopi Aktif)'
                : 'Indikasi Non-Padi / Hortikultura / Tanaman Tahunan';

            return [
                'has_active_crop'       => true,
                'spectral_class'        => $hasFloodingSignature ? 'Padi Sawah' : 'Non-Padi / Vegetasi Aktif',
                'detected_commodity'    => $commodityLabel,
                'growth_phase'          => $ndviSlope < -0.06 ? 'Penurunan Kanopi / Menuju Panen' : 'Kanopi Hijau Aktif (NDVI ' . $latestNdvi . ')',
                'hst'                   => null,
                'sos_date'              => null,
                'planting_date_label'   => 'Awal tanam di luar jendela jelas / tertutup awan',
                'harvest_window_label'  => $ndviSlope < -0.06 ? 'Diperkirakan mendekati panen (±2–4 minggu)' : 'Belum terestimasi (awal tanam tidak tertangkap)',
                'cycle_notes'           => 'NDVI bertahan tinggi sepanjang jendela pantau terakhir (min ' . round($minNdvi, 2) . ', maks ' . round($maxNdviInWindow, 2) . ').',
                'regional_reference'    => $regionalRef,
                'confidence_badge'      => 'Observasi Spektral Langsung',
            ];
        }

        $sosDate = $windowPts[$sosIndex]['date'];
        $sosCarbon = Carbon::parse($sosDate, 'UTC');
        $hst = max(1, (int)$sosCarbon->diffInDays($nowUtc));

        if ($hasFloodingSignature) {
            $spectralClass = 'Padi Sawah';
            $detectedCommodity = 'Indikasi Padi Sawah';
            $minCycle = 105;
            $maxCycle = 115;

            if ($hst <= 15) {
                $phase = 'Olah Tanah / Tanam Awal';
            } elseif ($hst <= 45) {
                $phase = 'Fase Vegetatif (Anakan Aktif)';
            } elseif ($hst <= 75) {
                $phase = 'Fase Generatif (Bunting – Berbunga)';
            } elseif ($hst <= 105) {
                $phase = 'Fase Pemasakan (Pengisian Bulir)';
            } else {
                $phase = $latestNdvi < 0.45 ? 'Pascapanen / Selesai Panen' : 'Fase Pemasakan / Siap Panen';
            }
        } else {
            $spectralClass = 'Non-Padi (Palawija / Hortikultura)';
            // Bedakan pola plato (hortikultura multi-panen) vs kurva cepat (palawija) dari jumlah observasi tinggi
            $highNdviCount = count(array_filter(array_slice($windowPts, $sosIndex), fn($p) => $p['ndvi'] >= 0.58));
            $isPlateau = $highNdviCount >= 4 && $hst >= 50;
            $detectedCommodity = $isPlateau
                ? 'Indikasi Non-Padi (Hortikultura / Siklus Panjang)'
                : 'Indikasi Non-Padi (Palawija / Hortikultura)';
            $minCycle = 80;
            $maxCycle = 105;

            if ($hst <= 15) {
                $phase = 'Fase Awal Tanam / Kecambah';
            } elseif ($hst <= 45) {
                $phase = 'Fase Vegetatif';
            } elseif ($hst <= 75) {
                $phase = 'Fase Generatif / Pembungaan';
            } else {
                $phase = $latestNdvi < 0.42 ? 'Panen / Akhir Siklus' : 'Fase Pemasakan / Panen Bertahap';
            }
        }

        $harvestStart = $sosCarbon->copy()->addDays($minCycle);
        $harvestEnd = $sosCarbon->copy()->addDays($maxCycle);

        if ($nowUtc->greaterThan($harvestEnd) && $latestNdvi < 0.45) {
            $harvestLabel = 'Sedang / Baru Selesai Panen';
        } elseif ($nowUtc->between($harvestStart, $harvestEnd)) {
            $harvestLabel = 'Jendela Panen Aktif (s/d ' . $harvestEnd->translatedFormat('d M Y') . ')';
        } else {
            $harvestLabel = '± ' . $harvestStart->translatedFormat('d M') . ' – ' . $harvestEnd->translatedFormat('d M Y');
        }

        return [
            'has_active_crop'       => true,
            'spectral_class'        => $spectralClass,
            'detected_commodity'    => $detectedCommodity,
            'growth_phase'          => $phase,
            'hst'                   => $hst,
            'sos_date'              => $sosDate,
            'planting_date_label'   => '± ' . $sosCarbon->translatedFormat('d M Y') . ' (~' . $hst . ' HST)',
            'harvest_window_label'  => $harvestLabel,
            'cycle_notes'           => ($hasFloodingSignature ? 'Terdeteksi sinyal genangan di awal tanam' : 'Tanpa genangan awal (lahan kering/mulsa)') . ' diikuti kenaikan NDVI dari ' . $windowPts[$sosIndex]['ndvi'] . ' ke ' . $latestNdvi . '.',
            'regional_reference'    => $regionalRef,
            'confidence_badge'      => $hasFloodingSignature ? 'Sinyal Genangan + Kurva NDVI' : 'Kurva NDVI Tanpa Genangan',
        ];
    }

    /**
     * Bangun matriks musim tanam (MT-1, MT-2, MT-3) murni dari observasi CDSE aktual.
     */
    protected function buildHistoricalSeasonsMatrix(array $timeline, Carbon $nowUtc): array
    {
        $firstYear = (int)substr($timeline[0]['date'], 0, 4);
        $lastYear = (int)substr(end($timeline)['date'], 0, 4);
        $todayStr = $nowUtc->format('Y-m-d');

        // Pertimbangkan juga MT-1 tahun berikutnya jika sekarang bulan Okt–Des
        $maxYear = ((int)$nowUtc->format('m') >= 10) ? $lastYear + 1 : $lastYear;

        $history = [];
        $padiCount = 0;
        $hortiCount = 0;
        $palaCount = 0;
        $beraCount = 0;

        for ($year = $firstYear; $year <= $maxYear; $year++) {
            $seasonsDef = [
                [
                    'musim'   => 'MT-1 (Rendengan)',
                    'periode' => 'Okt ' . ($year - 1) . ' – Mar ' . $year,
                    'from'    => ($year - 1) . '-10-01',
                    'to'      => $year . '-03-31',
                ],
                [
                    'musim'   => 'MT-2 (Gadu 1)',
                    'periode' => 'Apr ' . $year . ' – Jul ' . $year,
                    'from'    => $year . '-04-01',
                    'to'      => $year . '-07-31',
                ],
                [
                    'musim'   => 'MT-3 (Kemarau)',
                    'periode' => 'Agu ' . $year . ' – Sep ' . $year,
                    'from'    => $year . '-08-01',
                    'to'      => $year . '-09-30',
                ],
            ];

            foreach ($seasonsDef as $sDef) {
                if ($sDef['from'] > $todayStr) {
                    continue;
                }

                $pts = array_values(array_filter(
                    $timeline,
                    fn($pt) => $pt['date'] >= $sDef['from'] && $pt['date'] <= $sDef['to']
                ));

                if (empty($pts)) {
                    continue;
                }

                $obsCount = count($pts);
                $meanNdvi = round(array_sum(array_column($pts, 'ndvi')) / $obsCount, 3);
                $meanLswi = round(array_sum(array_column($pts, 'lswi')) / $obsCount, 3);
                $maxNdvi = max(array_column($pts, 'ndvi'));
                $maxLswi = max(array_column($pts, 'lswi'));
                $hasFlood = ($maxLswi >= 0.28 || $meanLswi >= 0.22);

                if ($maxNdvi < 0.34) {
                    $kategori = 'Bera';
                    $komoditi = 'Bera / Lahan Terbuka / Kering';
                    $pola = 'Datar Rendah (' . $obsCount . ' obs)';
                    $beraCount++;
                } elseif ($hasFlood && $maxNdvi >= 0.45) {
                    $kategori = 'Padi Sawah';
                    $komoditi = 'Indikasi Padi Sawah';
                    $pola = 'Genangan + Kanopi Aktif (' . $obsCount . ' obs)';
                    $padiCount++;
                } elseif (!$hasFlood && $maxNdvi >= 0.45) {
                    $isSustained = ($meanNdvi >= 0.56 && $obsCount >= 4);
                    $kategori = $isSustained ? 'Hortikultura' : 'Palawija';
                    $komoditi = $isSustained
                        ? 'Indikasi Non-Padi (Hortikultura / Vegetasi Stabil)'
                        : 'Indikasi Non-Padi (Palawija / Siklus Cepat)';
                    $pola = $isSustained
                        ? 'Plato / Kering (' . $obsCount . ' obs)'
                        : 'Siklus Cepat Kering (' . $obsCount . ' obs)';
                    if ($isSustained) {
                        $hortiCount++;
                    } else {
                        $palaCount++;
                    }
                } else {
                    $kategori = 'Bera';
                    $komoditi = 'Vegetasi Rendah / Masa Transisi';
                    $pola = 'Transisi (' . $obsCount . ' obs)';
                    $beraCount++;
                }

                $isOngoing = ($todayStr >= $sDef['from'] && $todayStr <= $sDef['to']);
                $periodeLabel = $isOngoing ? ($sDef['periode'] . ' (Berjalan)') : $sDef['periode'];

                // Skor kepercayaan berbasis jumlah observasi bebas awan aktual dalam musim tsb
                $confidence = round(min(96.0, 68.0 + ($obsCount * 4.5)), 1);

                $history[] = [
                    'tahun'               => $year,
                    'musim'               => $sDef['musim'],
                    'periode'             => $periodeLabel,
                    'komoditi_terdeteksi' => $komoditi,
                    'kategori'            => $kategori,
                    'mean_ndvi'           => $meanNdvi,
                    'mean_lswi'           => $meanLswi,
                    'sinyal_genangan'     => $hasFlood,
                    'pola_fenologi'       => $pola,
                    'confidence'          => $confidence,
                ];
            }
        }

        $totalSeasons = count($history);
        $activeSeasons = $padiCount + $hortiCount + $palaCount;
        $yearsSpan = max(1, count(array_unique(array_column($history, 'tahun'))));
        $ipValue = round($activeSeasons / $yearsSpan, 2);

        $rotationSummary = [
            'total_siklus_padi'  => $padiCount,
            'total_siklus_horti' => $hortiCount,
            'total_siklus_pala'  => $palaCount,
            'total_musim_teramati'=> $totalSeasons,
            'indeks_pertanaman'  => $ipValue . ' (' . $activeSeasons . ' siklus tanam teramati dlm ' . $yearsSpan . ' thn)',
        ];

        $rotationPattern = "Teramati {$padiCount}x Siklus Padi &bull; {$hortiCount}x Non-Padi Plato/Horti &bull; {$palaCount}x Siklus Cepat/Palawija &bull; {$beraCount}x Bera";

        return [
            'history'          => array_reverse($history),
            'summary'          => $rotationSummary,
            'rotation_pattern' => $rotationPattern,
        ];
    }

    /**
     * Rekomendasi agronomi kontekstual dari hasil deteksi satelit aktual.
     */
    protected function buildAgronomicRecommendation(array $currentStatus, array $summary, array $parcelContext): string
    {
        if (!($parcelContext['is_in_cadastre'] ?? true)) {
            return 'Poligon berada di luar basis data LP2B maupun Non-LP2B terdaftar. Jika digunakan untuk budidaya di luar peta baku, lakukan verifikasi lapangan sebelum penetapan status lahan.';
        }

        $class = $currentStatus['spectral_class'] ?? '';
        $phase = $currentStatus['growth_phase'] ?? '';

        if (str_contains($class, 'Padi')) {
            return "Terdeteksi {$phase}. Pastikan ketersediaan air irigasi sesuai fase tumbuh serta pantau potensi hama wereng dan penggerek batang menjelang fase generatif–pemasakan.";
        }

        if (str_contains($class, 'Non-Padi')) {
            return "Terdeteksi pola vegetasi tanpa genangan ({$phase}). Jaga drainase perakaran agar tidak tergenang saat curah hujan tinggi serta pertahankan rotasi dengan padi/palawija.";
        }

        return 'Lahan terdeteksi sedang bera atau dalam persiapan tanam. Manfaatkan masa istirahat tanah untuk pengolahan bahan organik dan penjadwalan olah tanah serentak.';
    }
}
