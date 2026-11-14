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

        // 2. Agregasi Statistik Data OPT & LTT dengan Parameter Juknis Lengkap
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
                'attack_area_ha' => $stats['total_lksj'] > 0 ? $stats['total_lksj'] : $stats['total_ltsj'],
                'controlled_area_ha' => $stats['total_dikendalikan'],
                'control_ratio' => $stats['rasio_pengendalian'],
                'executive_summary' => $aiResult['executive_summary'],
                'mitigation_recommendations' => $aiResult['mitigation_recommendations'],
                'weather_context' => [
                    'source' => $source,
                    'model' => $this->model,
                    'analyzed_at' => now()->toIso8601String(),
                    'total_waspada_ha' => $stats['total_waspada'],
                    'wsi_severity_index' => $stats['wsi'],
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
            'model' => $record->weather_context['model'] ?? $this->model,
            'trigger_type' => $triggerType,
            'created_at' => $record->updated_at->format('d M Y H:i'),
        ];
    }

    /**
     * Agregasi data LTT dan OPT Banyuwangi untuk bahan inferensi (Lengkap 38 Kolom Juknis)
     */
    protected function aggregateStats(int $tahun, ?int $bulan = null): array
    {
        $optQuery = OptReport::where('tahun', $tahun);
        if ($bulan) {
            $optQuery->where('bulan', $bulan);
        }

        // Luas Tambah Serangan Baru (LTS)
        $totalLtsj = (float)$optQuery->sum('ltsj');
        $totalLtsp = (float)$optQuery->sum('ltsp'); // Puso Baru
        $totalLtsb = (float)$optQuery->sum('ltsb');
        $totalLtss = (float)$optQuery->sum('ltss');
        $totalLtsr = (float)$optQuery->sum('ltsr');

        // Luas Keadaan Serangan Aktif (LKS - Standing Attack)
        $totalLksj = (float)$optQuery->sum('lksj');
        $totalLksp = (float)$optQuery->sum('lksp'); // Puso Aktif
        $totalLksb = (float)$optQuery->sum('lksb'); // Berat Aktif
        $totalLkss = (float)$optQuery->sum('lkss'); // Sedang Aktif
        $totalLksr = (float)$optQuery->sum('lksr'); // Ringan Aktif

        // Areal Waspada & Hasil Pengendalian
        $totalWaspada = (float)$optQuery->sum('waspada');
        $totalTerkendali = (float)$optQuery->sum('terkendali');
        $totalPanen = (float)$optQuery->sum('panen');

        // Metode Pengendalian
        $totalKimia = (float)$optQuery->sum('kimia');
        $totalHayati = (float)$optQuery->sum('hayati');
        $totalEradikasi = (float)$optQuery->sum('eradikasi');
        $totalCaraLain = (float)$optQuery->sum('cara_lain');
        $totalDikendalikan = (float)$optQuery->sum('jumlah_pengendali');

        // Weighted Severity Index (WSI)
        $baseAttack = $totalLksj > 0 ? $totalLksj : max(1.0, $totalLtsj);
        $wsi = round((($totalLksr * 0.25 + $totalLkss * 0.50 + $totalLksb * 0.75 + $totalLksp * 1.00) / $baseAttack) * 100, 1);

        // Top 5 OPT
        $topOpt = OptReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->select('opt', DB::raw('SUM(lksj) as total_lksj'), DB::raw('SUM(ltsj) as total_ltsj'), DB::raw('SUM(waspada) as total_waspada'))
            ->groupBy('opt')
            ->orderByDesc('total_lksj')
            ->limit(5)
            ->get();

        // Top 5 Kecamatan Terdampak
        $topKecamatan = OptReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->select(
                'kecamatan',
                DB::raw('SUM(lksj) as total_lksj'),
                DB::raw('SUM(ltsj) as total_ltsj'),
                DB::raw('SUM(waspada) as total_waspada'),
                DB::raw('SUM(jumlah_pengendali) as terkendali_ha'),
                DB::raw('SUM(lksp) as puso_ha')
            )
            ->groupBy('kecamatan')
            ->orderByDesc('total_lksj')
            ->limit(5)
            ->get();

        // Total Luas Tanam LTT tahun bersangkutan
        $totalLtt = (float)LttReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->sum('luas_tanam_ha');

        $rasioPengendalian = $baseAttack > 0 ? round(($totalDikendalikan / $baseAttack) * 100, 2) : 100;
        $rasioSerangan = $totalLtt > 0 ? round(($baseAttack / $totalLtt) * 100, 2) : 0;

        $dominantOpt = $topOpt->first() ? $topOpt->first()->opt : 'PBP';

        // Tarik Ringkasan Proyeksi Agroklimat 14 Hari Kedepan dari Open-Meteo
        $agroklimatSummary = app(OpenMeteoService::class)->get14DaySummaryForAi();

        // Hitung status kerawanan EWS per kecamatan dengan Composite Risk Index (CRI)
        $districtRisks = [];
        $allKecData = OptReport::where('tahun', $tahun)
            ->when($bulan, fn($q) => $q->where('bulan', $bulan))
            ->select(
                'kecamatan',
                DB::raw('SUM(lksj) as total_lksj'),
                DB::raw('SUM(ltsj) as total_ltsj'),
                DB::raw('SUM(lksp) as total_lksp'),
                DB::raw('SUM(lksb) as total_lksb'),
                DB::raw('SUM(lkss) as total_lkss'),
                DB::raw('SUM(lksr) as total_lksr'),
                DB::raw('SUM(waspada) as total_waspada'),
                DB::raw('SUM(jumlah_pengendali) as total_kendal'),
                DB::raw('SUM(terkendali) as total_sembuh')
            )
            ->groupBy('kecamatan')
            ->get();

        foreach ($allKecData as $k) {
            $nameNorm = strtolower(trim($k->kecamatan));
            $lksj = (float)$k->total_lksj;
            $ltsj = (float)$k->total_ltsj;
            $lksp = (float)$k->total_lksp;
            $lksb = (float)$k->total_lksb;
            $waspada = (float)$k->total_waspada;
            $kendal = (float)$k->total_kendal;
            $ratio = $lksj > 0 ? ($kendal / $lksj) * 100 : 100;

            // Composite Risk Calculation per District
            $cri = 0;
            if ($lksj > 0 || $ltsj > 0) {
                $sevScore = min(100, (($k->total_lksr * 0.25 + $k->total_lkss * 0.50 + $lksb * 0.75 + $lksp * 1.00) / max(1.0, $lksj)) * 100);
                $loadScore = min(100, $lksj * 2.5);
                $deficitScore = max(0, 100 - $ratio);
                $threatScore = min(100, $waspada / 5.0);
                $pusoScore = $lksp > 0 ? min(100, $lksp * 25.0) : 0;

                $cri = round(0.30 * $loadScore + 0.25 * $sevScore + 0.20 * $deficitScore + 0.15 * $threatScore + 0.10 * $pusoScore, 1);
            }

            if ($lksp > 1.0 || $cri >= 70 || ($lksj > 40 && $ratio < 50)) {
                $status = 'danger'; // Merah (Awas / Bahaya Eksplosi)
            } elseif ($cri >= 45 || $lksj > 20 || $waspada > 100) {
                $status = 'alert';  // Oranye (Siaga)
            } elseif ($cri >= 20 || $lksj > 5 || $ratio < 80) {
                $status = 'warning'; // Kuning (Waspada)
            } else {
                $status = 'safe'; // Hijau (Aman)
            }

            $districtRisks[$nameNorm] = [
                'status' => $status,
                'cri' => $cri,
                'lksj' => round($lksj, 2),
                'ltsj' => round($ltsj, 2),
                'lksp' => round($lksp, 2),
                'waspada' => round($waspada, 2),
                'kendal' => round($kendal, 2),
                'ratio' => round($ratio, 1),
            ];
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total_ltt' => $totalLtt,
            'total_ltsj' => $totalLtsj,
            'total_lksj' => $totalLksj,
            'total_ltsp' => $totalLtsp,
            'total_lksp' => $totalLksp,
            'total_lksb' => $totalLksb,
            'total_lkss' => $totalLkss,
            'total_lksr' => $totalLksr,
            'total_waspada' => $totalWaspada,
            'total_terkendali' => $totalTerkendali,
            'total_panen' => $totalPanen,
            'wsi' => $wsi,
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
Analisis data perlindungan tanaman pangan (sesuai standar Juknis POPT Kementan) dan Proyeksi Ramalan Agroklimat 14 Hari berikut:
- Periode Pengamatan: Tahun {$stats['tahun']}" . ($stats['bulan'] ? " Bulan {$stats['bulan']}" : "") . "
- Luas Keadaan Serangan Aktif (Standing Attack / LKSJ): " . number_format($stats['total_lksj'], 2) . " Ha
- Luas Tambah Kasus Baru (LTSJ): " . number_format($stats['total_ltsj'], 2) . " Ha
- Kerusakan Puso (LKSP): " . number_format($stats['total_lksp'], 2) . " Ha (Indeks Keparahan WSI: {$stats['wsi']}%)
- Areal Waspada Terancam: " . number_format($stats['total_waspada'], 2) . " Ha
- Tindakan Pengendalian Lapangan: Kimia {$stats['total_kimia']} Ha, Hayati (APH) {$stats['total_hayati']} Ha, Eradikasi {$stats['total_eradikasi']} Ha, Cara Lain {$stats['total_cara_lain']} Ha
- Total Pengendali: {$stats['total_dikendalikan']} Ha (Rasio Pengendalian: {$stats['rasio_pengendalian']}%, Luas Sembuh Terkendali: {$stats['total_terkendali']} Ha)
- Hama/Penyakit Utama: " . json_encode($stats['top_opt']) . "
- Hotspot Kecamatan Tertinggi: " . json_encode($stats['top_kecamatan']) . "
- PROYEKSI AGROKLIMAT CUACA 14 HARI (OPEN-METEO BANYUWANGI):
{$stats['agroklimat_summary']}

Instruksi Tugas:
1. Tentukan status risiko keseluruhan: 'safe' (Aman), 'warning' (Waspada), 'alert' (Siaga), atau 'danger' (Bahaya / Awas).
2. Buat ringkasan eksekutif (2-3 kalimat lugas) yang memadukan situasi serangan aktif (LKSJ), bentangan areal waspada yang terancam, dan proyeksi cuaca 14 hari ke depan (misal potensi RH tinggi >85% yang mempercepat spora jamur/bakteri atau suhu pemicu lonjakan serangga).
3. Buat 4 poin rekomendasi tindakan mitigasi lapangan yang spesifik, preventif, dan operasional (Lead-Time 7-10 hari) untuk Petugas POPT, PPL & Kelompok Tani:
   - Rekomendasi 1: Tindakan kuratif terpadu pada spot serangan aktif hama dominan.
   - Rekomendasi 2: Tindakan proteksi preventif pada areal WASPADA di sekitarnya sebelum tertular.
   - Rekomendasi 3: Pemilihan Agens Pengendali Hayati (APH) / Musuh Alami spesifik (seperti Beauveria bassiana, Paenibacillus, Trichoderma sp.) disesuaikan dengan kondisi cuaca.
   - Rekomendasi 4: Sanitasi lingkungan, pengaturan tata air, atau gerakan gerdal serentak.

KEMBALIKAN HANYA FORMAT JSON VALID TANPA MARKDOWN BACKTICKS DENGAN SKEMA:
{
  \"risk_level\": \"safe\" | \"warning\" | \"alert\" | \"danger\",
  \"executive_summary\": \"teks ringkasan naratif eksekutif\",
  \"mitigation_recommendations\": [
    \"rekomendasi 1\",
    \"rekomendasi 2\",
    \"rekomendasi 3\",
    \"rekomendasi 4\"
  ]
}";

        $modelsToTry = array_values(array_unique(array_filter([
            'gemini-3.8-flash',
            $this->model,
            'gemini-2.5-flash',
            'gemini-2.0-flash',
        ])));

        $response = null;

        foreach ($modelsToTry as $modelToTry) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelToTry}:generateContent?key={$this->apiKey}";

            $payload = [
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
            ];

            if (str_contains($modelToTry, '2.5') || str_contains($modelToTry, '2.0')) {
                $payload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];
            }

            try {
                $res = Http::withoutVerifying()->timeout(30)->post($url, $payload);
                if ($res->successful()) {
                    $response = $res;
                    break;
                } else {
                    Log::warning("Gemini AI Pest attempt with model {$modelToTry} returned HTTP {$res->status()}: " . substr($res->body(), 0, 300));
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini AI Pest attempt with model {$modelToTry} exception: " . $e->getMessage());
            }
        }

        if ($response && $response->successful()) {
            $json = $response->json();
            $rawText = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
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
        $lksj = $stats['total_lksj'];
        $ltsj = $stats['total_ltsj'];
        $lksp = $stats['total_lksp'];
        $waspada = $stats['total_waspada'];
        $ratio = $stats['rasio_pengendalian'];
        $dominant = $stats['dominant_opt'];
        $wsi = $stats['wsi'];

        $baseAttack = $lksj > 0 ? $lksj : $ltsj;

        if ($lksp > 2.0 || ($baseAttack > 150 && $ratio < 60)) {
            $risk = 'danger';
            $summary = "Peringatan Bahaya Outbreak (Eksplosi): Terdeteksi puso seluas " . number_format($lksp, 2) . " Ha dengan akumulasi serangan aktif mencapai " . number_format($baseAttack, 2) . " Ha yang didominasi oleh {$dominant} (Indeks Keparahan {$wsi}%). Rasio respon pengendalian berada di bawah batas aman ({$ratio}%). Diperlukan intervensi tanggap darurat Brigade Proteksi Tanaman dan Gerdal massal serentak.";
        } elseif ($baseAttack > 50 || $waspada > 500 || $ratio < 75) {
            $risk = 'alert';
            $summary = "Status Siaga EWS: Terdapat eskalasi serangan {$dominant} dengan total luas serangan aktif " . number_format($baseAttack, 2) . " Ha dan bentangan areal waspada mencapai " . number_format($waspada, 2) . " Ha. Diperlukan tindakan pengamanan dini pada zona penyangga untuk membendung perluasan serangan ke hamparan sehat.";
        } elseif ($baseAttack > 15 || $waspada > 100 || $ratio < 85) {
            $risk = 'warning';
            $summary = "Status Waspada: Terdeteksi populasi {$dominant} pada hamparan tanaman dengan luas serangan {$baseAttack} Ha dan areal waspada {$waspada} Ha. Rasio pengendalian saat ini {$ratio}%. Disarankan pemantauan intensif per setengah bulanan terhadap dinamika populasi hama.";
        } else {
            $risk = 'safe';
            $summary = "Kondisi Terkendali & Aman: Populasi hama berada di bawah ambang kendali ekonomi dengan total serangan aktif " . number_format($baseAttack, 2) . " Ha dan tingkat respon pengendalian efektif mencapai {$ratio}%. Penggunaan agens hayati (APH) dan monitoring POPT berjalan optimal.";
        }

        if (!empty($stats['agroklimat_summary']) && str_contains($stats['agroklimat_summary'], 'rawan kelembapan tinggi')) {
            $summary .= " Catatan Agroklimat 14 Hari: Terdeteksi proyeksi hari berkelembapan tinggi (>85%) dan curah hujan intensif di sentra produksi padi yang sangat kondusif bagi spora jamur/bakteri.";
        }

        $recommendations = [
            "Lakukan gerakan pengendalian (Gerdal) secara serentak di titik episentrum {$dominant} menggunakan agens hayati seperti Beauveria bassiana atau Paenibacillus polymyxa.",
            "Berikan perlakuan proteksi preventif pada areal WASPADA seluas " . number_format($waspada, 1) . " Ha dengan penyemprotan agens antagonis sebelum gejala serangan meluas.",
            "Terapkan pengeringan berselang (intermittent irrigation) pada petakan sawah terserang penyakit hawar/blas untuk menurunkan kelembapan mikro kanopi tanaman.",
            "Pasang lampu perangkap (light trap) di pematang hamparan untuk memonitor kepadatan populasi imago dan menekan migrasi hama nokturnal."
        ];

        return [
            'risk_level' => $risk,
            'executive_summary' => $summary,
            'mitigation_recommendations' => $recommendations,
            'district_risks' => $stats['district_risks'],
        ];
    }
}
