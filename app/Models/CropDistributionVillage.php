<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CropDistributionVillage extends Model
{
    use HasFactory;

    protected $table = 'crop_distribution_villages';

    protected $fillable = [
        'subdistrict_id',
        'district_id',
        'kecamatan',
        'desa',
        'tahun',
        'bulan',
        'musim_tanam',
        'kategori_komoditas',
        'komoditi',
        'luas_ha',
        'mean_ndvi',
        'mean_lswi',
        'water_flooding_detected',
        'phenology_curve_type',
        'confidence_score',
        'estimasi_petani',
        'status_data',
    ];

    protected $casts = [
        'subdistrict_id' => 'integer',
        'district_id' => 'integer',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'luas_ha' => 'decimal:2',
        'mean_ndvi' => 'decimal:3',
        'mean_lswi' => 'decimal:3',
        'water_flooding_detected' => 'boolean',
        'confidence_score' => 'decimal:2',
        'estimasi_petani' => 'integer',
    ];

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function subdistrict()
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }
}
