<?php

namespace App\Models;

use App\Models\DataHelper;
use App\Models\Subdistrict;
use App\Models\FarmerGroup;
use App\Models\FarmerAllocation;
use App\Models\AssistanceVoucher;
use App\Models\FertilizerRedemption;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Farmer extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'desil'           => 'integer',
        'land_area'       => 'float',
        'total_land_area' => 'float',
    ];

    /**
     * Get the subdistrict that owns the Farmer
     */
    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'id_subdistrict', 'id');
    }

    /**
     * Relasi ke Seluruh Alokasi Lahan & Usulan e-RDKK Petani
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(FarmerAllocation::class, 'farmer_id', 'id');
    }

    /**
     * Relasi Many-to-Many ke Kelompok Tani (Bisa tergabung di lebih dari 1 Poktan)
     */
    public function farmerGroups(): BelongsToMany
    {
        return $this->belongsToMany(FarmerGroup::class, 'farmer_allocations', 'farmer_id', 'farmer_group_id')
            ->withPivot(['id', 'land_area', 'subsektor', 'is_subsidized', 'komoditas_mt1', 'komoditas_mt2', 'komoditas_mt3', 'farmer_group_name'])
            ->withTimestamps();
    }

    /**
     * Scope filter subsektor
     */
    public function scopeSubsektor($query, $subsektor)
    {
        return $query->where('subsektor', $subsektor);
    }

    /**
     * Scope hanya petani tanaman pangan
     */
    public function scopeFoodCrops($query)
    {
        return $query->where('subsektor', 'TANAMAN PANGAN');
    }

    /**
     * Relasi ke Kelompok Tani Primer (Backward Compatibility)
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

    /**
     * Relasi dengan Data Bantuan (DataHelp)
     */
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

    /**
     * Relasi dengan Realisasi Penebusan Pupuk Riil (e-VerVal)
     */
    public function fertilizerRedemptions(): HasMany
    {
        return $this->hasMany(FertilizerRedemption::class, 'farmer_id', 'id');
    }
}
