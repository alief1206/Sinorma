<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DroneMission extends Model
{
    use HasFactory;

    protected $table = 'drone_missions';

    protected $guarded = ['id'];

    protected $casts = [
        'mission_date' => 'date',
        'total_area_ha' => 'float',
        'total_spray_l' => 'float',
        'total_spread_kg' => 'float',
        'total_duration_s' => 'integer',
        'flight_count' => 'integer',
        'auto_flights' => 'integer',
        'manual_flights' => 'integer',
        'centroid_lat' => 'float',
        'centroid_lng' => 'float',
        'rental_fee_per_ha' => 'float',
        'field_challenges' => 'array',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(AlsintanUnit::class, 'unit_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(AlsintanUnitAssignment::class, 'assignment_id');
    }

    public function flights(): HasMany
    {
        return $this->hasMany(DroneFlight::class, 'mission_id');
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
