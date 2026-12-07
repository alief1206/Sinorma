<?php

use App\Exports\DataHelpExport;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\Api\DataHelpController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\AiSpatialCopilotController;
use App\Http\Controllers\AlsintanReportController;
use App\Http\Controllers\CommodityPriceTrendController;
use App\Http\Controllers\DroneAlsintanController;
use App\Http\Controllers\CropDistributionController;
use App\Http\Controllers\DtsenController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\FarmerGroupController;
use App\Http\Controllers\FertilizerMonitoringController;
use App\Http\Controllers\FuncController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KalenderTanamController;
use App\Http\Controllers\LttReportController;
use App\Http\Controllers\LttValidationController;
use App\Http\Controllers\OptReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServiceOfficeController;
use App\Http\Controllers\SpatialCommodityController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/captcha/refresh', function (\Illuminate\Http\Request $request) {
    $scope = $request->query('scope', 'login');
    $scope = in_array($scope, ['login', 'public_alsintan'], true) ? $scope : 'login';
    return response()->json([
        'status' => true,
        'captcha' => \App\Services\SimpleCaptchaService::generate($scope),
    ]);
})->middleware('throttle:30,1')->name('captcha.refresh');

Route::post('/search-nik', [SearchController::class, 'searchByNik'])
    ->middleware(['check.token', 'permission:1,2', 'throttle:20,1']);

Route::middleware('check.token')->group(function () {
    Route::get('/auth/login', function () {
        return view('auth.login');
    })->name('auth.login');

    // Group dengan Permission 1 & 2
    Route::middleware(['permission:1,2'])->prefix('dashboard')->group(function () {
        Route::get('farmers', [FarmerController::class, 'index'])->name('dashboard.farmers');
        Route::post('/farmers', [FarmerController::class, 'store'])->name('add-farmers');
        Route::post('/farmers/update/{id}', [FarmerController::class, 'update'])->name('farmers.update');
        Route::get('/farmers/{id}', [FarmerController::class, 'show']);
        Route::delete('/farmers/{id}', [FarmerController::class, 'destroy'])->name('farmers.destroy');

        Route::get('farmer-groups', [FarmerGroupController::class, 'index'])->name('dashboard.farmer_groups');
        Route::get('api/farmer-groups', [FarmerGroupController::class, 'getData'])->name('api.farmer_groups');

        Route::get('data-support', function () {
            $user = FuncController::getUser();
            $query = \App\Models\DataHelper::query();
            if ($user && $user->role == '2' && !empty($user->id_district)) {
                $query->whereHas('farmer.subdistrict', function($q) use ($user) {
                    $q->where('id_district', $user->id_district);
                });
            }
            $dataHelps = $query->get();
            $stats = [
                'total' => $dataHelps->count(),
                'berkoordinat' => $dataHelps->filter(fn($d) => !empty($d->koordinat) && $d->koordinat != '-' && $d->koordinat != '0,0')->count(),
                'bergambar' => $dataHelps->filter(fn($d) => !empty($d->picture))->count(),
                'programs' => $dataHelps->pluck('program_id')->filter()->unique()->count(),
            ];
            return view('dashboard.datahelper', compact('user', 'stats'));
        })->name('dashboard.data-support');

        Route::post('data-support/update-location/{id}', [DataHelpController::class, 'updateLocation'])
            ->name('dashboard.data-support.update-location');

        // Modul Basis Data: Kantor Pelayanan (BPP, Puskeswan, RPH Banyuwangi)
        Route::get('kantor-pelayanan', [ServiceOfficeController::class, 'index'])->name('dashboard.service-offices.index');
        Route::get('kantor-pelayanan/bpp-data', [ServiceOfficeController::class, 'getBppData'])->name('dashboard.service-offices.bpp-data');
        Route::get('kantor-pelayanan/facilities-data', [ServiceOfficeController::class, 'getFacilitiesData'])->name('dashboard.service-offices.facilities-data');
        Route::get('kantor-pelayanan/geojson', [ServiceOfficeController::class, 'getGeojson'])->name('dashboard.service-offices.geojson');
        Route::get('kantor-pelayanan/bpp-officers/{id}', [ServiceOfficeController::class, 'getBppOfficers'])->name('dashboard.service-offices.bpp-officers');

        // Route Laporan Alsintan
        // Modul Produksi & Komoditas Pertanian: LTT Terpadu (3 Tab)
        Route::get('ltt-reports', [LttReportController::class, 'index'])->name('dashboard.ltt.index');
        Route::get('ltt-reports/data', [LttReportController::class, 'getData'])->name('dashboard.ltt.data');
        Route::get('ltt-reports/satellite', [LttValidationController::class, 'index'])->name('dashboard.ltt.satellite');
        Route::get('ltt-reports/katam', [KalenderTanamController::class, 'index'])->name('dashboard.ltt.katam');
        Route::get('ltt-validation', [LttValidationController::class, 'index'])->name('dashboard.ltt-validation.index');
        Route::get('ltt-validation/data', [LttValidationController::class, 'getData'])->name('dashboard.ltt-validation.data');
        Route::get('ltt-validation/geojson', [LttValidationController::class, 'getGeojson'])->name('dashboard.ltt-validation.geojson');

        // Modul Produksi & Komoditas Pertanian: Sebaran Tanaman (NDVI & LSWI 2020 - 2026)
        Route::get('crop-distribution', [CropDistributionController::class, 'index'])->name('dashboard.crop-distribution.index');
        Route::get('crop-distribution/data', [CropDistributionController::class, 'getData'])->name('dashboard.crop-distribution.data');
        Route::get('crop-distribution/geojson', [CropDistributionController::class, 'getGeojson'])->name('dashboard.crop-distribution.geojson');
        Route::get('crop-distribution/non-lp2b-geojson', [CropDistributionController::class, 'getNonLp2bGeojson'])->name('dashboard.crop-distribution.non-lp2b-geojson');
        Route::get('crop-distribution/subdistricts', [CropDistributionController::class, 'getSubdistricts'])->name('dashboard.crop-distribution.subdistricts');
        Route::get('crop-distribution/phenology', [CropDistributionController::class, 'getPhenologyCurve'])->name('dashboard.crop-distribution.phenology');
        Route::get('crop-distribution/export', [CropDistributionController::class, 'export'])->name('dashboard.crop-distribution.export');
        Route::post('crop-distribution/analyze-parcel', [CropDistributionController::class, 'analyzeParcel'])
            ->middleware('throttle:15,1')
            ->name('dashboard.crop-distribution.analyze-parcel');
        Route::post('crop-distribution/report-parcel', [CropDistributionController::class, 'reportParcel'])->name('dashboard.crop-distribution.report-parcel');

        // Modul Produksi & Komoditas Pertanian: Pengendalian OPT & EWS
        Route::get('opt-reports', [OptReportController::class, 'index'])->name('dashboard.opt.index');
        Route::get('opt-reports/data', [OptReportController::class, 'getData'])->name('dashboard.opt.data');
        Route::get('opt-reports/weather', [OptReportController::class, 'getWeatherForecast'])->name('dashboard.opt.weather');

        Route::get('laporan-alsintan', [AlsintanReportController::class, 'index'])->name('dashboard.alsintan.index');
        Route::get('laporan-alsintan/export', [AlsintanReportController::class, 'export'])->name('dashboard.alsintan.export');

        // Modul Armada Drone Alsintan & Peta Analitik Telemetri
        Route::get('drone-alsintan', [DroneAlsintanController::class, 'index'])->name('dashboard.drone-alsintan.index');
        Route::get('drone-alsintan/analytics', [DroneAlsintanController::class, 'getAnalytics'])->name('dashboard.drone-alsintan.analytics');
        Route::get('drone-alsintan/geojson', [DroneAlsintanController::class, 'getGeojson'])->name('dashboard.drone-alsintan.geojson');
        Route::get('drone-alsintan/missions', [DroneAlsintanController::class, 'getMissionsTable'])->name('dashboard.drone-alsintan.missions');
        Route::get('drone-alsintan/mission-tracks/{id}', [DroneAlsintanController::class, 'getMissionTracks'])->name('dashboard.drone-alsintan.mission-tracks');

        // Rute Aman Ekspor Data (Hanya dapat diakses setelah login via Cookie Token)
        Route::get('datafarmer/export', [\App\Http\Controllers\Api\FarmerController::class, 'export'])->name('auth.datafarmer.export');
        Route::get('datahelper/export', function () {
            $user = FuncController::getUser();
            return Excel::download(new DataHelpExport($user), 'data_bantuan.xlsx');
        })->name('auth.datahelper.export');
        Route::get('datahelper/failed-import/{filename}', [DataHelpController::class, 'downloadFailedImport'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('dashboard.data-support.failed-import');

        // Route DTSEN Kemiskinan
        Route::get('dtsen-kemiskinan', [DtsenController::class, 'index'])->name('dashboard.dtsen-kemiskinan');
        Route::get('dtsen-kemiskinan/mini-stats', [DtsenController::class, 'miniStats'])->name('dashboard.dtsen-kemiskinan.mini-stats');
        Route::get('dtsen-kemiskinan/check-nik', [DtsenController::class, 'checkNik'])
            ->middleware('throttle:20,1')
            ->name('dashboard.dtsen-kemiskinan.check-nik');
        Route::get('dtsen-kemiskinan/district-options', [DtsenController::class, 'districtOptions'])->name('dashboard.dtsen-kemiskinan.district-options');
        Route::get('dtsen-kemiskinan/mismatch-top', [DtsenController::class, 'mismatchTop'])->name('dashboard.dtsen-kemiskinan.mismatch-top');

        // Modul Monitoring Pupuk Bersubsidi (e-RDKK & Realisasi Penebusan iPubers)
        Route::get('fertilizer', [FertilizerMonitoringController::class, 'index'])->name('dashboard.fertilizer.index');
        Route::get('fertilizer/stats', [FertilizerMonitoringController::class, 'getStats'])->name('dashboard.fertilizer.stats');
        Route::get('fertilizer/district-comparison', [FertilizerMonitoringController::class, 'getDistrictComparison'])->name('dashboard.fertilizer.district-comparison');
        Route::get('fertilizer/kiosk-comparison', [FertilizerMonitoringController::class, 'getKioskComparison'])->name('dashboard.fertilizer.kiosk-comparison');
        Route::get('fertilizer/monthly-trend', [FertilizerMonitoringController::class, 'getMonthlyTrend'])->name('dashboard.fertilizer.monthly-trend');
        Route::get('fertilizer/village-geojson', [FertilizerMonitoringController::class, 'getVillageGeojson'])->name('dashboard.fertilizer.village-geojson');
        Route::get('fertilizer/kiosks', [FertilizerMonitoringController::class, 'getKiosks'])->name('dashboard.fertilizer.kiosks');
        Route::get('fertilizer/farmer-ledger', [FertilizerMonitoringController::class, 'getFarmerLedger'])
            ->middleware('throttle:30,1')
            ->name('dashboard.fertilizer.farmer-ledger');
        Route::get('fertilizer/ndvi-correlation', [FertilizerMonitoringController::class, 'getNdviCorrelation'])->name('dashboard.fertilizer.ndvi-correlation');
        Route::get('fertilizer/spatial-audit', [FertilizerMonitoringController::class, 'getSpatialDoseAudit'])->name('dashboard.fertilizer.spatial-audit');

        // Modul Kecerdasan Buatan: AI Spatial Policy Copilot & Voice Narration
        Route::get('ai-spatial-copilot', [AiSpatialCopilotController::class, 'index'])->name('dashboard.ai-copilot.index');
        Route::post('ai-spatial-copilot/ask', [AiSpatialCopilotController::class, 'ask'])
            ->middleware('throttle:15,1')
            ->name('dashboard.ai-copilot.ask');
        Route::post('ai-spatial-copilot/simulate', [AiSpatialCopilotController::class, 'simulate'])
            ->middleware('throttle:20,1')
            ->name('dashboard.ai-copilot.simulate');
        Route::get('ai-spatial-copilot/layer-data', [AiSpatialCopilotController::class, 'getLayerData'])->name('dashboard.ai-copilot.layer-data');

        // Modul Geospasial: Kesesuaian Lahan & Spasial Komoditas (Produksi & Komoditas Pertanian)
        Route::get('spatial-suitability', [SpatialCommodityController::class, 'index'])->name('dashboard.spatial-suitability.index');
        Route::get('spatial-suitability/geojson', [SpatialCommodityController::class, 'getGeojson'])->name('dashboard.spatial-suitability.geojson');
        Route::get('spatial-suitability/analysis', [SpatialCommodityController::class, 'getAnalysis'])->name('dashboard.spatial-suitability.analysis');

        // Modul Produksi & Komoditas Pertanian: Kalender Tanam Spasial Dinamis (KATAM SDSS)
        Route::get('kalender-tanam', [KalenderTanamController::class, 'index'])->name('dashboard.kalender-tanam.index');
        Route::get('kalender-tanam/data', [KalenderTanamController::class, 'getData'])->name('dashboard.kalender-tanam.data');
        Route::get('kalender-tanam/geojson', [KalenderTanamController::class, 'getGeojson'])->name('dashboard.kalender-tanam.geojson');

        // Modul Produksi & Komoditas Pertanian: Tren Harga Pangan & Pupuk 5 Tahun (SISKAPERBAPO)
        Route::get('commodity-prices', [CommodityPriceTrendController::class, 'index'])->name('dashboard.commodity-prices.index');
        Route::get('commodity-prices/overview', [CommodityPriceTrendController::class, 'getOverviewStats'])->name('dashboard.commodity-prices.overview');
        Route::get('commodity-prices/trend', [CommodityPriceTrendController::class, 'getTrendSeries'])->name('dashboard.commodity-prices.trend');
        Route::get('commodity-prices/seasonality', [CommodityPriceTrendController::class, 'getSeasonality'])->name('dashboard.commodity-prices.seasonality');
        Route::get('commodity-prices/market-comparison', [CommodityPriceTrendController::class, 'getMarketComparison'])->name('dashboard.commodity-prices.market-comparison');
        Route::get('commodity-prices/table', [CommodityPriceTrendController::class, 'getCommodityTable'])->name('dashboard.commodity-prices.table');
        Route::get('commodity-prices/export', [CommodityPriceTrendController::class, 'exportCsv'])->name('dashboard.commodity-prices.export');

        Route::get('profile', function () {
            $user = FuncController::getUser();
            return view('dashboard.profile', compact('user'));
        })->name('dashboard.profile');

        // Modul Dokumentasi & Informasi Sistem (About, Arsitektur Data, Metodologi)
        Route::get('about', [AboutController::class, 'index'])->name('dashboard.about');
    });

    // Group khusus Permission 1 (Admin Kabupaten)
    Route::middleware(['permission:1'])->prefix('dashboard')->group(function () {
        Route::get('/', [HomeController::class, 'dashboard'])->name('dashboard.index');

        // Perubahan Data Kantor Pelayanan & Penunjukan Koordinator/Petugas (Khusus Admin)
        Route::post('kantor-pelayanan/update-bpp/{id}', [ServiceOfficeController::class, 'updateBpp'])->name('dashboard.service-offices.update-bpp');
        Route::post('kantor-pelayanan/update-facility/{id}', [ServiceOfficeController::class, 'updateFacility'])->name('dashboard.service-offices.update-facility');

        // Trigger Sinkronisasi Eksternal & AI Batch (Khusus Admin + Rate Limit)
        Route::post('opt-reports/sync-weather', [OptReportController::class, 'syncWeather'])
            ->middleware('throttle:5,1')
            ->name('dashboard.opt.sync-weather');
        Route::post('opt-reports/trigger-ai', [OptReportController::class, 'triggerAi'])
            ->middleware('throttle:5,1')
            ->name('dashboard.opt.trigger-ai');
        Route::post('commodity-prices/sync', [CommodityPriceTrendController::class, 'syncLatest'])
            ->middleware('throttle:3,1')
            ->name('dashboard.commodity-prices.sync');

        // Rute Aman Impor Pegawai (Khusus Admin / Permission 1)
        Route::post('employee/import', [EmployeeController::class, 'import'])->name('auth.employee.import');

        Route::get('data-employee', function () {
            $user = FuncController::getUser();
            $employees = \App\Models\User::all();
            $stats = [
                'total' => $employees->count(),
                'admin' => $employees->where('role', '1')->count(),
                'petugas' => $employees->where('role', '2')->count(),
                'kecamatan' => $employees->pluck('id_district')->filter()->unique()->count(),
            ];
            return view('dashboard.employee', compact('user', 'stats'));
        })->name('dashboard.data-employee');

        Route::get('data-programs', function () {
            $user = FuncController::getUser();
            $programs = \App\Models\Program::all();
            $stats = [
                'total' => $programs->count(),
                'realisasi' => $programs->filter(fn($p) => is_array($p->status) ? in_array('Realisasi', $p->status) : (is_string($p->status) && str_contains($p->status, 'Realisasi')))->count(),
                'usulan' => $programs->filter(fn($p) => is_array($p->status) ? in_array('Usulan', $p->status) : (is_string($p->status) && str_contains($p->status, 'Usulan')))->count(),
                'disetujui' => $programs->filter(fn($p) => is_array($p->status) ? in_array('Disetujui', $p->status) : (is_string($p->status) && str_contains($p->status, 'Disetujui')))->count(),
            ];
            return view('dashboard.programs', compact('user', 'stats'));
        })->name('dashboard.data-programs');
    });
    Route::get('/', [HomeController::class, 'index'])->name('home');
});

// ROUTE FORM PUBLIK LAPORAN ALSINTAN (MANDIRI / TANPA LOGIN)

Route::get('/laporanalsintan', [AlsintanReportController::class, 'publicCreate'])->name('alsintan.public.create');
Route::get('/laporanalsintan/subdistricts', [AlsintanReportController::class, 'getPublicSubdistricts'])->name('alsintan.public.subdistricts');
Route::post('/laporanalsintan', [AlsintanReportController::class, 'publicStore'])->middleware('throttle:10,1')->name('alsintan.public.store');

// ROUTE KHUSUS: MENYAJIKAN FOTO DARI FOLDER UPLOADS DENGAN VALIDASI KEAMANAN

Route::get('/uploads/{filename}', function ($filename) {
    $safeName = basename($filename);

    if ($safeName !== $filename || str_contains($safeName, '..') || str_contains($safeName, '/')) {
        abort(404);
    }

    $ext = strtolower(pathinfo($safeName, PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowedExt, true)) {
        abort(404);
    }

    $paths = [
        base_path('public/uploads/' . $safeName),
        public_path('uploads/' . $safeName),
        base_path('../public_html/uploads/' . $safeName),
    ];

    $finalPath = null;
    foreach ($paths as $p) {
        if (File::exists($p) && File::isFile($p)) {
            $finalPath = $p;
            break;
        }
    }

    if (!$finalPath) {
        abort(404);
    }

    return response()->file($finalPath);
})->where('filename', '[A-Za-z0-9._-]+');