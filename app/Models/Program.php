<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use HasFactory;

    protected $table = 'programs';
    protected $primaryKey = 'id';

    protected $fillable = [
        'name',
        'status',
        'color',
        'year',
        'tahun',
    ];

    /**
     * Relasi ke Data Bantuan (DataHelper)
     */
    public function dataHelps(): HasMany
    {
        return $this->hasMany(DataHelper::class, 'program_id');
    }
}
