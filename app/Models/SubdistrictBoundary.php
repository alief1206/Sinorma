<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubdistrictBoundary extends Model
{
    /**
     * Read-only model untuk tabel subdistrict_boundaries (manual, tanpa migrasi).
     * Tabel berisi polygon GeoJSON batas desa (245 rows) dari impor SHP.
     */
    protected $table = 'subdistrict_boundaries';
    protected $guarded = [];
    public $timestamps = true;

    /**
     * Relasi ke desa (subdistrict asli). FK manual via subdistrict_id.
     */
    public function subdistrict(): BelongsTo
    {
        return $this->belongsTo(Subdistrict::class, 'subdistrict_id', 'id');
    }

    /**
     * Helper: decode kolom `geojson` (String JSON) menjadi array assoc.
     * Mengembalikan struktur GeoJSON standar (type + coordinates).
     */
    public function getDecodedGeojsonAttribute(): ?array
    {
        if (empty($this->geojson)) {
            return null;
        }

        $decoded = json_decode($this->geojson, true);

        return is_array($decoded) ? $decoded : null;
    }
}