<?php

namespace App\Models;

use App\Models\DataHelper;
use App\Models\Subdistrict;
use App\Models\FarmerGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Farmer extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'desil'     => 'integer',
        'land_area' => 'float',
    ];

    /**
     * Get the subdistrict that owns the Farmer
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'id_subdistrict', 'id');
    }

    /**
     * Relasi ke Kelompok Tani (FarmerGroup)
     * Menggunakan foreign key farmer_group_id / id_farmer_group
     */
    public function farmerGroup(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class, 'farmer_group_id', 'id');
    }

    // Alias cadangan relasi Poktan
    public function farmer_group_rel(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class, 'farmer_group_id', 'id');
    }

    // Relasi dengan DataHelp
    public function dataHelps(): HasMany
    {
        return $this->hasMany(DataHelper::class, 'farmer_id', 'id');
    }

    /**
     * Relasi ke E-Voucher Bantuan (Pupuk Subsidi & Peminjaman Alsintan)
     */
    public function assistanceVouchers(): HasMany
    {
        return $this->hasMany(AssistanceVoucher::class, 'farmer_id', 'id');
    }
}