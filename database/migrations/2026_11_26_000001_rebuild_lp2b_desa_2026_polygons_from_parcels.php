<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Toleransi simplifikasi Douglas-Peucker ~15 meter pada lintang Banyuwangi (-8.2°).
     * 1° ≈ 111.1 km => 15 m ≈ 0.000135°.
     */
    private const SIMPLIFY_EPSILON_DEG = 0.000135;

    /**
     * Presisi koordinat 5 digit desimal (~1.1 meter).
     */
    private const COORD_PRECISION = 5;

    /**
     * Run the migrations.
     * Mengubah geometri `lp2b_desa_2026` dari batas administrasi desa (`subdistrict_boundaries`)
     * menjadi gabungan MultiPolygon bidang hamparan sawah (`lp2b_2026`, seluruh status: LP2B + LCP2B + NONLP2B)
     * per desa dengan simplifikasi ~15 meter untuk visualisasi overview kabupaten yang ringan dan akurat.
     */
    public function up(): void
    {
        if (!Schema::hasTable('lp2b_desa_2026')) {
            return;
        }

        ini_set('memory_limit', '1024M');
        set_time_limit(600);

        // 1. Lepas SPATIAL KEY agar kolom geom dapat menerima NULL bagi 11 desa tanpa bidang sawah
        $hasSpatialIdx = DB::select("SHOW INDEX FROM lp2b_desa_2026 WHERE Key_name = 'idx_lp2b_desa_geom'");
        if (!empty($hasSpatialIdx)) {
            DB::statement('ALTER TABLE lp2b_desa_2026 DROP INDEX idx_lp2b_desa_geom');
        }

        DB::statement('ALTER TABLE lp2b_desa_2026 MODIFY geojson LONGTEXT NULL');
        DB::statement('ALTER TABLE lp2b_desa_2026 MODIFY geom GEOMETRY NULL');

        // 2. Bangun ulang geometri per desa dari seluruh bidang lp2b_2026 (LP2B + LCP2B + NONLP2B)
        $villages = DB::table('lp2b_desa_2026')
            ->select('id', 'subdistrict_id')
            ->orderBy('subdistrict_id')
            ->get();

        $now = now();

        foreach ($villages as $village) {
            $subId = (int) $village->subdistrict_id;

            $parcels = DB::table('lp2b_2026')
                ->where('subdistrict_id', $subId)
                ->select('geojson')
                ->get();

            if ($parcels->isEmpty()) {
                DB::table('lp2b_desa_2026')
                    ->where('id', $village->id)
                    ->update([
                        'geojson'    => null,
                        'geom'       => null,
                        'updated_at' => $now,
                    ]);
                continue;
            }

            $simplifiedPolys = [];
            $fallbackPolys = [];

            foreach ($parcels as $parcel) {
                $decoded = json_decode((string) $parcel->geojson, true);
                if (!is_array($decoded) || empty($decoded['type']) || empty($decoded['coordinates'])) {
                    continue;
                }

                $polyList = [];
                if ($decoded['type'] === 'Polygon') {
                    $polyList[] = $decoded['coordinates'];
                } elseif ($decoded['type'] === 'MultiPolygon') {
                    $polyList = $decoded['coordinates'];
                }

                foreach ($polyList as $poly) {
                    $newPoly = [];
                    foreach ($poly as $ringIdx => $ring) {
                        $sr = $this->simplifyRing($ring, self::SIMPLIFY_EPSILON_DEG, self::COORD_PRECISION);
                        if ($sr !== null) {
                            $newPoly[] = $sr;
                        } elseif ($ringIdx === 0) {
                            // Outer ring terlampau kecil (<15m sliver), lewati poligon ini pada mode 15m
                            $newPoly = [];
                            break;
                        }
                    }

                    if (!empty($newPoly)) {
                        $simplifiedPolys[] = $newPoly;
                    } else {
                        // Simpan versi tanpa simplifikasi (dibulatkan 5dp) sebagai fallback jika semua bidang di desa tergolong kecil
                        $fbPoly = $this->roundPolygon($poly, self::COORD_PRECISION);
                        if (!empty($fbPoly)) {
                            $fallbackPolys[] = $fbPoly;
                        }
                    }
                }
            }

            $finalPolys = !empty($simplifiedPolys) ? $simplifiedPolys : $fallbackPolys;

            if (empty($finalPolys)) {
                DB::table('lp2b_desa_2026')
                    ->where('id', $village->id)
                    ->update([
                        'geojson'    => null,
                        'geom'       => null,
                        'updated_at' => $now,
                    ]);
                continue;
            }

            $unifiedGeo = count($finalPolys) === 1
                ? ['type' => 'Polygon', 'coordinates' => $finalPolys[0]]
                : ['type' => 'MultiPolygon', 'coordinates' => $finalPolys];

            $geoJsonStr = json_encode($unifiedGeo);

            DB::statement(
                'UPDATE lp2b_desa_2026 SET geojson = ?, geom = ST_GeomFromGeoJSON(?), updated_at = ? WHERE id = ?',
                [$geoJsonStr, $geoJsonStr, $now, $village->id]
            );
        }
    }

    /**
     * Reverse the migrations.
     * Mengembalikan geometri `lp2b_desa_2026` ke batas administrasi desa dari `subdistrict_boundaries`.
     */
    public function down(): void
    {
        if (!Schema::hasTable('lp2b_desa_2026') || !Schema::hasTable('subdistrict_boundaries')) {
            return;
        }

        ini_set('memory_limit', '1024M');
        set_time_limit(600);

        $boundaries = DB::table('subdistrict_boundaries')
            ->select('subdistrict_id', 'geojson')
            ->get()
            ->groupBy('subdistrict_id');

        $villages = DB::table('lp2b_desa_2026')->select('id', 'subdistrict_id')->get();
        $now = now();

        foreach ($villages as $village) {
            $subBounds = $boundaries->get($village->subdistrict_id, collect());
            $allPolys = [];

            foreach ($subBounds as $b) {
                $geo = json_decode((string) $b->geojson, true);
                if (!$geo) {
                    continue;
                }
                if (($geo['type'] ?? '') === 'Polygon') {
                    $allPolys[] = $geo['coordinates'];
                } elseif (($geo['type'] ?? '') === 'MultiPolygon') {
                    foreach ($geo['coordinates'] as $poly) {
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

            DB::statement(
                'UPDATE lp2b_desa_2026 SET geojson = ?, geom = ST_GeomFromGeoJSON(?), updated_at = ? WHERE id = ?',
                [$geoJsonStr, $geoJsonStr, $now, $village->id]
            );
        }

        DB::statement('ALTER TABLE lp2b_desa_2026 MODIFY geojson LONGTEXT NOT NULL');
        DB::statement('ALTER TABLE lp2b_desa_2026 MODIFY geom GEOMETRY NOT NULL');

        $hasSpatialIdx = DB::select("SHOW INDEX FROM lp2b_desa_2026 WHERE Key_name = 'idx_lp2b_desa_geom'");
        if (empty($hasSpatialIdx)) {
            DB::statement('ALTER TABLE lp2b_desa_2026 ADD SPATIAL KEY idx_lp2b_desa_geom (geom)');
        }
    }

    /**
     * Simplifikasi ring poligon tertutup menggunakan Douglas-Peucker (iteratif aman stack).
     */
    private function simplifyRing(array $ring, float $eps, int $precision): ?array
    {
        $n = count($ring);
        if ($n < 4) {
            return null;
        }

        // Pecah ring tertutup di titik tengah agar titik awal & akhir tidak sama (a != b)
        $mid = intdiv($n, 2);
        $r1 = $this->douglasPeucker(array_slice($ring, 0, $mid + 1), $eps);
        $r2 = $this->douglasPeucker(array_slice($ring, $mid), $eps);
        array_pop($r1);
        $merged = array_merge($r1, $r2);

        return $this->normalizeClosedRing($merged, $precision);
    }

    /**
     * Membulatkan koordinat poligon tanpa simplifikasi (fallback desa berbidang sangat kecil).
     */
    private function roundPolygon(array $poly, int $precision): array
    {
        $result = [];
        foreach ($poly as $ringIdx => $ring) {
            $norm = $this->normalizeClosedRing($ring, $precision);
            if ($norm !== null) {
                $result[] = $norm;
            } elseif ($ringIdx === 0) {
                return [];
            }
        }
        return $result;
    }

    /**
     * Normalisasi ring tertutup: bulatkan ke 2D [lng, lat], hapus duplikat berurutan, pastikan tertutup >= 4 titik.
     */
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

    /**
     * Implementasi Douglas-Peucker iteratif (bebas stack overflow pada ring ber-vertex sangat besar).
     */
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
};
