<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiPestAnalysis extends Model
{
    use HasFactory;

    protected $table = 'ai_pest_analyses';

    protected $fillable = [
        'district_id',
        'kecamatan',
        'tahun',
        'bulan',
        'risk_level',
        'dominant_opt',
        'attack_area_ha',
        'controlled_area_ha',
        'control_ratio',
        'executive_summary',
        'mitigation_recommendations',
        'weather_context',
        'trigger_type',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'attack_area_ha' => 'decimal:2',
        'controlled_area_ha' => 'decimal:2',
        'control_ratio' => 'decimal:2',
        'mitigation_recommendations' => 'array',
        'weather_context' => 'array',
    ];

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }
}
