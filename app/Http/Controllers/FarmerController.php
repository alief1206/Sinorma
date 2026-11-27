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
            return redirect()->route('auth.login')->withErrors(['message' => 'Anda harus login terlebih dahulu']);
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
            'nik' => 'required|digits:16|unique:farmers,nik',
            'id_subdistrict' => 'required|integer|exists:subdistricts,id',
            'land_area' => 'required|numeric|min:0',
            'address' => 'required|string|max:500',
            'kel-tani' => 'required|string|max:255',
        ]);

        if ($denied = $this->ensureSubdistrictAllowed((int) $request->id_subdistrict)) {
            return $denied;
        }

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
        $farmer = Farmer::with('subdistrict')->findOrFail($id);

        if ($denied = $this->ensureFarmerAllowed($farmer)) {
            return $denied;
        }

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
    public function update(Request $request, $id)
    {
        // Temukan data yang akan di-update dan verifikasi hak akses wilayah
        $farmer = Farmer::with('subdistrict')->findOrFail($id);

        if ($denied = $this->ensureFarmerAllowed($farmer)) {
            return $denied;
        }

        // Validasi data input
        $request->validate([
            'name' => 'required|string|max:255',
            'nik' => 'required|digits:16|unique:farmers,nik,' . $id,
            'id_subdistrict' => 'required|integer|exists:subdistricts,id',
            'land_area' => 'required|numeric|min:0',
            'address' => 'required|string|max:500',
            'kel-tani' => 'required|string|max:255',
        ]);

        if ($denied = $this->ensureSubdistrictAllowed((int) $request->id_subdistrict)) {
            return $denied;
        }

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
    public function destroy($id)
    {
        $farmer = Farmer::with('subdistrict')->findOrFail($id);

        if ($denied = $this->ensureFarmerAllowed($farmer)) {
            return $denied;
        }

        $farmer->delete();

        return response()->json(['success' => 'Data berhasil dihapus']);
    }

    private function ensureFarmerAllowed(Farmer $farmer)
    {
        $user = FuncController::getUser();
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $districtId = $farmer->subdistrict ? (int) $farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                ], 403);
            }
        }
        return null;
    }

    private function ensureSubdistrictAllowed(int $subdistrictId)
    {
        $user = FuncController::getUser();
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $sub = DB::table('subdistricts')->where('id', $subdistrictId)->first();
            if (!$sub || (int) $sub->id_district !== (int) $user->id_district) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menetapkan desa di luar wilayah tugas Anda.',
                ], 403);
            }
        }
        return null;
    }
}
