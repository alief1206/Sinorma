<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cek dulu apakah kolom asal nama kelompok tani di tabel farmers ada (misal: 'farmer_group' atau 'farmer_group_name')
        $sourceColumn = null;
        if (Schema::hasColumn('farmers', 'farmer_group_name')) {
            $sourceColumn = 'farmer_group_name';
        } elseif (Schema::hasColumn('farmers', 'farmer_group')) {
            $sourceColumn = 'farmer_group';
        }

        if ($sourceColumn) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("
                    UPDATE farmers f
                    JOIN farmer_groups fg ON LOWER(TRIM(fg.name)) = LOWER(TRIM(f.{$sourceColumn}))
                    SET f.farmer_group_id = fg.id
                    WHERE f.farmer_group_id IS NULL
                ");
            } else {
                $groups = DB::table('farmer_groups')->select('id', 'name')->get();
                foreach ($groups as $g) {
                    DB::table('farmers')
                        ->whereNull('farmer_group_id')
                        ->whereRaw("LOWER(TRIM({$sourceColumn})) = ?", [strtolower(trim($g->name))])
                        ->update(['farmer_group_id' => $g->id]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('farmers')->update(['farmer_group_id' => null]);
    }
};
