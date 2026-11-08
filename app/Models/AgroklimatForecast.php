<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgroklimatForecast extends Model
{
    use HasFactory;

    protected $table = 'agroklimat_forecasts';

    protected $fillable = [
        'district_id',
        'subdistrict_id',
        'kecamatan',
        'desa',
        'latitude',
        'longitude',
        'tanggal_ramalan',
        'curah_hujan_mm',
        'peluang_hujan_persen',
        'suhu_min',
        'suhu_max',
        'suhu_rata',
        'kelembapan_rata_persen',
        'evapotranspirasi_mm',
        'kecepatan_angin_kmh',
        'indikator_cuaca_opt',
    ];

    protected $casts = [
        'tanggal_ramalan' => 'date',
        'curah_hujan_mm' => 'decimal:2',
        'peluang_hujan_persen' => 'integer',
        'suhu_min' => 'decimal:1',
        'suhu_max' => 'decimal:1',
        'suhu_rata' => 'decimal:1',
        'kelembapan_rata_persen' => 'integer',
        'evapotranspirasi_mm' => 'decimal:2',
        'kecepatan_angin_kmh' => 'decimal:2',
        'latitude' => 'decimal:6',
        'longitude' => 'decimal:6',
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
