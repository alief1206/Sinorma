<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lp2bDesa2026 extends Model
{
    use HasFactory;

    protected $table = 'lp2b_desa_2026';
    protected $guarded = ['id'];
    protected $hidden = ['geom'];

    protected $casts = [
        'luas_lp2b' => 'float',
        'bidang_lp2b' => 'integer',
        'luas_lcp2b' => 'float',
        'bidang_lcp2b' => 'integer',
        'luas_non_lp2b' => 'float',
        'bidang_non_lp2b' => 'integer',
        'total_luas' => 'float',
        'total_bidang' => 'integer',
        'persentase_lp2b' => 'float',
        'centroid_lat' => 'float',
        'centroid_lng' => 'float',
    ];

    public function subdistrict()
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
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
