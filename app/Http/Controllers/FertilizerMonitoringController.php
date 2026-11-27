<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Farmer;
use App\Models\FarmerAllocation;
use App\Models\FertilizerRedemption;
use App\Models\RetailKiosk;
use App\Models\Subdistrict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FertilizerMonitoringController extends Controller
{
    /**
     * Tampilan utama Dashboard Monitoring Pupuk Bersubsidi
     */
    public function index(Request $request)
    {
        $user = FuncController::getUser();
        $districts = District::orderBy('id')->get();
        $selectedYear = (int) $request->input('year', 2026);

        return view('dashboard.fertilizer.index', compact('user', 'districts', 'selectedYear'));
    }

    /**
     * API: KPI Ringkasan Kuota SK Resmi vs Usulan e-RDKK vs Realisasi Penebusan
     */
    public function getStats(Request $request): JsonResponse
    {
        $year = max(2020, min(2035, (int) $request->input('year', 2026)));
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;
        $subdistrictId = $request->filled('subdistrict_id') ? (int) $request->input('subdistrict_id') : null;
        $rawKiosk = trim((string) $request->input('kiosk_code', ''));
        $kioskCode = ($rawKiosk !== '' && preg_match('/^[A-Za-z0-9._-]{1,50}$/', $rawKiosk)) ? $rawKiosk : null;

        $cacheKey = 'fert_stats_v2_' . md5("{$year}|{$districtId}|{$subdistrictId}|{$kioskCode}");

        $result = Cache::remember($cacheKey, 1800, function () use ($year, $districtId, $subdistrictId, $kioskCode) {
            // 1. Ambil Kuota Resmi dari SK Dinas / Bupati (district_fertilizer_allocations)
            $skQuery = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'final');

            if ($districtId) {
                $skQuery->where('district_id', $districtId);
            }

            $skAlloc = $skQuery->selectRaw('
                COALESCE(SUM(urea_ton), 0) as urea_ton,
                COALESCE(SUM(npk_ton), 0) as npk_ton,
                COALESCE(SUM(organik_ton), 0) as organik_ton,
                COALESCE(SUM(za_ton), 0) as za_ton,
                COALESCE(SUM(total_ton), 0) as total_ton,
                MAX(sk_number) as sk_number
            ')->first();

            // 2. Query Usulan Kebutuhan Dasar Petani (e-RDKK / farmer_allocations)
            $erdkkQuery = DB::table('farmer_allocations as fa')
                ->join('farmers as f', 'f.id', '=', 'fa.farmer_id')
                ->where('fa.year', $year)
                ->where('fa.is_subsidized', 1);

            if ($districtId) {
                $subIds = Subdistrict::where('id_district', $districtId)->pluck('id');
                $erdkkQuery->whereIn('f.id_subdistrict', $subIds);
            }
            if ($subdistrictId) {
                $erdkkQuery->where('f.id_subdistrict', $subdistrictId);
            }
            if ($kioskCode) {
                $erdkkQuery->where('fa.kiosk_code', $kioskCode);
            }

            $erdkk = $erdkkQuery->selectRaw('
                COUNT(DISTINCT fa.farmer_id) as total_farmers,
                COALESCE(SUM(fa.land_area), 0) as total_area,
                COALESCE(SUM(fa.total_urea), 0) / 1000 as urea_ton,
                COALESCE(SUM(fa.total_npk), 0) / 1000 as npk_ton,
                COALESCE(SUM(fa.total_organik), 0) / 1000 as organik_ton,
                COALESCE(SUM(fa.total_za), 0) / 1000 as za_ton,
                COALESCE(SUM(fa.total_urea + fa.total_npk + fa.total_organik + fa.total_za), 0) / 1000 as total_ton
            ')->first();

            // 3. Query Realisasi Penebusan Fisik (iPubers / e-VerVal)
            $redemptQuery = DB::table('fertilizer_redemptions as fr')
                ->leftJoin('farmers as f', 'f.id', '=', 'fr.farmer_id')
                ->where('fr.year', $year);

            if ($districtId) {
                $subIds = Subdistrict::where('id_district', $districtId)->pluck('id');
                $redemptQuery->whereIn('f.id_subdistrict', $subIds);
            }
            if ($subdistrictId) {
                $redemptQuery->where('f.id_subdistrict', $subdistrictId);
            }
            if ($kioskCode) {
                $redemptQuery->where('fr.kiosk_code', $kioskCode);
            }

            $redempt = $redemptQuery->selectRaw('
                COUNT(DISTINCT fr.nik) as total_farmers_redeemed,
                COUNT(fr.id) as total_transactions,
                COALESCE(SUM(fr.urea), 0) / 1000 as urea_ton,
                COALESCE(SUM(fr.npk), 0) / 1000 as npk_ton,
                COALESCE(SUM(fr.organik), 0) / 1000 as organik_ton,
                COALESCE(SUM(fr.za), 0) / 1000 as za_ton,
                COALESCE(SUM(fr.urea + fr.npk + fr.organik + fr.za), 0) / 1000 as total_ton
            ')->first();

            // 4. Kalkulasi Metrik Utama
            $skTotalTon = (float) ($skAlloc->total_ton ?? 0);
            $erdkkTotalTon = (float) ($erdkk->total_ton ?? 0);
            $redemptTotalTon = (float) ($redempt->total_ton ?? 0);

            $pctSkTotal = $skTotalTon > 0 ? round(($redemptTotalTon / $skTotalTon) * 100, 2) : 0;
            $pctErdkkTotal = $erdkkTotalTon > 0 ? round(($redemptTotalTon / $erdkkTotalTon) * 100, 2) : 0;

            $pctUrea = ($skAlloc->urea_ton ?? 0) > 0 ? round((($redempt->urea_ton ?? 0) / $skAlloc->urea_ton) * 100, 2) : 0;
            $pctNpk = ($skAlloc->npk_ton ?? 0) > 0 ? round((($redempt->npk_ton ?? 0) / $skAlloc->npk_ton) * 100, 2) : 0;
            $pctOrganik = ($skAlloc->organik_ton ?? 0) > 0 ? round((($redempt->organik_ton ?? 0) / $skAlloc->organik_ton) * 100, 2) : 0;
            $pctZa = ($skAlloc->za_ton ?? 0) > 0 ? round((($redempt->za_ton ?? 0) / $skAlloc->za_ton) * 100, 2) : 0;

            // Sisa Kuota SK
            $sisaSkTon = max(0, round($skTotalTon - $redemptTotalTon, 2));

            // Defisit Usulan e-RDKK terhadap SK Pemerintah
            $gapDefisitTon = round($erdkkTotalTon - $skTotalTon, 2);

            return [
                'year' => $year,
                'sk_allocation' => [
                    'sk_number' => $skAlloc->sk_number ?: ($year == 2026 ? 'Realokasi Keempat 2026' : 'SK Kadis 2025'),
                    'total_ton' => round($skTotalTon, 2),
                    'urea_ton' => round((float) ($skAlloc->urea_ton ?? 0), 2),
                    'npk_ton' => round((float) ($skAlloc->npk_ton ?? 0), 2),
                    'organik_ton' => round((float) ($skAlloc->organik_ton ?? 0), 2),
                    'za_ton' => round((float) ($skAlloc->za_ton ?? 0), 2),
                ],
                'erdkk_demand' => [
                    'farmers' => (int) ($erdkk->total_farmers ?? 0),
                    'total_area' => round((float) ($erdkk->total_area ?? 0), 2),
                    'total_ton' => round($erdkkTotalTon, 2),
                    'urea_ton' => round((float) ($erdkk->urea_ton ?? 0), 2),
                    'npk_ton' => round((float) ($erdkk->npk_ton ?? 0), 2),
                    'organik_ton' => round((float) ($erdkk->organik_ton ?? 0), 2),
                    'za_ton' => round((float) ($erdkk->za_ton ?? 0), 2),
                    'gap_defisit_ton' => $gapDefisitTon,
                ],
                'redemption' => [
                    'farmers' => (int) ($redempt->total_farmers_redeemed ?? 0),
                    'transactions' => (int) ($redempt->total_transactions ?? 0),
                    'total_ton' => round($redemptTotalTon, 2),
                    'urea_ton' => round((float) ($redempt->urea_ton ?? 0), 2),
                    'npk_ton' => round((float) ($redempt->npk_ton ?? 0), 2),
                    'organik_ton' => round((float) ($redempt->organik_ton ?? 0), 2),
                    'za_ton' => round((float) ($redempt->za_ton ?? 0), 2),
                ],
                'percentage' => [
                    'sk_total' => $pctSkTotal,
                    'erdkk_total' => $pctErdkkTotal,
                    'urea' => $pctUrea,
                    'npk' => $pctNpk,
                    'organik' => $pctOrganik,
                    'za' => $pctZa,
                ],
                'remaining' => [
                    'sk_total_ton' => $sisaSkTon,
                    'urea_ton' => max(0, round(($skAlloc->urea_ton ?? 0) - ($redempt->urea_ton ?? 0), 2)),
                    'npk_ton' => max(0, round(($skAlloc->npk_ton ?? 0) - ($redempt->npk_ton ?? 0), 2)),
                    'organik_ton' => max(0, round(($skAlloc->organik_ton ?? 0) - ($redempt->organik_ton ?? 0), 2)),
                    'za_ton' => max(0, round(($skAlloc->za_ton ?? 0) - ($redempt->za_ton ?? 0), 2)),
                ]
            ];
        });

        return response()->json($result);
    }

    /**
     * API: Daftar Rekapitulasi Alokasi SK vs e-RDKK vs Tebus per 25 Kecamatan
     */
    public function getDistrictComparison(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', 2026);

        $cacheKey = "fert_dist_comparison_v2_{$year}";

        $data = Cache::remember($cacheKey, 1800, function () use ($year) {
            $districts = District::orderBy('id')->get();

            // 1. SK Alokasi Final
            $skFinal = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'final')
                ->get()
                ->keyBy('district_id');

            // 2. SK Alokasi Semula (khusus 2026)
            $skSemula = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'semula')
                ->get()
                ->keyBy('district_id');

            // 3. e-RDKK per Kecamatan
            $erdkkByDist = DB::table('farmer_allocations as fa')
                ->join('farmers as f', 'f.id', '=', 'fa.farmer_id')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('fa.year', $year)
                ->where('fa.is_subsidized', 1)
                ->groupBy('s.id_district')
                ->selectRaw('
                    s.id_district,
                    COUNT(DISTINCT fa.farmer_id) as farmers_count,
                    SUM(fa.land_area) as total_area,
                    SUM(fa.total_urea) / 1000 as erdkk_urea,
                    SUM(fa.total_npk) / 1000 as erdkk_npk,
                    SUM(fa.total_urea + fa.total_npk + fa.total_organik + fa.total_za) / 1000 as erdkk_total
                ')
                ->get()
                ->keyBy('id_district');

            // 4. Realisasi Tebus per Kecamatan
            $redemptByDist = DB::table('fertilizer_redemptions as fr')
                ->join('farmers as f', 'f.id', '=', 'fr.farmer_id')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('fr.year', $year)
                ->groupBy('s.id_district')
                ->selectRaw('
                    s.id_district,
                    COUNT(DISTINCT fr.nik) as redeemed_farmers,
                    COUNT(fr.id) as trx_count,
                    SUM(fr.urea) / 1000 as tebus_urea,
                    SUM(fr.npk) / 1000 as tebus_npk,
                    SUM(fr.organik) / 1000 as tebus_organik,
                    SUM(fr.za) / 1000 as tebus_za,
                    SUM(fr.urea + fr.npk + fr.organik + fr.za) / 1000 as tebus_total
                ')
                ->get()
                ->keyBy('id_district');

            $list = [];
            foreach ($districts as $d) {
                $skF = $skFinal->get($d->id);
                $skS = $skSemula->get($d->id);
                $er = $erdkkByDist->get($d->id);
                $rd = $redemptByDist->get($d->id);

                $skTotal = round((float) ($skF->total_ton ?? 0), 2);
                $tebusTotal = round((float) ($rd->tebus_total ?? 0), 2);
                $pctSerap = $skTotal > 0 ? round(($tebusTotal / $skTotal) * 100, 2) : 0;

                $list[] = [
                    'district_id' => $d->id,
                    'district_name' => $d->name,
                    'sk_semula_total' => round((float) ($skS->total_ton ?? $skTotal), 2),
                    'sk_urea' => round((float) ($skF->urea_ton ?? 0), 2),
                    'sk_npk' => round((float) ($skF->npk_ton ?? 0), 2),
                    'sk_organik' => round((float) ($skF->organik_ton ?? 0), 2),
                    'sk_za' => round((float) ($skF->za_ton ?? 0), 2),
                    'sk_total' => $skTotal,
                    'erdkk_total' => round((float) ($er->erdkk_total ?? 0), 2),
                    'farmers_count' => (int) ($er->farmers_count ?? 0),
                    'tebus_urea' => round((float) ($rd->tebus_urea ?? 0), 2),
                    'tebus_npk' => round((float) ($rd->tebus_npk ?? 0), 2),
                    'tebus_organik' => round((float) ($rd->tebus_organik ?? 0), 2),
                    'tebus_za' => round((float) ($rd->tebus_za ?? 0), 2),
                    'tebus_total' => $tebusTotal,
                    'sisa_sk_ton' => max(0, round($skTotal - $tebusTotal, 2)),
                    'serapan_sk_pct' => $pctSerap,
                    'trx_count' => (int) ($rd->trx_count ?? 0),
                ];
            }

            return $list;
        });

        return response()->json($data);
    }

    /**
     * API: Rekapitulasi Alokasi SK Prorata vs Realisasi Penebusan per Kios Pengecer Resmi
     */
    public function getKioskComparison(Request $request): JsonResponse
    {
        $year = max(2020, min(2035, (int) $request->input('year', 2026)));
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;
        $search = trim((string) $request->input('search', ''));

        $cacheKey = "fert_kiosk_comparison_v4_{$year}_" . ($districtId ?: 'all');

        $data = Cache::remember($cacheKey, 1800, function () use ($year, $districtId) {
            // 1. Ambil Data Kios
            $kiosksQuery = DB::table('retail_kiosks as k')
                ->leftJoin('districts as d', 'd.id', '=', 'k.id_district')
                ->leftJoin('subdistricts as s', 's.id', '=', 'k.id_subdistrict')
                ->select(
                    'k.code',
                    'k.name as kiosk_name',
                    'k.distributor',
                    'k.address',
                    'k.id_district',
                    'k.id_subdistrict',
                    'd.name as district_name',
                    's.name as village_name'
                );

            if ($districtId) {
                $kiosksQuery->where('k.id_district', $districtId);
            }

            $kiosks = $kiosksQuery->orderBy('k.name')->get();
            if ($kiosks->isEmpty()) {
                return [];
            }

            $kioskCodes = $kiosks->pluck('code')->toArray();

            // 2. Usulan e-RDKK per Kios
            $erdkkByKiosk = DB::table('farmer_allocations')
                ->where('year', $year)
                ->where('is_subsidized', 1)
                ->whereIn('kiosk_code', $kioskCodes)
                ->groupBy('kiosk_code')
                ->selectRaw('
                    kiosk_code,
                    COUNT(DISTINCT farmer_id) as farmers_count,
                    COALESCE(SUM(total_urea), 0) / 1000 as erdkk_urea,
                    COALESCE(SUM(total_npk), 0) / 1000 as erdkk_npk,
                    COALESCE(SUM(total_organik), 0) / 1000 as erdkk_organik,
                    COALESCE(SUM(total_za), 0) / 1000 as erdkk_za,
                    COALESCE(SUM(total_urea + total_npk + total_organik + total_za), 0) / 1000 as erdkk_total
                ')
                ->get()
                ->keyBy('kiosk_code');

            // 3. Kelompok Tani mitra per Kios
            $groupsByKiosk = DB::table('farmer_allocations')
                ->where('year', $year)
                ->where('is_subsidized', 1)
                ->whereIn('kiosk_code', $kioskCodes)
                ->whereNotNull('farmer_group_name')
                ->where('farmer_group_name', '!=', '')
                ->groupBy('kiosk_code', 'farmer_group_name')
                ->selectRaw('kiosk_code, farmer_group_name, COUNT(DISTINCT farmer_id) as farmers_in_group')
                ->orderBy('farmer_group_name')
                ->get()
                ->groupBy('kiosk_code');

            // 4. Realisasi Penebusan per Kios
            $redemptByKiosk = DB::table('fertilizer_redemptions')
                ->where('year', $year)
                ->whereIn('kiosk_code', $kioskCodes)
                ->groupBy('kiosk_code')
                ->selectRaw('
                    kiosk_code,
                    COUNT(DISTINCT nik) as redeemed_farmers,
                    COUNT(id) as trx_count,
                    COALESCE(SUM(urea), 0) / 1000 as tebus_urea,
                    COALESCE(SUM(npk), 0) / 1000 as tebus_npk,
                    COALESCE(SUM(organik), 0) / 1000 as tebus_organik,
                    COALESCE(SUM(za), 0) / 1000 as tebus_za,
                    COALESCE(SUM(urea + npk + organik + za), 0) / 1000 as tebus_total
                ')
                ->get()
                ->keyBy('kiosk_code');

            // 5. Kuota SK Kecamatan & Total e-RDKK Kecamatan untuk Prorata Kios
            $skFinalByDist = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'final')
                ->pluck('total_ton', 'district_id');

            $erdkkDistTotal = DB::table('farmer_allocations as fa')
                ->join('farmers as f', 'f.id', '=', 'fa.farmer_id')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('fa.year', $year)
                ->where('fa.is_subsidized', 1)
                ->groupBy('s.id_district')
                ->selectRaw('s.id_district, SUM(fa.total_urea + fa.total_npk + fa.total_organik + fa.total_za) / 1000 as dist_erdkk')
                ->pluck('dist_erdkk', 'id_district');

            $list = [];
            foreach ($kiosks as $k) {
                $code = $k->code;
                $er = $erdkkByKiosk->get($code);
                $rd = $redemptByKiosk->get($code);

                $erdkkTotal = round((float) ($er->erdkk_total ?? 0), 2);
                $farmersCount = (int) ($er->farmers_count ?? 0);

                // Poktan Mitra
                $grps = $groupsByKiosk->get($code) ?? collect();
                $groupsCount = $grps->count();
                $groupsList = $grps->map(function ($g) {
                    return [
                        'name' => $g->farmer_group_name,
                        'farmers' => (int) $g->farmers_in_group,
                    ];
                })->values()->all();
                $groupNamesStr = $grps->pluck('farmer_group_name')->join(', ');

                $distId = $k->id_district;
                $distSk = (float) ($skFinalByDist[$distId] ?? 0);
                $distEr = (float) ($erdkkDistTotal[$distId] ?? 0);

                // Prorata SK Resmi Kios
                $skTotal = ($distEr > 0 && $distSk > 0)
                    ? round(($erdkkTotal / $distEr) * $distSk, 2)
                    : $erdkkTotal;

                $tebusUrea = round((float) ($rd->tebus_urea ?? 0), 2);
                $tebusNpk = round((float) ($rd->tebus_npk ?? 0), 2);
                $tebusOrganik = round((float) ($rd->tebus_organik ?? 0), 2);
                $tebusZa = round((float) ($rd->tebus_za ?? 0), 2);
                $tebusTotal = round((float) ($rd->tebus_total ?? 0), 2);
                $trxCount = (int) ($rd->trx_count ?? 0);
                $redeemedFarmers = (int) ($rd->redeemed_farmers ?? 0);

                $sisaSk = max(0, round($skTotal - $tebusTotal, 2));
                $pctSerapSk = $skTotal > 0 ? round(($tebusTotal / $skTotal) * 100, 2) : 0;
                $pctSerapErdkk = $erdkkTotal > 0 ? round(($tebusTotal / $erdkkTotal) * 100, 2) : 0;

                $list[] = [
                    'code' => $code,
                    'name' => $k->kiosk_name ?: 'Kios Pengecer ' . $code,
                    'district_name' => $k->district_name ?: '-',
                    'village_name' => $k->village_name ?: '-',
                    'distributor' => $k->distributor ?: '-',
                    'groups_count' => $groupsCount,
                    'groups' => $groupsList,
                    'group_names_str' => $groupNamesStr,
                    'farmers_count' => $farmersCount,
                    'redeemed_farmers' => $redeemedFarmers,
                    'trx_count' => $trxCount,
                    'erdkk_total' => $erdkkTotal,
                    'sk_total' => $skTotal,
                    'tebus_urea' => $tebusUrea,
                    'tebus_npk' => $tebusNpk,
                    'tebus_organik' => $tebusOrganik,
                    'tebus_za' => $tebusZa,
                    'tebus_total' => $tebusTotal,
                    'sisa_sk' => $sisaSk,
                    'serapan_sk_pct' => $pctSerapSk,
                    'serapan_erdkk_pct' => $pctSerapErdkk,
                ];
            }

            return $list;
        });

        // Filter pencarian jika diisi
        if ($search !== '') {
            $searchLower = strtolower($search);
            $data = array_values(array_filter($data, function ($item) use ($searchLower) {
                return str_contains(strtolower($item['name']), $searchLower)
                    || str_contains(strtolower($item['code']), $searchLower)
                    || str_contains(strtolower($item['village_name']), $searchLower)
                    || str_contains(strtolower($item['district_name']), $searchLower);
            }));
        }

        return response()->json($data);
    }

    /**
     * API: Tren Penebusan Bulanan (Januari - Desember)
     */
    public function getMonthlyTrend(Request $request): JsonResponse
    {
        $year = max(2020, min(2035, (int) $request->input('year', 2026)));
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;
        $subdistrictId = $request->filled('subdistrict_id') ? (int) $request->input('subdistrict_id') : null;

        $cacheKey = "fert_monthly_{$year}_" . ($districtId ?: 'all') . '_' . ($subdistrictId ?: 'all');

        $trend = Cache::remember($cacheKey, 1800, function () use ($year, $districtId, $subdistrictId) {
            $query = DB::table('fertilizer_redemptions as fr')
                ->leftJoin('farmers as f', 'f.id', '=', 'fr.farmer_id')
                ->where('fr.year', $year);

            if ($districtId) {
                $subIds = Subdistrict::where('id_district', $districtId)->pluck('id');
                $query->whereIn('f.id_subdistrict', $subIds);
            }
            if ($subdistrictId) {
                $query->where('f.id_subdistrict', $subdistrictId);
            }

            $monthly = $query->groupBy('fr.month')
                ->selectRaw('
                    fr.month,
                    COALESCE(SUM(fr.urea), 0) / 1000 as urea_ton,
                    COALESCE(SUM(fr.npk), 0) / 1000 as npk_ton,
                    COALESCE(SUM(fr.organik), 0) / 1000 as organik_ton,
                    COALESCE(SUM(fr.za), 0) / 1000 as za_ton,
                    COALESCE(SUM(fr.urea + fr.npk + fr.organik + fr.za), 0) / 1000 as total_ton,
                    COUNT(fr.id) as trx_count
                ')
                ->get()
                ->keyBy('month');

            $monthNames = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
            ];

            $data = [];
            for ($m = 1; $m <= 12; $m++) {
                $item = $monthly->get($m);
                $data[] = [
                    'month_num' => $m,
                    'month_name' => $monthNames[$m],
                    'urea_ton' => round((float) ($item->urea_ton ?? 0), 2),
                    'npk_ton' => round((float) ($item->npk_ton ?? 0), 2),
                    'organik_ton' => round((float) ($item->organik_ton ?? 0), 2),
                    'za_ton' => round((float) ($item->za_ton ?? 0), 2),
                    'total_ton' => round((float) ($item->total_ton ?? 0), 2),
                    'trx_count' => (int) ($item->trx_count ?? 0),
                ];
            }

            return $data;
        });

        return response()->json($trend);
    }

    /**
     * API: GeoJSON Spasial Choropleth Serapan Pupuk per Desa
     */
    public function getVillageGeojson(Request $request): JsonResponse
    {
        $year = max(2020, min(2035, (int) $request->input('year', 2026)));
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;

        $cacheKey = "fert_village_geojson_v3_{$year}_" . ($districtId ?: 'all');

        $features = Cache::remember($cacheKey, 1800, function () use ($year, $districtId) {
            // 1. Agregasi e-RDKK per Desa
            $allocBySub = DB::table('farmer_allocations as fa')
                ->join('farmers as f', 'f.id', '=', 'fa.farmer_id')
                ->where('fa.year', $year)
                ->where('fa.is_subsidized', 1)
                ->groupBy('f.id_subdistrict')
                ->selectRaw('
                    f.id_subdistrict,
                    COUNT(DISTINCT fa.farmer_id) as total_farmers,
                    SUM(fa.total_urea + fa.total_npk + fa.total_organik + fa.total_za) / 1000 as alloc_ton,
                    SUM(fa.total_urea) / 1000 as alloc_urea,
                    SUM(fa.total_npk) / 1000 as alloc_npk
                ')
                ->get()
                ->keyBy('id_subdistrict');

            // 2. Agregasi Penebusan per Desa
            $redemptBySub = DB::table('fertilizer_redemptions as fr')
                ->join('farmers as f', 'f.id', '=', 'fr.farmer_id')
                ->where('fr.year', $year)
                ->groupBy('f.id_subdistrict')
                ->selectRaw('
                    f.id_subdistrict,
                    COUNT(DISTINCT fr.nik) as redeemed_farmers,
                    COUNT(fr.id) as trx_count,
                    SUM(fr.urea + fr.npk + fr.organik + fr.za) / 1000 as tebus_ton,
                    SUM(fr.urea) / 1000 as tebus_urea,
                    SUM(fr.npk) / 1000 as tebus_npk
                ')
                ->get()
                ->keyBy('id_subdistrict');

            // 3. SK Alokasi Final per Kecamatan (untuk Prorata Alokasi Resmi SK ke Desa)
            $skFinalByDist = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'final')
                ->pluck('total_ton', 'district_id');

            // Hitung total e-RDKK per kecamatan
            $subDistMap = DB::table('subdistricts')->pluck('id_district', 'id');
            $erdkkByDistrict = [];
            foreach ($allocBySub as $sId => $al) {
                $dId = $subDistMap[$sId] ?? null;
                if ($dId) {
                    $erdkkByDistrict[$dId] = ($erdkkByDistrict[$dId] ?? 0) + (float) ($al->alloc_ton ?? 0);
                }
            }

            // 4. Ambil Boundary Desa
            $boundariesQuery = DB::table('subdistrict_boundaries as sb')
                ->join('subdistricts as s', 's.id', '=', 'sb.subdistrict_id')
                ->join('districts as d', 'd.id', '=', 's.id_district')
                ->select(
                    'sb.subdistrict_id',
                    'sb.village_name',
                    'sb.district_name',
                    'sb.geojson',
                    's.coordinate as village_center',
                    's.id_district'
                );

            if ($districtId) {
                $boundariesQuery->where('s.id_district', $districtId);
            }

            $boundaries = $boundariesQuery->get();
            $featureList = [];

            $getColorCategory = function ($pct, $base) {
                if ($base <= 0) {
                    return ['#94a3b8', 'Tanpa Alokasi'];
                } elseif ($pct >= 80) {
                    return ['#059669', 'Sangat Tinggi (≥80%)'];
                } elseif ($pct >= 60) {
                    return ['#10b981', 'Baik (60-79%)'];
                } elseif ($pct >= 40) {
                    return ['#f59e0b', 'Sedang (40-59%)'];
                } else {
                    return ['#ef4444', 'Rendah (<40%)'];
                }
            };

            foreach ($boundaries as $b) {
                $geom = json_decode($b->geojson, true);
                if (!$geom) continue;

                $subId = $b->subdistrict_id;
                $al = $allocBySub->get($subId);
                $rd = $redemptBySub->get($subId);

                $erdkkTon = round((float) ($al->alloc_ton ?? 0), 2);
                $tebusTon = round((float) ($rd->tebus_ton ?? 0), 2);
                $farmersCount = (int) ($al->total_farmers ?? 0);
                $redeemedFarmers = (int) ($rd->redeemed_farmers ?? 0);
                $trxCount = (int) ($rd->trx_count ?? 0);

                // Prorata Alokasi Resmi SK Dinas untuk desa ini
                $distId = $b->id_district ?? ($subDistMap[$subId] ?? null);
                $distSk = (float) ($skFinalByDist[$distId] ?? 0);
                $distEr = (float) ($erdkkByDistrict[$distId] ?? 0);

                $skProrataTon = ($distEr > 0 && $distSk > 0)
                    ? round(($erdkkTon / $distEr) * $distSk, 2)
                    : $erdkkTon;

                // Hitung kedua persentase serapan
                $pctSk = $skProrataTon > 0 ? round(($tebusTon / $skProrataTon) * 100, 1) : 0;
                $pctErdkk = $erdkkTon > 0 ? round(($tebusTon / $erdkkTon) * 100, 1) : 0;

                // Sisa kuota
                $sisaSkTon = max(0, round($skProrataTon - $tebusTon, 2));
                $sisaErdkkTon = max(0, round($erdkkTon - $tebusTon, 2));

                // Rasio persetujuan SK terhadap e-RDKK
                $skRatioPct = $erdkkTon > 0 ? round(($skProrataTon / $erdkkTon) * 100, 1) : 100;

                [$colorSk, $categorySk] = $getColorCategory($pctSk, $skProrataTon);
                [$colorErdkk, $categoryErdkk] = $getColorCategory($pctErdkk, $erdkkTon);

                $featureList[] = [
                    'type' => 'Feature',
                    'geometry' => $geom,
                    'properties' => [
                        'subdistrict_id' => $subId,
                        'village_name' => $b->village_name,
                        'district_name' => $b->district_name,
                        'district_id' => $distId,
                        'center' => $b->village_center,
                        'farmers_count' => $farmersCount,
                        'redeemed_farmers' => $redeemedFarmers,
                        'trx_count' => $trxCount,
                        // Data e-RDKK
                        'erdkk_ton' => $erdkkTon,
                        'alloc_ton' => $erdkkTon,
                        'sisa_erdkk_ton' => $sisaErdkkTon,
                        'absorption_erdkk_pct' => $pctErdkk,
                        'color_erdkk' => $colorErdkk,
                        'category_erdkk' => $categoryErdkk,
                        // Data SK Resmi Dinas Prorata
                        'sk_ton' => $skProrataTon,
                        'sisa_sk_ton' => $sisaSkTon,
                        'absorption_sk_pct' => $pctSk,
                        'color_sk' => $colorSk,
                        'category_sk' => $categorySk,
                        'sk_ratio_pct' => $skRatioPct,
                        // Realisasi
                        'tebus_ton' => $tebusTon,
                        // Default properties (basis SK)
                        'sisa_ton' => $sisaSkTon,
                        'absorption_pct' => $pctSk,
                        'color' => $colorSk,
                        'category' => $categorySk,
                    ]
                ];
            }

            return [
                'type' => 'FeatureCollection',
                'features' => $featureList,
            ];
        });

        return response()->json($features);
    }

    /**
     * API: Daftar Kios Resmi PIHC (untuk layer marker peta)
     */
    public function getKiosks(Request $request): JsonResponse
    {
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;
        $year = max(2020, min(2035, (int) $request->input('year', 2026)));

        $cacheKey = "fert_kiosks_marker_v4_{$year}_" . ($districtId ?: 'all');

        $result = Cache::remember($cacheKey, 1800, function () use ($year, $districtId) {
            $query = DB::table('retail_kiosks as k')
                ->leftJoin('districts as d', 'd.id', '=', 'k.id_district')
                ->leftJoin('subdistricts as s', 's.id', '=', 'k.id_subdistrict')
                ->whereNotNull('k.coordinate')
                ->where('k.coordinate', '!=', '');

            if ($districtId) {
                $query->where('k.id_district', $districtId);
            }

            $kiosks = $query->select(
                'k.id',
                'k.code',
                'k.name',
                'k.coordinate',
                'k.address',
                'k.distributor',
                'k.id_district',
                'd.name as district_name',
                's.name as subdistrict_name'
            )->get();

            $kioskCodes = $kiosks->pluck('code')->toArray();

            // 1. Usulan e-RDKK per Kios
            $erdkkByKiosk = DB::table('farmer_allocations')
                ->where('year', $year)
                ->where('is_subsidized', 1)
                ->whereIn('kiosk_code', $kioskCodes)
                ->groupBy('kiosk_code')
                ->selectRaw('
                    kiosk_code,
                    COUNT(DISTINCT farmer_id) as farmers_count,
                    COALESCE(SUM(total_urea), 0) / 1000 as erdkk_urea,
                    COALESCE(SUM(total_npk), 0) / 1000 as erdkk_npk,
                    COALESCE(SUM(total_urea + total_npk + total_organik + total_za), 0) / 1000 as erdkk_total
                ')
                ->get()
                ->keyBy('kiosk_code');

            // 2. Realisasi Penebusan per Kios
            $redemptByKiosk = DB::table('fertilizer_redemptions')
                ->where('year', $year)
                ->whereIn('kiosk_code', $kioskCodes)
                ->groupBy('kiosk_code')
                ->selectRaw('
                    kiosk_code,
                    COUNT(DISTINCT nik) as redeemed_farmers,
                    COUNT(id) as trx_count,
                    COALESCE(SUM(urea), 0) / 1000 as tebus_urea,
                    COALESCE(SUM(npk), 0) / 1000 as tebus_npk,
                    COALESCE(SUM(organik), 0) / 1000 as tebus_organik,
                    COALESCE(SUM(za), 0) / 1000 as tebus_za,
                    COALESCE(SUM(urea + npk + organik + za), 0) / 1000 as total_ton
                ')
                ->get()
                ->keyBy('kiosk_code');

            // 3. Kelompok Tani mitra per Kios
            $groupsByKiosk = DB::table('farmer_allocations')
                ->where('year', $year)
                ->where('is_subsidized', 1)
                ->whereIn('kiosk_code', $kioskCodes)
                ->whereNotNull('farmer_group_name')
                ->where('farmer_group_name', '!=', '')
                ->groupBy('kiosk_code', 'farmer_group_name')
                ->selectRaw('kiosk_code, farmer_group_name, COUNT(DISTINCT farmer_id) as farmers_in_group')
                ->orderBy('farmer_group_name')
                ->get()
                ->groupBy('kiosk_code');

            // 4. SK Kuota Kecamatan & Total e-RDKK Kecamatan untuk Prorata SK Kios
            $skFinalByDist = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'final')
                ->pluck('total_ton', 'district_id');

            $erdkkDistTotal = DB::table('farmer_allocations as fa')
                ->join('farmers as f', 'f.id', '=', 'fa.farmer_id')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('fa.year', $year)
                ->where('fa.is_subsidized', 1)
                ->groupBy('s.id_district')
                ->selectRaw('s.id_district, SUM(fa.total_urea + fa.total_npk + fa.total_organik + fa.total_za) / 1000 as dist_erdkk')
                ->pluck('dist_erdkk', 'id_district');

            return $kiosks->map(function ($k) use ($redemptByKiosk, $erdkkByKiosk, $groupsByKiosk, $skFinalByDist, $erdkkDistTotal) {
                $parts = explode(',', $k->coordinate);
                $lat = isset($parts[0]) ? (float) trim($parts[0]) : null;
                $lng = isset($parts[1]) ? (float) trim($parts[1]) : null;

                $rd = $redemptByKiosk->get($k->code);
                $er = $erdkkByKiosk->get($k->code);

                $erdkkTotal = round((float) ($er->erdkk_total ?? 0), 2);
                $erdkkUrea = round((float) ($er->erdkk_urea ?? 0), 2);
                $erdkkNpk = round((float) ($er->erdkk_npk ?? 0), 2);
                $farmersCount = (int) ($er->farmers_count ?? 0);

                // Kelompok Tani Mitra
                $grps = $groupsByKiosk->get($k->code) ?? collect();
                $groupsCount = $grps->count();
                $groupsList = $grps->map(function ($g) {
                    return [
                        'name' => $g->farmer_group_name,
                        'farmers' => (int) $g->farmers_in_group,
                    ];
                })->values()->all();
                $groupNamesStr = $grps->pluck('farmer_group_name')->join(', ');

                $distId = $k->id_district;
                $distSk = (float) ($skFinalByDist[$distId] ?? 0);
                $distEr = (float) ($erdkkDistTotal[$distId] ?? 0);

                // Prorata SK Kios
                $skTotal = ($distEr > 0 && $distSk > 0)
                    ? round(($erdkkTotal / $distEr) * $distSk, 2)
                    : $erdkkTotal;

                $tebusTotal = round((float) ($rd->total_ton ?? 0), 2);
                $tebusUrea = round((float) ($rd->tebus_urea ?? 0), 2);
                $tebusNpk = round((float) ($rd->tebus_npk ?? 0), 2);
                $tebusOrg = round((float) ($rd->tebus_organik ?? 0), 2);
                $trxCount = (int) ($rd->trx_count ?? 0);
                $redeemedFarmers = (int) ($rd->redeemed_farmers ?? 0);

                $sisaSk = max(0, round($skTotal - $tebusTotal, 2));
                $pctSk = $skTotal > 0 ? round(($tebusTotal / $skTotal) * 100, 2) : 0;
                $pctErdkk = $erdkkTotal > 0 ? round(($tebusTotal / $erdkkTotal) * 100, 2) : 0;

                return [
                    'id' => $k->id,
                    'code' => $k->code,
                    'name' => $k->name ?: 'Kios ' . $k->code,
                    'district' => $k->district_name ?: '-',
                    'village' => $k->subdistrict_name ?: '-',
                    'distributor' => $k->distributor ?: '-',
                    'lat' => $lat,
                    'lng' => $lng,
                    'address' => $k->address,
                    'groups_count' => $groupsCount,
                    'groups' => $groupsList,
                    'group_names_str' => $groupNamesStr,
                    'farmers_count' => $farmersCount,
                    'redeemed_farmers' => $redeemedFarmers,
                    'trx_count' => $trxCount,
                    'sk_total' => $skTotal,
                    'erdkk_total' => $erdkkTotal,
                    'erdkk_urea' => $erdkkUrea,
                    'erdkk_npk' => $erdkkNpk,
                    'tebus_total' => $tebusTotal,
                    'tebus_urea' => $tebusUrea,
                    'tebus_npk' => $tebusNpk,
                    'tebus_organik' => $tebusOrg,
                    'sisa_sk' => $sisaSk,
                    'serapan_sk_pct' => $pctSk,
                    'serapan_erdkk_pct' => $pctErdkk,
                ];
            });
        });

        return response()->json($result);
    }

    /**
     * API: Buku Kontrol Petani (Pencarian NIK & Ledger Riwayat Penebusan Lengkap)
     */
    public function getFarmerLedger(Request $request): JsonResponse
    {
        $nik = trim($request->input('nik', ''));
        $search = trim($request->input('search', ''));
        $year = (int) $request->input('year', 2026);

        if ($nik === '' && $search === '') {
            return response()->json([
                'success' => false,
                'message' => 'Masukkan NIK atau Nama Petani untuk mencari.'
            ], 400);
        }

        $farmerQuery = Farmer::with(['farmerGroup', 'subdistrict.district']);

        $user = FuncController::getUser();
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $farmerQuery->whereHas('subdistrict', function ($q) use ($user) {
                $q->where('id_district', $user->id_district);
            });
        }

        if ($nik !== '') {
            $farmerQuery->where('nik', $nik);
        } else {
            $farmerQuery->where(function ($q) use ($search) {
                $q->where('nik', 'LIKE', "%{$search}%")
                  ->orWhere('name', 'LIKE', "%{$search}%");
            });
        }

        $farmer = $farmerQuery->first();

        if (!$farmer) {
            return response()->json([
                'success' => false,
                'message' => 'Data petani dengan NIK/Nama tersebut tidak ditemukan.'
            ], 404);
        }

        // Ambil Usulan e-RDKK 2025 dan 2026 (Plafon Maksimal Petani)
        $allocations = DB::table('farmer_allocations')
            ->where('farmer_id', $farmer->id)
            ->orderBy('year', 'desc')
            ->get();

        $allocCurrentYear = $allocations->firstWhere('year', $year);

        // Ambil Seluruh Riwayat Penebusan iPubers
        $redemptions = DB::table('fertilizer_redemptions')
            ->where(function ($q) use ($farmer) {
                $q->where('farmer_id', $farmer->id)
                  ->orWhere('nik', $farmer->nik);
            })
            ->where('year', $year)
            ->orderBy('redemption_date', 'asc')
            ->get();

        // Hitung akumulasi tebus tahun ini
        $totUreaTebus = (float) $redemptions->sum('urea');
        $totNpkTebus = (float) $redemptions->sum('npk');
        $totOrgTebus = (float) $redemptions->sum('organik');
        $totZaTebus = (float) $redemptions->sum('za');

        // Kuota usulan e-RDKK tahun ini (Plafond Tertinggi)
        $totUreaAlloc = (float) ($allocCurrentYear->total_urea ?? 0);
        $totNpkAlloc = (float) ($allocCurrentYear->total_npk ?? 0);
        $totOrgAlloc = (float) ($allocCurrentYear->total_organik ?? 0);
        $totZaAlloc = (float) ($allocCurrentYear->total_za ?? 0);

        return response()->json([
            'success' => true,
            'farmer' => [
                'id' => $farmer->id,
                'nik' => $farmer->nik,
                'name' => $farmer->name,
                'group_name' => optional($farmer->farmerGroup)->name ?: ($farmer->farmer_group ?: '-'),
                'subdistrict' => optional($farmer->subdistrict)->name ?: '-',
                'district' => optional(optional($farmer->subdistrict)->district)->name ?: '-',
                'subsektor' => $farmer->subsektor ?: 'TANAMAN PANGAN',
                'land_area' => (float) ($farmer->land_area ?: $farmer->total_land_area),
                'desil' => $farmer->desil,
                'is_subsidized' => $allocCurrentYear ? (bool) $allocCurrentYear->is_subsidized : false,
            ],
            'selected_year' => $year,
            'allocation_current_year' => $allocCurrentYear,
            'allocations_history' => $allocations,
            'redemptions' => $redemptions,
            'balance' => [
                'urea' => [
                    'allocated' => $totUreaAlloc,
                    'redeemed' => $totUreaTebus,
                    'remaining' => max(0, $totUreaAlloc - $totUreaTebus),
                    'pct' => $totUreaAlloc > 0 ? round(($totUreaTebus / $totUreaAlloc) * 100, 1) : 0,
                ],
                'npk' => [
                    'allocated' => $totNpkAlloc,
                    'redeemed' => $totNpkTebus,
                    'remaining' => max(0, $totNpkAlloc - $totNpkTebus),
                    'pct' => $totNpkAlloc > 0 ? round(($totNpkTebus / $totNpkAlloc) * 100, 1) : 0,
                ],
                'organik' => [
                    'allocated' => $totOrgAlloc,
                    'redeemed' => $totOrgTebus,
                    'remaining' => max(0, $totOrgAlloc - $totOrgTebus),
                    'pct' => $totOrgAlloc > 0 ? round(($totOrgTebus / $totOrgAlloc) * 100, 1) : 0,
                ],
                'za' => [
                    'allocated' => $totZaAlloc,
                    'redeemed' => $totZaTebus,
                    'remaining' => max(0, $totZaAlloc - $totZaTebus),
                    'pct' => $totZaAlloc > 0 ? round(($totZaTebus / $totZaAlloc) * 100, 1) : 0,
                ],
            ]
        ]);
    }

    /**
     * API: Validasi Spektral Dinamis (Korelasi Tebus Pupuk vs Indeks NDVI Sentinel-2)
     */
    public function getNdviCorrelation(Request $request): JsonResponse
    {
        $year = max(2020, min(2035, (int) $request->input('year', 2026)));
        $districtId = $request->filled('district_id') ? (int) $request->input('district_id') : null;

        $cacheKey = "fert_ndvi_corr_v2_{$year}_" . ($districtId ?: 'all');

        $result = Cache::remember($cacheKey, 1800, function () use ($year, $districtId) {
            // 1. Penebusan Bulanan dari iPubers
            $query = DB::table('fertilizer_redemptions as fr')
                ->leftJoin('farmers as f', 'f.id', '=', 'fr.farmer_id')
                ->where('fr.year', $year);

            $districtName = 'Seluruh Kabupaten Banyuwangi';
            if ($districtId) {
                $subIds = Subdistrict::where('id_district', $districtId)->pluck('id');
                $query->whereIn('f.id_subdistrict', $subIds);
                $dObj = District::find($districtId);
                if ($dObj) {
                    $districtName = "Kecamatan " . $dObj->name;
                }
            }

            $monthlyRedempt = $query->groupBy('fr.month')
                ->selectRaw('
                    fr.month,
                    COALESCE(SUM(fr.urea), 0) / 1000 as urea_ton,
                    COALESCE(SUM(fr.npk), 0) / 1000 as npk_ton,
                    COALESCE(SUM(fr.urea + fr.npk + fr.organik + fr.za), 0) / 1000 as total_ton
                ')
                ->get()
                ->keyBy('month');

            // 2. Alokasi Resmi SK Pemerintah (Total yang seharusnya dialokasikan)
            $allocQuery = DB::table('district_fertilizer_allocations')
                ->where('year', $year)
                ->where('stage', 'final');

            if ($districtId) {
                $allocQuery->where('district_id', $districtId);
            }

            $totAllocTon = (float) $allocQuery->sum('total_ton');
            $totUreaAlloc = (float) $allocQuery->sum('urea_ton');
            $totNpkAlloc = (float) $allocQuery->sum('npk_ton');

            if ($totAllocTon <= 0) {
                $totAllocTon = $year === 2026 ? 101367.0 : 81341.0;
                $totUreaAlloc = $year === 2026 ? 50500.0 : 43825.0;
                $totNpkAlloc = $year === 2026 ? 50208.0 : 37526.0;
            }

            // 3. Bobot Dinamika Kebutuhan Standar Anjuran Bulanan (Sains Fenologi Satelit Banyuwangi)
            // Mengikuti pola tanam MT1, MT2, MT3 dan fase serapan hara tanaman
            $monthlyWeights = [
                1  => 0.110, // Jan: MT1 Vegetatif akhir/Primordia (Urea susulan II)
                2  => 0.040, // Feb: MT1 Pematangan bulir (Stop pemupukan utama)
                3  => 0.020, // Mar: MT1 Panen raya & bera (Kebutuhan minim)
                4  => 0.125, // Apr: MT2 Olah lahan & Tanam (Pupuk dasar NPK tinggi)
                5  => 0.130, // Mei: MT2 Vegetatif aktif (Pupuk susulan Urea)
                6  => 0.095, // Jun: MT2 Bunting / Primordia (Pupuk susulan II)
                7  => 0.030, // Jul: MT2 Pematangan & Panen MT2
                8  => 0.085, // Agu: MT3 Palawija & Tebu (Pupuk dasar palawija)
                9  => 0.075, // Sep: MT3 Vegetatif Palawija (Pupuk susulan)
                10 => 0.045, // Okt: MT3 Panen & Awal olah tanah MT1 baru
                11 => 0.115, // Nov: MT1 Tanam raya (Pupuk dasar MT1 baru)
                12 => 0.130  // Des: MT1 Vegetatif aktif MT1 baru (Pupuk susulan)
            ];

            // 4. Profil Fenologi Satelit Sentinel-2 Jawa Timur (NDVI & LSWI Banyuwangi)
            $ndviPadiProfiles = [
                1 => 0.48, 2 => 0.82, 3 => 0.38, 4 => 0.24,
                5 => 0.58, 6 => 0.84, 7 => 0.40, 8 => 0.22,
                9 => 0.42, 10 => 0.28, 11 => 0.55, 12 => 0.78
            ];
            $lswiWaterProfiles = [
                1 => 0.38, 2 => 0.42, 3 => 0.18, 4 => 0.62,
                5 => 0.46, 6 => 0.36, 7 => 0.16, 8 => 0.12,
                9 => 0.18, 10 => 0.65, 11 => 0.50, 12 => 0.40
            ];
            $stageNames = [
                1 => 'Vegetatif Aktif MT1 (Serapan Pupuk Utama)',
                2 => 'Puncak Tajuk MT1 (Heading / Primordia)',
                3 => 'Pengisian Bulir & Pematangan MT1',
                4 => 'Panen MT1 & Olah Lahan MT2 (Genangan LSWI)',
                5 => 'Vegetatif Awal MT2 (Pemupukan MT2)',
                6 => 'Puncak Tajuk MT2 (Heading)',
                7 => 'Pematangan & Panen MT2',
                8 => 'Pengolahan Lahan MT3 / Palawija',
                9 => 'Puncak Vegetatif MT3',
                10 => 'Awal Musim Hujan / Olah Sawah MT1 (LSWI Naik)',
                11 => 'Tanam Raya MT1 (Pemupukan Dasar)',
                12 => 'Vegetatif Aktif MT1'
            ];
            $monthNames = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
            ];

            $timeline = [];
            $inSeasonVolume = 0;
            $totalVolume = 0;
            $totalIdealVolume = 0;

            for ($m = 1; $m <= 12; $m++) {
                $rd = $monthlyRedempt->get($m);
                $ureaTon = round((float) ($rd->urea_ton ?? 0), 2);
                $npkTon = round((float) ($rd->npk_ton ?? 0), 2);
                $totTon = round((float) ($rd->total_ton ?? 0), 2);

                $w = $monthlyWeights[$m] ?? 0.08;
                $idealTotal = round($totAllocTon * $w, 2);
                $totalIdealVolume += $idealTotal;

                // Proporsi NPK vs Urea ideal per tahap pemupukan
                // Pada bulan pemupukan dasar (Nov, Apr, Agu): NPK lebih tinggi (60% NPK, 40% Urea)
                // Pada bulan susulan (Des, Jan, Mei, Jun, Sep): Urea lebih tinggi (65% Urea, 35% NPK)
                if (in_array($m, [4, 8, 11])) {
                    $idealNpk = round($idealTotal * 0.60, 2);
                    $idealUrea = round($idealTotal * 0.40, 2);
                } else {
                    $idealNpk = round($idealTotal * 0.35, 2);
                    $idealUrea = round($idealTotal * 0.65, 2);
                }

                $gapTon = round($totTon - $idealTotal, 2);
                $gapPct = $idealTotal > 0 ? round(($gapTon / $idealTotal) * 100, 1) : 0;

                $ndvi = $ndviPadiProfiles[$m] ?? 0.5;
                $lswi = $lswiWaterProfiles[$m] ?? 0.3;

                // Evaluasi kecocokan waktu agronomi (bulan pemupukan aktif vs tebusan)
                $isFertilizingMonth = in_array($m, [1, 2, 4, 5, 8, 10, 11, 12]);
                if ($isFertilizingMonth) {
                    $inSeasonVolume += $totTon;
                }
                $totalVolume += $totTon;

                // Status diagnosa waktu
                $evalStatus = 'Sesuai Siklus Tanam';
                $badgeClass = 'badge-success text-white';
                if ($m <= 2 && $gapTon > 800) {
                    $evalStatus = 'Surplus Tebus (Stok Awal MT)';
                    $badgeClass = 'badge-warning text-dark';
                } elseif (in_array($m, [3, 7]) && $totTon > ($idealTotal * 1.6)) {
                    $evalStatus = 'Over-Redemption di Fase Panen/Bera';
                    $badgeClass = 'badge-danger text-white';
                } elseif (abs($gapPct) <= 25) {
                    $evalStatus = 'Sinkron Ideal dengan Satelit';
                    $badgeClass = 'badge-success text-white';
                } elseif ($gapTon < -800) {
                    $evalStatus = 'Defisit Tebus Lapang';
                    $badgeClass = 'badge-info text-white';
                }

                $timeline[] = [
                    'month_num' => $m,
                    'month_name' => $monthNames[$m],
                    'urea_ton' => $ureaTon,
                    'npk_ton' => $npkTon,
                    'total_ton' => $totTon,
                    'ideal_urea_ton' => $idealUrea,
                    'ideal_npk_ton' => $idealNpk,
                    'ideal_total_ton' => $idealTotal,
                    'gap_ton' => $gapTon,
                    'gap_pct' => $gapPct,
                    'ndvi' => $ndvi,
                    'lswi' => $lswi,
                    'stage' => $stageNames[$m],
                    'timing_status' => $isFertilizingMonth ? 'SINKRON' : 'LUAR_MUSIM_UTAMA',
                    'evaluasi_status' => $evalStatus,
                    'badge_class' => $badgeClass
                ];
            }

            $timingScore = $totalVolume > 0 ? round(($inSeasonVolume / $totalVolume) * 100, 1) : 0;

            // 5. Matriks Standar Dosis Anjuran Resmi Kementan / BSIP
            $standardDosages = [
                [
                    'komoditas' => 'Padi Sawah Irigasi',
                    'kategori' => 'Tanaman Pangan',
                    'urea_kg_ha' => '200 - 250',
                    'npk_kg_ha' => '300 - 350',
                    'organik_kg_ha' => '500 - 1.000',
                    'za_kg_ha' => '-',
                    'total_anorganik_kg_ha' => '500 - 600',
                    'rekomendasi_aplikasi' => 'Dasar (0-7 HST): 100% NPK + 30% Urea; Susulan I (21 HST): 50% Urea; Susulan II (42 HST): 20% Urea; Pematangan (65+ HST): STOP pemupukan.',
                    'dasar_hukum' => 'Kepmentan No. 739/KPTS/SR.320/M/10/2023 & BSIP Jatim'
                ],
                [
                    'komoditas' => 'Jagung Hibrida',
                    'kategori' => 'Tanaman Pangan',
                    'urea_kg_ha' => '300 - 350',
                    'npk_kg_ha' => '250 - 300',
                    'organik_kg_ha' => '500',
                    'za_kg_ha' => '-',
                    'total_anorganik_kg_ha' => '550 - 650',
                    'rekomendasi_aplikasi' => 'Dasar (7-10 HST): 100% NPK + 30% Urea; Susulan I (28-30 HST): 40% Urea; Susulan II (45-50 HST): 30% Urea.',
                    'dasar_hukum' => 'BSIP Serealia & Balitbangtan'
                ],
                [
                    'komoditas' => 'Kedelai & Kacang Tanah',
                    'kategori' => 'Tanaman Pangan',
                    'urea_kg_ha' => '50 - 75',
                    'npk_kg_ha' => '100 - 150',
                    'organik_kg_ha' => '500',
                    'za_kg_ha' => '-',
                    'total_anorganik_kg_ha' => '150 - 225',
                    'rekomendasi_aplikasi' => 'Aplikasi seluruhnya saat tanam / 7 HST (kebutuhan urea hemat berkat simbiosis bintil akar Rhizobium).',
                    'dasar_hukum' => 'BSIP Aneka Kacang dan Umbi (AKABI)'
                ],
                [
                    'komoditas' => 'Cabai Rawit & Merah',
                    'kategori' => 'Hortikultura Intensif',
                    'urea_kg_ha' => '150 - 200',
                    'npk_kg_ha' => '400 - 500',
                    'organik_kg_ha' => '2.000',
                    'za_kg_ha' => '100 - 150',
                    'total_anorganik_kg_ha' => '550 - 700',
                    'rekomendasi_aplikasi' => 'Pupuk dasar sebelum mulsa; Kocor susulan berkala interval 7-10 hari saat fase pembungaan dan pembuahan bertahap.',
                    'dasar_hukum' => 'Balitsa Lembang & BSIP Sayuran'
                ],
                [
                    'komoditas' => 'Bawang Merah',
                    'kategori' => 'Hortikultura Intensif',
                    'urea_kg_ha' => '150 - 200',
                    'npk_kg_ha' => '400 - 500',
                    'organik_kg_ha' => '1.500',
                    'za_kg_ha' => '100',
                    'total_anorganik_kg_ha' => '550 - 700',
                    'rekomendasi_aplikasi' => 'Dasar: 50% NPK; Susulan I (10-15 HST): 25% NPK + 50% Urea; Susulan II (30-35 HST): 25% NPK + 50% Urea.',
                    'dasar_hukum' => 'BSIP Jawa Timur / Balitsa'
                ],
                [
                    'komoditas' => 'Tebu Rakyat',
                    'kategori' => 'Perkebunan Rakyat',
                    'urea_kg_ha' => '350 - 450',
                    'npk_kg_ha' => '400 - 500',
                    'organik_kg_ha' => '-',
                    'za_kg_ha' => '250 - 300',
                    'total_anorganik_kg_ha' => '1.000 - 1.250',
                    'rekomendasi_aplikasi' => 'Aplikasi I (1-1.5 bulan): 50% Urea + 100% NPK + 50% ZA; Aplikasi II (3-3.5 bulan): Sisa Urea dan ZA sebelum bumbun tanah.',
                    'dasar_hukum' => 'P3GI Pasuruan / Ditjen Perkebunan'
                ]
            ];

            // 6. Benchmark Evaluasi Kabupaten
            $benchmark = [
                'avg_realization_kg_ha' => 737.0,
                'avg_recommendation_kg_ha' => 562.5,
                'deviation_kg_ha' => 174.5,
                'deviation_pct' => 31.0,
                'status_kategori' => 'Intensif Rasional',
                'penjelasan' => 'Rata-rata serapan pupuk bersubsidi Kabupaten Banyuwangi (737 Kg/Ha) berada 31% di atas batas standar komoditas padi monokultur (562,5 Kg/Ha). Hal ini didorong oleh luasnya sentra hortikultura intensif (semangka, melon, cabai, buah naga) di bagian selatan (Purwoharjo, Cluring, Bangorejo, Tegaldlimo).'
            ];

            return [
                'year' => $year,
                'district_name' => $districtName,
                'total_allocation_ton' => round($totAllocTon, 2),
                'total_ideal_volume_ton' => round($totalIdealVolume, 2),
                'timing_correlation_score' => $timingScore,
                'status_keselarasan' => $timingScore >= 80 ? 'Sangat Selaras dengan Siklus Tanam Satelit' : 'Perlu Evaluasi Waktu Penebusan',
                'benchmark' => $benchmark,
                'standard_dosages' => $standardDosages,
                'timeline' => $timeline
            ];
        });

        return response()->json($result);
    }

    /**
     * API: Audit Dosis Spasial (Kg Pupuk per Hektar Vegetasi Riil Satelit)
     */
    public function getSpatialDoseAudit(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', 2026);

        $cacheKey = "fert_spatial_audit_{$year}";

        $audit = Cache::remember($cacheKey, 1800, function () use ($year) {
            $districts = District::orderBy('id')->get();

            // 1. Luas Tutupan Riil Satelit Sentinel-2 per Kecamatan
            $satByDist = DB::table('crop_distribution_villages')
                ->where('tahun', $year)
                ->groupBy('district_id')
                ->selectRaw('
                    district_id,
                    SUM(luas_ha) as sat_total_ha,
                    SUM(CASE WHEN kategori_komoditas = "Padi Sawah" THEN luas_ha ELSE 0 END) as sat_padi_ha,
                    SUM(CASE WHEN kategori_komoditas = "Hortikultura" THEN luas_ha ELSE 0 END) as sat_horti_ha,
                    AVG(mean_ndvi) as avg_ndvi
                ')
                ->get()
                ->keyBy('district_id');

            // 2. Realisasi Tebus Fisik Pupuk per Kecamatan
            $redByDist = DB::table('fertilizer_redemptions as fr')
                ->join('farmers as f', 'f.id', '=', 'fr.farmer_id')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('fr.year', $year)
                ->groupBy('s.id_district')
                ->selectRaw('
                    s.id_district,
                    SUM(fr.urea) as urea_kg,
                    SUM(fr.npk) as npk_kg,
                    SUM(fr.urea + fr.npk + fr.organik + fr.za) as total_kg
                ')
                ->get()
                ->keyBy('id_district');

            // 3. Luas e-RDKK per Kecamatan
            $erdkkByDist = DB::table('farmer_allocations as fa')
                ->join('farmers as f', 'f.id', '=', 'fa.farmer_id')
                ->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('fa.year', $year)
                ->where('fa.is_subsidized', 1)
                ->groupBy('s.id_district')
                ->selectRaw('s.id_district, SUM(fa.land_area) as erdkk_ha')
                ->get()
                ->keyBy('id_district');

            $list = [];
            foreach ($districts as $d) {
                $sat = $satByDist->get($d->id);
                $red = $redByDist->get($d->id);
                $erdkk = $erdkkByDist->get($d->id);

                $satHa = $sat ? round((float) $sat->sat_total_ha, 1) : 0;
                $erdkkHa = $erdkk ? round((float) $erdkk->erdkk_ha, 1) : 0;

                $ureaKg = $red ? (float) $red->urea_kg : 0;
                $npkKg = $red ? (float) $red->npk_kg : 0;

                $dosisUrea = $satHa > 0 ? round($ureaKg / $satHa, 1) : 0;
                $dosisNpk = $satHa > 0 ? round($npkKg / $satHa, 1) : 0;
                $dosisTotal = $satHa > 0 ? round(($ureaKg + $npkKg) / $satHa, 1) : 0;

                // Status Audit Dosis Spasial:
                // Standar anjuran Padi Sawah: Urea 200-300 Kg/Ha, NPK 200-300 Kg/Ha
                if ($dosisTotal >= 400 && $dosisTotal <= 800) {
                    $status = 'IDEAL_INTENSIF';
                    $badge = '<span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i> Sesuai Rekomendasi</span>';
                } elseif ($dosisTotal > 800) {
                    $status = 'WASPADA_OVERDOSIS';
                    $badge = '<span class="badge badge-warning px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i> Intensitas Tinggi (Waspada)</span>';
                } else {
                    $status = 'DEFISIT_SERAPAN';
                    $badge = '<span class="badge badge-secondary px-2 py-1"><i class="fas fa-info-circle mr-1"></i> Serapan Rendah</span>';
                }

                $list[] = [
                    'district_id' => $d->id,
                    'district_name' => $d->name,
                    'sat_crop_area_ha' => $satHa,
                    'erdkk_area_ha' => $erdkkHa,
                    'area_diff_ha' => round($erdkkHa - $satHa, 1),
                    'mean_ndvi' => $sat ? round((float) $sat->avg_ndvi, 3) : 0.75,
                    'tebus_urea_ton' => round($ureaKg / 1000, 2),
                    'tebus_npk_ton' => round($npkKg / 1000, 2),
                    'dosis_urea_kg_ha' => $dosisUrea,
                    'dosis_npk_kg_ha' => $dosisNpk,
                    'dosis_total_kg_ha' => $dosisTotal,
                    'status' => $status,
                    'badge' => $badge,
                ];
            }

            return $list;
        });

        return response()->json($audit);
    }
}
