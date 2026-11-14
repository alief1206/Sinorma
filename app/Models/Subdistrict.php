<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Subdistrict extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected $hidden = ['geom'];

    /**
     * Get the district that owns the Subdistrict
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_district', 'id')
                ->select(['id', 'name']);
    }

    /**
     * Get the officer/user that handles the Subdistrict
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        // Menghubungkan tabel subdistricts ke tabel users melalui kolom user_id
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}