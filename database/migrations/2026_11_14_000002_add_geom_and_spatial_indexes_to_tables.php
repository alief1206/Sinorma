<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan kolom native geometry (SRID 4326) dan SPATIAL INDEX pada:
     * - lp2b_2026 (33.359 poligon)
     * - subdistrict_boundaries (245 batas desa)
     * - farmer_groups (1.647 titik kelompok tani)
     * - subdistricts (217 titik pusat desa)
     */
    public function up(): void
    {
        // 1. subdistrict_boundaries
        if (Schema::hasTable('subdistrict_boundaries') && !Schema::hasColumn('subdistrict_boundaries', 'geom')) {
            DB::statement("ALTER TABLE subdistrict_boundaries ADD COLUMN geom GEOMETRY NULL;");
            DB::statement("UPDATE subdistrict_boundaries SET geom = ST_GeomFromGeoJSON(geojson, 1, 4326) WHERE geojson IS NOT NULL;");
            DB::statement("ALTER TABLE subdistrict_boundaries MODIFY COLUMN geom GEOMETRY NOT NULL, ADD SPATIAL KEY idx_subdistrict_boundaries_geom (geom);");
        }

        // 2. lp2b_2026
        if (Schema::hasTable('lp2b_2026') && !Schema::hasColumn('lp2b_2026', 'geom')) {
            DB::statement("ALTER TABLE lp2b_2026 ADD COLUMN geom GEOMETRY NULL;");
            DB::statement("UPDATE lp2b_2026 SET geom = ST_GeomFromGeoJSON(geojson, 1, 4326) WHERE geojson IS NOT NULL;");
            DB::statement("ALTER TABLE lp2b_2026 MODIFY COLUMN geom GEOMETRY NOT NULL, ADD SPATIAL KEY idx_lp2b_2026_geom (geom);");
        }

        // 3. farmer_groups
        if (Schema::hasTable('farmer_groups') && !Schema::hasColumn('farmer_groups', 'geom')) {
            DB::statement("ALTER TABLE farmer_groups ADD COLUMN geom POINT NULL;");
            DB::statement("
                UPDATE farmer_groups 
                SET geom = ST_PointFromText(
                    CONCAT('POINT(', TRIM(SUBSTRING_INDEX(coordinate, ',', -1)), ' ', TRIM(SUBSTRING_INDEX(coordinate, ',', 1)), ')'),
                    4326
                )
                WHERE coordinate IS NOT NULL AND coordinate != '' AND coordinate != 'Belum ada koordinat' AND coordinate LIKE '%,%';
            ");
        }

        // 4. subdistricts
        if (Schema::hasTable('subdistricts') && !Schema::hasColumn('subdistricts', 'geom')) {
            DB::statement("ALTER TABLE subdistricts ADD COLUMN geom POINT NULL;");
            DB::statement("
                UPDATE subdistricts 
                SET geom = ST_PointFromText(
                    CONCAT('POINT(', TRIM(SUBSTRING_INDEX(coordinate, ',', -1)), ' ', TRIM(SUBSTRING_INDEX(coordinate, ',', 1)), ')'),
                    4326
                )
                WHERE coordinate IS NOT NULL AND coordinate != '' AND coordinate LIKE '%,%';
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('subdistrict_boundaries') && Schema::hasColumn('subdistrict_boundaries', 'geom')) {
            DB::statement("ALTER TABLE subdistrict_boundaries DROP INDEX idx_subdistrict_boundaries_geom, DROP COLUMN geom;");
        }
        if (Schema::hasTable('lp2b_2026') && Schema::hasColumn('lp2b_2026', 'geom')) {
            DB::statement("ALTER TABLE lp2b_2026 DROP INDEX idx_lp2b_2026_geom, DROP COLUMN geom;");
        }
        if (Schema::hasTable('farmer_groups') && Schema::hasColumn('farmer_groups', 'geom')) {
            DB::statement("ALTER TABLE farmer_groups DROP COLUMN geom;");
        }
        if (Schema::hasTable('subdistricts') && Schema::hasColumn('subdistricts', 'geom')) {
            DB::statement("ALTER TABLE subdistricts DROP COLUMN geom;");
        }
    }
};
