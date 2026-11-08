<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmerGroup extends Model
{
    protected $table = 'farmer_groups';
    protected $guarded = ['id'];

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'id_subdistrict', 'id');
    }

    public function farmers(): HasMany
    {
        return $this->hasMany(Farmer::class, 'farmer_group_id', 'id');
    }
}