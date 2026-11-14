<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Membuat dan mengagregasi data ringkasan LP2B per desa (217 desa/kelurahan di Kab. Banyuwangi).
     */
    public function up(): void
    {
        if (!Schema::hasTable('lp2b_desa_2026')) {
            Schema::create('lp2b_desa_2026', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subdistrict_id')->index();
                $table->unsignedBigInteger('district_id')->index();
                $table->string('district_name', 100)->index();
                $table->string('village_name', 100)->index();
                $table->double('luas_lp2b')->default(0);
                $table->integer('bidang_lp2b')->default(0);
                $table->double('luas_lcp2b')->default(0);
                $table->integer('bidang_lcp2b')->default(0);
                $table->double('luas_non_lp2b')->default(0);
                $table->integer('bidang_non_lp2b')->default(0);
                $table->double('total_luas')->default(0);
                $table->integer('total_bidang')->default(0);
                $table->double('persentase_lp2b')->default(0);
                $table->double('centroid_lat')->nullable();
                $table->double('centroid_lng')->nullable();
                $table->longText('geojson');
                $table->timestamps();
            });

            // Tambahkan kolom native GEOMETRY & SPATIAL KEY
            DB::statement('ALTER TABLE lp2b_desa_2026 ADD geom GEOMETRY NOT NULL');
            DB::statement('ALTER TABLE lp2b_desa_2026 ADD SPATIAL KEY idx_lp2b_desa_geom (geom)');

            // Perbaiki data subdistrict_id di lp2b_2026 dan subdistrict_boundaries jika ada typo Karangrejo
            DB::statement("UPDATE lp2b_2026 SET subdistrict_id = 179 WHERE district_name = 'BANYUWANGI' AND village_name = 'KARANGREJO'");
            DB::statement("UPDATE subdistrict_boundaries SET subdistrict_id = 179 WHERE id = 8");

            // Agregasi dan populate 217 desa
            $this->populateLp2bDesa();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lp2b_desa_2026');
    }

    /**
     * Mengisi ringkasan spasial untuk seluruh 217 desa/kelurahan
     */
    protected function populateLp2bDesa(): void
    {
        // 1. Ambil 217 master subdistricts beserta kecamatannya
        $subdistricts = DB::table('subdistricts as s')
            ->join('districts as d', 's.id_district', '=', 'd.id')
            ->select('s.id as subdistrict_id', 's.name as village_name', 's.coordinate', 'd.id as district_id', 'd.name as district_name')
            ->orderBy('d.name')
            ->orderBy('s.name')
            ->get();

        // 2. Agregasi statistik luas & bidang dari lp2b_2026
        $stats = DB::table('lp2b_2026')
            ->select(
                'subdistrict_id',
                DB::raw('SUM(CASE WHEN UPPER(lp2b) = "LP2B" THEN luas ELSE 0 END) as luas_lp2b'),
                DB::raw('SUM(CASE WHEN UPPER(lp2b) = "LP2B" THEN 1 ELSE 0 END) as bidang_lp2b'),
                DB::raw('SUM(CASE WHEN UPPER(lp2b) = "LCP2B" THEN luas ELSE 0 END) as luas_lcp2b'),
                DB::raw('SUM(CASE WHEN UPPER(lp2b) = "LCP2B" THEN 1 ELSE 0 END) as bidang_lcp2b'),
                DB::raw('SUM(CASE WHEN UPPER(lp2b) = "NONLP2B" THEN luas ELSE 0 END) as luas_non_lp2b'),
                DB::raw('SUM(CASE WHEN UPPER(lp2b) = "NONLP2B" THEN 1 ELSE 0 END) as bidang_non_lp2b'),
                DB::raw('SUM(luas) as total_luas'),
                DB::raw('COUNT(*) as total_bidang')
            )
            ->groupBy('subdistrict_id')
            ->get()
            ->keyBy('subdistrict_id');

        // 3. Ambil seluruh boundary polygon per subdistrict
        $boundaries = DB::table('subdistrict_boundaries')
            ->select('subdistrict_id', 'geojson')
            ->get()
            ->groupBy('subdistrict_id');

        $now = now();
        foreach ($subdistricts as $sub) {
            $subId = $sub->subdistrict_id;
            $stat = $stats->get($subId);

            $luasLp2b = $stat ? (float)$stat->luas_lp2b : 0.0;
            $bidangLp2b = $stat ? (int)$stat->bidang_lp2b : 0;
            $luasLcp2b = $stat ? (float)$stat->luas_lcp2b : 0.0;
            $bidangLcp2b = $stat ? (int)$stat->bidang_lcp2b : 0;
            $luasNonLp2b = $stat ? (float)$stat->luas_non_lp2b : 0.0;
            $bidangNonLp2b = $stat ? (int)$stat->bidang_non_lp2b : 0;
            $totalLuas = $stat ? (float)$stat->total_luas : 0.0;
            $totalBidang = $stat ? (int)$stat->total_bidang : 0;
            $persentaseLp2b = ($totalLuas > 0) ? round(($luasLp2b / $totalLuas) * 100, 2) : 0.0;

            // Centroid
            $lat = null;
            $lng = null;
            if (!empty($sub->coordinate)) {
                $coordParts = explode(',', $sub->coordinate);
                if (count($coordParts) === 2) {
                    $lat = (float)trim($coordParts[0]);
                    $lng = (float)trim($coordParts[1]);
                }
            }

            // Gabungkan poligon jika ada lebih dari 1 bagian (multipart / pulau)
            $subBounds = $boundaries->get($subId, collect());
            $allPolys = [];
            foreach ($subBounds as $b) {
                $geo = json_decode((string)$b->geojson, true);
                if (!$geo) continue;
                if ($geo['type'] === 'Polygon') {
                    $allPolys[] = $geo['coordinates'];
                } elseif ($geo['type'] === 'MultiPolygon') {
                    foreach ($geo['coordinates'] as $poly) {
                        $allPolys[] = $poly;
                    }
                }
            }

            if (empty($allPolys)) {
                continue;
            }

            if (count($allPolys) === 1) {
                $unifiedGeo = [
                    'type' => 'Polygon',
                    'coordinates' => $allPolys[0]
                ];
            } else {
                $unifiedGeo = [
                    'type' => 'MultiPolygon',
                    'coordinates' => $allPolys
                ];
            }

            $geoJsonStr = json_encode($unifiedGeo);

            DB::statement("
                INSERT INTO lp2b_desa_2026 (
                    subdistrict_id, district_id, district_name, village_name,
                    luas_lp2b, bidang_lp2b, luas_lcp2b, bidang_lcp2b,
                    luas_non_lp2b, bidang_non_lp2b, total_luas, total_bidang,
                    persentase_lp2b, centroid_lat, centroid_lng, geojson, geom,
                    created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ST_GeomFromGeoJSON(?, 1, 4326),
                    ?, ?
                )
            ", [
                $subId,
                $sub->district_id,
                $sub->district_name,
                $sub->village_name,
                $luasLp2b,
                $bidangLp2b,
                $luasLcp2b,
                $bidangLcp2b,
                $luasNonLp2b,
                $bidangNonLp2b,
                $totalLuas,
                $totalBidang,
                $persentaseLp2b,
                $lat,
                $lng,
                $geoJsonStr,
                $geoJsonStr,
                $now,
                $now
            ]);
        }
    }
};
