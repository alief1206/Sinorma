<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlsintanUnitAssignment extends Model
{
    use HasFactory;

    protected $table = 'alsintan_unit_assignments';

    protected $guarded = ['id'];

    protected $casts = [
        'assigned_from' => 'date',
        'assigned_to' => 'date',
        'is_current' => 'boolean',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(AlsintanUnit::class, 'unit_id');
    }

    public function farmerGroup(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class, 'farmer_group_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }

    public function flights(): HasMany
    {
        return $this->hasMany(DroneFlight::class, 'assignment_id');
    }

    public function missions(): HasMany
    {
        return $this->hasMany(DroneMission::class, 'assignment_id');
    }
}
