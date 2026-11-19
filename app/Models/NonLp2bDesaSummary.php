<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NonLp2bDesaSummary extends Model
{
    use HasFactory;

    protected $table = 'non_lp2b_desa_summaries';

    protected $fillable = [
        'subdistrict_id',
        'district_id',
        'district_name',
        'village_name',
        'luas_sawah_non_lp2b',
        'bidang_sawah_non_lp2b',
        'luas_lcp2b',
        'bidang_lcp2b',
        'luas_ladang_tegalan',
        'bidang_ladang_tegalan',
        'total_luas_non_lp2b',
        'total_bidang_non_lp2b',
        'luas_lp2b_resmi',
        'persentase_non_lp2b',
        'tingkat_kerentanan_dominan',
        'komoditas_utama',
        'centroid_lat',
        'centroid_lng',
        'geojson',
    ];

    protected $casts = [
        'luas_sawah_non_lp2b'        => 'float',
        'bidang_sawah_non_lp2b'      => 'integer',
        'luas_lcp2b'                 => 'float',
        'bidang_lcp2b'               => 'integer',
        'luas_ladang_tegalan'        => 'float',
        'bidang_ladang_tegalan'      => 'integer',
        'total_luas_non_lp2b'        => 'float',
        'total_bidang_non_lp2b'      => 'integer',
        'luas_lp2b_resmi'            => 'float',
        'persentase_non_lp2b'        => 'float',
        'centroid_lat'               => 'float',
        'centroid_lng'               => 'float',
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
