<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Imports\DataHelpImport;
use App\Models\DataHelper;
use App\Models\FarmerGroup;
use App\Models\Program;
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

        $start = max(0, $start);
        $safeLength = $length > 0 ? min($length, 5000) : 100;
        $query->skip($start)->take($safeLength);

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

        $helper = DataHelper::with(['farmer.subdistrict', 'farmerGroup.subdistrict'])->find($id);
        if (!$helper) {
            return response()->json([
                'status'  => false,
                'message' => 'Data bantuan tidak ditemukan.',
            ], 404);
        }

        if ($denied = $this->ensureHelperDistrictAccess($request, $helper)) {
            return $denied;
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
            'picture'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], $this->coordinateValidationMessages());

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role !== 1 && !empty($user->id_district)) {
            $farmer = \App\Models\Farmer::with('subdistrict')->find((int) $request->farmer_id);
            $farmerDistrictId = ($farmer && $farmer->subdistrict) ? (int) $farmer->subdistrict->id_district : null;
            if ($farmerDistrictId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses menambah bantuan untuk petani di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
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
            $cleanExt = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = in_array($cleanExt, $allowed, true) ? $cleanExt : 'jpg';
            $filename = time() . '_' . Str::random(16) . '.' . $ext;
            $uploadDir = public_path('uploads');
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $file->move($uploadDir, $filename);
            $cpanelDir = base_path('../public_html/uploads');
            $primaryFile = $uploadDir . '/' . $filename;
            $cpanelFile = $cpanelDir . '/' . $filename;
            if (is_file($primaryFile) && is_dir($cpanelDir) && $primaryFile !== $cpanelFile) {
                @copy($primaryFile, $cpanelFile);
            }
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
        $data = DataHelper::with(['farmer.subdistrict', 'farmerGroup.subdistrict'])->find($id);
        if (!$data) {
            return Response::json(['message' => 'Data not found'], 404);
        }

        if ($denied = $this->ensureHelperDistrictAccess(request(), $data)) {
            return $denied;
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
            'picture'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ], $this->coordinateValidationMessages());

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data'    => null
            ], 422);
        }

        $helper = DataHelper::with(['farmer.subdistrict', 'farmerGroup.subdistrict'])->find($id);
        if (!$helper) {
            return response()->json(['error' => 'Data not found'], 404);
        }

        if ($denied = $this->ensureHelperDistrictAccess($request, $helper)) {
            return $denied;
        }

        // Ambil hanya field fillable + sanitize koordinat (cegah Role 2 memindahkan farmer_id / farmer_group_id ke wilayah lain)
        $fillable = (new DataHelper)->getFillable();
        $updateData = $request->only($fillable);
        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role !== 1 && !empty($user->id_district)) {
            unset($updateData['farmer_id'], $updateData['farmer_group_id']);
        }
        $updateData['koordinat'] = $this->sanitizeCoordinate($request->input('koordinat'));

        if ($request->hasFile('picture')) {
            if ($helper->picture && file_exists(public_path('uploads/' . basename($helper->picture)))) {
                @unlink(public_path('uploads/' . basename($helper->picture)));
            }
            $cpanelOld = base_path('../public_html/uploads/' . basename((string) $helper->picture));
            if ($helper->picture && file_exists($cpanelOld)) {
                @unlink($cpanelOld);
            }

            $file = $request->file('picture');
            $cleanExt = strtolower($file->extension() ?: $file->getClientOriginalExtension());
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = in_array($cleanExt, $allowed, true) ? $cleanExt : 'jpg';
            $filename = time() . '_' . Str::random(16) . '.' . $ext;
            $uploadDir = public_path('uploads');
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $file->move($uploadDir, $filename);
            $cpanelDir = base_path('../public_html/uploads');
            $primaryFile = $uploadDir . '/' . $filename;
            $cpanelFile = $cpanelDir . '/' . $filename;
            if (is_file($primaryFile) && is_dir($cpanelDir) && $primaryFile !== $cpanelFile) {
                @copy($primaryFile, $cpanelFile);
            }
            $updateData['picture'] = $filename;
        }

        $helper->update($updateData);

        return response()->json([
            'status'  => true,
            'message' => 'Data berhasil diubah.',
            'data'    => $helper
        ], 200);
    }

    public function destroy(Request $request, $id)
    {
        $helper = DataHelper::with(['farmer.subdistrict', 'farmerGroup.subdistrict'])->find($id);
        if (!$helper) {
            return response()->json(['error' => 'Data not found'], 404);
        }

        if ($denied = $this->ensureHelperDistrictAccess($request, $helper)) {
            return $denied;
        }

        if ($helper->picture) {
            $filePath = public_path('uploads/' . basename($helper->picture));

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
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator Kabupaten yang memiliki wewenang mengimpor data bantuan.',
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
            $fileName = time() . '_data_support_' . Str::random(12) . '.xlsx';
            $destDir = storage_path('app/imports');
            if (!\Illuminate\Support\Facades\File::isDirectory($destDir)) {
                \Illuminate\Support\Facades\File::makeDirectory($destDir, 0750, true);
            }
            $file->move($destDir, $fileName);
            $filePath = $destDir . DIRECTORY_SEPARATOR . $fileName;

            $failedFileName = 'failed_data_' . date('Y-m-d_His') . '_' . Str::random(12) . '.xlsx';
            $import = new DataHelpImport($failedFileName);
            Excel::queueImport($import, $filePath);

            $failedFileUrl = route('dashboard.data-support.failed-import', ['filename' => $failedFileName]);

            return response()->json([
                'status'  => true,
                'message' => 'Data berhasil diimport.',
                'data'    => [
                    'failed_file' => $failedFileUrl
                ]
            ], 200);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengimpor data bantuan: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengimpor data. Silakan periksa format berkas Excel Anda.',
                'data'    => null
            ], 500);
        }
    }

    /**
     * Unduh file hasil baris gagal impor secara aman dari storage privat (Khusus Admin Role 1).
     */
    public function downloadFailedImport(Request $request, string $filename)
    {
        $authUser = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            abort(403, 'Hanya Administrator yang berwenang mengunduh berkas ini.');
        }

        $safeName = basename($filename);
        if ($safeName !== $filename || !preg_match('/^failed_data_[A-Za-z0-9_-]+\.xlsx$/', $safeName)) {
            abort(404);
        }

        $path = storage_path('app/private/exports/' . $safeName);
        if (!\Illuminate\Support\Facades\File::exists($path)) {
            abort(404);
        }

        return response()->download($path, $safeName);
    }

    private function ensureHelperDistrictAccess(Request $request, DataHelper $helper)
    {
        $user = $request->user() ?: \App\Http\Controllers\FuncController::getUser();
        if ($user && (int) $user->role !== 1 && !empty($user->id_district)) {
            $districtId = ($helper->farmer && $helper->farmer->subdistrict)
                ? (int) $helper->farmer->subdistrict->id_district
                : (($helper->farmerGroup && $helper->farmerGroup->subdistrict)
                    ? (int) $helper->farmerGroup->subdistrict->id_district
                    : null);

            if ($districtId !== (int) $user->id_district) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak memiliki hak akses data di luar wilayah tugas Anda.',
                    'data'    => null
                ], 403);
            }
        }
        return null;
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
}