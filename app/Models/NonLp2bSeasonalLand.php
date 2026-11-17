<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NonLp2bSeasonalLand extends Model
{
    use HasFactory;

    protected $table = 'non_lp2b_seasonal_lands';

    protected $fillable = [
        'source_table',
        'source_id',
        'subdistrict_id',
        'district_id',
        'district_name',
        'village_name',
        'tipe_lahan',
        'kategori_label',
        'luas_ha',
        'tingkat_kerentanan',
        'faktor_kerentanan',
        'komoditas_dominan',
        'centroid_lat',
        'centroid_lng',
        'geojson',
    ];

    protected $casts = [
        'luas_ha'       => 'float',
        'centroid_lat'  => 'float',
        'centroid_lng'  => 'float',
    ];

    public function subdistrict()
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }
}
