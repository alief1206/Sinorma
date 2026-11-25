<?php

namespace App\Http\Controllers;

use App\Exports\AlsintanReportExport;
use App\Models\AlsintanReport;
use App\Models\AssistanceVoucher;
use App\Models\District;
use App\Models\Farmer;
use App\Models\Subdistrict;
use App\Services\VoucherSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class AlsintanReportController extends Controller
{
    /**
     * Tampilan utama Dashboard Laporan Pemanfaatan Alsintan
     */
    public function index(): View
    {
        $user = FuncController::getUser();
        $districts = District::orderBy('name')->get();

        $stats = [
            'total'          => AlsintanReport::count(),
            'baik'           => AlsintanReport::where('condition', 'Baik')->count(),
            'rusak'          => AlsintanReport::whereIn('condition', ['Rusak Ringan', 'Rusak Berat'])->count(),
            'terverifikasi'  => AlsintanReport::where('status_verifikasi', 'Terverifikasi')->count(),
            'pending'        => AlsintanReport::where('status_verifikasi', 'Pending')->count(),
            'totalLuasLahan' => (float) (AlsintanReport::sum('total_area') ?: 0),
        ];

        return view('dashboard.alsintan.index', compact('user', 'districts', 'stats'));
    }

    /**
     * API Server-side DataTables
     */
    public function apiIndex(Request $request): JsonResponse
    {
        $query = AlsintanReport::query();

        // 1. Search Global
        $search = $request->input('search.value');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('alsintan_name', 'like', "%{$search}%")
                    ->orWhere('kelompok_tani', 'like', "%{$search}%")
                    ->orWhere('user_and_location', 'like', "%{$search}%")
                    ->orWhere('kecamatan', 'like', "%{$search}%")
                    ->orWhere('desa', 'like', "%{$search}%");
            });
        }

        // 2. Filter Dinamis (Support Multi-Select Kecamatan)
        if ($request->filled('kecamatan')) {
            $kec = $request->kecamatan;
            if (is_array($kec)) {
                $query->whereIn('kecamatan', array_filter($kec));
            } else {
                $kecs = array_filter(explode(',', $kec));
                if (!empty($kecs)) {
                    $query->whereIn('kecamatan', $kecs);
                }
            }
        }

        if ($request->filled('desa')) {
            $query->where('desa', $request->desa);
        }

        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }

        if ($request->filled('status_verifikasi')) {
            $query->where('status_verifikasi', $request->status_verifikasi);
        }

        if ($request->filled('year')) {
            $query->whereYear('report_date', $request->year);
        }

        if ($request->filled('month')) {
            $query->whereMonth('report_date', $request->month);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('report_date', [$request->start_date, $request->end_date]);
        }

        $recordsTotal = AlsintanReport::count();
        $recordsFiltered = $query->count();

        // 3. Sorting & Pagination
        $columns = [
            0 => 'id',
            1 => 'report_date',
            2 => 'kecamatan',
            3 => 'kelompok_tani',
            4 => 'alsintan_name',
            5 => 'total_area',
            6 => 'condition',
            7 => 'rental_fee',
            8 => 'evidence_photo',
            9 => 'status_verifikasi',
            10 => 'id',
        ];

        $orderColIndex = $request->input('order.0.column', 1);
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderCol = $columns[$orderColIndex] ?? 'report_date';

        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 10);

        if ($length > 0) {
            $data = $query->orderBy($orderCol, $orderDir)
                ->skip($start)
                ->take($length)
                ->get();
        } else {
            $data = $query->orderBy($orderCol, $orderDir)->get();
        }

        // Tambahkan atribut photo_url
        $data->each(function ($item) {
            $item->photo_url = $item->photo_url;
            $item->formatted_report_date = optional($item->report_date)->format('d M Y');
            $item->formatted_start_date = optional($item->start_date)->format('d M Y');
            $item->formatted_end_date = optional($item->end_date)->format('d M Y');
        });

        return response()->json([
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    /**
     * API Detail Laporan (Show)
     */
    public function show($id): JsonResponse
    {
        $report = AlsintanReport::findOrFail($id);
        $report->photo_url = $report->photo_url;

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail laporan alsintan.',
            'data'    => $report,
        ]);
    }

    /**
     * API Simpan Laporan Manual oleh Admin
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'alsintan_name'     => 'required|string|max:255',
            'kelompok_tani'     => 'required|string|max:255',
            'kecamatan'         => 'required|string|max:255',
            'desa'              => 'required|string|max:255',
            'start_date'        => 'required|date',
            'end_date'          => 'required|date|after_or_equal:start_date',
            'total_area'        => 'required|numeric|min:0',
            'condition'         => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'maintenance_done'  => 'required|string',
            'description'       => 'nullable|string',
            'report_date'       => 'required|date',
            'user_and_location' => 'required|string',
            'rental_fee'        => 'nullable|numeric|min:0',
            'coordinate'        => 'nullable|string',
            'status_verifikasi' => 'required|in:Pending,Terverifikasi,Ditolak',
            'evidence_photo'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('evidence_photo')) {
            $data['evidence_photo'] = $this->handleUploadPhoto($request->file('evidence_photo'));
        }

        $report = AlsintanReport::create($data);

        return response()->json([
            'status'  => true,
            'message' => 'Laporan pemanfaatan alsintan berhasil ditambahkan.',
            'data'    => $report,
        ], 201);
    }

    /**
     * API Update Laporan Alsintan
     */
    public function update(Request $request, $id): JsonResponse
    {
        $report = AlsintanReport::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'alsintan_name'     => 'required|string|max:255',
            'kelompok_tani'     => 'required|string|max:255',
            'kecamatan'         => 'required|string|max:255',
            'desa'              => 'required|string|max:255',
            'start_date'        => 'required|date',
            'end_date'          => 'required|date|after_or_equal:start_date',
            'total_area'        => 'required|numeric|min:0',
            'condition'         => 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'maintenance_done'  => 'required|string',
            'description'       => 'nullable|string',
            'report_date'       => 'required|date',
            'user_and_location' => 'required|string',
            'rental_fee'        => 'nullable|numeric|min:0',
            'coordinate'        => 'nullable|string',
            'status_verifikasi' => 'required|in:Pending,Terverifikasi,Ditolak',
            'evidence_photo'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('evidence_photo')) {
            // Hapus foto lama jika ada
            $this->removeOldPhoto($report->evidence_photo);
            $data['evidence_photo'] = $this->handleUploadPhoto($request->file('evidence_photo'));
        } else {
            unset($data['evidence_photo']);
        }

        $report->update($data);

        return response()->json([
            'status'  => true,
            'message' => 'Laporan pemanfaatan alsintan berhasil diperbarui.',
            'data'    => $report,
        ]);
    }

    /**
     * API Hapus Laporan
     */
    public function destroy($id): JsonResponse
    {
        $report = AlsintanReport::findOrFail($id);

        if ($report->evidence_photo) {
            $this->removeOldPhoto($report->evidence_photo);
        }

        $report->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Laporan pemanfaatan alsintan berhasil dihapus.',
        ]);
    }

    /**
     * Ekspor Data ke Excel / CSV
     */
    public function export(Request $request)
    {
        $filters = [
            'kecamatan'         => $request->input('kecamatan'),
            'desa'              => $request->input('desa'),
            'condition'         => $request->input('condition'),
            'status_verifikasi' => $request->input('status_verifikasi'),
            'year'              => $request->input('year'),
            'month'             => $request->input('month'),
            'search'            => $request->input('search'),
        ];

        $filename = 'laporan_alsintan_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new AlsintanReportExport($filters), $filename);
    }

    /**
     * Tampilan Form Publik Mandiri (GET /laporanalsintan)
     */
    public function publicCreate(): View
    {
        $districts = District::orderBy('name')->get();

        return view('public.laporan_alsintan', compact('districts'));
    }

    /**
     * Endpoint Publik untuk Cascading Dropdown Desa (GET /laporanalsintan/subdistricts)
     */
    public function getPublicSubdistricts(Request $request): JsonResponse
    {
        $query = Subdistrict::query();

        if ($request->filled('id_district')) {
            $query->where('id_district', $request->id_district);
        } elseif ($request->filled('name')) {
            $district = District::where('name', $request->name)->first();
            if ($district) {
                $query->where('id_district', $district->id);
            } else {
                return response()->json([]);
            }
        }

        return response()->json($query->orderBy('name')->get());
    }

    /**
     * Endpoint Publik Cek Status Tiket / Voucher Peminjaman Traktor
     * (GET /laporanalsintan/check-ticket)
     */
    public function publicCheckTicket(Request $request): JsonResponse
    {
        $code = trim((string)$request->input('code'));
        if (empty($code)) {
            return response()->json([
                'status'  => false,
                'message' => 'Silakan masukkan kode booking tiket / voucher peminjaman.',
            ], 422);
        }

        $voucher = AssistanceVoucher::with('alsintanReport')
            ->where('voucher_code', $code)
            ->first();

        if (!$voucher) {
            return response()->json([
                'status'  => false,
                'message' => 'Tiket dengan kode ' . e($code) . ' tidak ditemukan dalam sistem.',
            ], 404);
        }

        $report = $voucher->alsintanReport;

        return response()->json([
            'status'  => true,
            'message' => 'Data tiket peminjaman berhasil ditemukan.',
            'voucher' => [
                'voucher_code'      => $voucher->voucher_code,
                'item_name'         => $voucher->item_name,
                'kelompok_tani'     => $report->kelompok_tani ?? $voucher->target_location,
                'user_and_location' => $report->user_and_location ?? '-',
                'start_date'        => optional($voucher->start_date)->format('d M Y') ?? '-',
                'end_date'          => optional($voucher->end_date)->format('d M Y') ?? '-',
                'total_area'        => $voucher->quantity . ' ' . $voucher->unit_satuan,
                'status_verifikasi' => $report->status_verifikasi ?? 'Pending',
                'status_voucher'    => $voucher->status,
                'signature_hash'    => $voucher->signature_hash,
                'created_at'        => optional($voucher->created_at)->format('d M Y H:i'),
            ],
        ]);
    }

    /**
     * Method Khusus Integrasi Lanjutan: Form Publik Mandiri
     * (POST /laporanalsintan) tanpa middleware auth
     */
    public function publicStore(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nik'               => 'nullable|string|max:25',
            'alsintan_name'     => 'required_without:alat_yang_dipinjam|string|max:255',
            'alat_yang_dipinjam'=> 'sometimes|string|max:255',
            'district'          => 'required_without_all:kecamatan,kelompok_kecamatan|string|max:100',
            'kecamatan'         => 'sometimes|string|max:100',
            'kelompok_kecamatan'=> 'sometimes|string|max:100',
            'subdistrict'       => 'required_without:desa|string|max:100',
            'desa'              => 'sometimes|string|max:100',
            'kelompok_tani'     => 'required|string|max:255',
            'start_date'        => 'nullable|date',
            'end_date'          => 'nullable|date|after_or_equal:start_date',
            'total_area'        => 'required_without:luas_lahan|numeric|min:0.01',
            'luas_lahan'        => 'sometimes|numeric|min:0.01',
            'condition'         => 'nullable|in:Baik,Rusak Ringan,Rusak Berat',
            'maintenance_done'  => 'nullable|string',
            'user_and_location' => 'nullable|string',
            'rental_fee'        => 'nullable|numeric|min:0',
            'description'       => 'nullable|string',
            'coordinate'        => 'nullable|string',
            'koordinat'         => 'nullable|string',
            'evidence_photo'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $photoName = null;
        if ($request->hasFile('evidence_photo')) {
            $photoName = $this->handleUploadPhoto($request->file('evidence_photo'));
        }

        $rawAlsintanName = $request->input('alsintan_name') ?? $request->input('alat_yang_dipinjam');
        $rawKecamatan = $request->input('district') ?? $request->input('kelompok_kecamatan') ?? $request->input('kecamatan');
        $rawDesa = $request->input('subdistrict') ?? $request->input('desa');
        $rawTotalArea = $request->input('total_area') ?? $request->input('luas_lahan');
        $rawCoordinate = $request->input('coordinate') ?? $request->input('koordinat');

        // Sanitasi teks input publik untuk mencegah Stored XSS
        $alsintanName    = strip_tags(trim((string)$rawAlsintanName));
        $kecamatan       = strip_tags(trim((string)$rawKecamatan));
        $desa            = strip_tags(trim((string)$rawDesa));
        $kelompokTani    = strip_tags(trim((string)$request->kelompok_tani));
        $totalArea       = (float)$rawTotalArea;
        $coordinate      = $rawCoordinate ? strip_tags(trim((string)$rawCoordinate)) : null;

        $startDate       = $request->filled('start_date') ? $request->start_date : now()->toDateString();
        $endDate         = $request->filled('end_date') ? $request->end_date : now()->addDays(3)->toDateString();
        $condition       = $request->filled('condition') ? $request->condition : 'Baik';
        $maintenanceDone = $request->filled('maintenance_done') ? strip_tags(trim((string)$request->maintenance_done)) : 'Unit traktor siap beroperasi';

        // 1. Validasi Batas Luas Lahan Terdaftar di e-RDKK (Jika NIK disediakan)
        $farmer = null;
        if ($request->filled('nik')) {
            $farmer = Farmer::where('nik', trim($request->nik))->first();
            if ($farmer) {
                $registeredMax = (float)($farmer->total_land_area ?: $farmer->land_area ?: 0);
                if ($registeredMax > 0) {
                    $allowedLimit = round($registeredMax * 1.05, 2); // Toleransi 5%
                    if ($totalArea > $allowedLimit) {
                        return response()->json([
                            'status'  => false,
                            'message' => "Pengajuan peminjaman ditolak! Luas lahan yang Anda ajukan ({$totalArea} Ha) melebihi batas luas kepemilikan lahan sah Anda yang terdaftar pada sistem ({$registeredMax} Ha). Harap sesuaikan permohonan dengan luas lahan garapan Anda.",
                        ], 422);
                    }
                }
            }
        }

        $userAndLocation = $request->filled('user_and_location') 
            ? strip_tags(trim((string)$request->user_and_location)) 
            : ($farmer ? "{$farmer->name} - Lahan Desa {$desa}, Kec. {$kecamatan}" : "Lahan Desa {$desa}, Kec. {$kecamatan}");
        $description     = $request->filled('description') 
            ? strip_tags(trim((string)$request->description)) 
            : 'Permohonan pinjam traktor mandiri';

        // 2. Validasi Konflik Jadwal: Cegah tabrakan booking pada unit & poktan yang sama dalam rentang tanggal yang bersinggungan
        $hasConflict = AlsintanReport::where('alsintan_name', $alsintanName)
            ->where('kelompok_tani', $kelompokTani)
            ->where('status_verifikasi', '!=', 'Ditolak')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                    });
            })
            ->exists();

        if ($hasConflict) {
            return response()->json([
                'status'  => false,
                'message' => 'Jadwal unit traktor/alsintan tersebut pada rentang tanggal yang dipilih sudah terisi oleh peminjam lain. Silakan pilih rentang tanggal lain.',
            ], 422);
        }

        $report = AlsintanReport::create([
            'bantuan_id'        => null,
            'alsintan_name'     => $alsintanName,
            'kecamatan'         => $kecamatan,
            'desa'              => $desa,
            'kelompok_tani'     => $kelompokTani,
            'start_date'        => $startDate,
            'end_date'          => $endDate,
            'total_area'        => $totalArea,
            'condition'         => $condition,
            'maintenance_done'  => $maintenanceDone,
            'description'       => $description,
            'report_date'       => now()->toDateString(),
            'user_and_location' => $userAndLocation,
            'rental_fee'        => $request->rental_fee ?? 0,
            'evidence_photo'    => $photoName,
            'coordinate'        => $coordinate,
            'status_verifikasi' => 'Pending', // Default ke Pending agar ditinjau oleh Admin
        ]);

        // Terbitkan Tiket / Voucher Peminjaman Traktor Mandiri secara otomatis
        $voucherCode = VoucherSecurityService::generateCode('PEMINJAMAN_TRAKTOR');
        $targetLoc = "Desa {$desa}, Kec. {$kecamatan} - {$kelompokTani}" . ($farmer ? " (NIK: " . VoucherSecurityService::maskNik($farmer->nik) . ")" : "");
        $signature = VoucherSecurityService::generateSignature(
            $voucherCode,
            optional($farmer)->id,
            'PEMINJAMAN_TRAKTOR',
            $targetLoc
        );

        $voucher = AssistanceVoucher::create([
            'voucher_code'      => $voucherCode,
            'farmer_id'         => optional($farmer)->id,
            'voucher_type'      => 'PEMINJAMAN_TRAKTOR',
            'reference_id'      => $report->id,
            'item_name'         => $alsintanName,
            'start_date'        => $startDate,
            'end_date'          => $endDate,
            'quantity'          => $totalArea,
            'unit_satuan'       => 'Ha',
            'target_location'   => $targetLoc,
            'coordinate'        => $coordinate,
            'status'            => 'ACTIVE',
            'signature_hash'    => $signature,
            'catatan_transaksi' => 'Permohonan peminjaman mandiri petani via form publik SILILA.',
            'ip_address'        => $request->ip(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Permohonan peminjaman alsintan berhasil dikirim dan tiket resmi diterbitkan!',
            'data'    => $report,
            'voucher' => [
                'voucher_code'      => $voucher->voucher_code,
                'item_name'         => $voucher->item_name,
                'kelompok_tani'     => $kelompokTani,
                'user_and_location' => $userAndLocation,
                'start_date'        => optional($report->start_date)->format('d M Y') ?? $startDate,
                'end_date'          => optional($report->end_date)->format('d M Y') ?? $endDate,
                'total_area'        => $report->total_area . ' Ha',
                'signature_hash'    => $voucher->signature_hash,
                'status'            => $voucher->status,
                'created_at'        => now()->format('d M Y H:i'),
            ],
        ]);
    }

    /**
     * Helper Upload File Foto ke Folder Uploads
     */
    private function handleUploadPhoto($photoFile): string
    {
        $rawExt = strtolower($photoFile->extension() ?: $photoFile->getClientOriginalExtension());
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = in_array($rawExt, $allowed, true) ? $rawExt : 'jpg';
        $filename = time() . '_' . Str::random(12) . '.' . $ext;

        $destPaths = [
            public_path('uploads'),
            base_path('../public_html/uploads'),
        ];

        foreach ($destPaths as $dest) {
            if (!File::isDirectory($dest)) {
                File::makeDirectory($dest, 0755, true, true);
            }
        }

        // Simpan ke target utama
        $photoFile->move(public_path('uploads'), $filename);

        // Jika folder cPanel public_html/uploads ada dan berbeda, copy ke sana
        $cpanelUpload = base_path('../public_html/uploads/' . $filename);
        $primaryUpload = public_path('uploads/' . $filename);
        if (File::exists($primaryUpload) && File::isDirectory(base_path('../public_html/uploads')) && $primaryUpload !== $cpanelUpload) {
            File::copy($primaryUpload, $cpanelUpload);
        }

        return $filename;
    }

    /**
     * Helper Hapus Foto Lama
     */
    private function removeOldPhoto(?string $filename): void
    {
        if (!$filename) {
            return;
        }
        $filename = basename($filename);

        $paths = [
            public_path('uploads/' . $filename),
            base_path('../public_html/uploads/' . $filename),
        ];

        foreach ($paths as $p) {
            if (File::exists($p)) {
                File::delete($p);
            }
        }
    }
}
