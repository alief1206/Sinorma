<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Subdistrict; // <-- Menambahkan Model Subdistrict
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $produk = User::with(['district', 'subdistricts:id,user_id,name'])->select('*');

        $search = isset($request->search['value']) ? $request->search['value'] : '';
        if (!empty($search)) {
            $produk->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            });
        }

        $total_data = $produk->count();
        $rawLength = intval(isset($request->length) ? $request->length : 0);
        $start = max(0, intval(isset($request->start) ? $request->start : 0));

        $produk = $produk->orderBy("name", "asc");
        if (!isset($request->length) || !isset($request->start)) {
            $produk = $produk->limit(500)->get();
        } else {
            $length = max(1, min($rawLength > 0 ? $rawLength : 10, 250));
            $produk = $produk->skip($start)->take($length)->get();
        }
        
        // --- TAMBAHAN BARU: Tarik nama desa dan gabungkan dengan koma ---
        foreach ($produk as $p) {
            $p->desa_names = $p->subdistricts ? $p->subdistricts->pluck('name')->implode(', ') : '';
        }
        // -----------------------------------------------------------------
        
        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data.',
            'data' => $produk,
            'draw' => $request->draw,
            'recordsTotal' => $total_data,
            'recordsFiltered' => $total_data,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator yang memiliki wewenang untuk menambah pegawai baru.',
                'data'    => null
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
            'role' => 'nullable|in:1,2',
            'id_district' => 'nullable|integer|exists:districts,id',
        ], [
            'password.regex' => 'Kata sandi minimal 8 karakter dan wajib mengandung huruf besar, huruf kecil, serta angka.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data' => null
            ], 422);
        }

        // 1. Simpan data pegawai baru ke tabel users
        $employee = User::create([
            'name' => ucwords($request->name),
            'email' => $request->email,
            'id_district' => $request->id_district,
            'password' => bcrypt($request->password),  // Hash password
            'role' => $request->input('role', 2),
            'kategori_jabatan' => $request->input('kategori_jabatan', 'Penyuluh Pertanian (PPL)'),
        ]);

        // 2. LOGIKA BARU: Jika ada array subdistrict_ids yang dipilih, update tabel subdistricts
        if ($request->has('subdistrict_ids') && is_array($request->subdistrict_ids)) {
            Subdistrict::whereIn('id', $request->subdistrict_ids)->update([
                'user_id' => $employee->id
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Pegawai berhasil ditambahkan.',
            'data' => null
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $employee = User::find($id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Pegawai tidak ditemukan.',
                'data' => null
            ], 422);
        }

        // Ikut sertakan daftar ID desa yang sedang dipegang oleh pegawai ini
        $employee->subdistrict_ids = Subdistrict::where('user_id', $id)->pluck('id')->toArray();

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data.',
            'data' => $employee
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator yang memiliki wewenang untuk mengubah data pegawai.',
                'data'    => null
            ], 403);
        }

        $employee = User::find($id);

        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Pegawai tidak ditemukan.',
                'data' => null
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/',
            'role' => 'nullable|in:1,2',
            'id_district' => 'nullable|integer|exists:districts,id',
        ], [
            'password.regex' => 'Kata sandi minimal 8 karakter dan wajib mengandung huruf besar, huruf kecil, serta angka.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data' => null
            ], 422);
        }

        $oldRole = (int) $employee->role;
        $newRole = (int) $request->input('role', $employee->role);

        $data = [
            'name' => ucwords($request->input('name', $employee->name)),
            'email' => $request->input('email', $employee->email),
            'role' => $newRole,
            'kategori_jabatan' => $request->input('kategori_jabatan', $employee->kategori_jabatan ?: 'Penyuluh Pertanian (PPL)'),
            'id_district' => $request->input('id_district', $employee->id_district),
        ];

        $shouldRevokeTokens = ($oldRole !== $newRole);
        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
            $shouldRevokeTokens = true;
        }

        $employee->update($data);

        if ($shouldRevokeTokens) {
            $employee->tokens()->delete();
        }

        // LOGIKA BARU SAAT UPDATE: 
        // Kosongkan dulu user_id lama dari desa-desa yang pernah dipegang pegawai ini sebelumnya
        Subdistrict::where('user_id', $id)->update(['user_id' => null]);

        // Kemudian isi user_id baru ke deretan desa yang baru saja dipilih
        if ($request->has('subdistrict_ids') && is_array($request->subdistrict_ids)) {
            Subdistrict::whereIn('id', $request->subdistrict_ids)->update([
                'user_id' => $id
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Pegawai berhasil diubah.',
            'data' => null
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $authUser = request()->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator yang memiliki wewenang untuk menghapus akun pegawai.',
                'data'    => null
            ], 403);
        }

        $employee = User::find($id);
        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Pegawai tidak ditemukan.',
                'data' => null
            ], 422);
        }

        if ((int) $employee->id === (int) $authUser->id) {
            return response()->json([
                'status'  => false,
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
                'data'    => null
            ], 422);
        }
        $name = $employee->name;

        // Saat pegawai dihapus, lepaskan juga keterikatannya di tabel subdistricts
        Subdistrict::where('user_id', $id)->update(['user_id' => null]);

        $employee->delete();

        return response()->json([
            'status' => true,
            'message' => 'Pegawai ' . $name . ' berhasil dihapus.',
            'data' => null
        ], 200);
    }
    public function import(\Illuminate\Http\Request $request)
    {
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator yang memiliki wewenang untuk mengimpor data pegawai.',
                'data'    => null
            ], 403);
        }

        // Validasi ekstensi berkas harus Excel
        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        try {
            $file = $request->file('file');
            
            // Eksekusi import massal menggunakan class yang baru dibuat
            \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\EmployeeImport, $file);

            return response()->json([
                'status' => true,
                'message' => 'Seluruh data petugas lapangan berhasil diimport ke sistem.',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengimpor pegawai: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Gagal mengimpor data pegawai. Silakan periksa format berkas Excel Anda.',
                'data' => null
            ], 500);
        }
    }
}