<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Membersihkan `spasial_tutupan_lahan_big` agar 100% berada dalam batas administrasi Kabupaten Banyuwangi:
     * 1. Backup tabel asli ke `spasial_tutupan_lahan_big_bak_20261126`.
     * 2. Hapus poligon yang sepenuhnya di luar `subdistrict_boundaries`.
     * 3. Potong (clip) poligon perbatasan yang menjorok keluar batas kabupaten dan hitung ulang luas_ha.
     */
    public function up(): void
    {
        if (!Schema::hasTable('spasial_tutupan_lahan_big') || !Schema::hasTable('subdistrict_boundaries')) {
            return;
        }

        ini_set('memory_limit', '1024M');
        set_time_limit(600);

        // 1. Backup tabel penuh agar migrasi dapat di-rollback dengan aman
        if (!Schema::hasTable('spasial_tutupan_lahan_big_bak_20261126')) {
            DB::statement('CREATE TABLE spasial_tutupan_lahan_big_bak_20261126 LIKE spasial_tutupan_lahan_big');
            DB::statement('INSERT INTO spasial_tutupan_lahan_big_bak_20261126 SELECT * FROM spasial_tutupan_lahan_big');
        }

        // 2. Hapus poligon yang 100% berada di luar batas kecamatan/desa Banyuwangi
        DB::statement("
            DELETE FROM spasial_tutupan_lahan_big
            WHERE NOT EXISTS (
                SELECT 1 FROM subdistrict_boundaries sb
                WHERE ST_Intersects(spasial_tutupan_lahan_big.geom, sb.geom)
            )
        ");

        // 3. Potong (clip) poligon yang bersinggungan namun sebagian areanya menjorok ke luar Banyuwangi
        $pdo = DB::connection()->getPdo();
        $rows = DB::select("
            SELECT id, luas_ha, ST_AsText(geom) AS wkt, ST_Area(geom) AS area_deg
            FROM spasial_tutupan_lahan_big
            ORDER BY id
        ");

        $sbStmt = $pdo->prepare("SELECT ST_AsText(geom) FROM subdistrict_boundaries WHERE ST_Intersects(geom, ST_GeomFromText(?))");
        $unionStmt = $pdo->prepare("SELECT ST_AsText(ST_Union(ST_GeomFromText(?), ST_GeomFromText(?)))");
        $clipStmt = $pdo->prepare("
            SELECT
                ST_AsGeoJSON(ST_Intersection(ST_GeomFromText(?), ST_GeomFromText(?))) AS clip_json,
                ST_Area(ST_Intersection(ST_GeomFromText(?), ST_GeomFromText(?))) AS clip_area,
                ST_GeometryType(ST_Intersection(ST_GeomFromText(?), ST_GeomFromText(?))) AS clip_type
        ");

        $now = now()->format('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $origArea = (float) $row->area_deg;
            if ($origArea <= 0) {
                continue;
            }

            $sbStmt->execute([$row->wkt]);
            $sbWkts = $sbStmt->fetchAll(PDO::FETCH_COLUMN);
            if (empty($sbWkts)) {
                continue;
            }

            $localUnion = $sbWkts[0];
            for ($i = 1; $i < count($sbWkts); $i++) {
                $unionStmt->execute([$localUnion, $sbWkts[$i]]);
                $localUnion = $unionStmt->fetchColumn();
            }

            $clipStmt->execute([$row->wkt, $localUnion, $row->wkt, $localUnion, $row->wkt, $localUnion]);
            $clip = $clipStmt->fetch(PDO::FETCH_ASSOC);

            $clipArea = (float) ($clip['clip_area'] ?? 0);
            $ratio = $clipArea / $origArea;

            // Hanya clip jika memang ada bagian signifikan (>0.5%) yang menjorok keluar batas
            if ($ratio >= 0.995) {
                continue;
            }

            $clippedGeom = $this->extractPolygonalGeoJson((string) ($clip['clip_json'] ?? ''));
            if ($clippedGeom === null || $clipArea <= 0) {
                DB::table('spasial_tutupan_lahan_big')->where('id', $row->id)->delete();
                continue;
            }

            $clippedJson = json_encode($clippedGeom);
            $newLuasHa = round(((float) $row->luas_ha) * $ratio, 4);

            DB::statement(
                "UPDATE spasial_tutupan_lahan_big SET luas_ha = ?, geojson = ?, geom = ST_GeomFromGeoJSON(?), updated_at = ? WHERE id = ?",
                [$newLuasHa, $clippedJson, $clippedJson, $now, $row->id]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('spasial_tutupan_lahan_big_bak_20261126') && Schema::hasTable('spasial_tutupan_lahan_big')) {
            DB::table('spasial_tutupan_lahan_big')->truncate();
            DB::statement('INSERT INTO spasial_tutupan_lahan_big SELECT * FROM spasial_tutupan_lahan_big_bak_20261126');
            Schema::dropIfExists('spasial_tutupan_lahan_big_bak_20261126');
        }
    }

    /**
     * Ekstrak hanya komponen Polygon/MultiPolygon jika hasil ST_Intersection berupa GeometryCollection.
     */
    private function extractPolygonalGeoJson(string $jsonStr): ?array
    {
        $g = json_decode($jsonStr, true);
        if (!is_array($g) || empty($g['type'])) {
            return null;
        }

        if ($g['type'] === 'Polygon' || $g['type'] === 'MultiPolygon') {
            return $g;
        }

        if ($g['type'] === 'GeometryCollection' && !empty($g['geometries'])) {
            $polys = [];
            foreach ($g['geometries'] as $sub) {
                if (($sub['type'] ?? '') === 'Polygon' && !empty($sub['coordinates'])) {
                    $polys[] = $sub['coordinates'];
                } elseif (($sub['type'] ?? '') === 'MultiPolygon' && !empty($sub['coordinates'])) {
                    foreach ($sub['coordinates'] as $p) {
                        $polys[] = $p;
                    }
                }
            }
            if (empty($polys)) {
                return null;
            }
            return count($polys) === 1
                ? ['type' => 'Polygon', 'coordinates' => $polys[0]]
                : ['type' => 'MultiPolygon', 'coordinates' => $polys];
        }

        return null;
    }
};
