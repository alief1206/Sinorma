<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmerGroup extends Model
{
    protected $table = 'farmer_groups';
    protected $guarded = ['id'];
    protected $hidden = ['geom'];

    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'id_subdistrict', 'id');
    }

    public function farmers(): HasMany
    {
        return $this->hasMany(Farmer::class, 'farmer_group_id', 'id');
    }

    /**
     * Scope query kelompok tani dalam bounding box layar (Viewport Leaflet).
     */
    public function scopeWithinBounds($query, $north, $south, $east, $west)
    {
        return $query->whereNotNull('geom')
            ->whereRaw(
                "MBRIntersects(geom, ST_Envelope(LINESTRING(POINT(?, ?), POINT(?, ?))))",
                [(float)$west, (float)$south, (float)$east, (float)$north]
            );
    }

    /**
     * Scope query kelompok tani dalam radius (meter) dari titik koordinat.
     */
    public function scopeNearPoint($query, $lat, $lng, $radiusMeters = 5000)
    {
        return $query->whereNotNull('geom')
            ->whereRaw(
                "ST_Distance_Sphere(geom, ST_SRID(POINT(?, ?), 4326)) <= ?",
                [(float)$lng, (float)$lat, (float)$radiusMeters]
            );
    }
}