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
        if (!Schema::hasTable('alsintan_units')) {
            Schema::create('alsintan_units', function (Blueprint $table) {
                $table->id();
                $table->string('unit_code', 60)->unique();
                $table->unsignedBigInteger('alsintan_report_id')->nullable()->index();
                $table->string('unit_name', 120);
                $table->string('category', 80)->default('Drone Pertanian');
                $table->string('brand', 80)->default('DJI Agras');
                $table->string('model_type', 60)->nullable();
                $table->string('hardware_sn', 80)->nullable()->unique();
                $table->unsignedSmallInteger('tank_capacity_liter')->default(20);
                $table->string('funding_source', 80)->default('APBD');
                $table->smallInteger('acquisition_year')->nullable();
                $table->enum('telemetry_source', ['dji_smartfarm', 'manual'])->default('dji_smartfarm');
                $table->enum('asset_status', ['Aktif Beroperasi', 'Rencana Penempatan', 'Dalam Perbaikan', 'Nonaktif'])
                    ->default('Aktif Beroperasi')
                    ->index();
                $table->enum('condition', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->default('Baik');
                $table->string('current_manager_type', 80)->default('UPJA');
                $table->string('current_manager_name', 150);
                $table->string('current_pilot_name', 120)->nullable();
                $table->unsignedBigInteger('district_id')->nullable()->index();
                $table->unsignedBigInteger('subdistrict_id')->nullable()->index();
                $table->string('homebase_kecamatan', 100)->index();
                $table->string('homebase_desa', 100)->nullable();
                $table->decimal('homebase_lat', 10, 7)->nullable();
                $table->decimal('homebase_lng', 10, 7)->nullable();
                $table->decimal('service_radius_km', 5, 2)->default(10.00);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('alsintan_unit_assignments')) {
            Schema::create('alsintan_unit_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_id')->constrained('alsintan_units')->cascadeOnDelete();
                $table->string('manager_type', 80);
                $table->string('manager_name', 150);
                $table->unsignedBigInteger('farmer_group_id')->nullable()->index();
                $table->string('pilot_name', 120)->nullable();
                $table->unsignedBigInteger('district_id')->nullable()->index();
                $table->unsignedBigInteger('subdistrict_id')->nullable()->index();
                $table->string('kecamatan', 100);
                $table->string('desa', 100)->nullable();
                $table->date('assigned_from')->index();
                $table->date('assigned_to')->nullable()->index();
                $table->boolean('is_current')->default(false)->index();
                $table->enum('status', ['Aktif', 'Selesai', 'Rencana'])->default('Aktif');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['unit_id', 'assigned_from', 'assigned_to'], 'idx_unit_assign_dates');
            });
        }

        if (!Schema::hasTable('drone_missions')) {
            Schema::create('drone_missions', function (Blueprint $table) {
                $table->id();
                $table->string('mission_code', 80)->unique();
                $table->foreignId('unit_id')->constrained('alsintan_units')->cascadeOnDelete();
                $table->unsignedBigInteger('assignment_id')->nullable()->index();
                $table->unsignedBigInteger('district_id')->nullable()->index();
                $table->unsignedBigInteger('subdistrict_id')->nullable()->index();
                $table->string('kecamatan', 100)->nullable()->index();
                $table->string('desa', 100)->nullable()->index();
                $table->date('mission_date')->index();
                $table->enum('task_category', ['Spray', 'Spread', 'Mixed', 'Mapping'])->default('Spray')->index();
                $table->unsignedInteger('flight_count')->default(1);
                $table->decimal('total_area_ha', 10, 4)->default(0);
                $table->decimal('total_spray_l', 10, 3)->default(0);
                $table->decimal('total_spread_kg', 10, 3)->default(0);
                $table->unsignedInteger('total_duration_s')->default(0);
                $table->unsignedInteger('auto_flights')->default(0);
                $table->unsignedInteger('manual_flights')->default(0);
                $table->decimal('centroid_lat', 10, 7)->nullable();
                $table->decimal('centroid_lng', 10, 7)->nullable();
                $table->string('pilot_name_reported', 120)->nullable();
                $table->string('purpose', 100)->nullable();
                $table->string('commodity', 80)->nullable();
                $table->string('opt_target', 100)->nullable();
                $table->string('chemical_or_fertilizer', 150)->nullable();
                $table->enum('control_method', ['Kimia', 'Hayati (APH)', 'Pupuk/Nutrisi', 'Benih', 'Lainnya'])->nullable();
                $table->decimal('rental_fee_per_ha', 12, 2)->nullable();
                $table->json('field_challenges')->nullable();
                $table->text('notes')->nullable();
                $table->enum('source', ['dji_telemetry', 'manual_web'])->default('dji_telemetry');
                $table->timestamps();

                $table->index(['unit_id', 'mission_date'], 'idx_missions_unit_date');
                $table->index(['district_id', 'mission_date'], 'idx_missions_dist_date');
            });
        }

        if (!Schema::hasTable('drone_flights')) {
            Schema::create('drone_flights', function (Blueprint $table) {
                $table->id();
                $table->foreignId('unit_id')->constrained('alsintan_units')->cascadeOnDelete();
                $table->unsignedBigInteger('assignment_id')->nullable()->index();
                $table->unsignedBigInteger('mission_id')->nullable()->index();
                $table->unsignedBigInteger('district_id')->nullable()->index();
                $table->unsignedBigInteger('subdistrict_id')->nullable()->index();
                $table->string('kecamatan', 100)->nullable()->index();
                $table->string('desa', 100)->nullable()->index();
                $table->unsignedBigInteger('external_record_id')->nullable()->unique();
                $table->string('serial_number', 64)->nullable()->index();
                $table->string('device_nickname', 100)->nullable();
                $table->string('drone_type', 40)->nullable();
                $table->string('hardware_sn', 80)->nullable()->index();
                $table->date('flight_date')->index();
                $table->dateTime('takeoff_at')->nullable()->index();
                $table->dateTime('landing_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->enum('task_type', ['Spray', 'Spread', 'Other'])->default('Spray')->index();
                $table->enum('flight_mode', ['Auto', 'Manual'])->default('Auto')->index();
                $table->decimal('area_ha', 10, 4)->default(0);
                $table->decimal('spray_l', 10, 3)->default(0);
                $table->decimal('spread_kg', 10, 3)->default(0);
                $table->decimal('flow_rate', 8, 2)->nullable();
                $table->decimal('max_speed_ms', 6, 2)->nullable();
                $table->decimal('radar_height_m', 6, 2)->nullable();
                $table->decimal('spray_width_m', 6, 2)->nullable();
                $table->string('batteries_sn', 180)->nullable();
                $table->unsignedTinyInteger('battery_start_pct')->nullable();
                $table->unsignedTinyInteger('battery_end_pct')->nullable();
                $table->boolean('use_rtk')->default(false);
                $table->string('rtk_status', 60)->nullable();
                $table->unsignedInteger('obstacle_hits')->default(0);
                $table->unsignedInteger('telemetry_points')->default(0);
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('location_text', 255)->nullable();
                $table->string('dji_flyer_name', 120)->nullable();
                $table->string('dji_team_name', 120)->nullable();
                $table->string('playback_url', 255)->nullable();
                $table->string('playback_csv_rel', 255)->nullable();
                $table->longText('track_geojson')->nullable();
                $table->timestamps();

                $table->index(['latitude', 'longitude'], 'idx_flights_lat_lng');
                $table->index(['unit_id', 'flight_date'], 'idx_flights_unit_date');
                $table->index(['assignment_id', 'flight_date'], 'idx_flights_assign_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drone_flights');
        Schema::dropIfExists('drone_missions');
        Schema::dropIfExists('alsintan_unit_assignments');
        Schema::dropIfExists('alsintan_units');
    }
};
