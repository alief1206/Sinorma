<?php

namespace App\Services;

use App\Models\AgroklimatForecast;
use App\Models\District;
use App\Models\Subdistrict;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenMeteoService
{
    protected string $baseUrl = 'https://api.open-meteo.com/v1/forecast';
    protected string $archiveUrl = 'https://archive-api.open-meteo.com/v1/archive';

    /**
     * Tarik Ramalan Agroklimat 14 Hari untuk Seluruh 25 Kecamatan di Banyuwangi
     */
    public function syncDistrictForecasts(int $days = 14): array
    {
        $centroids = $this->getDistrictCentroids();
        if (empty($centroids)) {
            return ['success' => false, 'message' => 'Tidak ada koordinat kecamatan yang valid.'];
        }

        $lats = [];
        $lngs = [];
        $distList = [];

        foreach ($centroids as $distId => $info) {
            $lats[] = $info['lat'];
            $lngs[] = $info['lng'];
            $distList[] = [
                'id' => $distId,
                'name' => $info['name'],
                'lat' => $info['lat'],
                'lng' => $info['lng']
            ];
        }

        $params = [
            'latitude' => implode(',', $lats),
            'longitude' => implode(',', $lngs),
            'daily' => 'temperature_2m_max,temperature_2m_min,temperature_2m_mean,precipitation_sum,precipitation_probability_max,relative_humidity_2m_mean,et0_fao_evapotranspiration,wind_speed_10m_max',
            'forecast_days' => $days,
            'timezone' => 'Asia/Jakarta'
        ];

        try {
            $response = Http::withoutVerifying()->timeout(25)->get($this->baseUrl, $params);

            if (!$response->successful()) {
                Log::error('Open-Meteo API failed: ' . $response->body());
                return ['success' => false, 'message' => 'API Open-Meteo gagal merespons: ' . $response->status()];
            }

            $data = $response->json();
            // Jika memanggil multiple coordinates, responsnya berupa array of objects
            $results = is_array($data) && isset($data[0]) ? $data : [$data];

            $savedCount = 0;
            $now = now();

            foreach ($results as $index => $item) {
                if (!isset($distList[$index])) continue;
                $district = $distList[$index];

                $daily = $item['daily'] ?? [];
                $times = $daily['time'] ?? [];

                for ($d = 0; $d < count($times); $d++) {
                    $tanggal = $times[$d];
                    $rain = (float)($daily['precipitation_sum'][$d] ?? 0);
                    $prob = (int)($daily['precipitation_probability_max'][$d] ?? 0);
                    $tMax = (float)($daily['temperature_2m_max'][$d] ?? 0);
                    $tMin = (float)($daily['temperature_2m_min'][$d] ?? 0);
                    $tMean = (float)($daily['temperature_2m_mean'][$d] ?? 0);
                    $rh = (int)($daily['relative_humidity_2m_mean'][$d] ?? 0);
                    $et0 = (float)($daily['et0_fao_evapotranspiration'][$d] ?? 0);
                    $wind = (float)($daily['wind_speed_10m_max'][$d] ?? 0);

                    // Evaluasi Indeks Kerawanan Lingkungan OPT
                    if ($rh >= 85 && $rain >= 10) {
                        $indikator = 'kondusif_hama'; // Sangat rawan Blast, HDB, Busuk Batang
                    } elseif ($rain == 0 && $tMax >= 34) {
                        $indikator = 'kering_ekstrem'; // Pemicu Kutu Kebul, Thrips, Tungau
                    } else {
                        $indikator = 'normal';
                    }

                    AgroklimatForecast::updateOrCreate(
                        [
                            'district_id' => $district['id'],
                            'subdistrict_id' => 0, // Level Kecamatan
                            'tanggal_ramalan' => $tanggal,
                        ],
                        [
                            'kecamatan' => $district['name'],
                            'desa' => null,
                            'latitude' => $district['lat'],
                            'longitude' => $district['lng'],
                            'curah_hujan_mm' => $rain,
                            'peluang_hujan_persen' => $prob,
                            'suhu_min' => $tMin,
                            'suhu_max' => $tMax,
                            'suhu_rata' => $tMean,
                            'kelembapan_rata_persen' => $rh,
                            'evapotranspirasi_mm' => $et0,
                            'kecepatan_angin_kmh' => $wind,
                            'indikator_cuaca_opt' => $indikator,
                            'updated_at' => $now,
                        ]
                    );

                    $savedCount++;
                }
            }

            return [
                'success' => true,
                'message' => "Berhasil menarik ramalan {$days} hari untuk " . count($distList) . " Kecamatan ({$savedCount} record tersimpan).",
                'districts_count' => count($distList),
                'records_count' => $savedCount,
            ];

        } catch (\Throwable $e) {
            Log::error('Open-Meteo exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan saat memproses data cuaca: ' . $e->getMessage()];
        }
    }

    /**
     * Hitung Titik Tengah (Centroid) Koordinat Tiap Kecamatan dari 217 Desa
     */
    public function getDistrictCentroids(): array
    {
        $districts = District::all();
        $centroids = [];

        foreach ($districts as $d) {
            $subs = Subdistrict::where('id_district', $d->id)
                ->whereNotNull('coordinate')
                ->where('coordinate', '!=', '')
                ->get();

            $lats = [];
            $lngs = [];

            foreach ($subs as $s) {
                $parts = explode(',', $s->coordinate);
                if (count($parts) === 2) {
                    $lats[] = (float)trim($parts[0]);
                    $lngs[] = (float)trim($parts[1]);
                }
            }

            if (count($lats) > 0) {
                $centroids[$d->id] = [
                    'name' => $d->name,
                    'lat' => round(array_sum($lats) / count($lats), 6),
                    'lng' => round(array_sum($lngs) / count($lngs), 6),
                    'villages' => count($lats),
                ];
            }
        }

        return $centroids;
    }

    /**
     * Buat Ringkasan Naratif Agroklimat 14 Hari untuk Diinputkan ke Gemini AI Prompt
     */
    public function get14DaySummaryForAi(): string
    {
        $forecasts = AgroklimatForecast::where('subdistrict_id', 0)
            ->whereBetween('tanggal_ramalan', [now()->format('Y-m-d'), now()->addDays(14)->format('Y-m-d')])
            ->get();

        if ($forecasts->isEmpty()) {
            return "Data proyeksi cuaca 14 hari belum ditarik dari Open-Meteo. Gunakan asumsi agroklimat musiman standar Banyuwangi.";
        }

        $totalHujan = $forecasts->sum('curah_hujan_mm');
        $avgRh = round($forecasts->avg('kelembapan_rata_persen'), 1);
        $avgTemp = round($forecasts->avg('suhu_rata'), 1);
        
        $kondusifCount = $forecasts->where('indikator_cuaca_opt', 'kondusif_hama')->count();
        $hotspotDistricts = $forecasts->where('indikator_cuaca_opt', 'kondusif_hama')
            ->pluck('kecamatan')
            ->unique()
            ->values()
            ->all();

        $hotspotText = !empty($hotspotDistricts) 
            ? "Kecamatan terdeteksi memiliki hari-hari rawan kelembapan tinggi (>85%) dan hujan lebat: " . implode(', ', $hotspotDistricts) . "."
            : "Kondisi cuaca 14 hari ke depan diprakirakan relatif bersahabat dan dalam batas normal.";

        return "Proyeksi Agroklimat 14 Hari Kedepan (Open-Meteo Banyuwangi):
- Rata-rata Suhu Udara: {$avgTemp}°C, Kelembapan Rata-rata: {$avgRh}%.
- Akumulasi Curah Hujan Proyeksi: " . number_format($totalHujan, 1) . " mm (Terdapat {$kondusifCount} kejadian hari berisiko tinggi pemicu spora jamur/bakteri).
- {$hotspotText}
Gunakan informasi agroklimat 14 hari ini untuk memberikan rekomendasi pencegahan preventif (Lead-Time 7-10 hari sebelum gejala serangan muncul).";
    }

    /**
     * Tarik Data Iklim Historis (Open-Meteo Archive API) Sesuai Periode Bulan & Tahun Serangan OPT
     */
    public function syncHistoricalClimateForOptPeriods(?int $filterYear = null, ?int $filterMonth = null, ?callable $onProgress = null): array
    {
        // 1. Ambil seluruh periode tahun dan bulan yang ada di laporan OPT
        $optQuery = \App\Models\OptReport::select('tahun', 'bulan')
            ->when($filterYear, fn($q) => $q->where('tahun', $filterYear))
            ->when($filterMonth, fn($q) => $q->where('bulan', $filterMonth))
            ->groupBy('tahun', 'bulan')
            ->orderBy('tahun')
            ->orderBy('bulan');

        $optPeriods = $optQuery->get();

        if ($optPeriods->isEmpty()) {
            return [
                'success' => false,
                'message' => 'Tidak ditemukan data serangan OPT untuk kriteria tahun/bulan yang dipilih.',
                'records_count' => 0,
            ];
        }

        // Kelompokkan bulan per tahun
        $yearMonthMap = [];
        foreach ($optPeriods as $p) {
            $yearMonthMap[(int)$p->tahun][] = (int)$p->bulan;
        }

        $centroids = $this->getDistrictCentroids();
        if (empty($centroids)) {
            return ['success' => false, 'message' => 'Tidak ada koordinat kecamatan yang valid.', 'records_count' => 0];
        }

        $lats = [];
        $lngs = [];
        $distList = [];

        foreach ($centroids as $distId => $info) {
            $lats[] = $info['lat'];
            $lngs[] = $info['lng'];
            $distList[] = [
                'id' => $distId,
                'name' => $info['name'],
                'lat' => $info['lat'],
                'lng' => $info['lng']
            ];
        }

        $latStr = implode(',', $lats);
        $lngStr = implode(',', $lngs);

        $totalInserted = 0;
        $totalYears = count($yearMonthMap);
        $yearIndex = 0;

        foreach ($yearMonthMap as $year => $months) {
            $yearIndex++;
            sort($months);
            $minMonth = min($months);
            $maxMonth = max($months);

            $startDate = sprintf('%04d-%02d-01', $year, $minMonth);
            $lastDay = date('t', strtotime(sprintf('%04d-%02d-01', $year, $maxMonth)));
            $endDate = sprintf('%04d-%02d-%02d', $year, $maxMonth, $lastDay);

            if ($onProgress) {
                $onProgress("Mengambil data iklim tahun {$year} (Bulan {$minMonth} s/d {$maxMonth})...", $yearIndex, $totalYears);
            }

            $params = [
                'latitude' => $latStr,
                'longitude' => $lngStr,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'daily' => 'temperature_2m_max,temperature_2m_min,temperature_2m_mean,precipitation_sum,relative_humidity_2m_mean,et0_fao_evapotranspiration,wind_speed_10m_max',
                'timezone' => 'Asia/Jakarta'
            ];

            try {
                $maxRetries = 3;
                $attempt = 0;
                $response = null;

                while ($attempt < $maxRetries) {
                    $attempt++;
                    $response = Http::withoutVerifying()->timeout(60)->get($this->archiveUrl, $params);
                    if ($response->status() === 429) {
                        $waitTime = $attempt * 4;
                        if ($onProgress) {
                            $onProgress("⏳ Batas laju Open-Meteo (HTTP 429), menunggu {$waitTime} detik lalu mencoba lagi...", $yearIndex, $totalYears);
                        }
                        sleep($waitTime);
                        continue;
                    }
                    break;
                }

                if (!$response || !$response->successful()) {
                    $status = $response ? $response->status() : 'NO_RESPONSE';
                    Log::error("Gagal menarik data iklim arsip tahun {$year}: " . ($response ? $response->body() : ''));
                    if ($onProgress) {
                        $onProgress("⚠️ Gagal menarik data tahun {$year} (HTTP {$status})", $yearIndex, $totalYears);
                    }
                    continue;
                }

                $data = $response->json();
                $results = is_array($data) && isset($data[0]) ? $data : [$data];

                $buffer = [];
                $now = now();

                for ($i = 0; $i < count($results); $i++) {
                    $district = $distList[$i] ?? null;
                    if (!$district) continue;

                    $locData = $results[$i];
                    $daily = $locData['daily'] ?? [];
                    $times = $daily['time'] ?? [];

                    for ($d = 0; $d < count($times); $d++) {
                        $tanggal = $times[$d];
                        $monthOfDate = (int)date('n', strtotime($tanggal));

                        // Hanya simpan jika bulan tersebut ada dalam laporan serangan OPT
                        if (!in_array($monthOfDate, $months)) {
                            continue;
                        }

                        $rain = (float)($daily['precipitation_sum'][$d] ?? 0);
                        $tMax = (float)($daily['temperature_2m_max'][$d] ?? 0);
                        $tMin = (float)($daily['temperature_2m_min'][$d] ?? 0);
                        $tMean = (float)($daily['temperature_2m_mean'][$d] ?? 0);
                        $rh = (int)($daily['relative_humidity_2m_mean'][$d] ?? 0);
                        $et0 = (float)($daily['et0_fao_evapotranspiration'][$d] ?? 0);
                        $wind = (float)($daily['wind_speed_10m_max'][$d] ?? 0);

                        // Evaluasi Indeks Kerawanan Lingkungan OPT
                        if ($rh >= 85 && $rain >= 10) {
                            $indikator = 'kondusif_hama';
                        } elseif ($rain == 0 && $tMax >= 34) {
                            $indikator = 'kering_ekstrem';
                        } else {
                            $indikator = 'normal';
                        }

                        $buffer[] = [
                            'district_id' => $district['id'],
                            'subdistrict_id' => 0,
                            'kecamatan' => $district['name'],
                            'desa' => null,
                            'latitude' => $district['lat'],
                            'longitude' => $district['lng'],
                            'tanggal_ramalan' => $tanggal,
                            'curah_hujan_mm' => $rain,
                            'peluang_hujan_persen' => $rain > 0 ? 100 : 0,
                            'suhu_min' => $tMin,
                            'suhu_max' => $tMax,
                            'suhu_rata' => $tMean,
                            'kelembapan_rata_persen' => $rh,
                            'evapotranspirasi_mm' => $et0,
                            'kecepatan_angin_kmh' => $wind,
                            'indikator_cuaca_opt' => $indikator,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        if (count($buffer) >= 1000) {
                            AgroklimatForecast::upsert($buffer, ['district_id', 'subdistrict_id', 'tanggal_ramalan'], [
                                'curah_hujan_mm', 'peluang_hujan_persen', 'suhu_min', 'suhu_max', 'suhu_rata',
                                'kelembapan_rata_persen', 'evapotranspirasi_mm', 'kecepatan_angin_kmh', 'indikator_cuaca_opt', 'updated_at'
                            ]);
                            $totalInserted += count($buffer);
                            $buffer = [];
                        }
                    }
                }

                if (!empty($buffer)) {
                    AgroklimatForecast::upsert($buffer, ['district_id', 'subdistrict_id', 'tanggal_ramalan'], [
                        'curah_hujan_mm', 'peluang_hujan_persen', 'suhu_min', 'suhu_max', 'suhu_rata',
                        'kelembapan_rata_persen', 'evapotranspirasi_mm', 'kecepatan_angin_kmh', 'indikator_cuaca_opt', 'updated_at'
                    ]);
                    $totalInserted += count($buffer);
                    $buffer = [];
                }

                // Jeda 3 detik antar tahun untuk menghormati rate limit Open-Meteo
                if ($yearIndex < $totalYears) {
                    sleep(3);
                }

            } catch (\Throwable $e) {
                Log::error("Exception saat menarik data iklim tahun {$year}: " . $e->getMessage());
                if ($onProgress) {
                    $onProgress("❌ Error pada tahun {$year}: " . $e->getMessage(), $yearIndex, $totalYears);
                }
            }
        }

        return [
            'success' => true,
            'message' => "Berhasil menyinkronkan data iklim historis untuk " . count($yearMonthMap) . " tahun data OPT ({$totalInserted} baris rekaman iklim harian tersimpan).",
            'records_count' => $totalInserted,
            'years_synced' => array_keys($yearMonthMap),
        ];
    }
}
