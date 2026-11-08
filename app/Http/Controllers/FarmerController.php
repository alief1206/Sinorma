<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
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

        $farmers = Farmer::whereHas('subdistrict.district', function ($query) use ($user) {
            $query->where('id_district', $user->id_district);
        })->get();

        // Jika tidak ada data yang ditemukan, tampilkan pesan
        if ($farmers->isEmpty()) {
            return view('dashboard.farmers', ['farmers' => $farmers,'user' => $user, 'message' => 'Tidak ada data petani yang sesuai dengan wilayah Anda.']);
        }
        // dd($farmers)->toSql();
        // Jika ada data yang ditemukan, tampilkan data farmers
        return view('dashboard.farmers', compact(['farmers', 'user']));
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
