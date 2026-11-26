<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommodityMarketPrice extends Model
{
    protected $table = 'commodity_market_prices';

    protected $fillable = [
        'tanggal',
        'tahun',
        'bulan',
        'pasar_kode',
        'pasar_nama',
        'kategori_kode',
        'kategori_nama',
        'kelompok',
        'komoditas',
        'satuan',
        'harga_rp',
        'source',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'harga_rp' => 'float',
    ];
}
