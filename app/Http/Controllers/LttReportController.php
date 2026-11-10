<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\LttReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LttReportController extends Controller
{
    /**
     * Tampilkan Halaman Dasbor Modul LTT
     */
    public function index(Request $request)
    {
        $years = LttReport::distinct()->orderByDesc('tahun')->pluck('tahun');
        $commodities = LttReport::distinct()->orderBy('komoditi')->pluck('komoditi');
        $districts = District::orderBy('name')->get();

        $selectedYear = $request->get('year', $years->first() ?? date('Y'));
        $selectedCommodity = $request->get('commodity', '');
        $selectedDistrict = $request->get('district', '');
        $selectedMonth = $request->get('month', '');

        return view('dashboard.ltt.index', compact(
            'years',
            'commodities',
            'districts',
            'selectedYear',
            'selectedCommodity',
            'selectedDistrict',
            'selectedMonth'
        ));
    }

    /**
     * Endpoint API JSON untuk data dinamis, KPI, Grafik, Peta Spasial, dan Tabel
     */
    public function getData(Request $request)
    {
        $year = $request->get('year');
        $commodity = $request->get('commodity');
        $district = $request->get('district');
        $month = $request->get('month');

        $query = LttReport::query();

        if ($year) {
            $query->where('tahun', $year);
        }
        if ($commodity) {
            $query->where('komoditi', $commodity);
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
        $totalLuas = (float)(clone $query)->sum('luas_tanam_ha');

        $dominantCommodity = (clone $query)
            ->select('komoditi', DB::raw('SUM(luas_tanam_ha) as total'))
            ->groupBy('komoditi')
            ->orderByDesc('total')
            ->first();

        $topDistrict = (clone $query)
            ->select('kecamatan', DB::raw('SUM(luas_tanam_ha) as total'))
            ->groupBy('kecamatan')
            ->orderByDesc('total')
            ->first();

        // 2. Data Tren Bulanan (1..12) untuk Chart.js
        $monthlyTrend = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyTrend[$m] = 0;
        }

        $monthlyData = (clone $query)
            ->select('bulan', DB::raw('SUM(luas_tanam_ha) as total'))
            ->groupBy('bulan')
            ->get();

        foreach ($monthlyData as $row) {
            $monthlyTrend[(int)$row->bulan] = round((float)$row->total, 2);
        }

        // 3. Komposisi Komoditas untuk Doughnut Chart
        $commodityBreakdown = (clone $query)
            ->select('komoditi', DB::raw('SUM(luas_tanam_ha) as total'))
            ->groupBy('komoditi')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn($item) => [
                'name' => $item->komoditi,
                'total' => round((float)$item->total, 2)
            ]);

        // 4. Sebaran per Kecamatan untuk Choropleth Peta Leaflet
        $districtMapData = (clone $query)
            ->select('kecamatan', DB::raw('SUM(luas_tanam_ha) as total'))
            ->groupBy('kecamatan')
            ->get()
            ->mapWithKeys(fn($item) => [
                strtolower(trim($item->kecamatan)) => round((float)$item->total, 2)
            ]);

        // 5. Data Tabel Rinci
        $records = (clone $query)
            ->orderBy('periode_bulan', 'desc')
            ->orderBy('kecamatan', 'asc')
            ->paginate(15);

        return response()->json([
            'kpi' => [
                'total_luas_ha' => number_format($totalLuas, 2),
                'total_luas_raw' => $totalLuas,
                'dominant_commodity' => $dominantCommodity ? $dominantCommodity->komoditi : '-',
                'dominant_commodity_ha' => $dominantCommodity ? number_format($dominantCommodity->total, 2) : '0',
                'top_district' => $topDistrict ? $topDistrict->kecamatan : '-',
                'top_district_ha' => $topDistrict ? number_format($topDistrict->total, 2) : '0',
            ],
            'chart_monthly' => array_values($monthlyTrend),
            'chart_commodities' => $commodityBreakdown,
            'map_districts' => $districtMapData,
            'table' => $records,
        ]);
    }
}
