<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BppCenter extends Model
{
    use HasFactory;

    protected $table = 'bpp_centers';

    protected $fillable = [
        'id_district',
        'name',
        'district_name',
        'classification',
        'address',
        'latitude',
        'longitude',
        'coordinator_user_id',
        'coordinator_name_kmz',
        'phone',
        'email',
        'building_status',
        'building_condition',
        'pns_count',
        'thl_tbpp_count',
        'thl_apbd_count',
        'swadaya_count',
        'swasta_count',
        'poktan_count',
        'gapoktan_count',
        'kep_count',
        'demplot_bpp_ha',
        'demplot_farmer_ha',
        'dominant_commodity',
        'land_area_ha',
        'livestock_population',
        'photo_url',
    ];

    /**
     * Relasi ke master Kecamatan (District)
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_district');
    }

    /**
     * Relasi ke Pegawai terpilih sebagai Koordinator BPP
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_user_id');
    }

    /**
     * Relasi ke seluruh Pegawai / Penyuluh yang bertugas di kecamatan wilayah BPP ini
     */
    public function officers(): HasMany
    {
        return $this->hasMany(User::class, 'id_district', 'id_district');
    }
}
