<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommodityMonthlyTrend extends Model
{
    protected $table = 'commodity_monthly_trends';

    protected $fillable = [
        'periode_bulan',
        'tahun',
        'bulan',
        'pasar_kode',
        'pasar_nama',
        'kategori_kode',
        'kategori_nama',
        'kelompok',
        'komoditas',
        'satuan',
        'harga_rata_rp',
        'harga_min_rp',
        'harga_max_rp',
        'hari_tercatat',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'harga_rata_rp' => 'float',
        'harga_min_rp' => 'float',
        'harga_max_rp' => 'float',
        'hari_tercatat' => 'integer',
    ];
}
