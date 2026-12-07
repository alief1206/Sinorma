<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DroneFlight extends Model
{
    use HasFactory;

    protected $table = 'drone_flights';

    protected $guarded = ['id'];

    protected $casts = [
        'flight_date' => 'date',
        'takeoff_at' => 'datetime',
        'landing_at' => 'datetime',
        'duration_seconds' => 'integer',
        'area_ha' => 'float',
        'spray_l' => 'float',
        'spread_kg' => 'float',
        'flow_rate' => 'float',
        'max_speed_ms' => 'float',
        'radar_height_m' => 'float',
        'spray_width_m' => 'float',
        'battery_start_pct' => 'integer',
        'battery_end_pct' => 'integer',
        'use_rtk' => 'boolean',
        'obstacle_hits' => 'integer',
        'telemetry_points' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(AlsintanUnit::class, 'unit_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(AlsintanUnitAssignment::class, 'assignment_id');
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(DroneMission::class, 'mission_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }
}
