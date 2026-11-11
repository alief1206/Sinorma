<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Lbs2026
 * Model kompatibilitas mundur yang diarahkan ke tabel spasial lp2b_2026.
 */
class Lbs2026 extends Model
{
    use HasFactory;

    protected $table = 'lp2b_2026';
    protected $guarded = ['id'];

    protected $casts = [
        'luas' => 'float',
    ];

    public function subdistrict()
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id');
    }
}
