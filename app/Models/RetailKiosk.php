<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RetailKiosk extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $hidden = ['geom'];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_district', 'id');
    }

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'id_subdistrict', 'id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FarmerAllocation::class, 'kiosk_code', 'code');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(FertilizerRedemption::class, 'kiosk_code', 'code');
    }
}
