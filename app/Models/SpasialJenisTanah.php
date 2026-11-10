<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class SpasialJenisTanah extends Model
{
    use HasFactory;

    protected $table = 'spasial_jenis_tanah';

    protected $guarded = ['id'];

    protected $casts = [
        'spt' => 'integer',
        'luas_ha' => 'float',
        'luas_persen' => 'float',
        'geojson' => 'array',
    ];

    /**
     * Scope query berdasarkan nomor Satuan Peta Tanah (SPT 1 s.d. 15).
     *
     * @param Builder $query
     * @param int|array $spt
     * @return Builder
     */
    public function scopeSpt(Builder $query, int|array $spt): Builder
    {
        if (is_array($spt)) {
            return $query->whereIn('spt', $spt);
        }

        return $query->where('spt', $spt);
    }

    /**
     * Scope query berdasarkan Ordo Tanah (Inceptisols, Andisols, Vertisols, Entisols).
     *
     * @param Builder $query
     * @param string $ordo
     * @return Builder
     */
    public function scopeOrdo(Builder $query, string $ordo): Builder
    {
        return $query->where('ordo_tanah', 'LIKE', "%{$ordo}%");
    }

    /**
     * Scope query berdasarkan kesesuaian komoditas tanaman.
     *
     * @param Builder $query
     * @param string $tanaman
     * @return Builder
     */
    public function scopeKesesuaian(Builder $query, string $tanaman): Builder
    {
        return $query->where('kesesuaian_tanaman', 'LIKE', "%{$tanaman}%");
    }

    /**
     * Scope query jenis tanah pada titik koordinat tertentu menggunakan ST_Contains.
     *
     * @param Builder $query
     * @param float $latitude
     * @param float $longitude
     * @return Builder
     */
    public function scopePointDiTanah(Builder $query, float $latitude, float $longitude): Builder
    {
        return $query->whereRaw(
            "ST_Contains(geom, ST_SRID(POINT(?, ?), 4326))",
            [$longitude, $latitude]
        );
    }

    /**
     * Format model menjadi GeoJSON Feature standar untuk Leaflet.js
     *
     * @return array
     */
    public function toGeoJsonFeature(): array
    {
        return [
            'type' => 'Feature',
            'id' => $this->id,
            'geometry' => $this->geojson,
            'properties' => [
                'id' => $this->id,
                'spt' => $this->spt,
                'nama_tanah' => $this->nama_tanah,
                'ordo_tanah' => $this->ordo_tanah,
                'luas_ha' => $this->luas_ha,
                'luas_persen' => $this->luas_persen,
                'tekstur_tanah' => $this->tekstur_tanah,
                'drainase' => $this->drainase,
                'kesuburan_alami' => $this->kesuburan_alami,
                'karakteristik' => $this->karakteristik,
                'kesesuaian_tanaman' => $this->kesesuaian_tanaman,
                'rekomendasi_pengelolaan' => $this->rekomendasi_pengelolaan,
                'wilayah_sebaran' => $this->wilayah_sebaran,
                'warna_hex' => $this->warna_hex,
            ],
        ];
    }
}
