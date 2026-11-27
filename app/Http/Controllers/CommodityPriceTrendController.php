<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommodityPriceTrendController extends Controller
{
    public const SEKTOR_GROUPS = [
        'pertanian' => ['Pupuk Non-Subsidi', 'Padi & Palawija', 'Hortikultura', 'Peternakan'],
        'bapokting' => ['Bapokting Olahan', 'Perikanan', 'Industri & Garam'],
    ];

    public function index()
    {
        $user = FuncController::getUser();

        $meta = Cache::remember('siskaperbapo_meta_v2', 1800, function () {
            $groups = DB::table('commodity_monthly_trends')
                ->select('kelompok')
                ->distinct()
                ->orderBy('kelompok')
                ->pluck('kelompok');

            $commodities = DB::table('commodity_monthly_trends')
                ->select('kategori_kode', 'kategori_nama', 'kelompok', 'komoditas', 'satuan')
                ->distinct()
                ->orderBy('kelompok')
                ->orderBy('kategori_kode')
                ->orderBy('komoditas')
                ->get()
                ->map(function ($c) {
                    $c->sektor = in_array($c->kelompok, self::SEKTOR_GROUPS['pertanian'], true) ? 'pertanian' : 'bapokting';
                    return $c;
                });

            $markets = DB::table('commodity_monthly_trends')
                ->select('pasar_kode', 'pasar_nama')
                ->distinct()
                ->orderByRaw('CAST(pasar_kode AS UNSIGNED) ASC')
                ->get();

            $range = DB::table('commodity_market_prices')
                ->whereNotNull('harga_rp')
                ->where('harga_rp', '>', 0)
                ->selectRaw('MIN(tanggal) as min_date, MAX(tanggal) as max_date, COUNT(*) as total_rows')
                ->first();

            return [
                'sektor_groups' => self::SEKTOR_GROUPS,
                'groups' => $groups,
                'commodities' => $commodities,
                'markets' => $markets,
                'min_date' => $range->min_date ?? null,
                'max_date' => $range->max_date ?? null,
                'total_rows' => (int) ($range->total_rows ?? 0),
            ];
        });

        return view('dashboard.commodity_prices.index', compact('user', 'meta'));
    }

    public function getOverviewStats(Request $request): JsonResponse
    {
        $rawPasar = trim((string) ($request->input('pasar_kode') ?? '0'));
        $pasarKode = preg_match('/^\d{1,6}$/', $rawPasar) ? $rawPasar : '0';

        $data = Cache::remember("siskaperbapo_overview_{$pasarKode}", 1800, function () use ($pasarKode) {
            $latestDate = DB::table('commodity_market_prices')
                ->where('pasar_kode', $pasarKode)
                ->whereNotNull('harga_rp')
                ->where('harga_rp', '>', 0)
                ->max('tanggal');

            if (!$latestDate) {
                return ['latest_date' => null, 'highlights' => []];
            }

            $prevMonthDate = date('Y-m-d', strtotime($latestDate . ' -30 days'));
            $prevYearDate = date('Y-m-d', strtotime($latestDate . ' -365 days'));

            $targets = [
                'Beras Medium',
                'Beras Premium',
                'Cabe Rawit Merah',
                'Bawang Merah',
                'Pupuk Urea Non Subsidi',
                'Pupuk NPK Non Subsidi',
            ];

            $highlights = [];
            foreach ($targets as $kom) {
                $latest = DB::table('commodity_market_prices')
                    ->where('pasar_kode', $pasarKode)
                    ->where('komoditas', $kom)
                    ->where('tanggal', '<=', $latestDate)
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->orderByDesc('tanggal')
                    ->first(['tanggal', 'harga_rp', 'satuan', 'kelompok']);

                if (!$latest) {
                    continue;
                }

                $yoyRow = DB::table('commodity_market_prices')
                    ->where('pasar_kode', $pasarKode)
                    ->where('komoditas', $kom)
                    ->where('tanggal', '<=', $prevYearDate)
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->orderByDesc('tanggal')
                    ->first(['harga_rp']);

                $momRow = DB::table('commodity_market_prices')
                    ->where('pasar_kode', $pasarKode)
                    ->where('komoditas', $kom)
                    ->where('tanggal', '<=', $prevMonthDate)
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->orderByDesc('tanggal')
                    ->first(['harga_rp']);

                $curPrice = (float) $latest->harga_rp;
                $yoyPct = ($yoyRow && $yoyRow->harga_rp > 0)
                    ? round((($curPrice - (float) $yoyRow->harga_rp) / (float) $yoyRow->harga_rp) * 100, 2)
                    : null;
                $momPct = ($momRow && $momRow->harga_rp > 0)
                    ? round((($curPrice - (float) $momRow->harga_rp) / (float) $momRow->harga_rp) * 100, 2)
                    : null;

                $highlights[] = [
                    'komoditas' => $kom,
                    'kelompok' => $latest->kelompok,
                    'satuan' => $latest->satuan,
                    'tanggal' => $latest->tanggal,
                    'harga_rp' => $curPrice,
                    'mom_pct' => $momPct,
                    'yoy_pct' => $yoyPct,
                ];
            }

            return [
                'latest_date' => $latestDate,
                'highlights' => $highlights,
            ];
        });

        return response()->json($data);
    }

    public function getTrendSeries(Request $request): JsonResponse
    {
        $komoditas = trim((string) ($request->input('komoditas') ?? 'Beras Medium')) ?: 'Beras Medium';
        $kelompok = trim((string) ($request->input('kelompok') ?? ''));
        $pasarKode = trim((string) ($request->input('pasar_kode') ?? '0'));
        if ($pasarKode === '') {
            $pasarKode = '0';
        }
        $granularity = trim((string) ($request->input('granularity') ?? 'monthly')) ?: 'monthly'; // daily | weekly | monthly | yearly
        $range = trim((string) ($request->input('range') ?? '5y')) ?: '5y'; // 1w | 1m | 6m | 1y | 3y | 5y
        $compareMode = trim((string) ($request->input('compare_mode') ?? 'markets')) ?: 'markets'; // single | markets | group

        $maxDate = DB::table('commodity_market_prices')
            ->whereNotNull('harga_rp')
            ->where('harga_rp', '>', 0)
            ->max('tanggal') ?: date('Y-m-d');

        $startDate = match ($range) {
            '1w' => date('Y-m-d', strtotime($maxDate . ' -6 days')),
            '1m' => date('Y-m-d', strtotime($maxDate . ' -1 month')),
            '6m' => date('Y-m-d', strtotime($maxDate . ' -6 months')),
            '1y' => date('Y-m-d', strtotime($maxDate . ' -1 year')),
            '3y' => date('Y-m-d', strtotime($maxDate . ' -3 years')),
            default => date('Y-m-d', strtotime($maxDate . ' -5 years')),
        };
        $startMonth = substr($startDate, 0, 7);
        $startYear = (int) substr($startDate, 0, 4);

        $palette = [
            '#059669', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d'
        ];

        $labels = [];
        $datasets = [];

        if ($compareMode === 'group' && $kelompok !== '') {
            // Compare all commodities within selected group at selected market
            if ($granularity === 'daily') {
                $rows = DB::table('commodity_market_prices')
                    ->where('kelompok', $kelompok)
                    ->where('pasar_kode', $pasarKode)
                    ->whereBetween('tanggal', [$startDate, $maxDate])
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->orderBy('tanggal')
                    ->get(['tanggal', 'komoditas', 'harga_rp']);

                $labels = $rows->pluck('tanggal')->unique()->values()->all();
                $byKom = $rows->groupBy('komoditas');
            } elseif ($granularity === 'weekly') {
                $rows = DB::table('commodity_market_prices')
                    ->where('kelompok', $kelompok)
                    ->where('pasar_kode', $pasarKode)
                    ->whereBetween('tanggal', [$startDate, $maxDate])
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->groupByRaw("DATE_FORMAT(tanggal, '%x-W%v'), komoditas")
                    ->orderByRaw('MIN(tanggal) ASC')
                    ->selectRaw("DATE_FORMAT(tanggal, '%x-W%v') as periode, komoditas, ROUND(AVG(harga_rp), 0) as harga_rp")
                    ->get();

                $labels = $rows->pluck('periode')->unique()->values()->all();
                $byKom = $rows->groupBy('komoditas');
            } elseif ($granularity === 'yearly') {
                $rows = DB::table('commodity_monthly_trends')
                    ->where('kelompok', $kelompok)
                    ->where('pasar_kode', $pasarKode)
                    ->where('tahun', '>=', $startYear)
                    ->groupBy('tahun', 'komoditas')
                    ->orderBy('tahun')
                    ->selectRaw('CAST(tahun AS CHAR) as periode, komoditas, ROUND(AVG(harga_rata_rp), 0) as harga_rp')
                    ->get();

                $labels = $rows->pluck('periode')->unique()->values()->all();
                $byKom = $rows->groupBy('komoditas');
            } else {
                $rows = DB::table('commodity_monthly_trends')
                    ->where('kelompok', $kelompok)
                    ->where('pasar_kode', $pasarKode)
                    ->where('periode_bulan', '>=', $startMonth)
                    ->orderBy('periode_bulan')
                    ->get(['periode_bulan as periode', 'komoditas', 'harga_rata_rp as harga_rp']);

                $labels = $rows->pluck('periode')->unique()->values()->all();
                $byKom = $rows->groupBy('komoditas');
            }

            $i = 0;
            foreach ($byKom->take(8) as $komName => $items) {
                $map = [];
                foreach ($items as $it) {
                    $key = $granularity === 'daily' ? $it->tanggal : $it->periode;
                    $map[$key] = (float) $it->harga_rp;
                }
                $series = array_map(fn ($l) => $map[$l] ?? null, $labels);
                $color = $palette[$i % count($palette)];
                $datasets[] = [
                    'label' => $komName,
                    'data' => $series,
                    'borderColor' => $color,
                    'backgroundColor' => 'transparent',
                    'borderWidth' => 2,
                    'pointRadius' => ($granularity === 'daily' && !in_array($range, ['1w', '1m'], true)) ? 0 : 2.5,
                    'spanGaps' => true,
                ];
                $i++;
            }
        } else {
            // Single commodity: either single market + trendline, or compare all 5 markets + Kabupaten avg
            $marketFilter = $compareMode === 'single' ? [$pasarKode] : null;

            if ($granularity === 'daily') {
                $q = DB::table('commodity_market_prices')
                    ->where('komoditas', $komoditas)
                    ->whereBetween('tanggal', [$startDate, $maxDate])
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->orderBy('tanggal');
                if ($marketFilter) {
                    $q->whereIn('pasar_kode', $marketFilter);
                }
                $rows = $q->get(['tanggal', 'pasar_kode', 'pasar_nama', 'harga_rp']);
                $labels = $rows->pluck('tanggal')->unique()->values()->all();
                $byMarket = $rows->groupBy('pasar_kode');
            } elseif ($granularity === 'weekly') {
                $q = DB::table('commodity_market_prices')
                    ->where('komoditas', $komoditas)
                    ->whereBetween('tanggal', [$startDate, $maxDate])
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->groupByRaw("DATE_FORMAT(tanggal, '%x-W%v'), pasar_kode, pasar_nama")
                    ->orderByRaw('MIN(tanggal) ASC')
                    ->selectRaw("DATE_FORMAT(tanggal, '%x-W%v') as periode, pasar_kode, pasar_nama, ROUND(AVG(harga_rp), 0) as harga_rp");
                if ($marketFilter) {
                    $q->whereIn('pasar_kode', $marketFilter);
                }
                $rows = $q->get();
                $labels = $rows->pluck('periode')->unique()->values()->all();
                $byMarket = $rows->groupBy('pasar_kode');
            } elseif ($granularity === 'yearly') {
                $q = DB::table('commodity_monthly_trends')
                    ->where('komoditas', $komoditas)
                    ->where('tahun', '>=', $startYear)
                    ->groupBy('tahun', 'pasar_kode', 'pasar_nama')
                    ->orderBy('tahun')
                    ->selectRaw('CAST(tahun AS CHAR) as periode, pasar_kode, pasar_nama, ROUND(AVG(harga_rata_rp), 0) as harga_rp');
                if ($marketFilter) {
                    $q->whereIn('pasar_kode', $marketFilter);
                }
                $rows = $q->get();
                $labels = $rows->pluck('periode')->unique()->values()->all();
                $byMarket = $rows->groupBy('pasar_kode');
            } else {
                $q = DB::table('commodity_monthly_trends')
                    ->where('komoditas', $komoditas)
                    ->where('periode_bulan', '>=', $startMonth)
                    ->orderBy('periode_bulan');
                if ($marketFilter) {
                    $q->whereIn('pasar_kode', $marketFilter);
                }
                $rows = $q->get(['periode_bulan as periode', 'pasar_kode', 'pasar_nama', 'harga_rata_rp as harga_rp']);
                $labels = $rows->pluck('periode')->unique()->values()->all();
                $byMarket = $rows->groupBy('pasar_kode');
            }

            // Sort markets so 0 (Kabupaten) comes first
            $sortedKeys = $byMarket->keys()->sortBy(fn ($k) => (int) $k)->values();
            $i = 0;
            $primarySeries = null;

            foreach ($sortedKeys as $pCode) {
                $items = $byMarket[$pCode];
                $pName = $items->first()->pasar_nama ?? $pCode;
                $map = [];
                foreach ($items as $it) {
                    $key = $granularity === 'daily' ? $it->tanggal : $it->periode;
                    $map[$key] = (float) $it->harga_rp;
                }
                $series = array_map(fn ($l) => $map[$l] ?? null, $labels);
                if ($pCode === $pasarKode || $primarySeries === null) {
                    $primarySeries = $series;
                }
                $isKab = ($pCode === '0');
                $color = $palette[$i % count($palette)];
                $datasets[] = [
                    'label' => $pName,
                    'data' => $series,
                    'borderColor' => $isKab ? '#064e3b' : $color,
                    'backgroundColor' => $isKab ? 'rgba(16, 185, 129, 0.08)' : 'transparent',
                    'borderWidth' => $isKab ? 3 : 1.75,
                    'pointRadius' => ($granularity === 'daily' && !in_array($range, ['1w', '1m'], true)) ? 0 : ($isKab ? 3 : 2),
                    'fill' => $isKab && $compareMode === 'single',
                    'spanGaps' => true,
                ];
                $i++;
            }

            // Add OLS linear trendline for primary series when points >= 3
            if ($primarySeries && count($labels) >= 3) {
                $trend = $this->computeLinearTrend($primarySeries);
                if ($trend !== null) {
                    $datasets[] = [
                        'label' => 'Garis Tren Linear (OLS)',
                        'data' => $trend['points'],
                        'borderColor' => '#ef4444',
                        'backgroundColor' => 'transparent',
                        'borderWidth' => 2,
                        'borderDash' => [6, 4],
                        'pointRadius' => 0,
                        'fill' => false,
                        'spanGaps' => true,
                    ];
                }
            }
        }

        // Compute summary metrics for selected commodity & pasarKode
        $stats = $this->computeSeriesMetrics($komoditas, $pasarKode, $startDate, $maxDate);

        return response()->json([
            'komoditas' => $komoditas,
            'pasar_kode' => $pasarKode,
            'granularity' => $granularity,
            'range' => $range,
            'start_date' => $startDate,
            'end_date' => $maxDate,
            'labels' => $labels,
            'datasets' => $datasets,
            'metrics' => $stats,
        ]);
    }

    public function getSeasonality(Request $request): JsonResponse
    {
        $komoditas = trim((string) ($request->input('komoditas') ?? 'Beras Medium')) ?: 'Beras Medium';
        $pasarKode = trim((string) ($request->input('pasar_kode') ?? '0'));
        if ($pasarKode === '') {
            $pasarKode = '0';
        }

        $rows = DB::table('commodity_monthly_trends')
            ->where('komoditas', $komoditas)
            ->where('pasar_kode', $pasarKode)
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->selectRaw('bulan, ROUND(AVG(harga_rata_rp), 0) as avg_rp, ROUND(MIN(harga_min_rp), 0) as min_rp, ROUND(MAX(harga_max_rp), 0) as max_rp')
            ->get()
            ->keyBy('bulan');

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $labels = [];
        $avg = [];
        $min = [];
        $max = [];
        foreach ($monthNames as $m => $label) {
            $labels[] = $label;
            $row = $rows->get($m);
            $avg[] = $row ? (float) $row->avg_rp : null;
            $min[] = $row ? (float) $row->min_rp : null;
            $max[] = $row ? (float) $row->max_rp : null;
        }

        return response()->json([
            'labels' => $labels,
            'avg' => $avg,
            'min' => $min,
            'max' => $max,
        ]);
    }

    public function getMarketComparison(Request $request): JsonResponse
    {
        $komoditas = trim((string) ($request->input('komoditas') ?? 'Beras Medium')) ?: 'Beras Medium';

        $latestMonth = DB::table('commodity_monthly_trends')
            ->where('komoditas', $komoditas)
            ->max('periode_bulan');

        $rows = DB::table('commodity_monthly_trends')
            ->where('komoditas', $komoditas)
            ->groupBy('pasar_kode', 'pasar_nama')
            ->orderByRaw('CAST(pasar_kode AS UNSIGNED) ASC')
            ->selectRaw("
                pasar_kode,
                pasar_nama,
                ROUND(AVG(harga_rata_rp), 0) as avg_5y_rp,
                ROUND(MIN(harga_min_rp), 0) as min_5y_rp,
                ROUND(MAX(harga_max_rp), 0) as max_5y_rp,
                ROUND(AVG(CASE WHEN periode_bulan = ? THEN harga_rata_rp ELSE NULL END), 0) as latest_month_rp
            ", [$latestMonth])
            ->get();

        return response()->json([
            'latest_month' => $latestMonth,
            'markets' => $rows,
        ]);
    }

    public function getCommodityTable(Request $request): JsonResponse
    {
        $rawPasar = trim((string) ($request->input('pasar_kode') ?? '0'));
        $pasarKode = preg_match('/^\d{1,6}$/', $rawPasar) ? $rawPasar : '0';
        $sektor = trim((string) ($request->input('sektor') ?? ''));
        $sektor = isset(self::SEKTOR_GROUPS[$sektor]) ? $sektor : '';
        $kelompok = trim((string) ($request->input('kelompok') ?? ''));

        $cacheKey = "siskaperbapo_table_v2_{$pasarKode}_" . md5($sektor . '|' . $kelompok);

        $rows = Cache::remember($cacheKey, 1800, function () use ($pasarKode, $sektor, $kelompok) {
            $latestMonth = DB::table('commodity_monthly_trends')
                ->where('pasar_kode', $pasarKode)
                ->max('periode_bulan');

            if (!$latestMonth) {
                return [];
            }

            $prevMonth = date('Y-m', strtotime($latestMonth . '-01 -1 month'));
            $prevYearMonth = date('Y-m', strtotime($latestMonth . '-01 -1 year'));

            $q = DB::table('commodity_monthly_trends')
                ->where('pasar_kode', $pasarKode);
            if ($sektor !== '' && isset(self::SEKTOR_GROUPS[$sektor])) {
                $q->whereIn('kelompok', self::SEKTOR_GROUPS[$sektor]);
            }
            if ($kelompok !== '') {
                $q->where('kelompok', $kelompok);
            }

            $stats = $q->groupBy('kategori_kode', 'kategori_nama', 'kelompok', 'komoditas', 'satuan')
                ->orderBy('kelompok')
                ->orderBy('kategori_kode')
                ->orderBy('komoditas')
                ->selectRaw("
                    kategori_kode,
                    kategori_nama,
                    kelompok,
                    komoditas,
                    satuan,
                    ROUND(AVG(harga_rata_rp), 0) as avg_5y,
                    ROUND(MIN(harga_min_rp), 0) as min_5y,
                    ROUND(MAX(harga_max_rp), 0) as max_5y,
                    ROUND(STDDEV_POP(harga_rata_rp), 0) as stddev_5y,
                    COUNT(*) as months_count,
                    MAX(CASE WHEN periode_bulan = ? THEN harga_rata_rp ELSE NULL END) as latest_rp,
                    MAX(CASE WHEN periode_bulan = ? THEN harga_rata_rp ELSE NULL END) as prev_month_rp,
                    MAX(CASE WHEN periode_bulan = ? THEN harga_rata_rp ELSE NULL END) as prev_year_rp,
                    MIN(periode_bulan) as first_month,
                    MAX(periode_bulan) as last_month
                ", [$latestMonth, $prevMonth, $prevYearMonth])
                ->get();

            $weeksQuery = DB::table('commodity_market_prices')
                ->where('pasar_kode', $pasarKode)
                ->whereNotNull('harga_rp')
                ->where('harga_rp', '>', 0);
            if ($sektor !== '' && isset(self::SEKTOR_GROUPS[$sektor])) {
                $weeksQuery->whereIn('kelompok', self::SEKTOR_GROUPS[$sektor]);
            }
            if ($kelompok !== '') {
                $weeksQuery->where('kelompok', $kelompok);
            }
            $weeksMap = $weeksQuery->groupBy('komoditas')
                ->selectRaw("komoditas, COUNT(DISTINCT DATE_FORMAT(tanggal, '%x-W%v')) as weeks_count")
                ->pluck('weeks_count', 'komoditas');

            return $stats->map(function ($r) use ($weeksMap) {
                $latest = $r->latest_rp !== null ? (float) $r->latest_rp : null;
                $pm = $r->prev_month_rp !== null ? (float) $r->prev_month_rp : null;
                $py = $r->prev_year_rp !== null ? (float) $r->prev_year_rp : null;
                $avg = (float) $r->avg_5y;
                $sektorName = in_array($r->kelompok, self::SEKTOR_GROUPS['pertanian'], true) ? 'pertanian' : 'bapokting';

                return [
                    'sektor' => $sektorName,
                    'kategori_kode' => $r->kategori_kode,
                    'kategori_nama' => $r->kategori_nama,
                    'kelompok' => $r->kelompok,
                    'komoditas' => $r->komoditas,
                    'satuan' => $r->satuan,
                    'latest_rp' => $latest,
                    'mom_pct' => ($latest && $pm && $pm > 0) ? round((($latest - $pm) / $pm) * 100, 2) : null,
                    'yoy_pct' => ($latest && $py && $py > 0) ? round((($latest - $py) / $py) * 100, 2) : null,
                    'avg_5y' => $avg,
                    'min_5y' => (float) $r->min_5y,
                    'max_5y' => (float) $r->max_5y,
                    'cv_pct' => ($avg > 0 && $r->stddev_5y !== null) ? round(((float) $r->stddev_5y / $avg) * 100, 2) : null,
                    'months_count' => (int) $r->months_count,
                    'weeks_count' => (int) ($weeksMap[$r->komoditas] ?? 0),
                    'period_span' => $r->first_month . ' s/d ' . $r->last_month,
                ];
            })->values();
        });

        return response()->json([
            'pasar_kode' => $pasarKode,
            'sektor' => $sektor,
            'data' => $rows,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $komoditas = trim((string) ($request->input('komoditas') ?? ''));
        $sektor = trim((string) ($request->input('sektor') ?? ''));
        $kelompok = trim((string) ($request->input('kelompok') ?? ''));
        $pasarKode = trim((string) ($request->input('pasar_kode') ?? ''));
        $granularity = trim((string) ($request->input('granularity') ?? 'monthly')) ?: 'monthly';

        $labelGran = match ($granularity) {
            'daily' => 'harian',
            'weekly' => 'mingguan',
            default => 'bulanan',
        };
        $filename = 'siskaperbapo_banyuwangi_' . $labelGran . '_' . date('Ymd') . '.csv';

        return response()->streamDownload(function () use ($komoditas, $sektor, $kelompok, $pasarKode, $granularity) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $sanitizeCsv = function ($val): string {
                $str = (string) ($val ?? '');
                if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
                    return "'" . $str;
                }
                return $str;
            };

            if ($granularity === 'daily') {
                fputcsv($out, ['Tanggal', 'Pasar Kode', 'Pasar Nama', 'Kelompok', 'Kategori', 'Komoditas', 'Satuan', 'Harga (Rp)']);
                $q = DB::table('commodity_market_prices')
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->orderBy('tanggal');
                if ($komoditas !== '') $q->where('komoditas', $komoditas);
                if ($sektor !== '' && isset(self::SEKTOR_GROUPS[$sektor])) $q->whereIn('kelompok', self::SEKTOR_GROUPS[$sektor]);
                if ($kelompok !== '') $q->where('kelompok', $kelompok);
                if ($pasarKode !== '') $q->where('pasar_kode', $pasarKode);

                foreach ($q->cursor() as $r) {
                    fputcsv($out, [$r->tanggal, $sanitizeCsv($r->pasar_kode), $sanitizeCsv($r->pasar_nama), $sanitizeCsv($r->kelompok), $sanitizeCsv($r->kategori_nama), $sanitizeCsv($r->komoditas), $sanitizeCsv($r->satuan), $r->harga_rp]);
                }
            } elseif ($granularity === 'weekly') {
                fputcsv($out, ['Periode Minggu (ISO)', 'Pasar Kode', 'Pasar Nama', 'Kelompok', 'Kategori', 'Komoditas', 'Satuan', 'Rata-rata (Rp)', 'Min (Rp)', 'Max (Rp)', 'Hari Tercatat']);
                $q = DB::table('commodity_market_prices')
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->groupByRaw("DATE_FORMAT(tanggal, '%x-W%v'), pasar_kode, pasar_nama, kelompok, kategori_nama, komoditas, satuan")
                    ->orderByRaw('MIN(tanggal) ASC')
                    ->selectRaw("DATE_FORMAT(tanggal, '%x-W%v') as periode_minggu, pasar_kode, pasar_nama, kelompok, kategori_nama, komoditas, satuan, ROUND(AVG(harga_rp), 0) as harga_rata_rp, ROUND(MIN(harga_rp), 0) as harga_min_rp, ROUND(MAX(harga_rp), 0) as harga_max_rp, COUNT(*) as hari_tercatat");
                if ($komoditas !== '') $q->where('komoditas', $komoditas);
                if ($sektor !== '' && isset(self::SEKTOR_GROUPS[$sektor])) $q->whereIn('kelompok', self::SEKTOR_GROUPS[$sektor]);
                if ($kelompok !== '') $q->where('kelompok', $kelompok);
                if ($pasarKode !== '') $q->where('pasar_kode', $pasarKode);

                foreach ($q->cursor() as $r) {
                    fputcsv($out, [$r->periode_minggu, $sanitizeCsv($r->pasar_kode), $sanitizeCsv($r->pasar_nama), $sanitizeCsv($r->kelompok), $sanitizeCsv($r->kategori_nama), $sanitizeCsv($r->komoditas), $sanitizeCsv($r->satuan), $r->harga_rata_rp, $r->harga_min_rp, $r->harga_max_rp, $r->hari_tercatat]);
                }
            } else {
                fputcsv($out, ['Periode Bulan', 'Pasar Kode', 'Pasar Nama', 'Kelompok', 'Kategori', 'Komoditas', 'Satuan', 'Rata-rata (Rp)', 'Min (Rp)', 'Max (Rp)', 'Hari Tercatat']);
                $q = DB::table('commodity_monthly_trends')->orderBy('periode_bulan');
                if ($komoditas !== '') $q->where('komoditas', $komoditas);
                if ($sektor !== '' && isset(self::SEKTOR_GROUPS[$sektor])) $q->whereIn('kelompok', self::SEKTOR_GROUPS[$sektor]);
                if ($kelompok !== '') $q->where('kelompok', $kelompok);
                if ($pasarKode !== '') $q->where('pasar_kode', $pasarKode);

                foreach ($q->cursor() as $r) {
                    fputcsv($out, [$r->periode_bulan, $sanitizeCsv($r->pasar_kode), $sanitizeCsv($r->pasar_nama), $sanitizeCsv($r->kelompok), $sanitizeCsv($r->kategori_nama), $sanitizeCsv($r->komoditas), $sanitizeCsv($r->satuan), $r->harga_rata_rp, $r->harga_min_rp, $r->harga_max_rp, $r->hari_tercatat]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function syncLatest(Request $request): JsonResponse
    {
        $authUser = $request->user() ?: FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Administrator Kabupaten yang berwenang menjalankan sinkronisasi harga.',
            ], 403);
        }

        @set_time_limit(180);

        $latestDate = DB::table('commodity_market_prices')
            ->whereNotNull('harga_rp')
            ->where('harga_rp', '>', 0)
            ->max('tanggal');

        $defaultDays = 30;
        if ($latestDate) {
            $diff = (int) ceil((time() - strtotime($latestDate)) / 86400);
            $defaultDays = max(14, min(180, $diff + 7));
        }

        $days = max(7, min(180, (int) $request->input('days', $defaultDays)));

        $exitCode = Artisan::call('sinorma:sync-siskaperbapo', [
            '--days' => $days,
            '--refresh' => true,
            '--workers' => 10,
        ]);

        if ($exitCode !== 0) {
            \Illuminate\Support\Facades\Log::error('Gagal sinkronisasi SISKAPERBAPO', ['output' => trim(Artisan::output())]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menarik data terbaru dari SISKAPERBAPO.',
            ], 500);
        }

        Cache::forget('siskaperbapo_meta_v2');

        $range = DB::table('commodity_market_prices')
            ->whereNotNull('harga_rp')
            ->where('harga_rp', '>', 0)
            ->selectRaw('MIN(tanggal) as min_date, MAX(tanggal) as max_date, COUNT(*) as total_rows')
            ->first();

        return response()->json([
            'success' => true,
            'message' => "Sinkronisasi selesai ({$days} hari terakhir ditarik & diperbarui).",
            'min_date' => $range->min_date ?? null,
            'max_date' => $range->max_date ?? null,
            'total_rows' => (int) ($range->total_rows ?? 0),
        ]);
    }

    private function computeLinearTrend(array $values): ?array
    {
        $xs = [];
        $ys = [];
        foreach ($values as $idx => $v) {
            if ($v !== null) {
                $xs[] = (float) $idx;
                $ys[] = (float) $v;
            }
        }
        $n = count($xs);
        if ($n < 3) {
            return null;
        }
        $meanX = array_sum($xs) / $n;
        $meanY = array_sum($ys) / $n;
        $num = 0.0;
        $den = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dx = $xs[$i] - $meanX;
            $num += $dx * ($ys[$i] - $meanY);
            $den += $dx * $dx;
        }
        $slope = $den > 0 ? ($num / $den) : 0.0;
        $intercept = $meanY - $slope * $meanX;

        $points = [];
        for ($idx = 0; $idx < count($values); $idx++) {
            $points[] = round($intercept + $slope * $idx, 0);
        }

        return ['slope' => $slope, 'points' => $points];
    }

    private function computeSeriesMetrics(string $komoditas, string $pasarKode, string $startDate, string $endDate): array
    {
        $agg = DB::table('commodity_market_prices')
            ->where('komoditas', $komoditas)
            ->where('pasar_kode', $pasarKode)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereNotNull('harga_rp')
            ->where('harga_rp', '>', 0)
            ->selectRaw("
                ROUND(AVG(harga_rp), 0) as avg_rp,
                ROUND(MIN(harga_rp), 0) as min_rp,
                ROUND(MAX(harga_rp), 0) as max_rp,
                ROUND(STDDEV_POP(harga_rp), 0) as stddev_rp,
                COUNT(*) as days_count,
                COUNT(DISTINCT DATE_FORMAT(tanggal, '%Y-%m')) as months_count,
                COUNT(DISTINCT DATE_FORMAT(tanggal, '%x-W%v')) as weeks_count
            ")
            ->first();

        $firstRow = DB::table('commodity_market_prices')
            ->where('komoditas', $komoditas)
            ->where('pasar_kode', $pasarKode)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereNotNull('harga_rp')
            ->where('harga_rp', '>', 0)
            ->orderBy('tanggal')
            ->first(['tanggal', 'harga_rp', 'satuan']);

        $lastRow = DB::table('commodity_market_prices')
            ->where('komoditas', $komoditas)
            ->where('pasar_kode', $pasarKode)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereNotNull('harga_rp')
            ->where('harga_rp', '>', 0)
            ->orderByDesc('tanggal')
            ->first(['tanggal', 'harga_rp', 'satuan']);

        $avg = (float) ($agg->avg_rp ?? 0);
        $firstPrice = $firstRow ? (float) $firstRow->harga_rp : null;
        $lastPrice = $lastRow ? (float) $lastRow->harga_rp : null;
        $growthPct = ($firstPrice && $lastPrice && $firstPrice > 0)
            ? round((($lastPrice - $firstPrice) / $firstPrice) * 100, 2)
            : null;
        $cvPct = ($avg > 0 && $agg->stddev_rp !== null)
            ? round(((float) $agg->stddev_rp / $avg) * 100, 2)
            : null;

        return [
            'satuan' => $lastRow->satuan ?? ($firstRow->satuan ?? 'kg'),
            'latest_date' => $lastRow->tanggal ?? null,
            'latest_rp' => $lastPrice,
            'earliest_date' => $firstRow->tanggal ?? null,
            'earliest_rp' => $firstPrice,
            'avg_rp' => $avg,
            'min_rp' => (float) ($agg->min_rp ?? 0),
            'max_rp' => (float) ($agg->max_rp ?? 0),
            'cv_pct' => $cvPct,
            'growth_pct' => $growthPct,
            'days_count' => (int) ($agg->days_count ?? 0),
            'months_count' => (int) ($agg->months_count ?? 0),
            'weeks_count' => (int) ($agg->weeks_count ?? 0),
        ];
    }
}
