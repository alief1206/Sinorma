<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FuncController;
use App\Models\AgroklimatForecast;
use App\Models\AiPestAnalysis;
use App\Models\AiPolicyConversation;
use App\Models\AlsintanReport;
use App\Models\DataHelper;
use App\Models\District;
use App\Models\Dtsen;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\Lp2b2026;
use App\Models\Lp2bDesa2026;
use App\Models\LttReport;
use App\Models\OptReport;
use App\Models\Program;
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
        $stats = Cache::remember('about_entity_stats_v3', 3600, function () {
            return [
                'total_farmers' => $this->safeCount(Farmer::class),
                'total_farmer_groups' => $this->safeCount(FarmerGroup::class),
                'total_farmer_allocations' => $this->safeCount(\App\Models\FarmerAllocation::class),
                'total_fertilizer_redemptions' => $this->safeCount(\App\Models\FertilizerRedemption::class),
                'total_retail_kiosks' => $this->safeCount(\App\Models\RetailKiosk::class),
                'total_district_allocations' => DB::table('district_fertilizer_allocations')->count(),
                'total_crop_distribution_villages' => $this->safeCount(\App\Models\CropDistributionVillage::class),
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
                'total_lp2b_desa' => $this->safeCount(Lp2bDesa2026::class),
                'total_jenis_tanah' => $this->safeCount(SpasialJenisTanah::class),
                'total_irigasi' => $this->safeCount(SpasialInfrastrukturIrigasi::class),
                'total_lingkungan' => $this->safeCount(SpasialLingkunganPertanian::class),
                'total_tutupan_big' => $this->safeCount(SpasialTutupanLahanBig::class),
                'total_boundaries' => $this->safeCount(SubdistrictBoundary::class),
                'total_programs' => $this->safeCount(Program::class),
                'total_users' => $this->safeCount(User::class),
            ];
        });

        // 2. Health & Arsitektur Info
        $systemHealth = [
            'database_status' => $this->checkDatabaseConnection(),
            'ai_engine' => config('services.gemini.model', 'gemini-3.8-flash'),
            'ai_driver' => config('services.gemini.driver', 'gemini'),
            'weather_api' => 'Open-Meteo API v1 (Online/Active)',
            'gis_engine' => 'Leaflet 1.9.4 & GeoJSON Vector Layers',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => config('app.env', 'production'),
            'server_os' => PHP_OS_FAMILY,
            'cache_driver' => config('cache.default', 'file'),
            'app_version' => 'v2.9 Enterprise Kiosk-Level Fertilizer Governance & Spatial Analytics',
        ];

        return view('dashboard.about', compact('user', 'stats', 'systemHealth'));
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
