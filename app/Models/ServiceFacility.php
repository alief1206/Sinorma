<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceFacility extends Model
{
    use HasFactory;

    protected $table = 'service_facilities';

    protected $fillable = [
        'type',
        'id_district',
        'name',
        'district_name',
        'classification',
        'address',
        'latitude',
        'longitude',
        'officer_user_id',
        'pic_name_kmz',
        'phone',
        'email',
        'building_status',
        'building_condition',
    ];

    /**
     * Relasi ke master Kecamatan (District)
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_district');
    }

    /**
     * Relasi ke Pegawai (Dokter Hewan / Paramedik) terpilih sebagai Penanggung Jawab
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_user_id');
    }
}
