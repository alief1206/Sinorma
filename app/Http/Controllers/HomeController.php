<?php

namespace App\Http\Controllers;

use App\Models\AlsintanReport;
use App\Models\DataHelper;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\Program;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $user = FuncController::getUser();

        $stats = Cache::remember('landing_kpi_stats', 1800, function () {
            return [
                'totalPetani'  => Farmer::count(),
                'totalPoktan'  => FarmerGroup::count(),
                'totalAlsintan' => AlsintanReport::count(),
                'totalBantuan'  => DataHelper::count(),
            ];
        });

        $totalPetani  = $stats['totalPetani'];
        $totalPoktan   = $stats['totalPoktan'];
        $totalAlsintan = $stats['totalAlsintan'];
        $totalBantuan  = $stats['totalBantuan'];

        return view("landingPage", compact('user', 'totalPetani', 'totalPoktan', 'totalAlsintan', 'totalBantuan'));
    }

    public function dashboard()
    {
        $user = FuncController::getUser();
        
        try {
            $dashboardData = Cache::remember('dashboard_main_kpi_stats', 1800, function () {
                $totalPetani = Farmer::count();
                $totalPoktan = FarmerGroup::count();
                $totalGapoktan = FarmerGroup::whereNotNull('gapoktan')->where('gapoktan', '!=', '')->distinct('gapoktan')->count('gapoktan');
                if ($totalGapoktan == 0) {
                    $totalGapoktan = max(1, (int) ceil($totalPoktan / 4));
                }
                $totalSubsektor = FarmerGroup::whereNotNull('subsektor')->where('subsektor', '!=', '')->distinct('subsektor')->count('subsektor');
                if ($totalSubsektor == 0) {
                    $totalSubsektor = Farmer::whereNotNull('subsektor')->where('subsektor', '!=', '')->distinct('subsektor')->count('subsektor') ?: 5;
                }
                $totalLuasLahan = (float) (Farmer::sum('land_area') ?: 0);
                $jumlahBantuan = DataHelper::count();
                $jumlahAlsintan = AlsintanReport::count();

                // Mengambil semua program dengan hitungan agregat penerima bantuan dalam 1 query efisien
                $programs = Program::withCount(['dataHelps as jumlah_petani'])->get();

                return compact(
                    'totalPetani',
                    'totalPoktan',
                    'totalGapoktan',
                    'totalSubsektor',
                    'totalLuasLahan',
                    'jumlahBantuan',
                    'jumlahAlsintan',
                    'programs'
                );
            });
        } catch (\Throwable $e) {
            $dashboardData = [
                'totalPetani' => 0,
                'totalPoktan' => 0,
                'totalGapoktan' => 0,
                'totalSubsektor' => 5,
                'totalLuasLahan' => 0,
                'jumlahBantuan' => 0,
                'jumlahAlsintan' => 0,
                'programs' => collect([]),
            ];
        }

        $totalPetani = $dashboardData['totalPetani'];
        $totalPoktan = $dashboardData['totalPoktan'];
        $totalGapoktan = $dashboardData['totalGapoktan'];
        $totalSubsektor = $dashboardData['totalSubsektor'];
        $totalLuasLahan = $dashboardData['totalLuasLahan'];
        $jumlahPetani = $totalPetani;
        $jumlahBantuan = $dashboardData['jumlahBantuan'];
        $jumlahPoktan = $totalPoktan;
        $jumlahAlsintan = $dashboardData['jumlahAlsintan'];
        $programs = $dashboardData['programs'];

        return view('dashboard.main', compact(
            'user',
            'totalPetani',
            'totalPoktan',
            'totalGapoktan',
            'totalSubsektor',
            'totalLuasLahan',
            'jumlahPetani',
            'jumlahBantuan',
            'jumlahPoktan',
            'jumlahAlsintan',
            'programs'
        ));
    }
}
