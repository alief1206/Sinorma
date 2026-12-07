<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlsintanUnit extends Model
{
    use HasFactory;

    protected $table = 'alsintan_units';

    protected $guarded = ['id'];

    protected $casts = [
        'tank_capacity_liter' => 'integer',
        'acquisition_year' => 'integer',
        'homebase_lat' => 'float',
        'homebase_lng' => 'float',
        'service_radius_km' => 'float',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(AlsintanUnitAssignment::class, 'unit_id')->orderBy('assigned_from');
    }

    public function currentAssignment(): HasMany
    {
        return $this->hasMany(AlsintanUnitAssignment::class, 'unit_id')->where('is_current', true);
    }

    public function flights(): HasMany
    {
        return $this->hasMany(DroneFlight::class, 'unit_id');
    }

    public function missions(): HasMany
    {
        return $this->hasMany(DroneMission::class, 'unit_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }

    public function alsintanReport(): BelongsTo
    {
        return $this->belongsTo(AlsintanReport::class, 'alsintan_report_id');
    }
}
