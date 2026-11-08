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
        'ltsr',
        'ltss',
        'ltsb',
        'ltsp',
        'ltsj',
        'kimia',
        'hayati',
        'eradikasi',
        'cara_lain',
        'jumlah_pengendali',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'periode' => 'integer',
        'umur_hst' => 'integer',
        'luas_tanam' => 'decimal:2',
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
