<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProgramController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $produk = Program::query();

        // Dukung pencarian baik dari DataTables (search[value]) maupun query string umum (search / q)
        $search = '';
        if (is_array($request->input('search')) && !empty($request->input('search.value'))) {
            $search = trim((string) $request->input('search.value'));
        } elseif ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim((string) $request->input('search'));
        } elseif ($request->filled('q') && is_string($request->input('q'))) {
            $search = trim((string) $request->input('q'));
        }

        if (!empty($search)) {
            $produk->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            });
        }

        $total_data = $produk->count();
        $start = intval($request->input('start', 0));

        $produk = $produk->orderBy('name', 'asc');

        // PENTING: Hanya lakukan pagination/limit jika secara eksplisit diminta oleh DataTables atau ada length > 0
        // Jika dipanggil oleh dropdown/select/filter modal (tanpa 'draw' dan tanpa 'length'), ambil SEMUA program tanpa dibatasi take(10).
        if ($request->has('length') && intval($request->input('length')) > 0) {
            $length = intval($request->input('length'));
            $produk = $produk->skip($start)->take($length);
        } elseif ($request->has('draw') && (!$request->has('length') || intval($request->input('length')) > 0)) {
            // Default pagination 10 hanya untuk permintaan DataTables
            $length = $request->has('length') ? intval($request->input('length')) : 10;
            $produk = $produk->skip($start)->take($length);
        }

        $data = $produk->get();

        // Decode JSON status field untuk setiap row
        foreach ($data as $p) {
            if (is_string($p->status)) {
                $p->status = json_decode($p->status);
            }
            if (!isset($p->description)) {
                $p->description = null;
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data.',
            'data' => $data,
            'draw' => intval($request->input('draw', 1)),
            'recordsTotal' => $total_data,
            'recordsFiltered' => $total_data,
        ], 200);
    }

    /**
     * Get statuses allowed by specific program ID.
     */
    public function getStatusByProgram($programId)
    {
        $program = Program::find($programId);
        if (!$program) {
            return response()->json(['status' => false, 'message' => 'Program not found'], 404);
        }
        $statuses = json_decode($program->status);
        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data status.',
            'data' => $statuses,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'status' => 'required|array|min:1',
            'status.*' => 'required|string|max:100',
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'year' => 'nullable|integer|min:1900|max:2100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data' => null
            ], 422);
        }

        $statusVal = $request->status;
        if (is_array($statusVal)) {
            $statusVal = json_encode($statusVal);
        }

        $program = Program::create([
            'name'   => ucwords($request->name),
            'color'  => $request->color,
            'year'   => $request->year,
            'status' => $statusVal,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Data Program berhasil ditambahkan.',
            'data' => $program
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $program = Program::find($id);

        if (!$program) {
            return response()->json([
                'status' => false,
                'message' => 'Data Program tidak ditemukan.',
                'data' => null
            ], 422);
        }

        $program->status = json_decode($program->status);

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data.',
            'data' => $program
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $program = Program::find($id);

        if (!$program) {
            return response()->json([
                'status' => false,
                'message' => 'Data Program tidak ditemukan.',
                'data' => null
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'status' => 'required|array|min:1',
            'status.*' => 'required|string|max:100',
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'year' => 'nullable|integer|min:1900|max:2100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data' => null
            ], 422);
        }

        $statusInput = $request->input('status');
        if (is_string($statusInput)) {
            $statusInput = json_decode($statusInput, true);
        }

        $payload = [
            'name' => ucwords($request->input('name', $program->name)),
            'color' => $request->input('color', $program->color),
            'year' => $request->input('year', $program->year),
            'status' => json_encode($statusInput ?? (json_decode($program->status, true) ?? [])),
        ];

        $program->update($payload);

        return response()->json([
            'status' => true,
            'message' => 'Data Program berhasil diubah.',
            'data' => $program
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $program = Program::find($id);
        if (!$program) {
            return response()->json([
                'status' => false,
                'message' => 'Program tidak ditemukan.',
                'data' => null
            ], 422);
        }
        $name = $program->name;

        $program->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data Program ' . $name . ' berhasil dihapus.',
            'data' => null
        ], 200);
    }
}