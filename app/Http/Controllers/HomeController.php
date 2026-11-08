<?php

namespace App\Http\Controllers;

use App\Models\AlsintanReport;
use App\Models\DataHelper;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\Program;

class HomeController extends Controller
{
    public function index()
    {
        $user = FuncController::getUser();
        $totalAlsintan = AlsintanReport::count();
        $totalBantuan  = DataHelper::count();
        return view("landingPage", compact('user', 'totalAlsintan', 'totalBantuan'));
    }

    public function dashboard()
    {
        $user = FuncController::getUser();
        $jumlahPetani  = Farmer::count();
        $jumlahBantuan = DataHelper::count();
        $jumlahPoktan  = FarmerGroup::count();
        $jumlahAlsintan = AlsintanReport::count();

        // Mengambil semua program dengan hitungan agregat penerima bantuan dalam 1 query efisien
        $programs = Program::withCount(['dataHelps as jumlah_petani'])->get();

        return view('dashboard.main', compact(
            'user',
            'jumlahPetani',
            'jumlahBantuan',
            'jumlahPoktan',
            'jumlahAlsintan',
            'programs'
        ));
    }
}
