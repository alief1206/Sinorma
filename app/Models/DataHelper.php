<?php

namespace App\Models;

use App\Models\Farmer;
use App\Models\Program;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DataHelper extends Model
{
    use HasFactory;

    protected $table = 'data_helps';
    protected $primaryKey = 'id';
    protected $fillable = ['farmer_id', 'program_id', 'unit', 'year', 'status', 'satuan', 'koordinat', 'picture'];

    // Relasi dengan model Farmer
    public function farmer()
    {
        return $this->belongsTo(Farmer::class, 'farmer_id');
    }

    // Relasi dengan model Program
    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}
