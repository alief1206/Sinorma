<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptReport extends Model
{
    use HasFactory;

    protected $table = 'opt_reports';

    protected $fillable = [
        'district_id',
        'subdistrict_id',
        'tahun',
        'bulan',
        'periode',
        'musim_tanam',
        'kabupaten',
        'kecamatan',
        'desa',
        'komoditas',
        'varietas',
        'umur_hst',
        'luas_tanam',
        'opt',
        // Sisa Serangan
        'ssr',
        'sss',
        'ssb',
        'ssp',
        'ssj',
        // Terkendali & Panen
        'terkendali',
        'panen',
        'persentase',
        // Luas Tambah Serangan
        'ltsr',
        'ltss',
        'ltsb',
        'ltsp',
        'ltsj',
        // Pengendalian
        'kimia',
        'hayati',
        'eradikasi',
        'cara_lain',
        'jumlah_pengendali',
        // Luas Keadaan Serangan Aktif
        'lksr',
        'lkss',
        'lksb',
        'lksp',
        'lksj',
        // Waspada & Geospasial
        'waspada',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'periode' => 'integer',
        'umur_hst' => 'integer',
        'luas_tanam' => 'decimal:2',
        'ssr' => 'decimal:2',
        'sss' => 'decimal:2',
        'ssb' => 'decimal:2',
        'ssp' => 'decimal:2',
        'ssj' => 'decimal:2',
        'terkendali' => 'decimal:2',
        'panen' => 'decimal:2',
        'persentase' => 'decimal:2',
        'ltsr' => 'decimal:2',
        'ltss' => 'decimal:2',
        'ltsb' => 'decimal:2',
        'ltsp' => 'decimal:2',
        'ltsj' => 'decimal:2',
        'kimia' => 'decimal:2',
        'hayati' => 'decimal:2',
        'eradikasi' => 'decimal:2',
        'cara_lain' => 'decimal:2',
        'jumlah_pengendali' => 'decimal:2',
        'lksr' => 'decimal:2',
        'lkss' => 'decimal:2',
        'lksb' => 'decimal:2',
        'lksp' => 'decimal:2',
        'lksj' => 'decimal:2',
        'waspada' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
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
