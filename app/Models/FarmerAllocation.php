<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmerAllocation extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'land_area' => 'float',
        'is_subsidized' => 'boolean',
        'year' => 'integer',
        'luas_mt1' => 'float', 'urea_mt1' => 'float', 'npk_mt1' => 'float', 'organik_mt1' => 'float', 'za_mt1' => 'float', 'npk_formula_mt1' => 'float',
        'luas_mt2' => 'float', 'urea_mt2' => 'float', 'npk_mt2' => 'float', 'organik_mt2' => 'float', 'za_mt2' => 'float', 'npk_formula_mt2' => 'float',
        'luas_mt3' => 'float', 'urea_mt3' => 'float', 'npk_mt3' => 'float', 'organik_mt3' => 'float', 'za_mt3' => 'float', 'npk_formula_mt3' => 'float',
        'total_urea' => 'float', 'total_npk' => 'float', 'total_organik' => 'float', 'total_za' => 'float',
    ];

    public function scopeYear($query, $year)
    {
        return $query->where('year', $year);
    }

    /**
     * Scope untuk alokasi usulan subsidi pupuk e-RDKK
     */
    public function scopeSubsidized($query)
    {
        return $query->where('is_subsidized', true);
    }

    /**
     * Scope untuk keanggotaan non-subsidi (KWT, Peternakan, KTH)
     */
    public function scopeNonSubsidized($query)
    {
        return $query->where('is_subsidized', false);
    }

    /**
     * Relasi ke Master Petani (Individu Unik)
     */
    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class, 'farmer_id', 'id');
    }

    /**
     * Relasi ke Kelompok Tani (Poktan Pengusul)
     */
    public function farmerGroup(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class, 'farmer_group_id', 'id');
    }

    /**
     * Relasi ke Kios Pengecer Resmi PIHC
     */
    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(RetailKiosk::class, 'kiosk_code', 'code');
    }
}
