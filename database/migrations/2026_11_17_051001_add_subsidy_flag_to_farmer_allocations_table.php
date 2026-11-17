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
        Schema::table('farmer_allocations', function (Blueprint $table) {
            if (!Schema::hasColumn('farmer_allocations', 'is_subsidized')) {
                $table->boolean('is_subsidized')->default(true)->after('subsektor')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('farmer_allocations', function (Blueprint $table) {
            if (Schema::hasColumn('farmer_allocations', 'is_subsidized')) {
                $table->dropColumn('is_subsidized');
            }
        });
    }
};
