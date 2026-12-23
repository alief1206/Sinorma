<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Imports\DataHelpImport;
use App\Models\AssistanceVoucher;
use App\Models\DataHelper;
use App\Models\FarmerGroup;
use App\Models\Program;
use App\Models\RetailKiosk;
use App\Services\VoucherSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class DataHelpController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $draw   = intval($request->input('draw'));
        $start  = intval($request->input('start'));
        $length = intval($request->input('length'));

        $searchValue = $request->input('search.value');

        // Ambil filter bawaan DataTable (pencarian per kolom)
        $filterDistrict    = isset($request->input('columns')[1]['search']['value']) ? $request->input('columns')[1]['search']['value'] : '';
        $filterSubdistrict = isset($request->input('columns')[2]['search']['value']) ? $request->input('columns')[2]['search']['value'] : '';
        $filterFarmerGroup = isset($request->input('columns')[5]['search']['value']) ? $request->input('columns')[5]['search']['value'] : '';
        $filteryears       = isset($request->input('columns')[8]['search']['value']) ? $request->input('columns')[8]['search']['value'] : '';

        // Filter berbasis ID dari Select2 Multi
        $selectedPrograms     = $this->normalizeFilter($request->input('selected_programs'));
        $selectedDistricts    = $this->normalizeFilter($request->input('selected_districts'));
        $selectedSubdistricts = $this->normalizeFilter($request->input('selected_subdistricts'));
        $selectedFarmerGroups = $this->normalizeFilter($request->input('selected_farmer_groups'));
        $selectedYears        = $this->normalizeFilter($request->input('selected_years'));
        $selectedOfficers     = $this->normalizeFilter($request->input('selected_officers'));

        // Query Relasi Eloquent
        $query = DataHelper::with([
            'farmer.subdistrict.user',
            'farmer.subdistrict.district',
            'farmer.farmerGroup',
            'farmerGroup.subdistrict.district',
            'program'
        ]);

        if ($user && $user->role == '2') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('farmer.subdistrict.district', function ($q2) use ($user) {
                    $q2->where('id', $user->id_district);
                })->orWhereHas('farmerGroup.subdistrict.district', function ($q2) use ($user) {
                    $q2->where('id', $user->id_district);
                });
            });
        }

        // --- FILTER SELECT2 MULTI-SELECT BERBASIS ID ---
        if (!empty($selectedPrograms)) {
            $query->whereIn('program_id', $selectedPrograms);
        }

        if (!empty($selectedDistricts)) {
            $query->where(function ($q) use ($selectedDistricts) {
                $q->whereHas('farmer.subdistrict.district', function ($q2) use ($selectedDistricts) {
                    $q2->whereIn('id', $selectedDistricts);
                })->orWhereHas('farmerGroup.subdistrict.district', function ($q2) use ($selectedDistricts) {
                    $q2->whereIn('id', $selectedDistricts);
                });
            });
        }

        if (!empty($selectedSubdistricts)) {
            $query->where(function ($q) use ($selectedSubdistricts) {
                $q->whereHas('farmer.subdistrict', function ($q2) use ($selectedSubdistricts) {
                    $q2->whereIn('id', $selectedSubdistricts);
                })->orWhereHas('farmerGroup.subdistrict', function ($q2) use ($selectedSubdistricts) {
                    $q2->whereIn('id', $selectedSubdistricts);
                });
            });
        }

        if (!empty($selectedFarmerGroups)) {
            $query->where(function ($q) use ($selectedFarmerGroups) {
                $q->whereIn('data_helps.farmer_group_id', $selectedFarmerGroups)
                  ->orWhereHas('farmer.farmerGroup', function ($q2) use ($selectedFarmerGroups) {
                      $q2->whereIn('id', $selectedFarmerGroups);
                  });
            });
        }

        if (!empty($selectedYears)) {
            $query->whereIn('year', $selectedYears);
        }

        if (!empty($selectedOfficers)) {
            $query->whereHas('farmer.subdistrict.user', function ($q) use ($selectedOfficers) {
                $q->whereIn('id', $selectedOfficers);
            });
        }

        // --- FILTER PENCARIAN PER KOLOM ---
        if ($filterDistrict) {
            $query->where(function ($q) use ($filterDistrict) {
                $q->whereHas('farmer.subdistrict.district', function ($q2) use ($filterDistrict) {
                    $q2->where('name', 'LIKE', "%{$filterDistrict}%");
                })->orWhereHas('farmerGroup.subdistrict.district', function ($q2) use ($filterDistrict) {
                    $q2->where('name', 'LIKE', "%{$filterDistrict}%");
                });
            });
        }

        if ($filterSubdistrict) {
            $query->where(function ($q) use ($filterSubdistrict) {
                $q->whereHas('farmer.subdistrict', function ($q2) use ($filterSubdistrict) {
                    $q2->where('name', 'LIKE', "%{$filterSubdistrict}%");
                })->orWhereHas('farmerGroup.subdistrict', function ($q2) use ($filterSubdistrict) {
                    $q2->where('name', 'LIKE', "%{$filterSubdistrict}%");
                });
            });
        }

        if ($filterFarmerGroup) {
            $query->where(function ($q) use ($filterFarmerGroup) {
                $q->whereHas('farmerGroup', function ($q2) use ($filterFarmerGroup) {
                    $q2->where('name', 'LIKE', "%{$filterFarmerGroup}%");
                })->orWhereHas('farmer.farmerGroup', function ($q2) use ($filterFarmerGroup) {
                    $q2->where('name', 'LIKE', "%{$filterFarmerGroup}%");
                });
            });
        }

        if ($filteryears) {
            $query->where('year', 'LIKE', "%{$filteryears}%");
        }

        // Handle search global
        if ($searchValue) {
            $query->where(function ($q) use ($searchValue) {
                $q->whereHas('farmer', function ($query) use ($searchValue) {
                    $query->where('nik', 'LIKE', "%{$searchValue}%")
                          ->orWhere('name', 'LIKE', "%{$searchValue}%");
                })->orWhereHas('farmerGroup', function ($query) use ($searchValue) {
                    $query->where('name', 'LIKE', "%{$searchValue}%");
                })->orWhereHas('program', function ($query) use ($searchValue) {
                    $query->where('name', 'LIKE', "%{$searchValue}%");
                })->orWhere('data_helps.year', 'LIKE', "%{$searchValue}%")
                  ->orWhere('data_helps.status', 'LIKE', "%{$searchValue}%");
            });
        }

        $totalRecords = $query->count();

        if ($length > 0 && $length <= 50000) {
            $query->skip($start)->take($length);
        }

        $data = $query->get();

        return response()->json([
            'message'         => 'Berhasil mengambil data.',
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data'            => $data->map(function ($item) {
                $groupName = optional($item->farmerGroup)->name 
                    ?? (optional(optional($item->farmer)->farmerGroup)->name 
                    ?? (optional($item->farmer)->farmer_group ?? '-'));

                $districtName = optional(optional(optional($item->farmer)->subdistrict)->district)->name 
                    ?: (optional(optional(optional($item->farmerGroup)->subdistrict)->district)->name ?: '-');

                $subdistrictName = optional(optional($item->farmer)->subdistrict)->name 
                    ?: (optional(optional($item->farmerGroup)->subdistrict)->name ?: '-');

                $districtId = optional(optional(optional($item->farmer)->subdistrict)->district)->id 
                    ?? optional(optional(optional($item->farmerGroup)->subdistrict)->district)->id;

                $subdistrictId = optional(optional($item->farmer)->subdistrict)->id 
                    ?? optional(optional($item->farmerGroup)->subdistrict)->id;

                $farmerName = optional($item->farmer)->name ?: '-';
                $farmerNik  = optional($item->farmer)->nik ?: '-';

                return [
                    'id'                      => $item->id,
                    'farmer_id'               => $item->farmer_id ?? '',
                    'program_id'              => $item->program_id ?? '',
                    'farmer_name'             => $farmerName,
                    'farmer_nik'              => $farmerNik,
                    'farmer_group'            => $groupName,
                    'district'                => $districtName,
                    'subdistrict'             => $subdistrictName,
                    'subdistrict_id'          => $subdistrictId,
                    'district_id'             => $districtId,
                    'program_name'            => optional($item->program)->name ?? '-',
                    'program_color'           => optional($item->program)->color ?? '#059669',
                    'unit'                    => $item->unit,
                    'year'                    => $item->year,
                    'status'                  => $item->status,
                    'satuan'                  => $item->satuan,
                    'koordinat'               => $item->koordinat,
                    'farmer_group_coordinate' => optional($item->farmerGroup)->coordinate ?: (
                        optional(optional($item->farmer)->farmerGroup)->coordinate ?: (
                            optional(FarmerGroup::where('name', optional($item->farmer)->farmer_group)->first())->coordinate ?? ''
                        )
                    ),
                    'subdistrict_coordinate'  => optional(optional($item->farmer)->subdistrict)->coordinate 
                        ?: (optional(optional($item->farmerGroup)->subdistrict)->coordinate ?? ''),
                    'picture'                 => $item->picture,
                    'officer_name'            => optional(optional(optional($item->farmer)->subdistrict)->user)->name ?? '-',
                ];
            })
        ]);
    }

    /**
     * 📊 Menghitung ringkasan jumlah petani per program berdasarkan filter yang aktif.
     */
    public function programSummary(Request $request)
    {
        $user = $request->user();

        $selectedPrograms     = $this->normalizeFilter($request->input('selected_programs'));
        $selectedDistricts    = $this->normalizeFilter($request->input('selected_districts'));
        $selectedSubdistricts = $this->normalizeFilter($request->input('selected_subdistricts'));
        $selectedFarmerGroups = $this->normalizeFilter($request->input('selected_farmer_groups'));
        $selectedYears        = $this->normalizeFilter($request->input('selected_years'));
        $selectedOfficers     = $this->normalizeFilter($request->input('selected_officers'));

        $aggregate = DataHelper::query()
            ->leftJoin('farmers', 'farmers.id', '=', 'data_helps.farmer_id')
            ->leftJoin('farmer_groups', function ($join) {
                $join->on('farmer_groups.id', '=', DB::raw('COALESCE(data_helps.farmer_group_id, farmers.farmer_group_id)'));
            })
            ->leftJoin('subdistricts', 'subdistricts.id', '=', 'farmers.id_subdistrict')
            ->leftJoin('districts', 'districts.id', '=', 'subdistricts.id_district')
            ->leftJoin('users as officers', 'officers.id', '=', 'subdistricts.user_id')
            ->when($user && $user->role == '2', fn ($q) => $q->where('districts.id', $user->id_district))
            ->when(!empty($selectedPrograms), fn ($q) => $q->whereIn('data_helps.program_id', $selectedPrograms))
            ->when(!empty($selectedDistricts), fn ($q) => $q->whereIn('districts.id', $selectedDistricts))
            ->when(!empty($selectedSubdistricts), fn ($q) => $q->whereIn('subdistricts.id', $selectedSubdistricts))
            ->when(!empty($selectedFarmerGroups), fn ($q) => $q->whereIn('farmer_groups.id', $selectedFarmerGroups))
            ->when(!empty($selectedYears), fn ($q) => $q->whereIn('data_helps.year', $selectedYears))
            ->when(!empty($selectedOfficers), fn ($q) => $q->whereIn('officers.id', $selectedOfficers))
            ->selectRaw('data_helps.program_id as pid, COUNT(DISTINCT data_helps.farmer_id) as jumlah_petani')
            ->groupBy('data_helps.program_id')
            ->pluck('jumlah_petani', 'pid');

        $programQuery = Program::query()
            ->select('id', 'name', 'color', 'year')
            ->orderBy('name');

        if (!empty($selectedPrograms)) {
            $programQuery->whereIn('id', $selectedPrograms);
        }

        $programs = $programQuery->get();

        $data = $programs->map(function ($program) use ($aggregate) {
            return [
                'id'            => $program->id,
                'name'          => $program->name,
                'color'         => $program->color ?? '#007bff',
                'year'          => $program->year,
                'jumlah_petani' => (int) ($aggregate[$program->id] ?? 0),
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil ringkasan program.',
            'data'    => $data,
        ]);
    }

    /**
     * Helper: Normalisasi nilai filter agar bisa dipakai di whereIn.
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
     * 📍 Memperbarui koordinat titik lokasi bantuan dari peta interaktif.
     */
    public function updateLocation(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $helper = DataHelper::find($id);
        if (!$helper) {
            return response()->json([
                'status'  => false,
                'message' => 'Data bantuan tidak ditemukan.',
            ], 404);
        }

        $coordinate = $this->sanitizeCoordinate(
            $request->input('latitude') . ', ' . $request->input('longitude')
        );

        if (!$coordinate) {
            return response()->json([
                'status'  => false,
                'message' => 'Format koordinat tidak valid.',
            ], 422);
        }

        $helper->koordinat = $coordinate;
        $helper->save();

        return response()->json([
            'status'  => true,
            'message' => 'Koordinat berhasil diperbarui.',
            'data'    => [
                'id'        => $helper->id,
                'koordinat' => $helper->koordinat,
            ],
        ]);
    }

    public function create() 
    {
        //
    }

    /**
     * Store Data Bantuan (Whitelisting Fillable Field & Sanitizer)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'farmer_id'  => 'required|integer',
            'program_id' => 'required|integer',
            'unit'       => 'required|string|max:255',
            'year'       => 'required|integer',
            'status'     => 'required|string|max:255',
            // Koordinat: Boleh kosong, jika diisi wajib format valid
            'koordinat'  => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[-+]?([1-8]?\d(\.\d+)?|90(\.0+)?),\s*[-+]?(180(\.0+)?|((1[0-7]\d)|([1-9]?\d))(\.\d+)?)$/'
            ],
            'picture'    => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ], $this->coordinateValidationMessages());

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        // Sanitize Auto-Fix: koreksi kesalahan input umum
        $koordinat = $this->sanitizeCoordinate($request->input('koordinat'));
        
        // Ambil hanya field fillable
        $fillable = (new DataHelper)->getFillable();
        $data = $request->only($fillable);
        
        // Override dengan koordinat yang sudah dibersihkan
        $data['koordinat'] = $koordinat;

        if ($request->hasFile('picture')) {
            $file = $request->file('picture');
            $cleanExt = strtolower($file->getClientOriginalExtension());
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = in_array($cleanExt, $allowed, true) ? $cleanExt : 'jpg';
            $filename = time() . '_' . Str::random(16) . '.' . $ext;
            $file->move(public_path('uploads'), $filename);
            $data['picture'] = $filename;
        }

        $helper = DataHelper::create($data);

        return response()->json([
            'status'  => true,
            'message' => 'Data berhasil disimpan.',
            'data'    => $helper
        ], 201);
    }

    public function show(string $id)
    {
        $data = DataHelper::with('farmer.subdistrict')->find($id);
        if (!$data) {
            return Response::json(['message' => 'Data not found'], 404);
        }

        $user = request()->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && $user->role != 1 && !empty($user->id_district)) {
            $districtId = ($data->farmer && $data->farmer->subdistrict) ? (int) $data->farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        return Response::json($data);
    }

    public function edit(string $id) 
    {
        //
    }

    /**
     * Update Data Bantuan (Whitelisting Fillable Field & Sanitizer)
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'unit'      => 'required|string|max:255',
            'year'      => 'required|integer',
            'status'    => 'required|string|max:255',
            // Koordinat: Sama seperti store
            'koordinat' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[-+]?([1-8]?\d(\.\d+)?|90(\.0+)?),\s*[-+]?(180(\.0+)?|((1[0-7]\d)|([1-9]?\d))(\.\d+)?)$/'
            ],
            'picture'   => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
        ], $this->coordinateValidationMessages());

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        $helper = DataHelper::with('farmer.subdistrict')->find($id);
        if (!$helper) {
            return response()->json(['error' => 'Data not found'], 404);
        }

        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && $user->role != 1 && !empty($user->id_district)) {
            $districtId = ($helper->farmer && $helper->farmer->subdistrict) ? (int) $helper->farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        // Ambil hanya field fillable + sanitize koordinat
        $fillable = (new DataHelper)->getFillable();
        $updateData = $request->only($fillable);
        $updateData['koordinat'] = $this->sanitizeCoordinate($request->input('koordinat'));

        if ($request->hasFile('picture')) {
            if ($helper->picture && file_exists(public_path('uploads/' . $helper->picture))) {
                @unlink(public_path('uploads/' . $helper->picture));
            }

            $file = $request->file('picture');
            $cleanExt = strtolower($file->getClientOriginalExtension());
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = in_array($cleanExt, $allowed, true) ? $cleanExt : 'jpg';
            $filename = time() . '_' . Str::random(16) . '.' . $ext;
            $file->move(public_path('uploads'), $filename);
            $updateData['picture'] = $filename;
        }

        $helper->update($updateData);

        return response()->json([
            'status'  => true,
            'message' => 'Data berhasil diubah.',
            'data'    => $helper
        ], 200);
    }

    public function destroy($id)
    {
        $helper = DataHelper::with('farmer.subdistrict')->find($id);
        if (!$helper) {
            return response()->json(['error' => 'Data not found'], 404);
        }

        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && $user->role != 1 && !empty($user->id_district)) {
            $districtId = ($helper->farmer && $helper->farmer->subdistrict) ? (int) $helper->farmer->subdistrict->id_district : null;
            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }

        if ($helper->picture) {
            $filePath = public_path('uploads/' . $helper->picture);

// Berkas dibiarkan untuk diproses oleh queue worker
        }

        $helper->delete();
        return response()->json([
            'status'  => true,
            'message' => 'Data deleted successfully',
        ], 200);
    }

    public function import(Request $request)
    {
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
            $fileName = time() . '_data_support_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $destDir = storage_path('app/imports');
            if (!\Illuminate\Support\Facades\File::isDirectory($destDir)) {
                \Illuminate\Support\Facades\File::makeDirectory($destDir, 0750, true);
            }
            $file->move($destDir, $fileName);
            $filePath = $destDir . DIRECTORY_SEPARATOR . $fileName;

            $failedFileName = 'failed_data_' . date('Y-m-d_His') . '.xlsx';
            $import = new DataHelpImport($failedFileName);
            Excel::queueImport($import, $filePath);

            $failedFileUrl = url('storage/exports/' . $failedFileName);

            return response()->json([
                'status'  => true,
                'message' => 'Data berhasil diimport.',
                'data'    => [
                    'failed_file' => $failedFileUrl
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage(),
                'data'    => null
            ], 500);
        }
    }

    // ==========================================
    // 🛡️ KOORDINAT VALIDATION & SANITIZER
    // ==========================================

    /**
     * Custom error messages untuk validasi koordinat.
     */
    private function coordinateValidationMessages(): array
    {
        return [
            'koordinat.regex' => 'Format koordinat salah! Gunakan format "latitude, longitude" dengan pemisah koma (contoh: -8.428564, 114.230966) atau kosongkan saja.',
            'koordinat.max'   => 'Koordinat terlalu panjang (maks 255 karakter).',
        ];
    }

    /**
     * Sanitize / auto-fix koordinat dari kesalahan ketik umum.
     * Mengembalikan string yang sudah bersih atau null jika tidak bisa diperbaiki.
     *
     * Pola yang ditangani:
     *   - Trim whitespace di awal/akhir
     *   - Ganti double-space dengan single space
     *   - Auto-fix titik salah ketik di tengah (misal "-8.428564. 114.230966" → "-8.428564, 114.230966")
     *   - Auto-fix double titik (misal "-8.428564..114.230966")
     *   - Auto-fix penulisan pemisah simbol titik koma atau pipe "; " atau "| " → ", "
     *   - Auto-pasang koma jika user tulis spasi saja (misal "-8.428564 114.230966" → "-8.428564, 114.230966")
     */
    private function sanitizeCoordinate(?string $raw): ?string
    {
        if ($raw === null) return null;
        $coord = trim($raw);
        if ($coord === '') return null;

        // Normalkan whitespace: collapse multiple spaces into single space
        $coord = preg_replace('/\s+/', ' ', $coord);

        // Auto-fix 1: Pola "-8.428564. 114.230966" → "-8.428564, 114.230966"
        $coord = preg_replace(
            '/^([-+]?\d+(?:\.\d+)?)\.\s+([-+]?\d+(?:\.\d+)?)$/',
            '$1, $2',
            $coord
        );

        // Auto-fix 2: Double titik ".." atau "... " di tengah
        $coord = preg_replace('/\s*\.\s*\.\s*/', '. ', $coord);

        // Auto-fix 3: Double koma ",,"
        $coord = preg_replace('/,{2,}/', ',', $coord);

        // Auto-fix 4: Pemisah titik koma atau pipe → koma
        $coord = str_replace([';', '|'], ',', $coord);

        // Auto-fix 5: Jika tidak ada koma tapi ada spasi di antara dua angka desimal,
        // inject koma. (misal "-8.428564 114.230966" → "-8.428564, 114.230966")
        if (strpos($coord, ',') === false && preg_match('/^[-+]?\d+(?:\.\d+)?\s+[-+]?\d+(?:\.\d+)?$/', $coord)) {
            $coord = preg_replace('/\s+/', ', ', $coord, 1);
        }

        // Auto-fix 6: Trim trailing comma atau dot
        $coord = trim($coord, " \t\n\r\0\x0B,.");

        // Normalkan: pastikan tepat satu spasi setelah koma
        $coord = preg_replace('/,\s*/', ', ', $coord);

        // Validasi akhir: jika tidak sesuai pola valid "lat, lng" → paksa null agar fallback berjalan
        $validPattern = '/^[-+]?([1-8]?\d(\.\d+)?|90(\.0+)?),\s*[-+]?(180(\.0+)?|((1[0-7]\d)|([1-9]?\d))(\.\d+)?)$/';
        if (!preg_match($validPattern, $coord)) {
            return null;
        }

        return $coord;
    }

    /**
     * Terbitkan E-Voucher Pupuk Bersubsidi
     */
    public function generateVoucher(Request $request, $id)
    {
        $dataHelp = DataHelper::with(['farmer.farmerGroup', 'farmer.subdistrict.district', 'program'])->findOrFail($id);

        // Cek jika voucher untuk data bantuan ini sudah pernah dibuat
        $existing = AssistanceVoucher::where('reference_id', $dataHelp->id)
            ->where('voucher_type', 'PUPUK_SUBSIDI')
            ->first();

        if ($existing) {
            return response()->json([
                'status'     => true,
                'message'    => 'Voucher untuk alokasi bantuan ini sudah aktif.',
                'data'       => $existing,
                'masked_nik' => VoucherSecurityService::maskNik(optional($dataHelp->farmer)->nik),
            ]);
        }

        $voucherCode = VoucherSecurityService::generateCode('PUPUK_SUBSIDI');
        $targetLoc = optional($dataHelp->farmer->farmerGroup)->name ?? 'Kios Resmi Desa';
        $signature = VoucherSecurityService::generateSignature(
            $voucherCode,
            $dataHelp->farmer_id,
            'PUPUK_SUBSIDI',
            $targetLoc
        );

        $voucher = AssistanceVoucher::create([
            'voucher_code'      => $voucherCode,
            'farmer_id'         => $dataHelp->farmer_id,
            'voucher_type'      => 'PUPUK_SUBSIDI',
            'reference_id'      => $dataHelp->id,
            'item_name'         => optional($dataHelp->program)->name ?? 'Pupuk Bersubsidi',
            'quantity'          => $dataHelp->unit,
            'unit_satuan'       => $dataHelp->satuan ?? 'kg',
            'target_location'   => $targetLoc,
            'coordinate'        => $dataHelp->koordinat,
            'status'            => 'ACTIVE',
            'signature_hash'    => $signature,
            'catatan_transaksi' => 'Diterbitkan via Sistem SINORMA TANI.',
            'ip_address'        => $request->ip(),
        ]);

        return response()->json([
            'status'     => true,
            'message'    => 'E-Voucher pupuk bersubsidi berhasil diterbitkan!',
            'data'       => $voucher,
            'masked_nik' => VoucherSecurityService::maskNik(optional($dataHelp->farmer)->nik),
        ], 201);
    }

    /**
     * Verifikasi Keabsahan E-Voucher (Anti-Pemalsuan & Anti-Double Spending)
     */
    public function verifyVoucher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'voucher_code' => 'required|string',
            'token'        => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $code = trim($request->voucher_code);
        $voucher = AssistanceVoucher::with(['farmer.farmerGroup', 'farmer.subdistrict.district'])
            ->where('voucher_code', $code)
            ->first();

        if (!$voucher) {
            return response()->json([
                'status'  => false,
                'message' => 'Kode voucher tidak terdaftar dalam pangkalan data resmi.',
            ], 404);
        }

        // Jika QR token disertakan, verifikasi integritas cryptographic HMAC
        if ($request->filled('token')) {
            $isValidToken = VoucherSecurityService::verify($voucher, $request->token);
            if (!$isValidToken) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Peringatan Keamanan: Token digital HMAC tidak valid / QR Code terindikasi palsu!',
                ], 403);
            }
        }

        // Cek apakah masa berlaku voucher sudah kedaluwarsa
        $isExpired = $voucher->status === 'EXPIRED'
            || ($voucher->status === 'ACTIVE' && $voucher->end_date && now()->startOfDay()->gt($voucher->end_date));
        if ($isExpired && $voucher->status === 'ACTIVE') {
            $voucher->update(['status' => 'EXPIRED']);
        }

        $farmer = $voucher->farmer;
        $desil = $farmer ? VoucherSecurityService::resolveDesil($farmer->desil, $farmer->nik) : null;
        $desilInfo = VoucherSecurityService::classifyDesil($desil);

        return response()->json([
            'status'     => true,
            'message'    => $isExpired ? 'Voucher telah melewati batas masa berlaku (EXPIRED).' : 'Voucher terverifikasi sah.',
            'data'       => [
                'voucher_code'    => $voucher->voucher_code,
                'voucher_type'    => $voucher->voucher_type,
                'item_name'       => $voucher->item_name,
                'quantity'        => $voucher->quantity,
                'unit_satuan'     => $voucher->unit_satuan,
                'status'          => $voucher->status,
                'farmer_name'     => optional($farmer)->name ?? 'Petani Penerima',
                'masked_nik'      => VoucherSecurityService::maskNik(optional($farmer)->nik),
                'desil'           => $desilInfo['desil'],
                'desil_label'     => $desilInfo['label'],
                'scheme_tier'     => $desilInfo['tier'],
                'scheme_label'    => $desilInfo['scheme'],
                'capital_note'    => $desilInfo['capital_note'],
                'poktan'          => optional(optional($farmer)->farmerGroup)->name ?? $voucher->target_location,
                'desa'            => optional(optional($farmer)->subdistrict)->name ?? '-',
                'kecamatan'       => optional(optional(optional($farmer)->subdistrict)->district)->name ?? '-',
                'end_date'        => optional($voucher->end_date)->format('d M Y'),
                'redeemed_at'     => optional($voucher->redeemed_at)->format('d M Y H:i'),
                'bukti_foto_url'  => $voucher->photo_url,
                'can_redeem'      => ($voucher->status === 'ACTIVE' && !$isExpired),
            ],
        ]);
    }

    /**
     * Penebusan E-Voucher oleh Kios Resmi (Atomic DB Transaction + LockForUpdate)
     */
    public function redeemVoucher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'voucher_code' => 'required|string',
            'token'        => 'nullable|string',
            'kiosk_code'   => 'nullable|string|max:100',
            'kios_name'    => 'nullable|string|max:255',
            'catatan'      => 'nullable|string|max:500',
            'bukti_foto'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Validasi kode kios resmi PIHC jika dikirim
        $kioskRecord = null;
        if ($request->filled('kiosk_code')) {
            $kioskRecord = RetailKiosk::where('code', trim($request->kiosk_code))->first();
            if (!$kioskRecord) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Kode kios pengecer tidak terdaftar pada master kios resmi PIHC Kabupaten Banyuwangi.',
                ], 422);
            }
        }

        return DB::transaction(function () use ($request, $kioskRecord) {
            $voucher = AssistanceVoucher::where('voucher_code', trim($request->voucher_code))
                ->lockForUpdate()
                ->first();

            if (!$voucher) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Voucher tidak ditemukan.',
                ], 404);
            }

            if ($voucher->status === 'ACTIVE' && $voucher->end_date && now()->startOfDay()->gt($voucher->end_date)) {
                $voucher->update(['status' => 'EXPIRED']);
            }

            if ($voucher->status !== 'ACTIVE') {
                $tgl = optional($voucher->redeemed_at)->format('d M Y H:i') ?? 'sebelumnya';
                $msg = $voucher->status === 'EXPIRED'
                    ? 'Masa berlaku voucher ini telah kedaluwarsa (EXPIRED) dan tidak dapat ditebus.'
                    : "Voucher ini berstatus {$voucher->status} dan sudah pernah ditebus pada {$tgl}. Penebusan ganda ditolak demi keamanan!";
                return response()->json([
                    'status'  => false,
                    'message' => $msg,
                ], 422);
            }

            // Validasi integritas token jika ada
            if ($request->filled('token') && !VoucherSecurityService::verify($voucher, $request->token)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Token digital tidak valid. Transaksi dibatalkan.',
                ], 403);
            }

            $photoName = null;
            if ($request->hasFile('bukti_foto')) {
                $file = $request->file('bukti_foto');
                $cleanExt = strtolower($file->getClientOriginalExtension());
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $ext = in_array($cleanExt, $allowed, true) ? $cleanExt : 'jpg';
                $photoName = 'redeem_' . time() . '_' . Str::random(12) . '.' . $ext;
                $file->move(public_path('uploads'), $photoName);
            }

            $kios = $kioskRecord
                ? "{$kioskRecord->name} ({$kioskRecord->code})"
                : strip_tags(trim((string) $request->input('kios_name', 'Kios Resmi')));
            $catatan = strip_tags(trim((string) $request->input('catatan', 'Penebusan pupuk bersubsidi sah')));

            $voucher->update([
                'status'            => 'REDEEMED',
                'redeemed_at'       => now(),
                'bukti_foto'        => $photoName,
                'catatan_transaksi' => "Ditebus di [{$kios}]: {$catatan}",
                'ip_address'        => $request->ip(),
            ]);

            // Sinkronkan status di data_helps jika terkait
            if ($voucher->reference_id && $voucher->voucher_type === 'PUPUK_SUBSIDI') {
                DataHelper::where('id', $voucher->reference_id)->update(['status' => 'Disalurkan']);
            }

            return response()->json([
                'status'  => true,
                'message' => 'Penebusan voucher berhasil diproses! Pupuk dapat diserahkan kepada petani.',
                'data'    => [
                    'voucher_code' => $voucher->voucher_code,
                    'status'       => $voucher->status,
                    'redeemed_at'  => $voucher->redeemed_at->format('d M Y H:i:s'),
                    'photo_url'    => $voucher->photo_url,
                ]
            ]);
        });
    }

    /**
     * List Data E-Voucher Bantuan (Untuk Dashboard Monitoring Kios & Admin)
     */
    public function voucherIndex(Request $request)
    {
        $query = AssistanceVoucher::with(['farmer.farmerGroup', 'farmer.subdistrict.district']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('voucher_type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('voucher_code', 'like', "%{$search}%")
                  ->orWhere('item_name', 'like', "%{$search}%")
                  ->orWhere('target_location', 'like', "%{$search}%");
            });
        }

        $vouchers = $query->orderBy('created_at', 'desc')->paginate(15);

        // Mask NIK on each farmer
        $vouchers->getCollection()->transform(function ($v) {
            if ($v->farmer) {
                $v->farmer->masked_nik = VoucherSecurityService::maskNik($v->farmer->nik);
                unset($v->farmer->nik);
            }
            $v->photo_url = $v->photo_url;
            return $v;
        });

        return response()->json([
            'status' => true,
            'data'   => $vouchers,
        ]);
    }
}