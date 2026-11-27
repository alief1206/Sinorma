<?php

namespace App\Http\Controllers;

use App\Models\AgroklimatForecast;
use App\Models\AiPestAnalysis;
use App\Models\District;
use App\Models\OptReport;
use App\Services\OpenMeteoService;
use App\Services\PestAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OptReportController extends Controller
{
    /**
     * Tampilkan Halaman Dasbor Modul OPT & Early Warning System (EWS)
     */
    public function index(Request $request)
    {
        $years = OptReport::distinct()->orderByDesc('tahun')->pluck('tahun');
        $opts = OptReport::distinct()->whereNotNull('opt')->where('opt', '!=', '')->orderBy('opt')->pluck('opt');
        $commodities = OptReport::distinct()->whereNotNull('komoditas')->orderBy('komoditas')->pluck('komoditas');
        $districts = District::orderBy('name')->get();

        $selectedYear = $request->get('year', $years->first() ?? date('Y'));
        $selectedOpt = $request->get('opt', '');
        $selectedCommodity = $request->get('commodity', '');
        $selectedDistrict = $request->get('district', '');
        $selectedMonth = $request->get('month', '');
        $selectedPeriode = $request->get('periode', '');

        // Ambil Hasil Analisis AI Terbaru untuk Ditampilkan Awal
        $latestAi = AiPestAnalysis::where('tahun', $selectedYear)
            ->when($selectedMonth, fn($q) => $q->where('bulan', $selectedMonth))
            ->latest()
            ->first();

        // Jika belum ada analisis spesifik tahun/bulan tersebut, fallback ke rekam jejak analisis terkini
        if (!$latestAi) {
            $latestAi = AiPestAnalysis::latest()->first();
        }

        return view('dashboard.opt.index', compact(
            'years',
            'opts',
            'commodities',
            'districts',
            'selectedYear',
            'selectedOpt',
            'selectedCommodity',
            'selectedDistrict',
            'selectedMonth',
            'selectedPeriode',
            'latestAi'
        ));
    }

    /**
     * Endpoint API JSON untuk Filter Dinamis, KPI, Grafik, Peta EWS, dan Titik Sebaran
     */
    public function getData(Request $request)
    {
        $year = $request->get('year');
        $opt = $request->get('opt');
        $commodity = $request->get('commodity');
        $district = $request->get('district');
        $month = $request->get('month');
        $periode = $request->get('periode');

        $query = OptReport::query();

        if ($year) {
            $query->where('tahun', $year);
        }
        if ($opt) {
            $query->where('opt', $opt);
        }
        if ($commodity) {
            $query->where('komoditas', $commodity);
        }
        if ($district) {
            if (is_array($district)) {
                $query->whereIn('kecamatan', array_filter($district));
            } else {
                $distList = array_filter(explode(',', $district));
                if (!empty($distList)) {
                    $query->whereIn('kecamatan', $distList);
                }
            }
        }
        if ($month) {
            $query->where('bulan', $month);
        }
        if ($periode) {
            $query->where('periode', $periode);
        }

        // 1. KPI Cards (Sesuai Juknis POPT 2021)
        $totalLksj = (float)(clone $query)->sum('lksj'); // Luas Keadaan Serangan Aktif
        $totalLtsj = (float)(clone $query)->sum('ltsj'); // Luas Tambah Kasus Baru
        $totalWaspada = (float)(clone $query)->sum('waspada'); // Areal Waspada Terancam
        $totalLksp = (float)(clone $query)->sum('lksp'); // Puso Aktif
        $totalLtsp = (float)(clone $query)->sum('ltsp'); // Puso Baru
        $totalDikendalikan = (float)(clone $query)->sum('jumlah_pengendali');
        $totalTerkendali = (float)(clone $query)->sum('terkendali');

        // Base attack untuk perhitungan rasio
        $baseAttack = $totalLksj > 0 ? $totalLksj : max(0.1, $totalLtsj);
        $controlRatio = $baseAttack > 0 ? round(($totalDikendalikan / $baseAttack) * 100, 1) : 100;

        // Weighted Severity Index (WSI)
        $lksr = (float)(clone $query)->sum('lksr');
        $lkss = (float)(clone $query)->sum('lkss');
        $lksb = (float)(clone $query)->sum('lksb');
        $wsi = $baseAttack > 0 ? round((($lksr * 0.25 + $lkss * 0.50 + $lksb * 0.75 + $totalLksp * 1.00) / $baseAttack) * 100, 1) : 0;

        // OPT Dominan
        $dominantOpt = (clone $query)
            ->select('opt', DB::raw('SUM(lksj) as total_lks'), DB::raw('SUM(ltsj) as total_lts'))
            ->groupBy('opt')
            ->orderByDesc('total_lks')
            ->first();

        // 2. Data Tren Serangan Bulanan (Kasus Baru vs Serangan Aktif vs Pengendalian)
        $monthlyAttack = array_fill(1, 12, 0);
        $monthlyStanding = array_fill(1, 12, 0);
        $monthlyControl = array_fill(1, 12, 0);
        $monthlyRecovered = array_fill(1, 12, 0);

        $monthlyRows = (clone $query)
            ->select(
                'bulan',
                DB::raw('SUM(ltsj) as total_tambah'),
                DB::raw('SUM(lksj) as total_keadaan'),
                DB::raw('SUM(jumlah_pengendali) as total_kendal'),
                DB::raw('SUM(terkendali) as total_sembuh')
            )
            ->groupBy('bulan')
            ->get();

        foreach ($monthlyRows as $row) {
            $b = (int)$row->bulan;
            if ($b >= 1 && $b <= 12) {
                $monthlyAttack[$b] = round((float)$row->total_tambah, 2);
                $monthlyStanding[$b] = round((float)$row->total_keadaan, 2);
                $monthlyControl[$b] = round((float)$row->total_kendal, 2);
                $monthlyRecovered[$b] = round((float)$row->total_sembuh, 2);
            }
        }

        // 3. Top 5 OPT
        $topOptBreakdown = (clone $query)
            ->select('opt', DB::raw('SUM(lksj) as total_lks'), DB::raw('SUM(ltsj) as total_lts'), DB::raw('SUM(waspada) as total_waspada'))
            ->groupBy('opt')
            ->orderByDesc('total_lks')
            ->limit(5)
            ->get()
            ->map(fn($item) => [
                'name' => $item->opt,
                'total' => round((float)($item->total_lks > 0 ? $item->total_lks : $item->total_lts), 2),
                'ltsj' => round((float)$item->total_lts, 2),
                'waspada' => round((float)$item->total_waspada, 2),
            ]);

        // 4. Metode Pengendalian (Kimia, Hayati/APH, Eradikasi, Cara Lain)
        $controlMethods = [
            'Kimia' => round((float)(clone $query)->sum('kimia'), 2),
            'Hayati (APH)' => round((float)(clone $query)->sum('hayati'), 2),
            'Eradikasi' => round((float)(clone $query)->sum('eradikasi'), 2),
            'Cara Lain' => round((float)(clone $query)->sum('cara_lain'), 2),
        ];

        // 5. Data Spasial Tingkat Risiko EWS per Kecamatan (Composite Risk Index)
        $districtMapData = [];
        $districtRows = (clone $query)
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

        foreach ($districtRows as $row) {
            $lksj = (float)$row->total_lksj;
            $ltsj = (float)$row->total_ltsj;
            $lksp = (float)$row->total_lksp;
            $lksb = (float)$row->total_lksb;
            $waspada = (float)$row->total_waspada;
            $kendal = (float)$row->total_kendal;
            $sembuh = (float)$row->total_sembuh;
            $ratio = $lksj > 0 ? ($kendal / $lksj) * 100 : 100;

            // Composite Risk Index (CRI)
            $cri = 0;
            if ($lksj > 0 || $ltsj > 0) {
                $sevScore = min(100, (($row->total_lksr * 0.25 + $row->total_lkss * 0.50 + $lksb * 0.75 + $lksp * 1.00) / max(1.0, $lksj)) * 100);
                $loadScore = min(100, $lksj * 2.5);
                $deficitScore = max(0, 100 - $ratio);
                $threatScore = min(100, $waspada / 5.0);
                $pusoScore = $lksp > 0 ? min(100, $lksp * 25.0) : 0;

                $cri = round(0.30 * $loadScore + 0.25 * $sevScore + 0.20 * $deficitScore + 0.15 * $threatScore + 0.10 * $pusoScore, 1);
            }

            if ($lksp > 1.0 || $cri >= 70 || ($lksj > 40 && $ratio < 50)) {
                $status = 'danger'; // Merah: Awas / Bahaya Eksplosi
            } elseif ($cri >= 45 || $lksj > 20 || $waspada > 100) {
                $status = 'alert';  // Oranye: Siaga
            } elseif ($cri >= 20 || $lksj > 5 || $ratio < 80) {
                $status = 'warning'; // Kuning: Waspada
            } else {
                $status = 'safe'; // Hijau: Aman
            }

            $districtMapData[strtolower(trim($row->kecamatan))] = [
                'status' => $status,
                'cri' => $cri,
                'lksj' => round($lksj, 2),
                'ltsj' => round($ltsj, 2),
                'lksp' => round($lksp, 2),
                'waspada' => round($waspada, 2),
                'kendal' => round($kendal, 2),
                'sembuh' => round($sembuh, 2),
                'ratio' => round($ratio, 1),
            ];
        }

        // 6. Titik Koordinat Pengamatan Riil (Spot Markers)
        $spotPoints = (clone $query)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0)
            ->select(
                'id',
                'latitude as lat',
                'longitude as lng',
                'opt',
                'komoditas',
                'varietas',
                'kecamatan',
                'desa',
                'lksj',
                'ltsj',
                'waspada',
                'jumlah_pengendali',
                'tahun',
                'bulan',
                'periode'
            )
            ->limit(500)
            ->get();

        // 7. Data Tabel Rinci
        $records = (clone $query)
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->orderBy('periode', 'desc')
            ->orderBy('lksj', 'desc')
            ->paginate(15);

        return response()->json([
            'kpi' => [
                'total_lksj' => number_format($totalLksj, 2),
                'total_ltsj' => number_format($totalLtsj, 2),
                'total_waspada' => number_format($totalWaspada, 2),
                'total_lksp' => number_format($totalLksp, 2),
                'total_ltsp' => number_format($totalLtsp, 2),
                'total_kendal' => number_format($totalDikendalikan, 2),
                'total_terkendali' => number_format($totalTerkendali, 2),
                'control_ratio' => $controlRatio,
                'wsi' => $wsi,
                'dominant_opt' => $dominantOpt ? $dominantOpt->opt : '-',
                'dominant_opt_ha' => $dominantOpt ? number_format($dominantOpt->total_lks > 0 ? $dominantOpt->total_lks : $dominantOpt->total_lts, 2) : '0',
            ],
            'chart_monthly' => [
                'serangan' => array_values($monthlyAttack),
                'keadaan' => array_values($monthlyStanding),
                'pengendalian' => array_values($monthlyControl),
                'terkendali' => array_values($monthlyRecovered),
            ],
            'chart_top_opt' => $topOptBreakdown,
            'chart_control_methods' => $controlMethods,
            'map_districts' => $districtMapData,
            'spot_points' => $spotPoints,
            'table' => $records,
        ]);
    }

    /**
     * Endpoint Tombol Manual "Analisis & Sinkronisasi AI Sekarang" (Force Call Trigger)
     */
    public function triggerAi(Request $request, PestAiService $aiService)
    {
        $authUser = $request->user() ?: FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Administrator Kabupaten yang berwenang menjalankan analisis AI.',
            ], 403);
        }

        $year = $request->get('year') ? (int)$request->get('year') : null;
        $month = $request->get('month') ? (int)$request->get('month') : null;

        try {
            $result = $aiService->analyzePeriod($year, $month, 'manual');

            return response()->json([
                'success' => true,
                'message' => 'Analisis AI Berhasil Dijalankan!',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error OptReportController@triggerAi: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menjalankan analisis AI. Silakan coba beberapa saat lagi.',
            ], 500);
        }
    }

    /**
     * Endpoint Sinkronisasi Ramalan Cuaca Agroklimat 14 Hari (Open-Meteo)
     */
    public function syncWeather(Request $request, OpenMeteoService $weatherService)
    {
        $authUser = $request->user() ?: FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Administrator Kabupaten yang berwenang menyinkronkan data cuaca.',
            ], 403);
        }

        try {
            $res = $weatherService->syncDistrictForecasts(14);
            return response()->json($res);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error OptReportController@syncWeather: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menarik data cuaca dari layanan eksternal.'
            ], 500);
        }
    }

    /**
     * Endpoint Data Ramalan Cuaca Agroklimat 14 Hari untuk Peta & Grafik
     */
    public function getWeatherForecast(Request $request)
    {
        $district = $request->get('district');
        $query = AgroklimatForecast::where('subdistrict_id', 0)
            ->whereBetween('tanggal_ramalan', [now()->format('Y-m-d'), now()->addDays(14)->format('Y-m-d')])
            ->orderBy('tanggal_ramalan', 'asc');

        if ($district) {
            if (is_array($district)) {
                $query->whereIn('kecamatan', array_filter($district));
            } else {
                $distList = array_filter(explode(',', $district));
                if (!empty($distList)) {
                    $query->whereIn('kecamatan', $distList);
                }
            }
        }

        $records = $query->get();

        // Agregasi per kecamatan untuk Layer Cuaca di Peta Leaflet
        $weatherMap = [];
        foreach ($records->groupBy('kecamatan') as $kecName => $days) {
            $totalHujan = (float)$days->sum('curah_hujan_mm');
            $avgRh = round((float)$days->avg('kelembapan_rata_persen'), 1);
            $kondusifDays = $days->where('indikator_cuaca_opt', 'kondusif_hama')->count();

            $weatherMap[strtolower(trim($kecName))] = [
                'total_hujan' => round($totalHujan, 1),
                'avg_rh' => $avgRh,
                'is_kondusif' => $kondusifDays > 0,
                'kondusif_days' => $kondusifDays,
            ];
        }

        return response()->json([
            'weather_map' => $weatherMap,
            'forecasts' => $records,
        ]);
    }
}
