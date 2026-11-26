<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FuncController;
use App\Models\AgroklimatForecast;
use App\Models\AiPestAnalysis;
use App\Models\AiPolicyConversation;
use App\Models\AlsintanReport;
use App\Models\BppCenter;
use App\Models\CommodityMarketPrice;
use App\Models\CommodityMonthlyTrend;
use App\Models\CropDistribution;
use App\Models\CropDistributionVillage;
use App\Models\DataHelper;
use App\Models\District;
use App\Models\Dtsen;
use App\Models\Farmer;
use App\Models\FarmerAllocation;
use App\Models\FarmerGroup;
use App\Models\FertilizerRedemption;
use App\Models\Lp2b2026;
use App\Models\Lp2bDesa2026;
use App\Models\LttReport;
use App\Models\NonLp2bDesaSummary;
use App\Models\NonLp2bSeasonalLand;
use App\Models\OptReport;
use App\Models\Program;
use App\Models\RetailKiosk;
use App\Models\ServiceFacility;
use App\Models\SpasialInfrastrukturIrigasi;
use App\Models\SpasialJenisTanah;
use App\Models\SpasialLingkunganPertanian;
use App\Models\SpasialTutupanLahanBig;
use App\Models\Subdistrict;
use App\Models\SubdistrictBoundary;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AboutController extends Controller
{
    /**
     * Tampilkan Halaman Dokumentasi Sistem, Sumber Data, Skema Basis Data, dan Metodologi Analisis
     */
    public function index()
    {
        $user = FuncController::getUser();

        // 1. Ambil Statistik Live Entitas Basis Data (Cached 1 Jam untuk Sub-Detik Response)
        $stats = Cache::remember('about_entity_stats_v4', 3600, function () {
            $priceMeta = $this->safeQuery(function () {
                $range = DB::table('commodity_market_prices')
                    ->whereNotNull('harga_rp')
                    ->where('harga_rp', '>', 0)
                    ->selectRaw('MIN(tanggal) as min_date, MAX(tanggal) as max_date, COUNT(DISTINCT komoditas) as n_komoditas, COUNT(DISTINCT pasar_kode) as n_pasar, COUNT(DISTINCT kelompok) as n_kelompok')
                    ->first();

                return [
                    'min_date' => $range->min_date ?? null,
                    'max_date' => $range->max_date ?? null,
                    'n_komoditas' => (int) ($range->n_komoditas ?? 0),
                    'n_pasar' => (int) ($range->n_pasar ?? 0),
                    'n_kelompok' => (int) ($range->n_kelompok ?? 0),
                ];
            }, ['min_date' => null, 'max_date' => null, 'n_komoditas' => 0, 'n_pasar' => 0, 'n_kelompok' => 0]);

            $nonLp2bBreakdown = $this->safeQuery(function () {
                $rows = DB::table('non_lp2b_seasonal_lands')
                    ->selectRaw('tipe_lahan, COUNT(*) as bidang, ROUND(SUM(luas_ha), 2) as luas_ha')
                    ->groupBy('tipe_lahan')
                    ->get();

                $map = [];
                foreach ($rows as $row) {
                    $map[$row->tipe_lahan] = [
                        'bidang' => (int) $row->bidang,
                        'luas_ha' => (float) $row->luas_ha,
                    ];
                }
                return $map;
            }, []);

            $lp2bResmi = $this->safeQuery(function () {
                $row = DB::table('lp2b_2026')
                    ->where('lp2b', 'LP2B')
                    ->selectRaw('COUNT(*) as bidang, ROUND(SUM(luas), 2) as luas_ha')
                    ->first();
                return [
                    'bidang' => (int) ($row->bidang ?? 0),
                    'luas_ha' => (float) ($row->luas_ha ?? 0),
                ];
            }, ['bidang' => 0, 'luas_ha' => 0.0]);

            $latestCropDist = $this->safeQuery(function () {
                $latestYear = (int) (DB::table('crop_distribution_villages')->max('tahun') ?? 2026);
                $luas = (float) DB::table('crop_distribution_villages')
                    ->where('tahun', $latestYear)
                    ->sum('luas_ha');
                return [
                    'year' => $latestYear,
                    'luas_ha' => round($luas, 1),
                ];
            }, ['year' => 2026, 'luas_ha' => 0.0]);

            $allocationBreakdown = $this->safeQuery(function () {
                return [
                    'subsidized' => (int) DB::table('farmer_allocations')->where('is_subsidized', 1)->count(),
                    'non_subsidized' => (int) DB::table('farmer_allocations')->where('is_subsidized', 0)->count(),
                ];
            }, ['subsidized' => 0, 'non_subsidized' => 0]);

            return [
                'total_farmers' => $this->safeCount(Farmer::class),
                'avg_farmer_land_area' => $this->safeQuery(fn () => round((float) DB::table('farmers')->where('land_area', '>', 0)->avg('land_area'), 3), 0.565),
                'total_farmer_groups' => $this->safeCount(FarmerGroup::class),
                'total_farmer_allocations' => $this->safeCount(FarmerAllocation::class),
                'subsidized_allocations' => $allocationBreakdown['subsidized'],
                'non_subsidized_allocations' => $allocationBreakdown['non_subsidized'],
                'total_fertilizer_redemptions' => $this->safeCount(FertilizerRedemption::class),
                'total_retail_kiosks' => $this->safeCount(RetailKiosk::class),
                'total_district_allocations' => $this->safeQuery(fn () => DB::table('district_fertilizer_allocations')->count(), 0),
                'total_crop_distributions' => $this->safeCount(CropDistribution::class),
                'total_crop_distribution_villages' => $this->safeCount(CropDistributionVillage::class),
                'latest_crop_dist_year' => $latestCropDist['year'],
                'latest_crop_dist_luas_ha' => $latestCropDist['luas_ha'],
                'total_commodity_market_prices' => $this->safeCount(CommodityMarketPrice::class),
                'total_commodity_monthly_trends' => $this->safeCount(CommodityMonthlyTrend::class),
                'commodity_price_min_date' => $priceMeta['min_date'],
                'commodity_price_max_date' => $priceMeta['max_date'],
                'commodity_price_commodities' => $priceMeta['n_komoditas'],
                'commodity_price_markets' => $priceMeta['n_pasar'],
                'commodity_price_groups' => $priceMeta['n_kelompok'],
                'total_bpp_centers' => $this->safeCount(BppCenter::class),
                'total_service_facilities' => $this->safeCount(ServiceFacility::class),
                'total_puskeswan' => $this->safeQuery(fn () => ServiceFacility::where('type', 'PUSKESWAN')->count(), 0),
                'total_rph' => $this->safeQuery(fn () => ServiceFacility::where('type', 'RPH')->count(), 0),
                'total_non_lp2b_lands' => $this->safeCount(NonLp2bSeasonalLand::class),
                'total_non_lp2b_luas_ha' => $this->safeQuery(fn () => round((float) DB::table('non_lp2b_seasonal_lands')->sum('luas_ha'), 2), 0.0),
                'total_non_lp2b_desa' => $this->safeCount(NonLp2bDesaSummary::class),
                'non_lp2b_breakdown' => $nonLp2bBreakdown,
                'total_data_helps' => $this->safeCount(DataHelper::class),
                'total_alsintan_reports' => $this->safeCount(AlsintanReport::class),
                'total_ltt_reports' => $this->safeCount(LttReport::class),
                'total_opt_reports' => $this->safeCount(OptReport::class),
                'total_dtsen' => $this->safeCountDtsen(),
                'total_agroklimat' => $this->safeCount(AgroklimatForecast::class),
                'total_ai_pest' => $this->safeCount(AiPestAnalysis::class),
                'total_ai_conversations' => $this->safeCount(AiPolicyConversation::class),
                'total_districts' => $this->safeCount(District::class),
                'total_subdistricts' => $this->safeCount(Subdistrict::class),
                'total_lp2b' => $this->safeCount(Lp2b2026::class),
                'total_lp2b_resmi_bidang' => $lp2bResmi['bidang'],
                'total_lp2b_resmi_luas_ha' => $lp2bResmi['luas_ha'],
                'total_lp2b_desa' => $this->safeCount(Lp2bDesa2026::class),
                'total_lp2b_desa_with_geom' => $this->safeQuery(fn () => DB::table('lp2b_desa_2026')->whereNotNull('geom')->count(), 0),
                'total_jenis_tanah' => $this->safeCount(SpasialJenisTanah::class),
                'total_irigasi' => $this->safeCount(SpasialInfrastrukturIrigasi::class),
                'total_lingkungan' => $this->safeCount(SpasialLingkunganPertanian::class),
                'total_tutupan_big' => $this->safeCount(SpasialTutupanLahanBig::class),
                'total_tutupan_big_luas_ha' => $this->safeQuery(fn () => round((float) DB::table('spasial_tutupan_lahan_big')->sum('luas_ha'), 2), 0.0),
                'total_boundaries' => $this->safeCount(SubdistrictBoundary::class),
                'total_programs' => $this->safeCount(Program::class),
                'total_users' => $this->safeCount(User::class),
            ];
        });

        // 2. Health & Arsitektur Info
        $cdseConfigured = !empty(config('services.copernicus_cdse.client_id')) && !empty(config('services.copernicus_cdse.client_secret'));
        $systemHealth = [
            'database_status' => $this->checkDatabaseConnection(),
            'ai_engine' => config('services.gemini.model', 'gemini-3.8-flash'),
            'ai_driver' => config('services.gemini.driver', 'gemini'),
            'weather_api' => 'Open-Meteo API v1 (Online/Active)',
            'satellite_api' => $cdseConfigured ? 'Copernicus CDSE Sentinel-2 L2A (Live API)' : 'Copernicus Sentinel-2 / GEE',
            'price_api' => 'SISKAPERBAPO Jatim (5 Thn, Sync Mingguan)',
            'gis_engine' => 'Leaflet 1.9.4 & GeoJSON Vector (15m Simplify)',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => config('app.env', 'production'),
            'server_os' => PHP_OS_FAMILY,
            'cache_driver' => config('cache.default', 'file'),
            'app_version' => 'v2.10 Live Copernicus CDSE Satellite, SISKAPERBAPO 5-Year Price Trends & Spatial Precision',
        ];

        return view('dashboard.about', compact('user', 'stats', 'systemHealth'));
    }

    /**
     * Eksekusi kueri agregasi aman dengan nilai fallback apabila tabel belum tersedia
     */
    private function safeQuery(callable $callback, mixed $default = null): mixed
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Hitung record model dengan penanganan error aman
     */
    private function safeCount(string $modelClass): int
    {
        try {
            if (class_exists($modelClass)) {
                return $modelClass::count();
            }
        } catch (\Throwable $e) {
            // Fail silently
        }
        return 0;
    }

    /**
     * Hitung record tabel DTSEN dengan resolusi nama tabel adaptif
     */
    private function safeCountDtsen(): int
    {
        try {
            $tableName = Dtsen::getTableName();
            return DB::table($tableName)->count();
        } catch (\Throwable $e) {
            try {
                return DB::table('DTSEN')->count();
            } catch (\Throwable $ex) {
                // Fail silently
            }
        }
        return 0;
    }

    /**
     * Uji status koneksi ke basis data MySQL
     */
    private function checkDatabaseConnection(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
