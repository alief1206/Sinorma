<?php

namespace App\Http\Controllers;

use App\Models\AgroklimatForecast;
use App\Models\District;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\Lp2b2026;
use App\Models\Lp2bDesa2026;
use App\Models\SpasialInfrastrukturIrigasi;
use App\Models\SpasialJenisTanah;
use App\Models\SpasialTutupanLahanBig;
use App\Models\Subdistrict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SpatialCommodityController extends Controller
{
    /**
     * Daftar komoditas unggulan Banyuwangi dengan status regulasi pupuk bersubsidi
     * (Sesuai Permentan No. 10/2022 & Kepmentan No. 01/2024).
     */
    protected array $commodities = [
        [
            'id' => 'PADI',
            'name' => 'Padi Sawah',
            'icon' => '🌾',
            'subsektor' => 'Tanaman Pangan',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (Urea & NPK)',
            'syarat_tumbuh' => 'Memerlukan genangan berkala, tanah tekstur lempung berdebu/liat, drainase agak terhambat.',
        ],
        [
            'id' => 'JAGUNG',
            'name' => 'Jagung Hibrida',
            'icon' => '🌽',
            'subsektor' => 'Tanaman Pangan',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (Urea & NPK)',
            'syarat_tumbuh' => 'Sensitif terhadap genangan air, memerlukan drainase baik hingga cepat, solum tanah sedang-dalam.',
        ],
        [
            'id' => 'KEDELAI',
            'name' => 'Kedelai',
            'icon' => '🫘',
            'subsektor' => 'Tanaman Pangan',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (Urea & NPK)',
            'syarat_tumbuh' => 'Optimal pada MT-2/MT-3, tanah gembur, pH 5.8 - 7.0, drainase lancar bebas genangan.',
        ],
        [
            'id' => 'CABAI',
            'name' => 'Cabai Rawit / Merah',
            'icon' => '🌶️',
            'subsektor' => 'Hortikultura',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (NPK Khusus Horti)',
            'syarat_tumbuh' => 'Drainase sangat baik, peka penyakit tular tanah (fusarium/antraknosa) pada kelembaban tinggi.',
        ],
        [
            'id' => 'BAWANG MERAH',
            'name' => 'Bawang Merah',
            'icon' => '🧅',
            'subsektor' => 'Hortikultura',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (NPK Khusus Horti)',
            'syarat_tumbuh' => 'Tanah lempung berpasir remah, pH netral 6.0 - 6.8, ketersediaan air teratur tanpa banjir.',
        ],
        [
            'id' => 'KOPI',
            'name' => 'Kopi Robusta / Arabika',
            'icon' => '☕',
            'subsektor' => 'Perkebunan',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (NPK Formula Khusus)',
            'syarat_tumbuh' => 'Dataran sedang-tinggi (Andisols/Inceptisols vulkanik lereng Ijen/Raung), drainase baik, kaya bahan organik.',
        ],
        [
            'id' => 'JERUK',
            'name' => 'Jeruk Siam Banyuwangi',
            'icon' => '🍊',
            'subsektor' => 'Hortikultura',
            'subsidi' => false,
            'regulasi' => 'Non-Subsidi Pupuk',
            'syarat_tumbuh' => 'Tanah aluvial/inceptisols remah, air tanah <1.5m, tidak tahan genangan lama.',
        ],
        [
            'id' => 'BUAH NAGA',
            'name' => 'Buah Naga',
            'icon' => '🐉',
            'subsektor' => 'Hortikultura',
            'subsidi' => false,
            'regulasi' => 'Non-Subsidi Pupuk',
            'syarat_tumbuh' => 'Tanah pasir berliat berpori tinggi, drainase cepat, sinar matahari penuh, sensitif busuk sulur pada tanah becek.',
        ],
        [
            'id' => 'KAKAO',
            'name' => 'Kakao',
            'icon' => '🍫',
            'subsektor' => 'Perkebunan',
            'subsidi' => true,
            'regulasi' => 'Subsidi Pupuk (NPK Formula Khusus)',
            'syarat_tumbuh' => 'Tanah dalam >1m, aerasi baik, kapasitas simpan air tinggi, lereng landai berpeneduh.',
        ],
    ];

    /**
     * Definisi Kalender Musim Tanam (MT-1, MT-2, MT-3)
     */
    protected array $seasons = [
        'MT1' => [
            'id' => 'MT1',
            'name' => 'MT-1 (Okt – Mar / Rendengan)',
            'column' => 'komoditas_mt1',
            'period' => 'Oktober s.d. Maret',
            'karakter' => 'Curah Hujan Tinggi, Risiko Genangan & Banjir di Daerah Cekungan/Bantaran',
            'rekomendasi_rotasi' => 'Padi Sawah (Irigasi Teknis & Tadah Hujan), Jagung (Hanya Lahan Berdrainase Cepat)',
        ],
        'MT2' => [
            'id' => 'MT2',
            'name' => 'MT-2 (Apr – Jul / Gadu 1)',
            'column' => 'komoditas_mt2',
            'period' => 'April s.d. Juli',
            'karakter' => 'Curah Hujan Sedang (Musim Peralihan), Ketersediaan Air Irigasi Mulai Turun',
            'rekomendasi_rotasi' => 'Padi Sawah (Wilayah Hulu/Irigasi Mantap), Palawija & Hortikultura (Hilir)',
        ],
        'MT3' => [
            'id' => 'MT3',
            'name' => 'MT-3 (Agu – Sep / Gadu 2)',
            'column' => 'komoditas_mt3',
            'period' => 'Agustus s.d. September',
            'karakter' => 'Kemarau / Kering, Ketersediaan Air Terbatas, Risiko Kekeringan Ekstrem',
            'rekomendasi_rotasi' => 'Palawija Hemat Air (Jagung, Kedelai, Kacang Hijau, Tembakau, Bera Terkendali)',
        ],
    ];

    /**
     * Tampilkan Halaman Utama Modul Kesesuaian Lahan & Spasial Komoditas.
     */
    public function index(Request $request): View
    {
        $districts = District::orderBy('name')->get();
        $commodities = $this->commodities;
        $seasons = $this->seasons;

        // KPI Agregat Kabupaten
        $kpi = [
            'total_spt' => 15,
            'total_poligon_lp2b' => Lp2b2026::count(),
            'total_poligon_lbs' => Lp2b2026::count(),
            'total_aset_irigasi' => SpasialInfrastrukturIrigasi::count(),
            'total_poktan' => FarmerGroup::whereNotNull('coordinate')->where('coordinate', '!=', '')->count(),
            'total_petani_terdata' => Farmer::count(),
        ];

        return view('dashboard.spatial_commodity.index', compact('districts', 'commodities', 'seasons', 'kpi'));
    }

    /**
     * Endpoint API GeoJSON dengan Proteksi Memori & Viewport Chunking.
     */
    public function getGeojson(Request $request): JsonResponse
    {
        $layer = $request->input('layer', 'tanah');
        $districtId = $request->input('district_id');
        $subdistrictId = $request->input('subdistrict_id');
        $kategori = $request->input('kategori');
        $sptId = $request->input('spt');

        $features = [];

        try {
            switch ($layer) {
                // 1. Satuan Peta Tanah (15 SPT) - Ringan (~100KB), aman dimuat global
                case 'tanah':
                    $query = SpasialJenisTanah::query();
                    if ($sptId) {
                        $sptArr = array_filter(array_map('intval', explode(',', $sptId)));
                        if (!empty($sptArr)) {
                            $query->whereIn('spt', $sptArr);
                        }
                    }

                    $rows = $query->get(['id', 'spt', 'nama_tanah', 'ordo_tanah', 'tekstur_tanah', 'drainase', 'kesuburan_alami', 'karakteristik', 'kesesuaian_tanaman', 'rekomendasi_pengelolaan', 'wilayah_sebaran', 'luas_ha', 'warna_hex', 'geojson']);

                    foreach ($rows as $r) {
                        $geom = is_string($r->geojson) ? json_decode($r->geojson, true) : $r->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'tanah',
                                    'id' => $r->id,
                                    'spt' => $r->spt,
                                    'nama_tanah' => $r->nama_tanah,
                                    'ordo_tanah' => $r->ordo_tanah,
                                    'tekstur_tanah' => $r->tekstur_tanah,
                                    'drainase' => $r->drainase,
                                    'kesuburan' => $r->kesuburan_alami,
                                    'kesesuaian' => $r->kesesuaian_tanaman,
                                    'rekomendasi' => $r->rekomendasi_pengelolaan,
                                    'sebaran' => $r->wilayah_sebaran,
                                    'luas_ha' => (float)$r->luas_ha,
                                    'warna_hex' => $r->warna_hex ?: '#D2B48C',
                                ]
                            ];
                        }
                    }
                    break;

                // 2a. Lahan LP2B/LBS Ringkasan Hamparan Per Desa (Hybrid Drill Down Overview - Gabungan Poligon lp2b_2026 disimplifikasi 15m)
                case 'lp2b_desa':
                    $safeDistId = (!empty($districtId) && is_numeric($districtId)) ? (int) $districtId : null;
                    $cacheKey = 'lp2b_desa_geojson_raw_v2_' . ($safeDistId ?: 'all');
                    $rawPayload = Cache::remember($cacheKey, 86400, function () use ($safeDistId) {
                        $query = DB::table('lp2b_desa_2026')
                            ->whereNotNull('geojson');
                        if (!empty($safeDistId)) {
                            $dist = District::find($safeDistId);
                            if ($dist) {
                                $query->where('district_id', $dist->id);
                            }
                        }

                        // Gunakan kolom geojson (sudah 5-desimal & disimplifikasi 15m) langsung tanpa decode-encode array masif (hemat RAM >90%)
                        $rows = $query->get([
                            'id', 'subdistrict_id', 'district_id', 'district_name', 'village_name',
                            'luas_lp2b', 'bidang_lp2b', 'luas_lcp2b', 'bidang_lcp2b',
                            'luas_non_lp2b', 'bidang_non_lp2b', 'total_luas', 'total_bidang',
                            'persentase_lp2b', 'centroid_lat', 'centroid_lng',
                            DB::raw('COALESCE(geojson, ST_AsGeoJSON(geom)) as geojson')
                        ]);

                        $parts = [];
                        foreach ($rows as $r) {
                            $geomJson = trim((string) $r->geojson);
                            if ($geomJson === '' || $geomJson[0] !== '{') {
                                continue;
                            }

                            $luas = (float)$r->luas_lp2b;
                            $luasLcp = (float)$r->luas_lcp2b;
                            if ($luas >= 500) {
                                $warnaHex = '#15803D'; // Hijau Pekat (>500 Ha)
                            } elseif ($luas >= 200) {
                                $warnaHex = '#16A34A'; // Hijau Subur (200-500 Ha)
                            } elseif ($luas >= 50) {
                                $warnaHex = '#22C55E'; // Hijau Sedang (50-200 Ha)
                            } elseif ($luas > 0) {
                                $warnaHex = '#EAB308'; // Kuning (Lahan Terbatas 1-50 Ha)
                            } elseif ($luasLcp > 0) {
                                $warnaHex = '#F59E0B'; // Oranye (Cadangan LCP2B)
                            } else {
                                $warnaHex = '#94A3B8'; // Abu-abu (Sawah Non-LP2B / LBS)
                            }

                            $propsJson = json_encode([
                                'layer' => 'lp2b_desa',
                                'id' => $r->id,
                                'subdistrict_id' => $r->subdistrict_id,
                                'district_id' => $r->district_id,
                                'district_name' => $r->district_name,
                                'village_name' => $r->village_name,
                                'luas_lp2b' => round((float)$r->luas_lp2b, 2),
                                'bidang_lp2b' => (int)$r->bidang_lp2b,
                                'luas_lcp2b' => round((float)$r->luas_lcp2b, 2),
                                'bidang_lcp2b' => (int)$r->bidang_lcp2b,
                                'luas_non_lp2b' => round((float)$r->luas_non_lp2b, 2),
                                'bidang_non_lp2b' => (int)$r->bidang_non_lp2b,
                                'total_luas' => round((float)$r->total_luas, 2),
                                'total_bidang' => (int)$r->total_bidang,
                                'persentase_lp2b' => round((float)$r->persentase_lp2b, 1),
                                'centroid_lat' => $r->centroid_lat,
                                'centroid_lng' => $r->centroid_lng,
                                'warna_hex' => $warnaHex,
                            ]);

                            $parts[] = '{"type":"Feature","geometry":' . $geomJson . ',"properties":' . $propsJson . '}';
                        }

                        return '{"type":"FeatureCollection","layer":"lp2b_desa","count":' . count($parts) . ',"features":[' . implode(',', $parts) . ']}';
                    });

                    return JsonResponse::fromJsonString($rawPayload, 200);

                // 2b. Lahan LP2B 2026 Tingkat Bidang (Detail Viewport BBOX & Kecamatan)
                case 'lp2b':
                case 'lbs':
                    // Jika diminta level desa secara eksplisit, alihkan ke agregat desa
                    if ($request->input('level') === 'desa') {
                        $request->merge(['layer' => 'lp2b_desa']);
                        return $this->getGeojson($request);
                    }

                    // Gunakan DB::table langsung untuk memangkas konsumsi RAM dari >120MB menjadi <4MB
                    $query = DB::table('lp2b_2026');
                    $hasBbox = false;

                    // Dukungan filter BBOX (Bounding Box Viewport Leaflet: minLng,minLat,maxLng,maxLat)
                    if ($request->filled('bbox')) {
                        $bboxParts = array_map('floatval', explode(',', (string) $request->input('bbox')));
                        if (count($bboxParts) === 4) {
                            // bbox = [west, south, east, north]
                            $query->whereRaw(
                                "MBRIntersects(geom, ST_Envelope(LINESTRING(POINT(?, ?), POINT(?, ?))))",
                                [$bboxParts[0], $bboxParts[1], $bboxParts[2], $bboxParts[3]]
                            );
                            $hasBbox = true;
                        }
                    }

                    // Proteksi memori & Hybrid Drill-Down: Jika tidak ada filter kecamatan dan BBOX, alihkan ke ringkasan 217 desa
                    if (empty($districtId) && empty($subdistrictId) && !$hasBbox) {
                        $request->merge(['layer' => 'lp2b_desa']);
                        return $this->getGeojson($request);
                    }

                    if (!empty($subdistrictId)) {
                        $sub = Subdistrict::with('district')->find($subdistrictId);
                        if ($sub) {
                            $query->where('village_name', strtoupper(trim($sub->name)));
                            if ($sub->district) {
                                $query->where('district_name', strtoupper(trim($sub->district->name)));
                            }
                        }
                    } elseif (!empty($districtId)) {
                        $dist = District::find($districtId);
                        if ($dist) {
                            $query->where('district_name', strtoupper(trim($dist->name)));
                        }
                    }

                    // Ambil data poligon via native ST_AsGeoJSON(geom) dengan limit dinamis aman
                    $limit = $hasBbox ? 3500 : 3000;
                    $rows = $query->limit($limit)->get([
                        'id', 'subdistrict_id', 'district_name', 'village_name', 'lbs', 'lp2b', 'luas',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);

                    foreach ($rows as $r) {
                        $geom = is_string($r->geojson) ? json_decode($r->geojson, true) : $r->geojson;
                        if ($geom) {
                            $isLp2b = (strtoupper($r->lp2b ?? '') === 'LP2B');
                            $isLcp2b = (strtoupper($r->lp2b ?? '') === 'LCP2B');
                            $isIrigasi = ($r->lbs === 'LBS');
                            $warnaHex = $isLp2b ? '#16A34A' : ($isLcp2b ? '#F59E0B' : '#94A3B8');

                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'lp2b',
                                    'id' => $r->id,
                                    'district_name' => $r->district_name,
                                    'village_name' => $r->village_name,
                                    'status_lp2b' => $r->lp2b ?: 'NONLP2B',
                                    'status_lbs' => $r->lbs ?: 'NONLBS',
                                    'lp2b' => $r->lp2b,
                                    'lbs' => $r->lbs,
                                    'qname25' => $r->lp2b ?: 'LP2B',
                                    'jswh' => $r->lbs === 'LBS' ? 'Lahan Baku Sawah' : 'Bukan LBS',
                                    'is_lp2b' => $isLp2b,
                                    'is_irigasi' => $isIrigasi,
                                    'luas_ha' => round((float)$r->luas, 2),
                                    'warna_hex' => $warnaHex,
                                ]
                            ];
                        }
                    }
                    break;

                // 3. Jaringan Irigasi PU (1.751 Aset Saluran & Bangunan Utama)
                case 'irigasi':
                    $bboxParam = $request->filled('bbox') ? (string) $request->input('bbox') : null;
                    $korsdaParam = !empty($request->input('korsda')) ? strtoupper(trim((string) $request->input('korsda'))) : null;

                    // Jika request global seluruh kabupaten (tanpa filter), gunakan cache agar instan dan utuh 1.751 aset
                    if (!$bboxParam && !$korsdaParam && empty($districtId)) {
                        $rawPayload = Cache::rememberForever('irigasi_geojson_all_v1', function () {
                            $rows = DB::table('spasial_infrastruktur_irigasi')->limit(2500)->get([
                                'id', 'korsda', 'kategori_aset', 'nama_di', 'nama_objek', 'elevasi_mdpl', 'tipe_geometri',
                                DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                            ]);

                            $parts = [];
                            foreach ($rows as $r) {
                                $geomJson = trim((string) $r->geojson);
                                if ($geomJson === '' || $geomJson[0] !== '{') {
                                    continue;
                                }
                                $propsJson = json_encode([
                                    'layer' => 'irigasi',
                                    'id' => $r->id,
                                    'korsda' => $r->korsda,
                                    'kategori_aset' => $r->kategori_aset,
                                    'nama_objek' => $r->nama_objek,
                                    'nama_di' => $r->nama_di,
                                    'elevasi_mdpl' => $r->elevasi_mdpl,
                                    'tipe_geometri' => $r->tipe_geometri,
                                    'warna_hex' => ($r->tipe_geometri === 'LineString' || $r->tipe_geometri === 'MultiLineString') ? '#00D2D3' : '#FF5722',
                                ]);
                                $parts[] = '{"type":"Feature","geometry":' . $geomJson . ',"properties":' . $propsJson . '}';
                            }

                            return '{"type":"FeatureCollection","layer":"irigasi","count":' . count($parts) . ',"features":[' . implode(',', $parts) . ']}';
                        });

                        return JsonResponse::fromJsonString($rawPayload, 200);
                    }

                    $query = SpasialInfrastrukturIrigasi::query();

                    if ($bboxParam) {
                        $bboxParts = array_map('floatval', explode(',', $bboxParam));
                        if (count($bboxParts) === 4) {
                            // bbox = [west, south, east, north]
                            $query->whereRaw(
                                "MBRIntersects(geom, ST_Envelope(LINESTRING(POINT(?, ?), POINT(?, ?))))",
                                [$bboxParts[0], $bboxParts[1], $bboxParts[2], $bboxParts[3]]
                            );
                        }
                    } elseif ($korsdaParam) {
                        $query->where('korsda', $korsdaParam);
                    } elseif (!empty($districtId)) {
                        // Petakan KORSDA terdekat jika district_id diberikan
                        $dist = District::find($districtId);
                        if ($dist) {
                            $korsda = $this->resolveDistrictKorsda($dist->name);
                            $query->where('korsda', $korsda);
                        }
                    }

                    $rows = $query->limit(2500)->get([
                        'id', 'korsda', 'kategori_aset', 'nama_di', 'nama_objek', 'elevasi_mdpl', 'tipe_geometri',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);

                    foreach ($rows as $r) {
                        $geom = is_string($r->geojson) ? json_decode($r->geojson, true) : $r->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'irigasi',
                                    'id' => $r->id,
                                    'korsda' => $r->korsda,
                                    'kategori_aset' => $r->kategori_aset,
                                    'nama_objek' => $r->nama_objek,
                                    'nama_di' => $r->nama_di,
                                    'elevasi_mdpl' => $r->elevasi_mdpl,
                                    'tipe_geometri' => $r->tipe_geometri,
                                    'warna_hex' => ($r->tipe_geometri === 'LineString' || $r->tipe_geometri === 'MultiLineString') ? '#00D2D3' : '#FF5722',
                                ]
                            ];
                        }
                    }
                    break;

                // 4. Tutupan Lahan BIG (Ladang/Tegalan & Perkebunan - 1.732 Poligon)
                case 'tutupan_big':
                    $bboxParam = $request->filled('bbox') ? (string) $request->input('bbox') : null;
                    $katParam = !empty($kategori) ? strtolower(trim($kategori)) : null;

                    // Opsi A2: Untuk overview global seluruh kabupaten (tanpa filter bbox/kecamatan),
                    // lakukan simplifikasi ~15 meter + cache agar ringan di semua level zoom (~1.2 MB).
                    if (!$bboxParam && empty($districtId)) {
                        $allowedKat = ['ladang', 'perkebunan', 'kebun', 'tegalan'];
                        $safeKat = ($katParam && in_array($katParam, $allowedKat, true)) ? $katParam : 'all';
                        $cacheKey = 'tutupan_big_geojson_15m_v1_' . $safeKat;
                        $rawPayload = Cache::remember($cacheKey, 86400, function () use ($safeKat) {
                            $query = SpasialTutupanLahanBig::query();
                            if ($safeKat !== 'all') {
                                $query->where('kategori', $safeKat);
                            }

                            $rows = $query->limit(2500)->get([
                                'id', 'kategori', 'nama', 'remark', 'luas_ha', 'warna_hex',
                                DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                            ]);

                            $parts = [];
                            foreach ($rows as $r) {
                                $geom = is_string($r->geojson) ? json_decode($r->geojson, true) : $r->geojson;
                                if (!$geom) {
                                    continue;
                                }

                                $simplifiedGeom = $this->simplifyGeoJsonPolygon($geom, 0.000135, 5);
                                if (!$simplifiedGeom) {
                                    continue;
                                }

                                $propsJson = json_encode([
                                    'layer' => 'tutupan_big',
                                    'id' => $r->id,
                                    'nama' => $r->nama,
                                    'kategori' => $r->kategori,
                                    'remark' => $r->remark,
                                    'luas_ha' => (float)$r->luas_ha,
                                    'warna_hex' => $r->warna_hex ?: ($r->kategori === 'ladang' ? '#D4A373' : '#2EC4B6'),
                                ]);

                                $parts[] = '{"type":"Feature","geometry":' . json_encode($simplifiedGeom) . ',"properties":' . $propsJson . '}';
                            }

                            return '{"type":"FeatureCollection","layer":"tutupan_big","count":' . count($parts) . ',"features":[' . implode(',', $parts) . ']}';
                        });

                        return JsonResponse::fromJsonString($rawPayload, 200);
                    }

                    $query = SpasialTutupanLahanBig::query();
                    if ($katParam) {
                        $query->where('kategori', $katParam);
                    }

                    if ($bboxParam) {
                        $bboxParts = array_map('floatval', explode(',', $bboxParam));
                        if (count($bboxParts) === 4) {
                            // bbox = [west, south, east, north]
                            $query->whereRaw(
                                "MBRIntersects(geom, ST_Envelope(LINESTRING(POINT(?, ?), POINT(?, ?))))",
                                [$bboxParts[0], $bboxParts[1], $bboxParts[2], $bboxParts[3]]
                            );
                        }
                    } elseif (!empty($districtId)) {
                        $dist = District::find($districtId);
                        if ($dist) {
                            $bbox = Cache::remember('dist_bbox_' . $dist->id, 86400, function() use ($dist) {
                                $boundaries = DB::table('subdistrict_boundaries')
                                    ->where('district_name', strtoupper(trim($dist->name)))
                                    ->get(['geojson']);
                                $allCoords = [];
                                foreach ($boundaries as $b) {
                                    $g = json_decode((string)$b->geojson, true);
                                    if (!empty($g['coordinates'])) {
                                        array_walk_recursive($g['coordinates'], function($item) use (&$allCoords) {
                                            $allCoords[] = (float)$item;
                                        });
                                    }
                                }
                                if (empty($allCoords)) return null;
                                $lngs = []; $lats = [];
                                for ($i = 0; $i < count($allCoords); $i += 2) {
                                    if (isset($allCoords[$i+1])) {
                                        $lngs[] = $allCoords[$i];
                                        $lats[] = $allCoords[$i+1];
                                    }
                                }
                                return [min($lngs), min($lats), max($lngs), max($lats)];
                            });

                            if ($bbox) {
                                $query->whereRaw(
                                    "MBRIntersects(geom, ST_Envelope(LINESTRING(POINT(?, ?), POINT(?, ?))))",
                                    [$bbox[0], $bbox[1], $bbox[2], $bbox[3]]
                                );
                            }
                        }
                    }

                    $rows = $query->limit(2500)->get([
                        'id', 'kategori', 'nama', 'remark', 'luas_ha', 'warna_hex',
                        DB::raw('COALESCE(ST_AsGeoJSON(geom), geojson) as geojson')
                    ]);
                    foreach ($rows as $r) {
                        $geom = is_string($r->geojson) ? json_decode($r->geojson, true) : $r->geojson;
                        if ($geom) {
                            $features[] = [
                                'type' => 'Feature',
                                'geometry' => $geom,
                                'properties' => [
                                    'layer' => 'tutupan_big',
                                    'id' => $r->id,
                                    'nama' => $r->nama,
                                    'kategori' => $r->kategori,
                                    'remark' => $r->remark,
                                    'luas_ha' => (float)$r->luas_ha,
                                    'warna_hex' => $r->warna_hex ?: ($r->kategori === 'ladang' ? '#D4A373' : '#2EC4B6'),
                                ]
                            ];
                        }
                    }
                    break;

                // 5. Sebaran Poktan (1.610 Kelompok Tani) - RFC 7946 GeoJSON [lng, lat]
                case 'poktan':
                    $query = FarmerGroup::with(['subdistrict.district'])
                        ->where(function($q) {
                            $q->whereNotNull('geom')
                              ->orWhere(function($sub) {
                                  $sub->whereNotNull('coordinate')
                                      ->where('coordinate', '!=', '')
                                      ->where('coordinate', '!=', 'Belum ada koordinat');
                              });
                        })
                        ->withCount('farmers as total_petani')
                        ->withSum('farmers as total_luas_lahan', 'land_area');

                    // Filter via BBOX viewport Leaflet jika tersedia
                    if ($request->filled('bbox')) {
                        $bboxParts = array_map('floatval', explode(',', (string) $request->input('bbox')));
                        if (count($bboxParts) === 4) {
                            $query->withinBounds($bboxParts[3], $bboxParts[1], $bboxParts[2], $bboxParts[0]);
                        }
                    }

                    if (!empty($subdistrictId)) {
                        $query->where('id_subdistrict', $subdistrictId);
                    } elseif (!empty($districtId)) {
                        $query->whereHas('subdistrict', fn($q) => $q->where('id_district', $districtId));
                    }

                    $rows = $query->limit(500)->get();

                    foreach ($rows as $p) {
                        $parts = explode(',', $p->coordinate);
                        if (count($parts) === 2) {
                            $lat = (float)trim($parts[0]);
                            $lng = (float)trim($parts[1]);

                            // Validasi rentang koordinat Banyuwangi
                            if ($lat >= -9.0 && $lat <= -7.5 && $lng >= 113.8 && $lng <= 114.6) {
                                $features[] = [
                                    'type' => 'Feature',
                                    'geometry' => [
                                        'type' => 'Point',
                                        // ⚡ TRANSFORMASI PRESISI SESUAI STANDAR RFC 7946: [lng, lat]
                                        'coordinates' => [$lng, $lat]
                                    ],
                                    'properties' => [
                                        'layer' => 'poktan',
                                        'id' => $p->id,
                                        'nama_poktan' => $p->name,
                                        'gapoktan' => $p->gapoktan ?: '-',
                                        'subsektor' => $p->subsektor ?: 'Tanaman Pangan',
                                        'desa' => optional($p->subdistrict)->name ?: '-',
                                        'kecamatan' => optional(optional($p->subdistrict)->district)->name ?: '-',
                                        'total_petani' => (int)$p->total_petani,
                                        'total_luas_lahan' => round((float)$p->total_luas_lahan, 2),
                                        'coordinate_raw' => $p->coordinate,
                                    ]
                                ];
                            }
                        }
                    }
                    break;
            }

            return response()->json([
                'type' => 'FeatureCollection',
                'layer' => $layer,
                'count' => count($features),
                'features' => $features,
            ]);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal memuat GeoJSON SpatialCommodity: ' . $e->getMessage());
            return response()->json([
                'type' => 'FeatureCollection',
                'error' => true,
                'message' => 'Gagal memuat data lapisan spasial GeoJSON.',
                'features' => [],
            ], 500);
        }
    }

    /**
     * Endpoint API Analisis Kesesuaian Lahan & Efek Tanah terhadap Tanaman.
     */
    public function getAnalysis(Request $request): JsonResponse
    {
        $commodityKey = strtoupper(trim($request->input('commodity', 'JAGUNG')));
        $mtKey = strtoupper(trim($request->input('mt', 'MT1')));
        $districtId = $request->input('district_id');
        $subdistrictId = $request->input('subdistrict_id');

        $season = $this->seasons[$mtKey] ?? $this->seasons['MT1'];
        $mtColumn = $season['column'];

        // Cari metadata komoditas
        $commodityMeta = null;
        foreach ($this->commodities as $c) {
            if ($c['id'] === $commodityKey) {
                $commodityMeta = $c;
                break;
            }
        }
        if (!$commodityMeta) {
            $commodityMeta = $this->commodities[1]; // Fallback Jagung
        }

        // Ambil Data Wilayah Terpilih
        $district = $districtId ? District::find($districtId) : null;
        $subdistrict = $subdistrictId ? Subdistrict::find($subdistrictId) : null;
        $districtName = $district ? $district->name : ($subdistrict && $subdistrict->district ? $subdistrict->district->name : null);

        // 1. Analisis SPT Tanah Terhadap Komoditas (15 SPT)
        $sptList = SpasialJenisTanah::orderBy('spt')->get();
        $suitabilityMatrix = [];

        foreach ($sptList as $s) {
            $eval = $this->evaluateCropSuitability($commodityKey, $s, $mtKey);
            $suitabilityMatrix[] = [
                'spt' => $s->spt,
                'nama_tanah' => $s->nama_tanah,
                'ordo_tanah' => $s->ordo_tanah,
                'tekstur' => $s->tekstur_tanah,
                'drainase' => $s->drainase,
                'kesuburan' => $s->kesuburan_alami,
                'luas_ha' => (float)$s->luas_ha,
                'warna_hex' => $s->warna_hex,
                'sebaran' => $s->wilayah_sebaran,
                'suitability_class' => $eval['class'], // S1, S2, S3, N
                'suitability_label' => $eval['label'],
                'suitability_color' => $eval['color'],
                'agronomic_impact' => $eval['impact'],
                'rekomendasi_teknis' => $eval['recommendation'],
            ];
        }

        // 2. Data Riil Pendaftaran Petani (Tabel farmers) pada MT Terpilih
        $farmerQuery = Farmer::query();
        if ($subdistrictId) {
            $farmerQuery->where('id_subdistrict', $subdistrictId);
        } elseif ($districtId) {
            $farmerQuery->whereHas('subdistrict', fn($q) => $q->where('id_district', $districtId));
        }

        $totalPetaniWilayah = (clone $farmerQuery)->count();

        // Pendaftar komoditas terpilih di MT aktif
        $pendaftarKomoditas = (clone $farmerQuery)
            ->where(function($q) use ($mtColumn, $commodityMeta, $commodityKey) {
                $q->where($mtColumn, 'LIKE', "%{$commodityMeta['name']}%")
                  ->orWhere($mtColumn, 'LIKE', "%{$commodityKey}%");
            })
            ->count();

        // Pendaftar Padi di MT aktif sebagai pembanding rasio sawah
        $pendaftarPadi = (clone $farmerQuery)
            ->where($mtColumn, 'LIKE', '%padi%')
            ->count();

        // 3. Deteksi Anomali / Moral Hazard & Regulasi Lahan
        $anomaliAlerts = [];

        // Anomali A: Komoditas Non-Subsidi didaftarkan oleh petani gurem
        if (!$commodityMeta['subsidi']) {
            $anomaliAlerts[] = [
                'type' => 'warning',
                'title' => "Regulasi Pupuk Bersubsidi ({$commodityMeta['name']})",
                'message' => "Komoditas {$commodityMeta['name']} berstatus NON-SUBSIDI berdasarkan Permentan No. 10/2022. Petani tidak berhak atas alokasi pupuk bersubsidi (Urea/NPK) untuk luas tanam komoditas ini.",
            ];
        }

        // Anomali B: Komoditas Kering/Horti didaftarkan di Hamparan Lahan LP2B (Zona Lindung Berkelanjutan)
        if (in_array($commodityKey, ['JAGUNG', 'JERUK', 'BUAH NAGA', 'CABAI'])) {
            $lp2bCount = Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName)))
                ->where('lp2b', 'LP2B')
                ->count();

            if ($lp2bCount > 0 && $pendaftarKomoditas > 0 && $mtKey === 'MT1') {
                $anomaliAlerts[] = [
                    'type' => 'info',
                    'title' => "Verifikasi Lapang Zona LP2B 2026 ({$mtKey})",
                    'message' => "Tercatat {$pendaftarKomoditas} petani membudidayakan {$commodityMeta['name']} di zona lindung LP2B pada musim hujan ({$season['name']}). Disarankan cross-check PPL untuk memastikan pemanfaatan lahan pangan berkelanjutan dan drainase bedengan dibuat optimal guna menghindari busuk akar akibat limpasan.",
                ];
            }
        }

        // 4. Data Agroklimat Kecamatan Terpilih (agroklimat_forecasts)
        $agroklimat = null;
        if ($districtName) {
            $agroRow = AgroklimatForecast::where('kecamatan', 'LIKE', "%{$districtName}%")
                ->latest('tanggal_ramalan')
                ->first();

            if ($agroRow) {
                $agroklimat = [
                    'kecamatan' => $agroRow->kecamatan,
                    'tanggal_ramalan' => $agroRow->tanggal_ramalan,
                    'curah_hujan_mm' => (float)$agroRow->curah_hujan_mm,
                    'peluang_hujan' => (int)$agroRow->peluang_hujan_persen,
                    'suhu_rata' => (float)$agroRow->suhu_rata,
                    'kelembapan' => (int)$agroRow->kelembapan_rata_persen,
                    'status_cuaca_opt' => $agroRow->indikator_cuaca_opt,
                    'risiko_genangan' => ($agroRow->curah_hujan_mm >= 20 || $agroRow->peluang_hujan_persen >= 80) ? 'Tinggi' : 'Rendah - Sedang',
                ];
            }
        }

        // 5. Ringkasan Luas Hamparan LP2B 2026 & Tutupan BIG di Wilayah Ini
        $lp2bStats = [
            'total_poligon' => Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName)))->count(),
            'luas_ha' => round((float)Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName)))->sum('luas'), 1),
            'lp2b_ha' => round((float)Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName))->where('lp2b', 'LP2B'))->sum('luas'), 1),
            'lcp2b_ha' => round((float)Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName))->where('lp2b', 'LCP2B'))->sum('luas'), 1),
            'non_lp2b_ha' => round((float)Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName))->where('lp2b', 'NONLP2B'))->sum('luas'), 1),
            // Serta fallback key untuk kompatibilitas view
            'irigasi_ha' => round((float)Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName))->where('lp2b', 'LP2B'))->sum('luas'), 1),
            'tadah_hujan_ha' => round((float)Lp2b2026::when($districtName, fn($q) => $q->where('district_name', strtoupper($districtName))->where('lp2b', '!=', 'LP2B'))->sum('luas'), 1),
        ];

        return response()->json([
            'status' => 'success',
            'commodity' => $commodityMeta,
            'season' => $season,
            'scope' => [
                'district' => $district ? $district->name : 'Seluruh Kabupaten',
                'subdistrict' => $subdistrict ? $subdistrict->name : null,
            ],
            'lp2b_stats' => $lp2bStats,
            'lbs_stats' => $lp2bStats,
            'petani_stats' => [
                'total_petani' => $totalPetaniWilayah,
                'pendaftar_komoditas' => $pendaftarKomoditas,
                'pendaftar_padi' => $pendaftarPadi,
                'persentase_komoditas' => $totalPetaniWilayah > 0 ? round(($pendaftarKomoditas / $totalPetaniWilayah) * 100, 1) : 0,
            ],
            'agroklimat' => $agroklimat,
            'suitability_matrix' => $suitabilityMatrix,
            'alerts' => $anomaliAlerts,
        ]);
    }

    /**
     * Mesin Evaluasi Kesesuaian Lahan & Efek Tanah ke Tanaman (Agronomic Suitability Rule Engine).
     */
    protected function evaluateCropSuitability(string $commodity, SpasialJenisTanah $spt, string $mt): array
    {
        $kesesuaianStr = strtolower($spt->kesesuaian_tanaman ?: '');
        $drainaseStr = strtolower($spt->drainase ?: '');
        $ordoStr = strtolower($spt->ordo_tanah ?: '');
        $teksturStr = strtolower($spt->tekstur_tanah ?: '');

        $comLower = strtolower($commodity);
        $isMatchedExplicitly = str_contains($kesesuaianStr, $comLower);

        // Aturan Evaluasi Berdasarkan Dinamika Agronomi:
        switch ($commodity) {
            case 'PADI':
                if (str_contains($drainaseStr, 'terhambat') || str_contains($drainaseStr, 'agak terhambat') || str_contains($teksturStr, 'liat') || str_contains($teksturStr, 'debu')) {
                    return [
                        'class' => 'S1',
                        'label' => 'Sangat Sesuai (S1)',
                        'color' => '#10B981',
                        'impact' => "Drainase {$spt->drainase} dengan tekstur {$spt->tekstur_tanah} mampu mengikat air sawah irigasi secara stabil dan menghemat kebutuhan suplai air.",
                        'recommendation' => "Pemupukan NPK berimbang, pengeringan berkala saat anakan maksimal untuk merangsang akar, dan rotasi palawija di MT-3.",
                    ];
                } elseif (str_contains($drainaseStr, 'cepat') || str_contains($teksturStr, 'pasir')) {
                    return [
                        'class' => 'S3',
                        'label' => 'Sesuai Marginal (S3)',
                        'color' => '#F59E0B',
                        'impact' => "Drainase {$spt->drainase} menyebabkan air irigasi cepat merembes ke bawah (perkolasi tinggi), memicu pemborosan air dan pencucian unsur hara pupuk.",
                        'recommendation' => "Pemberian bahan organik padat/kompos 2-3 ton/Ha untuk menaikkan kapasitas simpan air, atau alihkan ke komoditas palawija/jagung.",
                    ];
                } else {
                    return [
                        'class' => 'S2',
                        'label' => 'Cukup Sesuai (S2)',
                        'color' => '#3B82F6',
                        'impact' => "Kondisi tanah mendukung pertumbuhan padi sawah namun memerlukan pengelolaan pintu air saluran irigasi yang disiplin.",
                        'recommendation' => "Pemeliharaan parit kuarter dan penambahan pupuk organik hayati.",
                    ];
                }

            case 'JAGUNG':
                if (str_contains($drainaseStr, 'cepat') || str_contains($drainaseStr, 'baik')) {
                    return [
                        'class' => 'S1',
                        'label' => 'Sangat Sesuai (S1)',
                        'color' => '#10B981',
                        'impact' => "Drainase {$spt->drainase} menjamin perakaran jagung bebas dari risiko busuk akar dan hipoksia (kekurangan oksigen) di daerah perakaran.",
                        'recommendation' => "Gunakan benih hibrida bersertifikat; pada MT-3 berikan mulsa organik tebal untuk menjaga kelembaban mikro.",
                    ];
                } elseif (str_contains($drainaseStr, 'terhambat') || str_contains($drainaseStr, 'agak terhambat')) {
                    $cls = ($mt === 'MT1') ? 'N' : 'S3';
                    $lbl = ($mt === 'MT1') ? 'Tidak Sesuai / Berisiko (N)' : 'Sesuai Marginal (S3)';
                    $clr = ($mt === 'MT1') ? '#EF4444' : '#F59E0B';
                    return [
                        'class' => $cls,
                        'label' => $lbl,
                        'color' => $clr,
                        'impact' => "Pada musim hujan ({$mt}), drainase terhambat memicu genangan yang menyebabkan klorosis (daun menguning), kerdil, dan pembusukan perakaran jagung.",
                        'recommendation' => "Wajib pembuatan guludan/bedengan tinggi (minimal 30 cm) dan saluran parit drainase keliling sedalam 40 cm jika tetap ditanam di lahan ini.",
                    ];
                } else {
                    return [
                        'class' => 'S2',
                        'label' => 'Cukup Sesuai (S2)',
                        'color' => '#3B82F6',
                        'impact' => "Tanah cukup mendukung dengan aerasi sedang, cocok untuk pola rotasi setelah panen padi MT-1.",
                        'recommendation' => "Aplikasi pupuk dasar berimbang dan olah tanah minimum.",
                    ];
                }

            case 'CABAI':
            case 'BAWANG MERAH':
                if (str_contains($drainaseStr, 'baik') && (str_contains($ordoStr, 'andisols') || str_contains($teksturStr, 'lempung'))) {
                    return [
                        'class' => 'S1',
                        'label' => 'Sangat Sesuai (S1)',
                        'color' => '#10B981',
                        'impact' => "Struktur tanah remah dengan drainase {$spt->drainase} meminimalkan kolonisasi jamur tanah parasit (Fusarium oxysporum & Phytophthora capsici).",
                        'recommendation' => "Aplikasi Trichoderma sp. pada pupuk kandang matang saat olah tanah dan penggunaan mulsa plastik perak-hitam.",
                    ];
                } elseif (str_contains($drainaseStr, 'terhambat') || str_contains($teksturStr, 'liat')) {
                    return [
                        'class' => 'N',
                        'label' => 'Tidak Sesuai / Berisiko (N)',
                        'color' => '#EF4444',
                        'impact' => "Kelembaban jenuh pada tanah berliat memicu busuk umbi pada bawang merah dan penyakit layu bakteri/fusarium parah pada cabai.",
                        'recommendation' => "Hindari penanaman di musim hujan di tanah ini; jika mendesak gunakan bedengan ekstra tinggi dan sungkup plastik UV.",
                    ];
                } else {
                    return [
                        'class' => 'S2',
                        'label' => 'Cukup Sesuai (S2)',
                        'color' => '#3B82F6',
                        'impact' => "Dapat berproduksi baik dengan perlakuan teknis drainase dan penyesuaian pH tanah.",
                        'recommendation' => "Pengapuran dengan dolomit 1.5 ton/Ha jika pH di bawah 6.0.",
                    ];
                }

            case 'KOPI':
            case 'KAKAO':
                if (str_contains($ordoStr, 'andisols') || str_contains($ordoStr, 'inceptisols') && (str_contains($drainaseStr, 'baik') || str_contains($drainaseStr, 'cepat'))) {
                    return [
                        'class' => 'S1',
                        'label' => 'Sangat Sesuai (S1)',
                        'color' => '#10B981',
                        'impact' => "Solum tanah vulkanik dalam dengan kandungan hara alami {$spt->kesuburan_alami} sangat ideal untuk perkembangan perakaran tunggang pohon.",
                        'recommendation' => "Pembuatan terasering dan rorak untuk konservasi air dan tanah, serta pemangkasan peneduh teratur.",
                    ];
                } else {
                    return [
                        'class' => 'S2',
                        'label' => 'Cukup Sesuai (S2)',
                        'color' => '#3B82F6',
                        'impact' => "Kondisi tanah sedang, perlu penambahan mulsa organik untuk mempertahankan kelembaban mikro.",
                        'recommendation' => "Penanaman pohon peneduh tetap (Lamtoro/Gamal) dan pemupukan NPK bertahap.",
                    ];
                }

            case 'JERUK':
            case 'BUAH NAGA':
                if (str_contains($drainaseStr, 'cepat') || str_contains($teksturStr, 'pasir') || str_contains($drainaseStr, 'baik')) {
                    return [
                        'class' => 'S1',
                        'label' => 'Sangat Sesuai (S1)',
                        'color' => '#10B981',
                        'impact' => "Aerasi perakaran optimal, mencegah busuk sulur pada buah naga dan busuk akar (Phytophthora) pada tanaman jeruk.",
                        'recommendation' => "Pemupukan organik berkala dan penyiraman terkontrol (irigasi tetes/sprinkler) saat fase pembungaan.",
                    ];
                } else {
                    return [
                        'class' => 'S2',
                        'label' => 'Cukup Sesuai (S2)',
                        'color' => '#3B82F6',
                        'impact' => "Perlu kewaspadaan terhadap genangan air saat curah hujan tinggi di hamparan datar.",
                        'recommendation' => "Pembuatan saluran drainase antar-baris tanaman sedalam minimal 50 cm.",
                    ];
                }

            default:
                return [
                    'class' => $isMatchedExplicitly ? 'S1' : 'S2',
                    'label' => $isMatchedExplicitly ? 'Sangat Sesuai (S1)' : 'Cukup Sesuai (S2)',
                    'color' => $isMatchedExplicitly ? '#10B981' : '#3B82F6',
                    'impact' => "Kesesuaian agronomi umum pada jenis tanah {$spt->nama_tanah}.",
                    'recommendation' => $spt->rekomendasi_pengelolaan ?: "Terapkan pemupukan berimbang dan rotasi tanaman.",
                ];
        }
    }

    /**
     * Pemetaan nama kecamatan ke wilayah kerja KORSDA Pengairan PU.
     */
    protected function resolveDistrictKorsda(string $districtName): string
    {
        $d = strtolower(trim($districtName));
        if (in_array($d, ['wongsorejo', 'kalipuro', 'banyuwangi', 'giri', 'glagah', 'licin'])) {
            return 'BANYUWANGI';
        }
        if (in_array($d, ['rogojampi', 'kabat', 'blimbingsari', 'singojuruh', 'songgon'])) {
            return 'ROGOJAMPI';
        }
        if (in_array($d, ['genteng', 'glenmore', 'kalibaru', 'sempu'])) {
            return 'GENTENG';
        }
        if (in_array($d, ['cluring', 'srono', 'muncar'])) {
            return 'SRONO';
        }
        if (in_array($d, ['bangorejo', 'purwoharjo', 'tegaldlimo'])) {
            return 'BANGOREJO';
        }
        if (in_array($d, ['pesanggaran', 'siliragung', 'tegalsari'])) {
            return 'PESANGGARAN';
        }
        return 'BANYUWANGI';
    }

    /**
     * Simplifikasi GeoJSON Polygon/MultiPolygon dengan Douglas-Peucker (fallback mempertahankan poligon kecil).
     */
    protected function simplifyGeoJsonPolygon(array $geom, float $eps, int $precision): ?array
    {
        $type = $geom['type'] ?? '';
        $coords = $geom['coordinates'] ?? null;
        if (empty($coords)) {
            return null;
        }

        $polyList = [];
        if ($type === 'Polygon') {
            $polyList[] = $coords;
        } elseif ($type === 'MultiPolygon') {
            $polyList = $coords;
        } else {
            return $geom;
        }

        $outPolys = [];
        foreach ($polyList as $poly) {
            $newPoly = [];
            foreach ($poly as $ringIdx => $ring) {
                $sr = $this->simplifyRing($ring, $eps, $precision);
                if ($sr !== null) {
                    $newPoly[] = $sr;
                } elseif ($ringIdx === 0) {
                    // Fallback jika poligon sangat kecil agar fitur tidak hilang
                    $fb = $this->normalizeClosedRing($ring, $precision);
                    if ($fb !== null) {
                        $newPoly[] = $fb;
                    } else {
                        $newPoly = [];
                        break;
                    }
                }
            }
            if (!empty($newPoly)) {
                $outPolys[] = $newPoly;
            }
        }

        if (empty($outPolys)) {
            return null;
        }

        return count($outPolys) === 1
            ? ['type' => 'Polygon', 'coordinates' => $outPolys[0]]
            : ['type' => 'MultiPolygon', 'coordinates' => $outPolys];
    }

    private function simplifyRing(array $ring, float $eps, int $precision): ?array
    {
        $n = count($ring);
        if ($n < 4) {
            return null;
        }

        $mid = intdiv($n, 2);
        $r1 = $this->douglasPeucker(array_slice($ring, 0, $mid + 1), $eps);
        $r2 = $this->douglasPeucker(array_slice($ring, $mid), $eps);
        array_pop($r1);

        return $this->normalizeClosedRing(array_merge($r1, $r2), $precision);
    }

    private function normalizeClosedRing(array $pts, int $precision): ?array
    {
        $out = [];
        foreach ($pts as $p) {
            if (!is_array($p) || count($p) < 2) {
                continue;
            }
            $pt = [round((float) $p[0], $precision), round((float) $p[1], $precision)];
            $lastIdx = count($out) - 1;
            if ($lastIdx < 0 || $out[$lastIdx][0] !== $pt[0] || $out[$lastIdx][1] !== $pt[1]) {
                $out[] = $pt;
            }
        }

        if (count($out) < 3) {
            return null;
        }

        $first = $out[0];
        $last = $out[count($out) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $out[] = $first;
        }

        return count($out) >= 4 ? $out : null;
    }

    private function douglasPeucker(array $pts, float $eps): array
    {
        $n = count($pts);
        if ($n <= 2) {
            return $pts;
        }

        $keep = array_fill(0, $n, false);
        $keep[0] = true;
        $keep[$n - 1] = true;
        $stack = [[0, $n - 1]];

        while (!empty($stack)) {
            [$start, $end] = array_pop($stack);
            if ($end - $start <= 1) {
                continue;
            }

            $ax = (float) $pts[$start][0];
            $ay = (float) $pts[$start][1];
            $bx = (float) $pts[$end][0];
            $by = (float) $pts[$end][1];
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $lenSq = ($dx * $dx) + ($dy * $dy);

            $maxDist = 0.0;
            $maxIdx = $start;

            for ($i = $start + 1; $i < $end; $i++) {
                $px = (float) $pts[$i][0];
                $py = (float) $pts[$i][1];

                if ($lenSq == 0.0) {
                    $dist = hypot($px - $ax, $py - $ay);
                } else {
                    $t = max(0.0, min(1.0, (($px - $ax) * $dx + ($py - $ay) * $dy) / $lenSq));
                    $dist = hypot($px - ($ax + $t * $dx), $py - ($ay + $t * $dy));
                }

                if ($dist > $maxDist) {
                    $maxDist = $dist;
                    $maxIdx = $i;
                }
            }

            if ($maxDist > $eps) {
                $keep[$maxIdx] = true;
                $stack[] = [$start, $maxIdx];
                $stack[] = [$maxIdx, $end];
            }
        }

        $result = [];
        for ($i = 0; $i < $n; $i++) {
            if ($keep[$i]) {
                $result[] = $pts[$i];
            }
        }

        return $result;
    }
}
