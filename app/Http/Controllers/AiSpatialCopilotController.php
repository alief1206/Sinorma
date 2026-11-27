<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\FuncController;
use App\Models\Dtsen;
use App\Models\FarmerGroup;
use App\Models\Lp2b2026;
use App\Models\Lp2bDesa2026;
use App\Models\SpasialInfrastrukturIrigasi;
use App\Models\SpasialJenisTanah;
use App\Models\SpasialLingkunganPertanian;
use App\Models\SpasialTutupanLahanBig;
use App\Models\SubdistrictBoundary;
use App\Services\PolicyCopilotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiSpatialCopilotController extends Controller
{
    protected PolicyCopilotService $copilotService;

    public function __construct(PolicyCopilotService $copilotService)
    {
        $this->copilotService = $copilotService;
    }

    /**
     * Tampilan Utama Modul AI Spatial Policy Copilot
     */
    public function index()
    {
        $user = FuncController::getUser();

        $cachedData = Cache::remember('ai_copilot_index_stats_v1', 3600, function () {
            $totalDtsen = 0;
            try {
                $totalDtsen = DB::table(Dtsen::getTableName())->count();
            } catch (\Throwable $e) {
                Log::warning("Could not count DTSEN: " . $e->getMessage());
            }

            $stats = [
                'total_spt' => SpasialJenisTanah::count(),
                'total_irigasi' => SpasialInfrastrukturIrigasi::count(),
                'total_lingkungan' => SpasialLingkunganPertanian::count(),
                'total_tutupan_big' => SpasialTutupanLahanBig::count(),
                'total_poktan' => FarmerGroup::count(),
                'total_petani' => DB::table('farmers')->count(),
                'total_lp2b' => Lp2b2026::count(),
                'total_lbs' => Lp2b2026::count(),
                'total_dtsen' => $totalDtsen,
            ];

            $sptList = SpasialJenisTanah::select('spt', 'nama_tanah', 'ordo_tanah', 'tekstur_tanah', 'drainase', 'warna_hex', 'luas_ha')
                ->orderBy('spt')
                ->get();

            return compact('stats', 'sptList');
        });

        $stats = $cachedData['stats'];
        $sptList = $cachedData['sptList'];

        $korsdaList = [
            'SINGOJURUH', 'ROGOJAMPI', 'KABAT', 'BANYUWANGI', 'CLURING',
            'GENTENG', 'PESANGGARAN', 'SRONO', 'BANGOREJO', 'TEGALDLIMO', 'GLENMORE'
        ];

        $sessionId = (string) Str::uuid();

        return view('dashboard.ai_copilot.index', compact('user', 'stats', 'sptList', 'korsdaList', 'sessionId'));
    }

    /**
     * Endpoint Dialog & Pertanyaan Kebijakan (Dipanggil via AJAX / Fetch)
     * Mendukung Multi-Turn Session Dialog & History Persistence.
     */
    public function ask(Request $request): JsonResponse
    {
        @set_time_limit(90);

        $request->validate([
            'question' => 'required|string|min:4|max:1000',
            'session_id' => 'nullable|string|max:64',
            'poverty_priority_mode' => 'nullable|string|in:none,1-5,1-3',
            'scoring_mode' => 'nullable|string|in:BANSOS_POVERTY,RISK_MITIGATION,TEKNIS_PRODUKSI',
            'include_poverty_weight' => 'nullable|boolean',
            'deep_reasoning' => 'nullable|boolean',
            'mode' => 'nullable|string|in:fast,deep',
        ]);

        try {
            $question = trim($request->input('question'));
            $sessionId = $request->input('session_id') ?: (string) Str::uuid();
            $user = FuncController::getUser();
            $userId = $user ? $user->id : null;

            $options = [];
            if ($request->filled('poverty_priority_mode')) {
                $options['poverty_priority_mode'] = $request->input('poverty_priority_mode');
            }
            if ($request->filled('scoring_mode')) {
                $options['scoring_mode'] = $request->input('scoring_mode');
            }
            if ($request->has('include_poverty_weight')) {
                $options['include_poverty_weight'] = $request->boolean('include_poverty_weight');
            }
            if ($request->has('deep_reasoning')) {
                $options['deep_reasoning'] = $request->boolean('deep_reasoning');
            }
            if ($request->filled('mode')) {
                $options['mode'] = $request->input('mode');
            }

            $result = $this->copilotService->analyzeQuestion($question, $sessionId, $userId, $options);
            $result['session_id'] = $sessionId;

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error in AiSpatialCopilotController@ask: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses analisis AI. Silakan coba beberapa saat lagi.',
            ], 500);
        }
    }

    /**
     * Endpoint API Stream GeoJSON Cepat untuk Leaflet
     * Mendukung Layer: tanah, irigasi, tutupan_big, lingkungan, poktan, dan lbs (Sawah Baku 2026).
     */
    public function getLayerData(Request $request): JsonResponse
    {
        $layer = $request->input('layer', 'tanah');
        $limit = max(1, min(300, (int)$request->input('limit', 100)));

        $features = [];

        try {
            switch ($layer) {
                case 'tanah':
                    $query = SpasialJenisTanah::query();
                    $targetSpts = [];

                    if ($request->filled('kecamatan')) {
                        $kec = trim($request->input('kecamatan'));
                        $targetSpts = PolicyCopilotService::resolveDistrictSpt($kec);
                        if (empty($targetSpts)) {
                            $query->where('wilayah_sebaran', 'LIKE', "%{$kec}%");
                        }
                    }

                    if ($request->filled('spt')) {
                        $sptArr = array_filter(array_map('intval', explode(',', $request->input('spt'))));
                        if (!empty($targetSpts)) {
                            // Jika ada kecamatan, utamakan irisan SPT resmi kecamatan tersebut
                            $intersect = array_values(array_intersect($targetSpts, $sptArr));
                            $targetSpts = !empty($intersect) ? $intersect : $targetSpts;
                        } else {
                            $targetSpts = $sptArr;
                        }
                    }

                    if (!empty($targetSpts)) {
                        $query->whereIn('spt', $targetSpts);
                    }

                    $rows = $query->get();
                    foreach ($rows as $row) {
                        $geom = is_string($row->geojson) ? json_decode($row->geojson, true) : $row->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'tanah',
                                    'spt' => $row->spt,
                                    'nama_tanah' => $row->nama_tanah,
                                    'ordo_tanah' => $row->ordo_tanah,
                                    'tekstur_tanah' => $row->tekstur_tanah,
                                    'drainase' => $row->drainase,
                                    'kesuburan' => $row->kesuburan_alami,
                                    'kesesuaian' => $row->kesesuaian_tanaman,
                                    'rekomendasi' => $row->rekomendasi_pengelolaan,
                                    'sebaran' => $row->wilayah_sebaran,
                                    'luas_ha' => $row->luas_ha,
                                    'warna_hex' => $row->warna_hex ?: '#8B5A2B',
                                ]
                            ];
                        }
                    }
                    break;

                case 'irigasi':
                    $query = SpasialInfrastrukturIrigasi::query();
                    if ($request->filled('korsda')) {
                        $korsda = strtoupper(trim($request->input('korsda')));
                        $query->where('korsda', $korsda);
                    }
                    if ($request->filled('kategori')) {
                        $katArr = explode(',', $request->input('kategori'));
                        $query->whereIn('kategori_aset', $katArr);
                    }

                    $rows = $query->limit($limit)->get([
                        '*',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);
                    foreach ($rows as $row) {
                        $geom = is_string($row->geojson) ? json_decode($row->geojson, true) : $row->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'irigasi',
                                    'id' => $row->id,
                                    'nama_objek' => $row->nama_objek,
                                    'korsda' => $row->korsda,
                                    'kategori_aset' => $row->kategori_aset,
                                    'nama_di' => $row->nama_di,
                                    'elevasi_mdpl' => $row->elevasi_mdpl,
                                    'tipe_geometri' => $row->tipe_geometri,
                                ]
                            ];
                        }
                    }
                    break;

                case 'tutupan_big':
                    $query = SpasialTutupanLahanBig::query();
                    if ($request->filled('kategori')) {
                        $query->where('kategori', $request->input('kategori'));
                    }

                    $rows = $query->limit($limit)->get([
                        '*',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);
                    foreach ($rows as $row) {
                        $geom = is_string($row->geojson) ? json_decode($row->geojson, true) : $row->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'tutupan_big',
                                    'id' => $row->id,
                                    'nama' => $row->nama,
                                    'kategori' => $row->kategori,
                                    'remark' => $row->remark,
                                    'luas_ha' => $row->luas_ha,
                                    'warna_hex' => $row->warna_hex ?: ($row->kategori === 'ladang' ? '#ffbe0b' : '#2ec4b6'),
                                ]
                            ];
                        }
                    }
                    break;

                case 'lingkungan':
                    $query = SpasialLingkunganPertanian::query();
                    if ($request->filled('kategori')) {
                        $kat = explode(',', $request->input('kategori'));
                        $query->whereIn('kategori_layer', $kat);
                    }

                    $rows = $query->limit($limit)->get([
                        '*',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);
                    foreach ($rows as $row) {
                        $geom = is_string($row->geojson) ? json_decode($row->geojson, true) : $row->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'lingkungan',
                                    'kategori_layer' => $row->kategori_layer,
                                    'nama' => $row->nama,
                                    'jenis' => $row->jenis,
                                    'keterangan' => $row->keterangan,
                                ]
                            ];
                        }
                    }
                    break;

                case 'lp2b':
                case 'lbs':
                    // Layer Lahan Pertanian Pangan Berkelanjutan (LP2B 2026) / Sawah Baku
                    $query = Lp2b2026::query();
                    if ($request->filled('kecamatan')) {
                        $kec = strtoupper(trim($request->input('kecamatan')));
                        $query->where('district_name', 'LIKE', "%{$kec}%");
                    } elseif ($request->filled('desa')) {
                        $desa = strtoupper(trim($request->input('desa')));
                        $query->where('village_name', 'LIKE', "%{$desa}%");
                    } else {
                        // Cegah default id 1-100 yang memicu poligon Bangorejo ketika kecamatan tidak dispesifikasikan
                        $query->where('district_name', 'BANYUWANGI');
                    }
                    if ($request->filled('lp2b')) {
                        $query->where('lp2b', $request->input('lp2b'));
                    }
                    if ($request->filled('lbs')) {
                        $query->where('lbs', $request->input('lbs'));
                    }
                    if ($request->filled('jswh')) {
                        $jswhVal = $request->input('jswh');
                        if (stripos($jswhVal, 'irigasi') !== false) {
                            $query->where('lbs', 'LBS');
                        }
                    }

                    $rows = $query->limit($limit)->get([
                        '*',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);
                    foreach ($rows as $row) {
                        $geom = is_string($row->geojson) ? json_decode($row->geojson, true) : $row->geojson;
                        if ($geom) {
                            $isLp2b = (strtoupper($row->lp2b ?? '') === 'LP2B');
                            $isLcp2b = (strtoupper($row->lp2b ?? '') === 'LCP2B');
                            $isIrigasi = ($row->lbs === 'LBS');
                            $warnaHex = $isLp2b ? '#16A34A' : ($isLcp2b ? '#F59E0B' : '#94A3B8');

                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'lp2b',
                                    'id' => $row->id,
                                    'district_name' => $row->district_name,
                                    'village_name' => $row->village_name,
                                    'status_lp2b' => $row->lp2b ?: 'NONLP2B',
                                    'status_lbs' => $row->lbs ?: 'NONLBS',
                                    'lp2b' => $row->lp2b,
                                    'lbs' => $row->lbs,
                                    'qname25' => $row->lp2b ?: 'LP2B',
                                    'jswh' => $row->lbs === 'LBS' ? 'Lahan Baku Sawah' : 'Bukan LBS',
                                    'is_lp2b' => $isLp2b,
                                    'is_irigasi' => $isIrigasi,
                                    'luas_ha' => round((float)$row->luas, 2),
                                    'warna_hex' => $warnaHex,
                                ]
                            ];
                        }
                    }
                    break;

                case 'poktan':
                    $query = FarmerGroup::with('subdistrict.district')
                        ->whereNotNull('coordinate')
                        ->where('coordinate', '!=', '')
                        ->where('coordinate', '!=', 'Belum ada koordinat');

                    if ($request->filled('poktan_ids')) {
                        $ids = array_filter(array_map('intval', explode(',', $request->input('poktan_ids'))));
                        if (!empty($ids)) {
                            $query->whereIn('id', $ids);
                        }
                    } elseif ($request->filled('kecamatan')) {
                        $kec = trim($request->input('kecamatan'));
                        $query->whereHas('subdistrict.district', function($q) use ($kec) {
                            $q->where('name', 'LIKE', "%{$kec}%");
                        });
                    } else {
                        $query->whereHas('subdistrict.district', function($q) {
                            $q->where('name', 'Wongsorejo');
                        });
                    }

                    $poktans = $query->limit($limit)->get();

                    foreach ($poktans as $p) {
                        $rawCoord = trim((string)$p->coordinate);
                        $parts = explode(',', $rawCoord);
                        
                        if (count($parts) === 2) {
                            $lat = (float) trim($parts[0]);
                            $lng = (float) trim($parts[1]);

                            // Validasi range koordinat geografis Kabupaten Banyuwangi
                            if ($lat >= -9.0 && $lat <= -7.0 && $lng >= 113.0 && $lng <= 115.0) {
                                $features[] = [
                                    'type' => 'Feature',
                                    'geometry' => [
                                        'type' => 'Point',
                                        'coordinates' => [$lng, $lat] // Standar GeoJSON: [longitude, latitude]
                                    ],
                                    'properties' => [
                                        'layer' => 'poktan',
                                        'id' => $p->id,
                                        'nama_poktan' => $p->name,
                                        'gapoktan' => $p->gapoktan ?: '-',
                                        'subsektor' => $p->subsektor ?: 'Tanaman Pangan',
                                        'desa' => optional($p->subdistrict)->name ?: '-',
                                        'kecamatan' => optional(optional($p->subdistrict)->district)->name ?: '-',
                                        'coordinate' => "{$lat}, {$lng}",
                                        'status' => 'Rekomendasi CPCL (Belum Pernah Dibantu)',
                                    ]
                                ];
                            }
                        }
                    }
                    break;
            }

            return response()->json([
                'type' => 'FeatureCollection',
                'features' => $features,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error in getLayerData: ' . $e->getMessage());
            return response()->json([
                'type' => 'FeatureCollection',
                'features' => [],
                'error' => 'Gagal memuat lapisan data geospasial.',
            ], 500);
        }
    }

    /**
     * Endpoint Simulasi Kebijakan Preskriptif What-If (Fase 1)
     */
    public function simulate(Request $request): JsonResponse
    {
        try {
            $params = $request->all();
            $result = $this->copilotService->simulateWhatIfScenario($params);

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error in AiSpatialCopilotController@simulate: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'params' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses simulasi kebijakan. Silakan coba beberapa saat lagi.',
            ], 500);
        }
    }
}
