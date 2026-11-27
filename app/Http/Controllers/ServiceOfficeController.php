<?php

namespace App\Http\Controllers;

use App\Models\BppCenter;
use App\Models\District;
use App\Models\ServiceFacility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServiceOfficeController extends Controller
{
    /**
     * Tampilan Utama Kantor Pelayanan Pertanian & Peternakan
     * (BPP, Puskeswan, dan RPH Se-Kabupaten Banyuwangi)
     */
    public function index(Request $request)
    {
        $user = FuncController::getUser();

        // 1. Rekapitulasi Statistik Kantor Pelayanan
        $stats = [
            'total_bpp'        => BppCenter::count(),
            'total_puskeswan'  => ServiceFacility::where('type', 'PUSKESWAN')->count(),
            'total_rph'        => ServiceFacility::where('type', 'RPH')->count(),
            'total_offices'    => BppCenter::count() + ServiceFacility::count(),
            'total_personnel'  => User::count(),
            'total_koordinator'=> User::where('kategori_jabatan', 'Koordinator BPP')->count(),
            'total_vet'        => User::where('kategori_jabatan', 'Dokter Hewan / Medik Veteriner')->count(),
            'total_ppl'        => User::where('kategori_jabatan', 'Penyuluh Pertanian (PPL)')->count(),
        ];

        // 2. Data master untuk filter & relasi
        $districts = District::orderBy('name', 'asc')->get();
        $employees = User::with('district')->orderBy('name', 'asc')->get();

        // 3. Data List Lengkap
        $bppList = BppCenter::with(['district', 'coordinator', 'officers.subdistricts'])
            ->orderBy('name', 'asc')
            ->get();

        $puskeswanList = ServiceFacility::with(['district', 'officer'])
            ->where('type', 'PUSKESWAN')
            ->orderBy('name', 'asc')
            ->get();

        $rphList = ServiceFacility::with(['district', 'officer'])
            ->where('type', 'RPH')
            ->orderBy('name', 'asc')
            ->get();

        return view('dashboard.service_offices.index', compact(
            'user',
            'stats',
            'districts',
            'employees',
            'bppList',
            'puskeswanList',
            'rphList'
        ));
    }

    /**
     * API Data BPP (Balai Penyuluhan Pertanian) untuk AJAX / DataTables
     */
    public function getBppData(Request $request)
    {
        $query = BppCenter::with(['district', 'coordinator', 'officers.subdistricts']);

        if ($request->filled('id_district')) {
            $query->where('id_district', $request->id_district);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                    ->orWhere('district_name', 'LIKE', "%{$s}%")
                    ->orWhere('coordinator_name_kmz', 'LIKE', "%{$s}%")
                    ->orWhereHas('coordinator', function ($uq) use ($s) {
                        $uq->where('name', 'LIKE', "%{$s}%");
                    });
            });
        }

        $data = $query->orderBy('name', 'asc')->get();

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    /**
     * API Data Unit Layanan (Puskeswan & RPH)
     */
    public function getFacilitiesData(Request $request)
    {
        $query = ServiceFacility::with(['district', 'officer']);

        if ($request->filled('type')) {
            $query->where('type', strtoupper($request->type));
        }

        if ($request->filled('id_district')) {
            $query->where('id_district', $request->id_district);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                    ->orWhere('district_name', 'LIKE', "%{$s}%")
                    ->orWhere('pic_name_kmz', 'LIKE', "%{$s}%")
                    ->orWhereHas('officer', function ($uq) use ($s) {
                        $uq->where('name', 'LIKE', "%{$s}%");
                    });
            });
        }

        $data = $query->orderBy('type', 'asc')->orderBy('name', 'asc')->get();

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    /**
     * Endpoint GeoJSON seluruh Kantor Pelayanan (BPP, Puskeswan, RPH)
     * Digunakan oleh Peta Interaktif Spasial Leaflet
     */
    public function getGeojson(Request $request)
    {
        $features = [];

        // 1. Lapisan Titik BPP (20 Lokasi)
        $bppList = BppCenter::with(['district', 'coordinator', 'officers'])->get();
        foreach ($bppList as $bpp) {
            if (!$bpp->latitude || !$bpp->longitude) {
                continue;
            }

            $coordName = $bpp->coordinator ? $bpp->coordinator->name : ($bpp->coordinator_name_kmz ?: 'Belum Ditetapkan');
            $coordStatus = $bpp->coordinator ? 'Pegawai Aktif' : 'Data KMZ / Pensiun';
            $officersCount = $bpp->officers ? $bpp->officers->count() : 0;

            $features[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $bpp->longitude, (float) $bpp->latitude],
                ],
                'properties' => [
                    'id'               => $bpp->id,
                    'facility_type'    => 'BPP',
                    'category_label'   => 'Balai Penyuluhan Pertanian (BPP)',
                    'name'             => $bpp->name,
                    'district_name'    => $bpp->district_name,
                    'classification'   => $bpp->classification ?: 'Madya',
                    'address'          => $bpp->address ?: '-',
                    'phone'            => $bpp->phone ?: '-',
                    'email'            => $bpp->email ?: '-',
                    'pic_name'         => $coordName,
                    'pic_role'         => 'Koordinator BPP',
                    'pic_status'       => $coordStatus,
                    'officers_count'   => $officersCount,
                    'poktan_count'     => (int) $bpp->poktan_count,
                    'gapoktan_count'   => (int) $bpp->gapoktan_count,
                    'demplot_bpp_ha'   => (float) $bpp->demplot_bpp_ha,
                    'dominant_commodity'=> $bpp->dominant_commodity ?: '-',
                    'building_status'  => $bpp->building_status ?: 'Milik Sendiri',
                    'building_condition'=> $bpp->building_condition ?: 'Baik',
                    'photo_url'        => $bpp->photo_url,
                    'color'            => '#10b981', // Hijau Emerald khas Pertanian
                    'icon'             => 'fa-seedling',
                ],
            ];
        }

        // 2. Lapisan Titik Puskeswan & RPH (19 Lokasi)
        $facilities = ServiceFacility::with(['district', 'officer'])->get();
        foreach ($facilities as $fac) {
            if (!$fac->latitude || !$fac->longitude) {
                continue;
            }

            $isPuskeswan = ($fac->type === 'PUSKESWAN');
            $picName = $fac->officer ? $fac->officer->name : ($fac->pic_name_kmz ?: 'Belum Ditetapkan');
            $picStatus = $fac->officer ? 'Dokter/Petugas Aktif' : 'Data KMZ / Historis';
            $categoryLabel = $isPuskeswan ? 'Pusat Kesehatan Hewan (PUSKESWAN)' : 'Rumah Potong Hewan (RPH)';

            $features[] = [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $fac->longitude, (float) $fac->latitude],
                ],
                'properties' => [
                    'id'               => $fac->id,
                    'facility_type'    => $fac->type,
                    'category_label'   => $categoryLabel,
                    'name'             => $fac->name,
                    'district_name'    => $fac->district_name,
                    'classification'   => $fac->classification ?: '-',
                    'address'          => $fac->address ?: '-',
                    'phone'            => $fac->phone ?: '-',
                    'email'            => $fac->email ?: '-',
                    'pic_name'         => $picName,
                    'pic_role'         => $isPuskeswan ? 'Dokter Hewan / Kepala Puskeswan' : 'Petugas / Paramedik RPH',
                    'pic_status'       => $picStatus,
                    'building_status'  => $fac->building_status ?: 'Milik Sendiri',
                    'building_condition'=> $fac->building_condition ?: 'Baik',
                    'photo_url'        => null,
                    'color'            => $isPuskeswan ? '#0284c7' : '#d97706', // Biru Medis untuk Puskeswan, Oranye untuk RPH
                    'icon'             => $isPuskeswan ? 'fa-stethoscope' : 'fa-store-alt',
                ],
            ];
        }

        return response()->json([
            'type'     => 'FeatureCollection',
            'features' => $features,
        ]);
    }

    /**
     * Dapatkan rincian seluruh Personel / Pegawai yang bernaung di BPP tertentu
     */
    public function getBppOfficers($id)
    {
        $bpp = BppCenter::with(['district', 'coordinator', 'officers.subdistricts'])->find($id);

        if (!$bpp) {
            return response()->json([
                'status'  => false,
                'message' => 'Data BPP tidak ditemukan.',
            ], 404);
        }

        $officers = $bpp->officers->map(function ($off) use ($bpp) {
            return [
                'id'               => $off->id,
                'name'             => $off->name,
                'email'            => $off->email,
                'role_text'        => ((int) $off->role === 1) ? 'Admin Kabupaten' : 'Admin Kecamatan',
                'kategori_jabatan' => $off->kategori_jabatan ?: 'Penyuluh Pertanian (PPL)',
                'is_coordinator'   => ($off->id === $bpp->coordinator_user_id),
                'villages'         => $off->subdistricts ? $off->subdistricts->pluck('name')->toArray() : [],
            ];
        });

        return response()->json([
            'status'   => true,
            'bpp'      => [
                'id'                  => $bpp->id,
                'name'                => $bpp->name,
                'district_name'       => $bpp->district_name,
                'coordinator_user_id' => $bpp->coordinator_user_id,
                'coordinator_name'    => $bpp->coordinator ? $bpp->coordinator->name : ($bpp->coordinator_name_kmz ?: 'Belum Ada'),
            ],
            'officers' => $officers,
        ]);
    }

    /**
     * Perbarui Penanggung Jawab / Koordinator & Informasi BPP
     */
    public function updateBpp(Request $request, $id)
    {
        $authUser = $request->user() ?: FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator Kabupaten yang memiliki wewenang mengubah data BPP dan Koordinator.',
            ], 403);
        }

        $bpp = BppCenter::find($id);
        if (!$bpp) {
            return response()->json([
                'status'  => false,
                'message' => 'BPP tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'coordinator_user_id' => 'nullable|exists:users,id',
            'phone'               => 'nullable|string|max:50',
            'email'               => 'nullable|email|max:100',
            'address'             => 'nullable|string',
            'building_condition'  => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $oldCoordId = $bpp->coordinator_user_id;
        $newCoordId = $request->input('coordinator_user_id');

        $bpp->update([
            'coordinator_user_id' => $newCoordId,
            'phone'               => $request->input('phone', $bpp->phone),
            'email'               => $request->input('email', $bpp->email),
            'address'             => $request->input('address', $bpp->address),
            'building_condition'  => $request->input('building_condition', $bpp->building_condition),
        ]);

        // Bila koordinator baru diset, sesuaikan kategori jabatannya menjadi "Koordinator BPP"
        if ($newCoordId && $newCoordId != $oldCoordId) {
            $newUser = User::find($newCoordId);
            if ($newUser) {
                $newUser->update([
                    'kategori_jabatan' => 'Koordinator BPP',
                    'id_district'      => $bpp->id_district ?: $newUser->id_district,
                ]);
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Informasi BPP dan Koordinator berhasil diperbarui.',
            'data'    => $bpp->fresh(['coordinator']),
        ]);
    }

    /**
     * Perbarui Penanggung Jawab & Informasi Unit Layanan (Puskeswan / RPH)
     */
    public function updateFacility(Request $request, $id)
    {
        $authUser = $request->user() ?: FuncController::getUser();
        if (!$authUser || (int) $authUser->role !== 1) {
            return response()->json([
                'status'  => false,
                'message' => 'Hanya Administrator Kabupaten yang memiliki wewenang mengubah data Unit Layanan.',
            ], 403);
        }

        $facility = ServiceFacility::find($id);
        if (!$facility) {
            return response()->json([
                'status'  => false,
                'message' => 'Unit Layanan tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'officer_user_id'    => 'nullable|exists:users,id',
            'phone'              => 'nullable|string|max:50',
            'email'              => 'nullable|email|max:100',
            'address'            => 'nullable|string',
            'building_condition' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $newOfficerId = $request->input('officer_user_id');

        $facility->update([
            'officer_user_id'    => $newOfficerId,
            'phone'              => $request->input('phone', $facility->phone),
            'email'              => $request->input('email', $facility->email),
            'address'            => $request->input('address', $facility->address),
            'building_condition' => $request->input('building_condition', $facility->building_condition),
        ]);

        // Bila petugas penanggung jawab diset, sesuaikan kategori jabatannya
        if ($newOfficerId) {
            $newUser = User::find($newOfficerId);
            if ($newUser) {
                $defaultCategory = ($facility->type === 'PUSKESWAN')
                    ? 'Dokter Hewan / Medik Veteriner'
                    : 'Paramedik / Petugas RPH';

                if ($newUser->kategori_jabatan === 'Penyuluh Pertanian (PPL)') {
                    $newUser->update([
                        'kategori_jabatan' => $defaultCategory,
                    ]);
                }
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Informasi ' . $facility->type . ' berhasil diperbarui.',
            'data'    => $facility->fresh(['officer']),
        ]);
    }
}
