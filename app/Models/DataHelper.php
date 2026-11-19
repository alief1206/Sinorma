<?php

namespace App\Models;

use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\Program;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DataHelper extends Model
{
    use HasFactory;

    protected $table = 'data_helps';
    protected $primaryKey = 'id';
    protected $fillable = [
        'farmer_id',
        'farmer_group_id',
        'program_id',
        'unit',
        'year',
        'status',
        'satuan',
        'koordinat',
        'picture'
    ];

    /**
     * Relasi ke Master Petani (Individu Unik)
     */
    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class, 'farmer_id', 'id');
    }

    /**
     * Relasi ke Kelompok Tani Pengusul / Penyalur Spesifik
     */
    public function farmerGroup(): BelongsTo
    {
        return $this->belongsTo(FarmerGroup::class, 'farmer_group_id', 'id');
    }

    /**
     * Relasi ke Program Bantuan
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id', 'id');
    }
}
