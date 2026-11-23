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
        // 1. Tambah kolom kategori_jabatan di tabel users jika belum ada
        if (!Schema::hasColumn('users', 'kategori_jabatan')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('kategori_jabatan', 100)->nullable()->default('Penyuluh Pertanian (PPL)')->after('role');
            });
        }

        // 2. Buat tabel bpp_centers (20 Balai Penyuluhan Pertanian)
        if (!Schema::hasTable('bpp_centers')) {
            Schema::create('bpp_centers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_district')->nullable()->index();
                $table->string('name', 150);
                $table->string('district_name', 100);
                $table->string('classification', 50)->nullable()->default('Madya');
                $table->text('address')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 11, 7)->nullable();
                $table->unsignedBigInteger('coordinator_user_id')->nullable()->index();
                $table->string('coordinator_name_kmz', 150)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('building_status', 50)->nullable()->default('milik sendiri');
                $table->string('building_condition', 50)->nullable()->default('baik');
                $table->integer('pns_count')->default(0);
                $table->integer('thl_tbpp_count')->default(0);
                $table->integer('thl_apbd_count')->default(0);
                $table->integer('swadaya_count')->default(0);
                $table->integer('swasta_count')->default(0);
                $table->integer('poktan_count')->default(0);
                $table->integer('gapoktan_count')->default(0);
                $table->integer('kep_count')->default(0);
                $table->decimal('demplot_bpp_ha', 8, 2)->default(0);
                $table->decimal('demplot_farmer_ha', 8, 2)->default(0);
                $table->text('dominant_commodity')->nullable();
                $table->decimal('land_area_ha', 10, 2)->default(0);
                $table->decimal('livestock_population', 12, 2)->default(0);
                $table->text('photo_url')->nullable();
                $table->timestamps();

                $table->foreign('id_district')->references('id')->on('districts')->onDelete('set null');
                $table->foreign('coordinator_user_id')->references('id')->on('users')->onDelete('set null');
            });
        }

        // 3. Buat tabel service_facilities (12 Puskeswan + 7 RPH)
        if (!Schema::hasTable('service_facilities')) {
            Schema::create('service_facilities', function (Blueprint $table) {
                $table->id();
                $table->enum('type', ['PUSKESWAN', 'RPH'])->index();
                $table->unsignedBigInteger('id_district')->nullable()->index();
                $table->string('name', 150);
                $table->string('district_name', 100);
                $table->string('classification', 50)->nullable();
                $table->text('address')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 11, 7)->nullable();
                $table->unsignedBigInteger('officer_user_id')->nullable()->index();
                $table->string('pic_name_kmz', 150)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('building_status', 50)->nullable()->default('milik sendiri');
                $table->string('building_condition', 50)->nullable()->default('baik');
                $table->timestamps();

                $table->foreign('id_district')->references('id')->on('districts')->onDelete('set null');
                $table->foreign('officer_user_id')->references('id')->on('users')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_facilities');
        Schema::dropIfExists('bpp_centers');
        if (Schema::hasColumn('users', 'kategori_jabatan')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('kategori_jabatan');
            });
        }
    }
};
