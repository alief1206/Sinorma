<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FertilizerRedemption extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'redemption_date' => 'date',
        'urea' => 'float',
        'npk' => 'float',
        'organik' => 'float',
        'za' => 'float',
        'sp36' => 'float',
        'npk_formula' => 'float',
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function farmer(): BelongsTo
    {
        return $this->belongsTo(Farmer::class, 'farmer_id', 'id');
    }

    public function kiosk(): BelongsTo
    {
        return $this->belongsTo(RetailKiosk::class, 'kiosk_code', 'code');
    }

    public function scopeYear($query, $year)
    {
        return $query->where('year', $year);
    }
}
