<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subdistricts', function (Blueprint $table) {
            if (!Schema::hasColumn('subdistricts', 'google_place_id')) {
                $table->string('google_place_id', 255)->nullable()->after('coordinate');
            }
            if (!Schema::hasColumn('subdistricts', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('google_place_id');
            }
            if (!Schema::hasColumn('subdistricts', 'longitude')) {
                $table->decimal('longitude', 11, 7)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('subdistricts', 'formatted_address')) {
                $table->text('formatted_address')->nullable()->after('longitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subdistricts', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['google_place_id', 'latitude', 'longitude', 'formatted_address'] as $col) {
                if (Schema::hasColumn('subdistricts', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
