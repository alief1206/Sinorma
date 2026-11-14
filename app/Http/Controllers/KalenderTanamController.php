<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Lp2b2026;
use App\Models\SpasialInfrastrukturIrigasi;
use App\Models\SpasialJenisTanah;
use App\Models\Subdistrict;
use App\Services\KalenderTanamService;
use App\Services\PolicyCopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KalenderTanamController extends Controller
{
    protected KalenderTanamService $katamService;

    public function __construct(KalenderTanamService $katamService)
    {
        $this->katamService = $katamService;
    }

    /**
     * Tampilkan Halaman Utama Modul Kalender Tanam Spasial Dinamis (KATAM SDSS).
     */
    public function index(Request $request): View
    {
        $districts = District::orderBy('name')->get();
        $seasons = [
            'MT1' => ['id' => 'MT1', 'name' => 'MT-1 (Musim Hujan / Rendengan: Okt – Mar)'],
            'MT2' => ['id' => 'MT2', 'name' => 'MT-2 (Peralihan / Gadu 1: Apr – Jul)'],
            'MT3' => ['id' => 'MT3', 'name' => 'MT-3 (Kemarau Kering / Gadu 2: Agu – Okt)'],
        ];

        // KPI Ringkasan Agregat
        $kpi = [
            'total_korsda' => 11,
            'total_aset_irigasi' => SpasialInfrastrukturIrigasi::count(),
            'total_spt' => 15,
            'total_poligon_lp2b' => Lp2b2026::count(),
            'musim_berjalan' => 'MT-1 (Rendengan 2026)',
            'status_air_umum' => 'Optimal Surplus (Musim Hujan)',
        ];

        return view('dashboard.kalender_tanam.index', compact('districts', 'seasons', 'kpi'));
    }

    /**
     * Endpoint API JSON untuk data dinamis, Neraca Air, Timeline 36 Dasarian, & Rekomendasi.
     */
    public function getData(Request $request): JsonResponse
    {
        $districtId = $request->input('district_id') ? (int)$request->input('district_id') : null;
        $subdistrictId = $request->input('subdistrict_id') ? (int)$request->input('subdistrict_id') : null;
        $selectedMt = strtoupper(trim((string)$request->input('mt', 'MT1')));

        if (!in_array($selectedMt, ['MT1', 'MT2', 'MT3'])) {
            $selectedMt = 'MT1';
        }

        $analysis = $this->katamService->generateKatamAnalysis($districtId, $subdistrictId, $selectedMt);

        // Ambil daftar desa jika kecamatan dipilih untuk dropdown dinamis
        $subdistricts = [];
        if ($districtId) {
            $subdistricts = Subdistrict::where('id_district', $districtId)->orderBy('name')->get(['id', 'name']);
        }

        return response()->json([
            'success' => true,
            'data' => $analysis,
            'subdistricts' => $subdistricts,
        ]);
    }

    /**
     * Endpoint API GeoJSON untuk Layer Spasial Peta Leaflet (Infrastruktur Irigasi & SPT).
     */
    public function getGeojson(Request $request): JsonResponse
    {
        $layerType = $request->input('layer', 'irigasi');
        $districtId = $request->input('district_id');
        $district = $districtId ? District::find($districtId) : null;
        $districtName = $district ? $district->name : null;
        $korsda = PolicyCopilotService::resolveKorsda($districtName);

        if ($layerType === 'irigasi') {
            $query = SpasialInfrastrukturIrigasi::whereNotNull('geojson');

            if (!empty($districtName)) {
                $korsda = PolicyCopilotService::resolveKorsda($districtName);
                $query->where('korsda', $korsda);
                $metaKorsda = $korsda;
                $isAll = false;
            } else {
                // Tampilkan seluruh aset irigasi PU dari seluruh 11 KORSDA se-Kabupaten Banyuwangi
                $metaKorsda = '11 KORSDA (Se-Kabupaten)';
                $isAll = true;
            }

            $records = $query->get();

            $features = [];
            foreach ($records as $r) {
                $geom = is_string($r->geojson) ? json_decode($r->geojson, true) : $r->geojson;
                if (!$geom) continue;

                $features[] = [
                    'type' => 'Feature',
                    'geometry' => $geom,
                    'properties' => [
                        'id' => $r->id,
                        'layer' => 'irigasi',
                        'korsda' => $r->korsda,
                        'kategori' => $r->kategori_aset,
                        'nama_objek' => $r->nama_objek,
                        'nama_di' => $r->nama_di,
                        'elevasi' => $r->elevasi_mdpl,
                    ],
                ];
            }

            return response()->json([
                'type' => 'FeatureCollection',
                'features' => $features,
                'meta' => [
                    'korsda' => $metaKorsda,
                    'is_all' => $isAll,
                    'count' => count($features)
                ]
            ]);
        }

        if ($layerType === 'tanah') {
            $sptList = SpasialJenisTanah::whereNotNull('geojson')->get();
            $features = [];

            foreach ($sptList as $s) {
                $geom = is_string($s->geojson) ? json_decode($s->geojson, true) : $s->geojson;
                if (!$geom) continue;

                $features[] = [
                    'type' => 'Feature',
                    'geometry' => $geom,
                    'properties' => [
                        'id' => $s->id,
                        'layer' => 'tanah',
                        'spt' => $s->spt,
                        'nama_tanah' => $s->nama_tanah,
                        'ordo' => $s->ordo_tanah,
                        'tekstur' => $s->tekstur_tanah,
                        'drainase' => $s->drainase,
                        'kesuburan' => $s->kesuburan_alami,
                        'luas_ha' => $s->luas_ha,
                        'warna_hex' => $s->warna_hex,
                    ],
                ];
            }

            return response()->json([
                'type' => 'FeatureCollection',
                'features' => $features,
                'meta' => ['count' => count($features)]
            ]);
        }

        return response()->json(['type' => 'FeatureCollection', 'features' => []]);
    }
}
