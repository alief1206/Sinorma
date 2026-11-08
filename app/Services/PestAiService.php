<?php

namespace App\Services;

use App\Models\AiPestAnalysis;
use App\Models\District;
use App\Models\LttReport;
use App\Models\OptReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PestAiService
{
    protected string $apiKey;
    protected string $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY', '');
        $this->model = config('services.gemini.model') ?: env('GEMINI_MODEL', 'gemini-3.8-flash');
    }

    /**
     * Jalankan Analisis AI Terhadap Data Terkini (atau Tahun/Bulan Tertentu)
     */
    public function analyzePeriod(?int $tahun = null, ?int $bulan = null, string $triggerType = 'manual'): array
    {
        // 1. Tentukan Periode Target (default: tahun & bulan data OPT terbaru)
        if (!$tahun) {
            $latestOpt = OptReport::orderByDesc('tahun')->orderByDesc('bulan')->first();
            $tahun = $latestOpt ? $latestOpt->tahun : date('Y');
            $bulan = $latestOpt ? $latestOpt->bulan : date('n');
        }

        // 2. Agregasi Statistik Data OPT & LTT
        $stats = $this->aggregateStats($tahun, $bulan);

        // 3. Panggil Gemini AI atau Local Fallback
        $aiResult = null;
        $source = 'gemini';

        if (!empty($this->apiKey) && env('AI_DRIVER', 'gemini') === 'gemini') {
            try {
                $aiResult = $this->callGemini($stats);
            } catch (\Throwable $e) {
                Log::warning("Gemini AI API call failed, falling back to local heuristic engine: " . $e->getMessage());
                $aiResult = null;
            }
        }

        if (!$aiResult) {
            $source = 'local_fallback';
            $aiResult = $this->localFallbackEngine($stats);
        }

        // 4. Simpan Histori ke Tabel ai_pest_analyses
        $record = AiPestAnalysis::updateOrCreate(
            [
                'tahun' => $tahun,
                'bulan' => $bulan ?: 1,
            ],
            [
                'risk_level' => $aiResult['risk_level'] ?? 'safe',
                'dominant_opt' => $stats['dominant_opt'] ?? 'PBP / WBC',
                'attack_area_ha' => $stats['total_ltsj'],
                'controlled_area_ha' => $stats['total_dikendalikan'],
                'control_ratio' => $stats['rasio_pengendalian'],
                'executive_summary' => $aiResult['executive_summary'],
                'mitigation_recommendations' => $aiResult['mitigation_recommendations'],
                'weather_context' => [
                    'source' => $source,
                    'model' => $this->model,
                    'analyzed_at' => now()->toIso8601String(),
                    'district_risks' => $aiResult['district_risks'] ?? [],
                ],
                'trigger_type' => $triggerType,
            ]
        );

        return [
            'id' => $record->id,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'risk_level' => $record->risk_level,
            'dominant_opt' => $record->dominant_opt,
            'attack_area_ha' => (float)$record->attack_area_ha,
            'controlled_area_ha' => (float)$record->controlled_area_ha,
            'control_ratio' => (float)$record->control_ratio,
            'executive_summary' => $record->executive_summary,
            'mitigation_recommendations' => $record->mitigation_recommendations,
            'district_risks' => $record->weather_context['district_risks'] ?? [],
            'source' => $source,
            'trigger_type' => $triggerType,
            'created_at' => $record->updated_at->format('d M Y H:i'),
        ];
    }

    /**
     * Agregasi data LTT dan OPT Banyuwangi untuk bahan inferensi
     */
    protected function aggregateStats(int $tahun, ?int $bulan = null): array
    {
        $optQuery = OptReport::where('tahun', $tahun);
        if ($bulan) {
            $optQuery->where('bulan', $bulan);
        }

        $totalLtsj = (float)$optQuery->sum('ltsj');
        $totalLtsp = (float)$optQuery->sum('ltsp'); // Puso
        $totalLtsb = (float)$optQuery->sum('ltsb'); // Berat
        $totalLtss = (float)$optQuery->sum('ltss'); // Sedang
        $totalLtsr = (float)$optQuery->sum('ltsr'); // Ringan

        $totalKimia = (float)$optQuery->sum('kimia');
        $totalHayati = (float)$optQuery->sum('hayati');
        $totalEradikasi = (float)$optQuery->sum('eradikasi');
        $totalCaraLain = (float)$optQuery->sum('cara_lain');
        $totalDikendalikan = (float)$optQuery->sum('jumlah_pengendali');

        // Top 5 OPT
        $topOpt = OptReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->select('opt', DB::raw('SUM(ltsj) as total_ha'))
            ->groupBy('opt')
            ->orderByDesc('total_ha')
            ->limit(5)
            ->get();

        // Top 5 Kecamatan Terdampak
        $topKecamatan = OptReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->select('kecamatan', DB::raw('SUM(ltsj) as total_ha'), DB::raw('SUM(jumlah_pengendali) as terkendali_ha'), DB::raw('SUM(ltsp) as puso_ha'))
            ->groupBy('kecamatan')
            ->orderByDesc('total_ha')
            ->limit(5)
            ->get();

        // Total Luas Tanam LTT tahun bersangkutan
        $totalLtt = (float)LttReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->sum('luas_tanam_ha');

        $rasioPengendalian = $totalLtsj > 0 ? round(($totalDikendalikan / $totalLtsj) * 100, 2) : 100;
        $rasioSerangan = $totalLtt > 0 ? round(($totalLtsj / $totalLtt) * 100, 2) : 0;

        $dominantOpt = $topOpt->first() ? $topOpt->first()->opt : 'Tidak Terdata';

        // Tarik Ringkasan Proyeksi Agroklimat 14 Hari Kedepan dari Open-Meteo
        $agroklimatSummary = app(OpenMeteoService::class)->get14DaySummaryForAi();

        // Hitung status kerawanan per kecamatan untuk pewarnaan peta Leaflet
        $districtRisks = [];
        $allKecData = OptReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->select('kecamatan', DB::raw('SUM(ltsj) as total_ltsj'), DB::raw('SUM(ltsp) as total_ltsp'), DB::raw('SUM(jumlah_pengendali) as total_kendal'))
            ->groupBy('kecamatan')
            ->get();

        foreach ($allKecData as $k) {
            $nameNorm = strtolower(trim($k->kecamatan));
            $ltsj = (float)$k->total_ltsj;
            $ltsp = (float)$k->total_ltsp;
            $kendal = (float)$k->total_kendal;
            $ratio = $ltsj > 0 ? ($kendal / $ltsj) * 100 : 100;

            if ($ltsp > 2.0 || ($ltsj > 50 && $ratio < 60)) {
                $status = 'danger'; // Merah
            } elseif ($ltsj > 20 || $ratio < 80) {
                $status = 'warning'; // Kuning
            } else {
                $status = 'safe'; // Hijau
            }

            $districtRisks[$nameNorm] = [
                'status' => $status,
                'ltsj' => $ltsj,
                'ltsp' => $ltsp,
                'ratio' => round($ratio, 1),
            ];
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total_ltt' => $totalLtt,
            'total_ltsj' => $totalLtsj,
            'total_ltsp' => $totalLtsp,
            'total_ltsb' => $totalLtsb,
            'total_ltss' => $totalLtss,
            'total_ltsr' => $totalLtsr,
            'total_kimia' => $totalKimia,
            'total_hayati' => $totalHayati,
            'total_eradikasi' => $totalEradikasi,
            'total_cara_lain' => $totalCaraLain,
            'total_dikendalikan' => $totalDikendalikan,
            'rasio_pengendalian' => $rasioPengendalian,
            'rasio_serangan' => $rasioSerangan,
            'dominant_opt' => $dominantOpt,
            'top_opt' => $topOpt->toArray(),
            'top_kecamatan' => $topKecamatan->toArray(),
            'district_risks' => $districtRisks,
            'agroklimat_summary' => $agroklimatSummary,
        ];
    }

    /**
     * Panggil Gemini API untuk menghasilkan analisis inferensi cerdas
     */
    protected function callGemini(array $stats): ?array
    {
        $prompt = "Anda adalah Pakar Epidemiologi Penyakit Tanaman & Agroklimat Dinas Pertanian Kabupaten Banyuwangi.
Analisis data rekapitulasi Luas Tambah Tanam (LTT), Organisme Pengganggu Tumbuhan (OPT), dan Proyeksi Ramalan Agroklimat 14 Hari berikut:
- Periode: Tahun {$stats['tahun']}" . ($stats['bulan'] ? " Bulan {$stats['bulan']}" : "") . "
- Total Luas Tambah Tanam (LTT): " . number_format($stats['total_ltt'], 2) . " Ha
- Total Luas Serangan Hama (LTSJ): " . number_format($stats['total_ltsj'], 2) . " Ha
- Kerusakan Puso (LTSP): " . number_format($stats['total_ltsp'], 2) . " Ha
- Intensitas Serangan: Berat " . number_format($stats['total_ltsb'], 2) . " Ha, Sedang " . number_format($stats['total_ltss'], 2) . " Ha, Ringan " . number_format($stats['total_ltsr'], 2) . " Ha
- Tindakan Pengendalian: Kimia {$stats['total_kimia']} Ha, Hayati (APH) {$stats['total_hayati']} Ha, Eradikasi {$stats['total_eradikasi']} Ha, Total Terkendali: {$stats['total_dikendalikan']} Ha (Rasio Pengendalian: {$stats['rasio_pengendalian']}%)
- Hama Dominan: " . json_encode($stats['top_opt']) . "
- Hotspot Kecamatan Tertinggi: " . json_encode($stats['top_kecamatan']) . "
- PROYEKSI AGROKLIMAT CUACA 14 HARI (OPEN-METEO):
{$stats['agroklimat_summary']}

Instruksi Tugas:
1. Tentukan status risiko keseluruhan: 'safe' (Aman), 'warning' (Waspada), atau 'danger' (Bahaya).
2. Buat ringkasan eksekutif (2-3 kalimat lugas) yang memadukan situasi serangan historis dengan proyeksi cuaca 14 hari ke depan (khususnya jika ada kelembapan >85% atau curah hujan ekstrem pemicu ledakan jamur/bakteri) serta ancaman migrasi hama antar-komoditas.
3. Buat 4 poin rekomendasi teknis mitigasi lapangan yang spesifik dan preventif (Lead-Time 7-10 hari) untuk Petugas PPL & Kelompok Tani sebelum spora/hama berkembang biak.

KEMBALIKAN HANYA FORMAT JSON VALID TANPA MARKDOWN BACKTICKS DENGAN SKEMA:
{
  \"risk_level\": \"safe\" | \"warning\" | \"danger\",
  \"executive_summary\": \"teks ringkasan naratif eksekutif\",
  \"mitigation_recommendations\": [
    \"rekomendasi 1\",
    \"rekomendasi 2\",
    \"rekomendasi 3\",
    \"rekomendasi 4\"
  ]
}";

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}";

        $response = Http::timeout(15)->post($url, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json'
            ]
        ]);

        if ($response->successful()) {
            $json = $response->json();
            $rawText = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
            // Bersihkan markdown backtick jika ada
            $cleaned = trim(preg_replace('/^```json\s*|\s*```$/i', '', trim($rawText)));
            $data = json_decode($cleaned, true);
            if (is_array($data) && isset($data['risk_level'], $data['executive_summary'])) {
                $data['district_risks'] = $stats['district_risks'];
                return $data;
            }
        }

        return null;
    }

    /**
     * Local Heuristic Risk Engine jika API Gemini Offline atau Mencapai Limit
     */
    protected function localFallbackEngine(array $stats): array
    {
        $ltsj = $stats['total_ltsj'];
        $ltsp = $stats['total_ltsp'];
        $ratio = $stats['rasio_pengendalian'];
        $dominant = $stats['dominant_opt'];

        if ($ltsp > 5.0 || ($ltsj > 200 && $ratio < 60)) {
            $risk = 'danger';
            $summary = "Peringatan Bahaya Outbreak: Ditemukan puso seluas " . number_format($ltsp, 2) . " Ha dengan akumulasi serangan mencapai " . number_format($ltsj, 2) . " Ha yang didominasi oleh {$dominant}. Respon pengendalian masih berada di bawah ambang batas aman ({$ratio}%). Diperlukan intervensi tanggap darurat Brigade Proteksi Tanaman untuk mencegah migrasi hama ke sentra hortikultura sekitar.";
        } elseif ($ltsj > 50 || $ratio < 80) {
            $risk = 'warning';
            $summary = "Status Waspada: Terdeteksi peningkatan populasi {$dominant} dengan total luas serangan {$ltsj} Ha di beberapa kecamatan sentra. Rasio pengendalian saat ini mencapai {$ratio}%. Disarankan pemantauan ketat pada lag-time 2-3 dasarian terhadap potensi penularan ke hamparan tanaman muda.";
        } else {
            $risk = 'safe';
            $summary = "Kondisi Terkendali & Aman: Populasi hama berada di bawah ambang ekonomi dengan total serangan {$ltsj} Ha dan tingkat pengendalian efektif mencapai {$ratio}%. Penggunaan agens hayati (APH) dan pengamatan rutin berjalan optimal.";
        }

        // Integrasikan Peringatan Dini Agroklimat 14 Hari
        if (!empty($stats['agroklimat_summary']) && str_contains($stats['agroklimat_summary'], 'rawan kelembapan tinggi')) {
            $summary .= " Peringatan Agroklimat 14 Hari: Terdeteksi proyeksi hari berkelembapan tinggi (>85%) dan hujan di beberapa kecamatan sentra yang kondusif bagi spora jamur/bakteri.";
        }

        $recommendations = [
            "Perkuat pengamatan lapangan (monitoring dini) menggunakan lampu perangkap (light trap) secara serentak di titik rawan {$dominant}.",
            "Tingkatkan aplikasi Agens Pengendali Hayati (APH) seperti Paenibacillus polymyxa / Trichoderma sp. SEBELUM hujan lebat turun (Lead-Time 5-7 hari).",
            "Lakukan gerakan sanitasi lingkungan pasca-panen dan pembersihan pematang untuk memutus siklus inang perantara hama polifag.",
            "Sosialisasikan jadwal tanam serempak dalam satu hamparan irigasi untuk menghindari ketersediaan pakan hama yang berkesinambungan."
        ];

        return [
            'risk_level' => $risk,
            'executive_summary' => $summary,
            'mitigation_recommendations' => $recommendations,
            'district_risks' => $stats['district_risks'],
        ];
    }
}
