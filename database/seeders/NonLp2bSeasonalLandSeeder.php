<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NonLp2bSeasonalLandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Mengisi poligon dan agregasi Lahan Pertanian Semusim Non-LP2B.
     */
    public function run(): void
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        $this->command->info('Memulai ekstraksi dan pengisian poligon Lahan Semusim Non-LP2B...');

        // 1. Kosongkan tabel tujuan
        DB::table('non_lp2b_seasonal_lands')->truncate();
        DB::table('non_lp2b_desa_summaries')->truncate();

        // 2. Ambil master desa & kecamatan untuk pemetaan cepat
        $desas = DB::table('lp2b_desa_2026')
            ->select('subdistrict_id', 'district_id', 'district_name', 'village_name', 'centroid_lat', 'centroid_lng', 'luas_lp2b')
            ->get()
            ->keyBy('subdistrict_id');

        $desaList = $desas->values()->all();

        // =========================================================================
        // 3. KOMPONEN 1: SAWAH NON-LP2B & LCP2B DARI lp2b_2026 (23.253 BIDANG)
        // =========================================================================
        $this->command->info('1/3 Mengimpor Sawah Eksisting Non-LP2B & LCP2B dari lp2b_2026...');

        // Ambil pemetaan district_id per subdistrict
        $subdistricts = DB::table('subdistricts')->pluck('id_district', 'id')->toArray();

        // Gunakan INSERT INTO ... SELECT untuk performa instan native database
        DB::statement("
            INSERT INTO non_lp2b_seasonal_lands (
                source_table,
                source_id,
                subdistrict_id,
                district_id,
                district_name,
                village_name,
                tipe_lahan,
                kategori_label,
                luas_ha,
                tingkat_kerentanan,
                faktor_kerentanan,
                komoditas_dominan,
                centroid_lat,
                centroid_lng,
                geojson,
                geom,
                created_at,
                updated_at
            )
            SELECT 
                'lp2b_2026' as source_table,
                id as source_id,
                subdistrict_id,
                NULL as district_id,
                district_name,
                village_name,
                CASE WHEN UPPER(lp2b) = 'LCP2B' THEN 'lcp2b_cadangan' ELSE 'sawah_non_lp2b' END as tipe_lahan,
                CASE WHEN UPPER(lp2b) = 'LCP2B' THEN 'Lahan Cadangan Pangan (LCP2B)' ELSE 'Sawah Eksisting Non-LP2B' END as kategori_label,
                luas as luas_ha,
                CASE WHEN UPPER(lp2b) = 'LCP2B' THEN 'SEDANG' ELSE 'TINGGI' END as tingkat_kerentanan,
                'Sawah Produktif Bebas Regulasi Sanksi LP2B / Zona Penyangga Perkotaan & Industri' as faktor_kerentanan,
                'Padi Sawah Non-Perda' as komoditas_dominan,
                NULL as centroid_lat,
                NULL as centroid_lng,
                geojson,
                geom,
                NOW(),
                NOW()
            FROM lp2b_2026
            WHERE UPPER(lp2b) IN ('NONLP2B', 'LCP2B')
        ");

        // Update district_id dan centroid titik tengah
        $this->command->info('Memperbarui atribut relasi kecamatan...');
        DB::statement("
            UPDATE non_lp2b_seasonal_lands n
            JOIN subdistricts s ON n.subdistrict_id = s.id
            SET n.district_id = s.id_district
            WHERE n.source_table = 'lp2b_2026'
        ");

        // =========================================================================
        // 4. KOMPONEN 2: LADANG & TEGALAN SEMUSIM DARI spasial_tutupan_lahan_big (537 BIDANG)
        // =========================================================================
        $this->command->info('2/3 Mengimpor Ladang/Tegalan Hortikultura & Palawija dari spasial_tutupan_lahan_big...');

        $bigLands = DB::table('spasial_tutupan_lahan_big')
            ->whereIn('kategori', ['ladang', 'tanaman_campur'])
            ->whereRaw('EXISTS (SELECT 1 FROM subdistrict_boundaries sb WHERE ST_Intersects(spasial_tutupan_lahan_big.geom, sb.geom))')
            ->select('id', 'kategori', 'nama', 'luas_ha', 'geojson')
            ->selectRaw('ST_X(ST_Centroid(geom)) as lng, ST_Y(ST_Centroid(geom)) as lat')
            ->get();

        $bigBatch = [];
        foreach ($bigLands as $bl) {
            $lat = (float)$bl->lat;
            $lng = (float)$bl->lng;

            // Cari desa terdekat berdasarkan jarak centroid Euclidean
            $nearest = null;
            $minDist = PHP_FLOAT_MAX;
            foreach ($desaList as $d) {
                $dLat = (float)$d->centroid_lat;
                $dLng = (float)$d->centroid_lng;
                $dist = (($lat - $dLat) ** 2) + (($lng - $dLng) ** 2);
                if ($dist < $minDist) {
                    $minDist = $dist;
                    $nearest = $d;
                }
            }

            $tipe = $bl->kategori === 'ladang' ? 'ladang_tegalan' : 'kebun_campuran';
            $label = $bl->kategori === 'ladang' ? 'Ladang / Tegalan Hortikultura & Palawija' : 'Kebun Campuran Semusim';
            $komoditas = $bl->kategori === 'ladang' ? 'Cabai Rawit, Bawang Merah, Jagung & Kedelai' : 'Hortikultura Buah & Sayuran Campur';

            $bigBatch[] = [
                'source_table'         => 'spasial_tutupan_lahan_big',
                'source_id'            => $bl->id,
                'subdistrict_id'       => $nearest ? $nearest->subdistrict_id : 1,
                'district_id'          => $nearest ? $nearest->district_id : 1,
                'district_name'        => $nearest ? $nearest->district_name : 'Banyuwangi',
                'village_name'         => $nearest ? $nearest->village_name : 'Banyuwangi',
                'tipe_lahan'           => $tipe,
                'kategori_label'       => $label,
                'luas_ha'              => (float)$bl->luas_ha,
                'tingkat_kerentanan'   => 'TINGGI',
                'faktor_kerentanan'    => 'Lahan Kering Produktif Tanpa Perlindungan Payung Hukum LP2B',
                'komoditas_dominan'    => $komoditas,
                'centroid_lat'         => $lat,
                'centroid_lng'         => $lng,
                'geojson'              => $bl->geojson,
                'created_at'           => now(),
                'updated_at'           => now(),
            ];

            if (count($bigBatch) >= 100) {
                $this->insertBigBatchWithGeom($bigBatch);
                $bigBatch = [];
            }
        }

        if (!empty($bigBatch)) {
            $this->insertBigBatchWithGeom($bigBatch);
        }

        // =========================================================================
        // 5. MEMBANGUN RINGKASAN SPASIAL DESA (217 DESA / KELURAHAN)
        // =========================================================================
        $this->command->info('3/3 Menghitung Ringkasan Spasial Desa (217 Desa) di non_lp2b_desa_summaries...');

        // Agregasi statistik dari non_lp2b_seasonal_lands
        $statsBySub = DB::table('non_lp2b_seasonal_lands')
            ->selectRaw('
                subdistrict_id,
                SUM(CASE WHEN tipe_lahan = "sawah_non_lp2b" THEN luas_ha ELSE 0 END) as luas_sawah_non_lp2b,
                SUM(CASE WHEN tipe_lahan = "sawah_non_lp2b" THEN 1 ELSE 0 END) as bidang_sawah_non_lp2b,
                SUM(CASE WHEN tipe_lahan = "lcp2b_cadangan" THEN luas_ha ELSE 0 END) as luas_lcp2b,
                SUM(CASE WHEN tipe_lahan = "lcp2b_cadangan" THEN 1 ELSE 0 END) as bidang_lcp2b,
                SUM(CASE WHEN tipe_lahan IN ("ladang_tegalan", "kebun_campuran") THEN luas_ha ELSE 0 END) as luas_ladang_tegalan,
                SUM(CASE WHEN tipe_lahan IN ("ladang_tegalan", "kebun_campuran") THEN 1 ELSE 0 END) as bidang_ladang_tegalan,
                SUM(luas_ha) as total_luas_non_lp2b,
                COUNT(*) as total_bidang_non_lp2b
            ')
            ->groupBy('subdistrict_id')
            ->get()
            ->keyBy('subdistrict_id');

        // Ambil metadata desa dari lp2b_desa_2026 dan batas administrasi desa penuh dari subdistrict_boundaries
        $desaMetaList = DB::table('lp2b_desa_2026')
            ->select('subdistrict_id', 'district_id', 'district_name', 'village_name', 'luas_lp2b', 'centroid_lat', 'centroid_lng')
            ->get();

        $boundariesBySub = DB::table('subdistrict_boundaries')
            ->select('subdistrict_id', 'geojson')
            ->get()
            ->groupBy('subdistrict_id');

        foreach ($desaMetaList as $db) {
            $subId = (int)$db->subdistrict_id;
            $st = $statsBySub->get($subId);

            $subBounds = $boundariesBySub->get($subId, collect());
            $allPolys = [];
            foreach ($subBounds as $b) {
                $bGeo = json_decode((string)$b->geojson, true);
                if (!$bGeo) continue;
                if (($bGeo['type'] ?? '') === 'Polygon') {
                    $allPolys[] = $bGeo['coordinates'];
                } elseif (($bGeo['type'] ?? '') === 'MultiPolygon') {
                    foreach ($bGeo['coordinates'] as $poly) {
                        $allPolys[] = $poly;
                    }
                }
            }

            if (empty($allPolys)) {
                continue;
            }

            $unifiedGeo = count($allPolys) === 1
                ? ['type' => 'Polygon', 'coordinates' => $allPolys[0]]
                : ['type' => 'MultiPolygon', 'coordinates' => $allPolys];
            $geoJsonStr = json_encode($unifiedGeo);

            $luasSawahNon = $st ? (float)$st->luas_sawah_non_lp2b : 0;
            $bSawahNon = $st ? (int)$st->bidang_sawah_non_lp2b : 0;
            $luasLcp = $st ? (float)$st->luas_lcp2b : 0;
            $bLcp = $st ? (int)$st->bidang_lcp2b : 0;
            $luasLadang = $st ? (float)$st->luas_ladang_tegalan : 0;
            $bLadang = $st ? (int)$st->bidang_ladang_tegalan : 0;
            $totNon = $st ? (float)$st->total_luas_non_lp2b : 0;
            $totBNon = $st ? (int)$st->total_bidang_non_lp2b : 0;

            $luasLp2bResmi = (float)$db->luas_lp2b;
            $totalSemusimDesa = $luasLp2bResmi + $totNon;
            $pctNonLp2b = $totalSemusimDesa > 0 ? round(($totNon / $totalSemusimDesa) * 100, 2) : 0;

            $tingkatKerentanan = 'SEDANG';
            if ($pctNonLp2b >= 40.0 || $luasSawahNon >= 80.0) {
                $tingkatKerentanan = 'TINGGI';
            } elseif ($pctNonLp2b < 15.0 && $totNon < 30.0) {
                $tingkatKerentanan = 'RENDAH';
            }

            $komoditas = 'Padi & Palawija';
            if ($luasLadang > $luasSawahNon) {
                $komoditas = 'Hortikultura Cabai & Jagung Tegalan';
            }

            DB::statement("
                INSERT INTO non_lp2b_desa_summaries (
                    subdistrict_id,
                    district_id,
                    district_name,
                    village_name,
                    luas_sawah_non_lp2b,
                    bidang_sawah_non_lp2b,
                    luas_lcp2b,
                    bidang_lcp2b,
                    luas_ladang_tegalan,
                    bidang_ladang_tegalan,
                    total_luas_non_lp2b,
                    total_bidang_non_lp2b,
                    luas_lp2b_resmi,
                    persentase_non_lp2b,
                    tingkat_kerentanan_dominan,
                    komoditas_utama,
                    centroid_lat,
                    centroid_lng,
                    geojson,
                    geom,
                    created_at,
                    updated_at
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ST_GeomFromGeoJSON(?), NOW(), NOW()
                )
            ", [
                $subId,
                $db->district_id,
                $db->district_name,
                $db->village_name,
                round($luasSawahNon, 2),
                $bSawahNon,
                round($luasLcp, 2),
                $bLcp,
                round($luasLadang, 2),
                $bLadang,
                round($totNon, 2),
                $totBNon,
                round($luasLp2bResmi, 2),
                $pctNonLp2b,
                $tingkatKerentanan,
                $komoditas,
                $db->centroid_lat,
                $db->centroid_lng,
                $geoJsonStr,
                $geoJsonStr,
            ]);
        }

        $this->command->info('Sukses! Seluruh poligon dan rekapitulasi Lahan Semusim Non-LP2B berhasil dibuat.');
    }

    /**
     * Memasukkan batch data dari BIG beserta geometri spasialnya
     */
    protected function insertBigBatchWithGeom(array $records): void
    {
        foreach ($records as $r) {
            DB::statement("
                INSERT INTO non_lp2b_seasonal_lands (
                    source_table,
                    source_id,
                    subdistrict_id,
                    district_id,
                    district_name,
                    village_name,
                    tipe_lahan,
                    kategori_label,
                    luas_ha,
                    tingkat_kerentanan,
                    faktor_kerentanan,
                    komoditas_dominan,
                    centroid_lat,
                    centroid_lng,
                    geojson,
                    geom,
                    created_at,
                    updated_at
                )
                SELECT 
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    geom, NOW(), NOW()
                FROM spasial_tutupan_lahan_big
                WHERE id = ?
            ", [
                $r['source_table'],
                $r['source_id'],
                $r['subdistrict_id'],
                $r['district_id'],
                $r['district_name'],
                $r['village_name'],
                $r['tipe_lahan'],
                $r['kategori_label'],
                $r['luas_ha'],
                $r['tingkat_kerentanan'],
                $r['faktor_kerentanan'],
                $r['komoditas_dominan'],
                $r['centroid_lat'],
                $r['centroid_lng'],
                $r['geojson'],
                $r['source_id']
            ]);
        }
    }
}
