<?php

namespace App\Http\Controllers\Api;

use App\Models\Farmer;
use App\Models\FarmerGroup;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Imports\FarmerImport;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

class FarmerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        $produk = Farmer::query()->with(['subdistrict.district']);

        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $produk->whereHas('subdistrict', function ($q) use ($user) {
                $q->where('id_district', $user->id_district);
            });
        }

        $search = isset($request->search['value']) ? $request->search['value'] : '';
        if (!empty($search)) {
            $produk->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('nik', 'like', '%' . $search . '%');
            });
        }

        $total_data = (clone $produk)->count();
        $start = max(0, intval($request->input('start', 0)));
        $rawLength = intval($request->input('length', 10));
        // Batasi rentang paginasi 1 hingga 250 untuk mencegah serangan Denial of Service (DoS)
        $length = max(1, min($rawLength > 0 ? $rawLength : 10, 250));

        $produk = $produk->orderBy("name", "asc")
            ->skip($start)
            ->take($length)
            ->get();

        return response()->json([
            'status'          => true,
            'message'         => 'Berhasil mengambil data.',
            'data'            => $produk,
            'draw'            => intval($request->input('draw', 1)),
            'recordsTotal'    => $total_data,
            'recordsFiltered' => $total_data,
        ], 200);
    }

    /**
     * 🆕 EDIT 1: Controller getFarmer Cascade Filter & Eager Loading
     */
    public function getFarmer(Request $request)
    {
        $user = $request->user();

        $search = trim((string) ($request->search ?? ''));
        $minLength = 4;

        $produk = Farmer::query();

        // CASCADE FILTER: id_districts > id_subdistricts
        $selectedDistricts    = $this->normalizeFilter($request->input('id_districts'));
        $selectedSubdistricts = $this->normalizeFilter($request->input('id_subdistricts'));

        if (!empty($selectedSubdistricts)) {
            // Paling spesifik: desa
            $produk->whereIn('id_subdistrict', $selectedSubdistricts);
        } elseif (!empty($selectedDistricts)) {
            // Spesifik kecamatan -> cari desa di kecamatan itu -> filter petani oleh desa
            $produk->whereHas('subdistrict', function ($q) use ($selectedDistricts) {
                $q->whereIn('id_district', $selectedDistricts);
            });
        }

        // Pencarian search: minimal 4 karakter
        if (mb_strlen($search) >= $minLength) {
            $produk->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                      ->orWhere('nik', 'like', '%' . $search . '%')
                      ->orWhereHas('farmerGroup', function ($q) use ($search) {
                          $q->where('name', 'like', '%' . $search . '%');
                      });
            });
        }

        if ($user && $user->role == '2') {
            $produk->whereHas('subdistrict.district', function ($q) use ($user) {
                $q->where('id', $user->id_district);
            });
        }

        $produk->with([
            'farmerGroup:id,name,gapoktan',
            'subdistrict.district:id,name'
        ]);

        $length = min(intval($request->length ?? 500), 500);
        $start  = intval($request->start ?? 0);

        $total_filtered = (clone $produk)->count();
        $total_data     = Farmer::count();

        $produk = $produk->orderBy('name', 'asc')
            ->skip($start)
            ->take($length)
            ->get();

        return response()->json([
            'status'          => true,
            'message'         => 'Berhasil mengambil data.',
            'data'            => $produk,
            'draw'            => intval($request->draw),
            'recordsTotal'    => $total_data,
            'recordsFiltered' => $total_filtered,
            'search_length'   => mb_strlen($search),
            'min_length'      => $minLength,
        ], 200);
    }

    /**
     * 🆕 Helper: Normalisasi nilai filter agar konsisten dengan DataHelpController
     */
    private function normalizeFilter($value)
    {
        if (is_null($value) || $value === '') return [];
        if (is_array($value)) {
            $filtered = array_filter($value, fn($v) => $v !== '' && $v !== null);
            return array_map(fn($v) => (int) $v, array_values($filtered));
        }
        if (is_string($value) && str_contains($value, ',')) {
            return array_map('intval', array_filter(explode(',', $value)));
        }
        return [(int) $value];
    }

    /**
     * Display the specified resource with full relations.
     */
    public function show(string $id)
    {
        $farmer = Farmer::with(['subdistrict.district', 'farmerGroup'])->find($id);

        if (!$farmer) {
            return response()->json([
                'status'  => false,
                'message' => 'Petani tidak ditemukan.',
                'data'    => null
            ], 404);
        }

        $user = request()->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $districtId = ($farmer->subdistrict) ? (int) $farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil data.',
            'data'    => $farmer
        ], 200);
    }

    public function getFarmergroup()
    {
        // Mengambil semua farmer_group yang unik
        $data = Farmer::select('farmer_group')
            ->groupBy('farmer_group')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'nik'            => 'required|digits:16|unique:farmers',
            'land_area'      => 'required|numeric|min:0',
            'address'        => 'required|string|max:500',
            'id_subdistrict' => 'required|integer|exists:subdistricts,id',
            'farmer_group'   => 'required|string|max:255',
            // Validasi opsional
            'desil'          => 'nullable|integer|min:1|max:10',
            'subsektor'      => 'nullable|string|max:50',
            'komoditas_mt1'  => 'nullable|string|max:100',
            'komoditas_mt2'  => 'nullable|string|max:100',
            'komoditas_mt3'  => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $sub = DB::table('subdistricts')->where('id', (int) $request->id_subdistrict)->first();
            if (!$sub || (int) $sub->id_district !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menambah petani di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        // Ambil id_farmer_group dari nama poktan (jika ada)
        $idFarmerGroup = null;
        if (!empty($request->farmer_group)) {
            $farmerGroupRecord = FarmerGroup::where('name', ucwords($request->farmer_group))->first();
            if ($farmerGroupRecord) {
                $idFarmerGroup = $farmerGroupRecord->id;
            }
        }

        $farmer = Farmer::create([
            'name'            => ucwords($request->name),
            'nik'             => $request->nik,
            'id_subdistrict'  => $request->id_subdistrict,
            'land_area'       => $request->land_area,
            'address'         => $request->address,
            'farmer_group'    => ucwords($request->farmer_group),
            'desil'           => $request->desil,
            'subsektor'       => $request->subsektor ? ucwords(strtolower($request->subsektor)) : null,
            'komoditas_mt1'   => $request->komoditas_mt1 ? ucwords(strtolower($request->komoditas_mt1)) : null,
            'komoditas_mt2'   => $request->komoditas_mt2 ? ucwords(strtolower($request->komoditas_mt2)) : null,
            'komoditas_mt3'   => $request->komoditas_mt3 ? ucwords(strtolower($request->komoditas_mt3)) : null,
            'farmer_group_id' => $idFarmerGroup,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Petani berhasil ditambahkan.',
            'data'    => null
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $farmer = Farmer::with('subdistrict')->find($id);

        if (!$farmer) {
            return response()->json([
                'status'  => false,
                'message' => 'Petani tidak ditemukan.',
                'data'    => null
            ], 404);
        }

        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role !== 1 && !empty($user->id_district)) {
            $districtId = $farmer->subdistrict ? (int) $farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'nik'            => 'required|digits:16|unique:farmers,nik,' . $id,
            'land_area'      => 'required|numeric|min:0',
            'id_subdistrict' => 'required|integer|exists:subdistricts,id',
            'address'        => 'required|string|max:500',
            'farmer_group'   => 'required|string|max:255',
            // Validasi opsional
            'desil'          => 'nullable|integer|min:1|max:10',
            'subsektor'      => 'nullable|string|max:50',
            'komoditas_mt1'  => 'nullable|string|max:100',
            'komoditas_mt2'  => 'nullable|string|max:100',
            'komoditas_mt3'  => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        if ($user && (int) $user->role !== 1 && !empty($user->id_district)) {
            $targetSub = DB::table('subdistricts')->where('id', (int) $request->id_subdistrict)->first();
            if (!$targetSub || (int) $targetSub->id_district !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak dapat memindahkan petani ke desa di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        // Resolve farmer_group_id untuk konsistensi FK
        $idFarmerGroup = $farmer->farmer_group_id;
        if (!empty($request->farmer_group)) {
            $farmerGroupRecord = FarmerGroup::where('name', ucwords($request->farmer_group))->first();
            if ($farmerGroupRecord) {
                $idFarmerGroup = $farmerGroupRecord->id;
            } else {
                $idFarmerGroup = null;
            }
        }

        $data = [
            'name'            => ucwords($request->input('name', $farmer->name)),
            'nik'             => $request->input('nik', $farmer->nik),
            'id_subdistrict'  => $request->input('id_subdistrict', $farmer->id_subdistrict),
            'land_area'       => $request->input('land_area', $farmer->land_area),
            'address'         => $request->input('address', $farmer->address),
            'farmer_group'    => ucwords($request->input('farmer_group', $farmer->farmer_group)),
            'desil'           => $request->input('desil', $farmer->desil),
            'subsektor'       => $request->input('subsektor') !== null ? ucwords(strtolower($request->input('subsektor'))) : $farmer->subsektor,
            'komoditas_mt1'   => $request->input('komoditas_mt1') !== null ? ucwords(strtolower($request->input('komoditas_mt1'))) : $farmer->komoditas_mt1,
            'komoditas_mt2'   => $request->input('komoditas_mt2') !== null ? ucwords(strtolower($request->input('komoditas_mt2'))) : $farmer->komoditas_mt2,
            'komoditas_mt3'   => $request->input('komoditas_mt3') !== null ? ucwords(strtolower($request->input('komoditas_mt3'))) : $farmer->komoditas_mt3,
            'farmer_group_id' => $idFarmerGroup,
        ];

        $farmer->update($data);

        return response()->json([
            'status'  => true,
            'message' => 'Petani berhasil diubah.',
            'data'    => null
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $farmer = Farmer::with('subdistrict')->find($id);
        if (!$farmer) {
            return response()->json([
                'status'  => false,
                'message' => 'Petani tidak ditemukan.',
                'data'    => null
            ], 404);
        }

        $user = request()->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role !== 1 && !empty($user->id_district)) {
            $districtId = $farmer->subdistrict ? (int) $farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        $name = $farmer->name;

        $farmer->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Petani ' . $name . ' berhasil dihapus.',
            'data'    => null
        ], 200);
    }

    public function import(Request $request)
    {
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator Kabupaten yang memiliki wewenang untuk mengimpor data petani.',
                'data'    => null
            ], 403);
        }

        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx|max:20128',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'data'    => null
            ], 422);
        }

        try {
            $file = $request->file('file');
            $fileName = time() . '_farmer_data_' . Str::random(8) . '.xlsx';
            $destDir = storage_path('app/imports');
            if (!\Illuminate\Support\Facades\File::isDirectory($destDir)) {
                \Illuminate\Support\Facades\File::makeDirectory($destDir, 0750, true);
            }
            $file->move($destDir, $fileName);
            $filePath = $destDir . DIRECTORY_SEPARATOR . $fileName;

            Excel::queueImport(new FarmerImport, $filePath);

            return response()->json([
                'status'  => true,
                'message' => 'Data berhasil diimport.',
                'data'    => null
            ], 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengimpor data petani: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengimpor data. Silakan periksa format berkas Excel Anda.',
                'data'    => null
            ], 500);
        }
    }

    public function export(Request $request)
    {
        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$user) {
            abort(401, 'Unauthorized: Anda harus login untuk mengunduh data.');
        }

        ini_set('memory_limit', '1024M');
        set_time_limit(180);

        $fileName = 'data_petani_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($user) {
            $file = fopen('php://output', 'w');
            
            fputcsv($file, ['NIK', 'Nama', 'Kelompok Tani', 'Luas Lahan', 'Kecamatan', 'Desa', 'Alamat']);

            $query = DB::table('farmers')
                ->leftJoin('subdistricts', 'farmers.id_subdistrict', '=', 'subdistricts.id')
                ->leftJoin('districts', 'subdistricts.id_district', '=', 'districts.id')
                ->select([
                    'farmers.nik',
                    'farmers.name',
                    'farmers.farmer_group',
                    'farmers.land_area',
                    'districts.name as nama_kecamatan',
                    'subdistricts.name as nama_desa',
                    'farmers.address'
                ])
                ->orderBy('farmers.id');

            if ($user && isset($user->id_district) && !empty($user->id_district)) {
                $query->where('subdistricts.id_district', $user->id_district);
            }

            $sanitizeCsv = function ($val): string {
                $str = (string) ($val ?? '');
                if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
                    return "'" . $str;
                }
                return $str;
            };

            $query->chunk(2000, function($farmers) use ($file, $sanitizeCsv) {
                foreach ($farmers as $farmer) {
                    fputcsv($file, [
                        "'" . ($farmer->nik ?? ''),
                        $sanitizeCsv($farmer->name ?? ''),
                        $sanitizeCsv($farmer->farmer_group ?? ''),
                        $farmer->land_area ?? 0,
                        $sanitizeCsv($farmer->nama_kecamatan ?? ''),
                        $sanitizeCsv($farmer->nama_desa ?? ''),
                        $sanitizeCsv($farmer->address ?? ''),
                    ]);
                }
                
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            });

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}