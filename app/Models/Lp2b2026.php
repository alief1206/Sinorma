<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lp2b2026 extends Model
{
    use HasFactory;

    protected $table = 'lp2b_2026';
    protected $guarded = ['id'];
    protected $hidden = ['geom'];

    protected $casts = [
        'luas' => 'float',
    ];

    public function subdistrict()
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }

    /**
     * Scope query fitur poligon dalam batas Bounding Box (Viewport Leaflet).
     * Memanfaatkan SPATIAL INDEX R-Tree (MBRIntersects) yang dieksekusi secepat kilat.
     */
    public function scopeWithinBounds($query, $north, $south, $east, $west)
    {
        return $query->whereRaw(
            "MBRIntersects(geom, ST_Envelope(LINESTRING(POINT(?, ?), POINT(?, ?))))",
            [(float)$west, (float)$south, (float)$east, (float)$north]
        );
    }

    /**
     * Scope query poligon yang memuat titik koordinat tertentu.
     */
    public function scopeContainsPoint($query, $lat, $lng)
    {
        return $query->whereRaw(
            "ST_Contains(geom, ST_SRID(POINT(?, ?), 4326))",
            [(float)$lng, (float)$lat]
        );
    }
}
