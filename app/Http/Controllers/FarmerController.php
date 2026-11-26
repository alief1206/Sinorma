<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Farmer;
use App\Http\Controllers\FuncController;

class FarmerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Ambil data user yang login
        $user = FuncController::getUser();

        // Jika user tidak login, redirect ke halaman login
        if (!$user) {
            return redirect()->route('test-login')->withErrors(['message' => 'Anda harus login terlebih dahulu']);
        }

        // Hitung statistik agregat langsung di SQL agar tidak memuat ratusan ribu model Eloquent ke memori
        $statsQuery = DB::table('farmers as f');
        if ($user && $user->role == '2' && !empty($user->id_district)) {
            $statsQuery->join('subdistricts as s', 's.id', '=', 'f.id_subdistrict')
                ->where('s.id_district', $user->id_district);
        }

        $agg = $statsQuery->selectRaw("
            COUNT(*) as total_petani,
            COALESCE(SUM(f.land_area), 0) as total_luas_lahan,
            SUM(CASE WHEN f.desil IN ('1', '2', '3', '4') THEN 1 ELSE 0 END) as total_dtsen,
            COUNT(DISTINCT CASE WHEN f.farmer_group_id IS NOT NULL AND f.farmer_group_id != 0 THEN f.farmer_group_id END) as total_poktan
        ")->first();

        $stats = [
            'totalPetani'    => (int) ($agg->total_petani ?? 0),
            'totalLuasLahan' => (float) ($agg->total_luas_lahan ?? 0),
            'totalDtsen'     => (int) ($agg->total_dtsen ?? 0),
            'totalPoktan'    => (int) ($agg->total_poktan ?? 0),
        ];

        return view('dashboard.farmers', compact(['user', 'stats']));
    }



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'required|numeric|unique:farmers,nik',
            'id_subdistrict' => 'required',
            'land_area' => 'required|numeric',
            'address' => 'required|string',
            'kel-tani' => 'required|string',
        ]);

        $farmer = Farmer::create([
            'name' => $request->name,
            'nik' => $request->nik,
            'id_subdistrict' => $request->id_subdistrict,
            'land_area' => $request->land_area,
            'address' => $request->address,
            'farmer_group' => $request->input('kel-tani'),
        ]);

        // Kirimkan response JSON kembali ke AJAX
        return response()->json([
            'success' => true,
            'message' => 'Data berhasil ditambahkan',
            'data' => $farmer
        ]);
    }


    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $farmer = Farmer::findOrFail($id);
        return response()->json([
            'data' => $farmer
        ]);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    // app/Http/Controllers/FarmerController.php

    public function update(Request $request, $id)
    {
        // Validasi data input
        $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'required|numeric|unique:farmers,nik,' . $id,
            'id_subdistrict' => 'required',
            'land_area' => 'required|numeric',
            'address' => 'required|string',
            'kel-tani' => 'required|string',
        ]);

        // Temukan data yang akan di-update
        $farmer = Farmer::findOrFail($id);

        // Update data di database
        $farmer->update([
            'name' => $request->name,
            'nik' => $request->nik,
            'id_subdistrict' => $request->id_subdistrict,
            'land_area' => $request->land_area,
            'address' => $request->address,
            'farmer_group' => $request->input('kel-tani'),
        ]);

        // Kembalikan response JSON
        return response()->json([
            'success' => true,
            'message' => 'Data berhasil di-update',
            'data' => $farmer
        ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    // app/Http/Controllers/FarmerController.php
    public function destroy($id)
    {
        $farmer = Farmer::findOrFail($id);
        $farmer->delete();

        return response()->json(['success' => 'Data berhasil dihapus']);
    }
}
