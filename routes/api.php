<?php

use App\Exports\DataFarmers;
use App\Exports\DataHelpExport;
use App\Http\Controllers\AlsintanReportController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DataHelpController;
use App\Http\Controllers\Api\DistricController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\FarmerController;
use App\Http\Controllers\Api\FarmerGapAnalysisController;
use App\Http\Controllers\Api\GapAnalysisController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\SubdistricController;
use App\Http\Controllers\FarmerGroupController;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// 📍 Rute Publik Master Wilayah (Bisa diakses tanpa login untuk Form Publik)
Route::get('distric', [DistricController::class, 'index']);
Route::get('subdistric', [SubdistricController::class, 'index']);
Route::post('farmer-groups-check-coordinate', [FarmerGroupController::class, 'checkCoordinateBoundary']);
Route::get('farmer-groups-check-coordinate', [FarmerGroupController::class, 'checkCoordinateBoundary']);
Route::post('vouchers/verify-public', [DataHelpController::class, 'verifyVoucher'])->middleware('throttle:30,1');

Route::middleware(['auth:sanctum'])->name('api.')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('change-profile', [AuthController::class, 'changeProfile'])->name('change-profile');

    Route::get('programs', [ProgramController::class, 'index'])->name('programs.index');
    Route::get('programs/{program}', [ProgramController::class, 'show'])->name('programs.show');

    // 🆕 ROUTE CHOROPLETH GAP ANALYSIS
    Route::prefix('gap-analysis')->name('gap-analysis.')->group(function () {
        Route::get('by-village', [GapAnalysisController::class, 'byVillage'])->name('by-village');
    });

    // 🆕 ROUTE GAP ANALYSIS DESIL & POLA TANAM (Tab Peta di Data Petani)
    Route::get('farmer-gap-analysis', [FarmerGapAnalysisController::class, 'index'])
        ->name('farmer-gap-analysis');

    // 📊 ROUTE PROGRAM SUMMARY (Harus diletakkan di atas apiResource datahelper)
    Route::get('datahelper/program-summary', [DataHelpController::class, 'programSummary'])
        ->name('datahelper.program-summary');

    // 🎫 RUTE E-VOUCHER BANTUAN PUPUK & KIOS RESMI
    Route::prefix('vouchers')->name('vouchers.')->group(function () {
        Route::get('/', [DataHelpController::class, 'voucherIndex'])->name('index');
        Route::post('/generate/{id}', [DataHelpController::class, 'generateVoucher'])->name('generate');
        Route::post('/verify', [DataHelpController::class, 'verifyVoucher'])->name('verify');
        Route::post('/redeem', [DataHelpController::class, 'redeemVoucher'])->name('redeem');
    });

    Route::apiResource('datahelper', DataHelpController::class);
    Route::apiResource('farmers', FarmerController::class);

    // 📍 RUTE KELOMPOK TANI (POKTAN)
    Route::get('farmer-groups-list', [FarmerGroupController::class, 'getData'])->name('farmer-groups.list');
    Route::post('farmer-groups-store', [FarmerGroupController::class, 'store'])->name('farmer-groups.store');
    Route::put('farmer-groups/{id}', [FarmerGroupController::class, 'update'])->name('farmer-groups.update');
    Route::delete('farmer-groups/{id}', [FarmerGroupController::class, 'destroy'])->name('farmer-groups.destroy');
    Route::get('farmer-groups-statistics', [FarmerGroupController::class, 'statistics'])->name('farmer-groups.statistics');
    Route::get('farmer-groups-lp2b-layer', [FarmerGroupController::class, 'lp2bLayer'])->name('farmer-groups.lp2b-layer');
    Route::get('farmer-groups-lp2b-detail', [FarmerGroupController::class, 'lp2bDetail'])->name('farmer-groups.lp2b-detail');
    Route::get('farmer-groups-lbs-layer', [FarmerGroupController::class, 'lbsLayer'])->name('farmer-groups.lbs-layer');
    Route::get('farmer-groups-lbs-detail', [FarmerGroupController::class, 'lbsDetail'])->name('farmer-groups.lbs-detail');

    // 🚜 RUTE LAPORAN PEMANFAATAN ALSINTAN
    Route::get('/alsintan-reports', [AlsintanReportController::class, 'apiIndex'])->name('alsintan.index');
    Route::post('/alsintan-reports', [AlsintanReportController::class, 'store'])->name('alsintan.store');
    Route::get('/alsintan-reports/{id}', [AlsintanReportController::class, 'show'])->name('alsintan.show');
    Route::post('/alsintan-reports/{id}', [AlsintanReportController::class, 'update'])->name('alsintan.update.post');
    Route::put('/alsintan-reports/{id}', [AlsintanReportController::class, 'update'])->name('alsintan.update');
    Route::delete('/alsintan-reports/{id}', [AlsintanReportController::class, 'destroy'])->name('alsintan.destroy');

    // 📍 RUTE LAIN-LAIN
    Route::get('farmers-group', [FarmerController::class, 'getFarmergroup']);
    Route::get('getfarmers', [FarmerController::class, 'getFarmer']);
    Route::get('getDistrictByID', [SubdistricController::class, 'getDistrictByID']);
    Route::get('ambil-desa', [SubdistricController::class, 'index']);
    Route::get('getStatus/{programId}', [ProgramController::class, 'getStatusByProgram']);

    // 📍 RUTE IMPORT DATA
    Route::post('farmers/import', [FarmerController::class, 'import'])->name('farmers.import');
    Route::post('datahelper/import', [DataHelpController::class, 'import'])->name('datahelper.import');

    // 🛡️ RUTE KHUSUS ADMINISTRATOR (ROLE: 1)
    Route::middleware(['role:1'])->group(function () {
        Route::apiResource('distric', DistricController::class)->except(['index']);
        Route::apiResource('subdistric', SubdistricController::class)->except(['index']);
        Route::post('programs', [ProgramController::class, 'store'])->name('programs.store');
        Route::put('programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        Route::patch('programs/{program}', [ProgramController::class, 'update']);
        Route::delete('programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');

        Route::apiResource('employee', EmployeeController::class);
        Route::post('employee/import', [EmployeeController::class, 'import'])->name('employee.import');
    });
});

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('api.login');
});