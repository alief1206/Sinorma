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

        // Ambil Hasil Analisis AI Terbaru untuk Ditampilkan Awal
        $latestAi = AiPestAnalysis::where('tahun', $selectedYear)
            ->when($selectedMonth, fn($q) => $q->where('bulan', $selectedMonth))
            ->latest()
            ->first();

        // Jika belum ada analisis tersimpan, panggil analisis awal (dengan fallback cerdas)
        if (!$latestAi) {
            $service = app(PestAiService::class);
            $aiData = $service->analyzePeriod((int)$selectedYear, $selectedMonth ? (int)$selectedMonth : null, 'cron');
            $latestAi = AiPestAnalysis::find($aiData['id'] ?? null);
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
            'latestAi'
        ));
    }

    /**
     * Endpoint API JSON untuk Filter Dinamis, KPI, Grafik, dan Peta EWS
     */
    public function getData(Request $request)
    {
        $year = $request->get('year');
        $opt = $request->get('opt');
        $commodity = $request->get('commodity');
        $district = $request->get('district');
        $month = $request->get('month');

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

        // 1. KPI Cards
        $totalLtsj = (float)(clone $query)->sum('ltsj');
        $totalLtsp = (float)(clone $query)->sum('ltsp');
        $totalDikendalikan = (float)(clone $query)->sum('jumlah_pengendali');
        $controlRatio = $totalLtsj > 0 ? round(($totalDikendalikan / $totalLtsj) * 100, 1) : 100;

        $dominantOpt = (clone $query)
            ->select('opt', DB::raw('SUM(ltsj) as total'))
            ->groupBy('opt')
            ->orderByDesc('total')
            ->first();

        // 2. Data Tren Serangan Bulanan
        $monthlyAttack = array_fill(1, 12, 0);
        $monthlyControl = array_fill(1, 12, 0);

        $monthlyRows = (clone $query)
            ->select('bulan', DB::raw('SUM(ltsj) as total_serang'), DB::raw('SUM(jumlah_pengendali) as total_kendal'))
            ->groupBy('bulan')
            ->get();

        foreach ($monthlyRows as $row) {
            $b = (int)$row->bulan;
            if ($b >= 1 && $b <= 12) {
                $monthlyAttack[$b] = round((float)$row->total_serang, 2);
                $monthlyControl[$b] = round((float)$row->total_kendal, 2);
            }
        }

        // 3. Top 5 OPT
        $topOptBreakdown = (clone $query)
            ->select('opt', DB::raw('SUM(ltsj) as total'))
            ->groupBy('opt')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn($item) => [
                'name' => $item->opt,
                'total' => round((float)$item->total, 2)
            ]);

        // 4. Metode Pengendalian (Kimia, Hayati, Eradikasi, Cara Lain)
        $controlMethods = [
            'Kimia' => round((float)(clone $query)->sum('kimia'), 2),
            'Hayati (APH)' => round((float)(clone $query)->sum('hayati'), 2),
            'Eradikasi' => round((float)(clone $query)->sum('eradikasi'), 2),
            'Cara Lain' => round((float)(clone $query)->sum('cara_lain'), 2),
        ];

        // 5. Data Spasial Tingkat Risiko per Kecamatan untuk Peta EWS
        $districtMapData = [];
        $districtRows = (clone $query)
            ->select(
                'kecamatan',
                DB::raw('SUM(ltsj) as total_ltsj'),
                DB::raw('SUM(ltsp) as total_ltsp'),
                DB::raw('SUM(jumlah_pengendali) as total_kendal')
            )
            ->groupBy('kecamatan')
            ->get();

        foreach ($districtRows as $row) {
            $ltsj = (float)$row->total_ltsj;
            $ltsp = (float)$row->total_ltsp;
            $kendal = (float)$row->total_kendal;
            $ratio = $ltsj > 0 ? ($kendal / $ltsj) * 100 : 100;

            if ($ltsp > 1.0 || ($ltsj > 50 && $ratio < 60)) {
                $status = 'danger'; // Merah
            } elseif ($ltsj > 20 || $ratio < 80) {
                $status = 'warning'; // Kuning
            } else {
                $status = 'safe'; // Hijau
            }

            $districtMapData[strtolower(trim($row->kecamatan))] = [
                'status' => $status,
                'ltsj' => round($ltsj, 2),
                'ltsp' => round($ltsp, 2),
                'kendal' => round($kendal, 2),
                'ratio' => round($ratio, 1),
            ];
        }

        // 6. Data Tabel Rinci
        $records = (clone $query)
            ->orderBy('tahun', 'desc')
            ->orderBy('bulan', 'desc')
            ->orderBy('ltsj', 'desc')
            ->paginate(15);

        return response()->json([
            'kpi' => [
                'total_ltsj' => number_format($totalLtsj, 2),
                'total_ltsp' => number_format($totalLtsp, 2),
                'total_kendal' => number_format($totalDikendalikan, 2),
                'control_ratio' => $controlRatio,
                'dominant_opt' => $dominantOpt ? $dominantOpt->opt : '-',
                'dominant_opt_ha' => $dominantOpt ? number_format($dominantOpt->total, 2) : '0',
            ],
            'chart_monthly' => [
                'serangan' => array_values($monthlyAttack),
                'pengendalian' => array_values($monthlyControl),
            ],
            'chart_top_opt' => $topOptBreakdown,
            'chart_control_methods' => $controlMethods,
            'map_districts' => $districtMapData,
            'table' => $records,
        ]);
    }

    /**
     * Endpoint Tombol Manual "Analisis & Sinkronisasi AI Sekarang" (Force Call Trigger)
     */
    public function triggerAi(Request $request, PestAiService $aiService)
    {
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
            return response()->json([
                'success' => false,
                'message' => 'Gagal menjalankan analisis AI: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Endpoint Sinkronisasi Ramalan Cuaca Agroklimat 14 Hari (Open-Meteo)
     */
    public function syncWeather(OpenMeteoService $weatherService)
    {
        try {
            $res = $weatherService->syncDistrictForecasts(14);
            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menarik data cuaca: ' . $e->getMessage()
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
