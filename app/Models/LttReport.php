<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LttReport extends Model
{
    use HasFactory;

    protected $table = 'ltt_reports';

    protected $fillable = [
        'district_id',
        'kecamatan',
        'komoditi',
        'periode_bulan',
        'tahun',
        'bulan',
        'luas_tanam_ha',
    ];

    protected $casts = [
        'periode_bulan' => 'date',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'luas_tanam_ha' => 'decimal:2',
    ];

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }
}
