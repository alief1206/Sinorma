<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ai_policy_conversations')) {
            Schema::create('ai_policy_conversations', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 64)->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->text('question');
                $table->json('intent')->nullable();
                $table->json('response_data')->nullable();
                $table->text('summary')->nullable();
                $table->timestamps();
            });
        }

        // Tambah indeks pada lp2b_2026 via raw SQL agar tidak butuh doctrine/dbal
        try {
            if (Schema::hasTable('lp2b_2026')) {
                $existing = DB::select("SHOW INDEX FROM lp2b_2026 WHERE Key_name = 'idx_lp2b_district_name'");
                if (empty($existing)) {
                    DB::statement("ALTER TABLE lp2b_2026 ADD INDEX idx_lp2b_district_name (district_name)");
                }
                $existingSub = DB::select("SHOW INDEX FROM lp2b_2026 WHERE Key_name = 'idx_lp2b_subdistrict_id'");
                if (empty($existingSub)) {
                    DB::statement("ALTER TABLE lp2b_2026 ADD INDEX idx_lp2b_subdistrict_id (subdistrict_id)");
                }
            }
        } catch (\Throwable $e) {
            // Ignore if already exists
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_policy_conversations');
    }
};
