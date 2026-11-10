<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class SpasialInfrastrukturIrigasi extends Model
{
    use HasFactory;

    protected $table = 'spasial_infrastruktur_irigasi';

    protected $guarded = ['id'];

    protected $casts = [
        'elevasi_mdpl' => 'float',
        'properties' => 'array',
        'geojson' => 'array',
    ];

    /**
     * Scope query berdasarkan wilayah KORSDA.
     *
     * @param Builder $query
     * @param string|array $korsda
     * @return Builder
     */
    public function scopeKorsda(Builder $query, string|array $korsda): Builder
    {
        if (is_array($korsda)) {
            return $query->whereIn('korsda', $korsda);
        }

        return $query->where('korsda', $korsda);
    }

    /**
     * Scope query berdasarkan kategori aset (bangunan_utama, sadap_bagi, pelengkap, saluran, aset_pa).
     *
     * @param Builder $query
     * @param string|array $kategori
     * @return Builder
     */
    public function scopeKategoriAset(Builder $query, string|array $kategori): Builder
    {
        if (is_array($kategori)) {
            return $query->whereIn('kategori_aset', $kategori);
        }

        return $query->where('kategori_aset', $kategori);
    }

    /**
     * Scope query berdasarkan Daerah Irigasi (D.I).
     *
     * @param Builder $query
     * @param string $namaDi
     * @return Builder
     */
    public function scopeDi(Builder $query, string $namaDi): Builder
    {
        return $query->where('nama_di', 'LIKE', "%{$namaDi}%");
    }

    /**
     * Scope query fitur irigasi dalam radius (meter) dari koordinat tertentu.
     *
     * @param Builder $query
     * @param float $latitude
     * @param float $longitude
     * @param float $radiusMeters
     * @return Builder
     */
    public function scopeDalamRadius(Builder $query, float $latitude, float $longitude, float $radiusMeters = 5000): Builder
    {
        return $query->whereRaw(
            "ST_Distance_Sphere(geom, ST_SRID(POINT(?, ?), 4326)) <= ?",
            [$longitude, $latitude, $radiusMeters]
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
                'korsda' => $this->korsda,
                'kategori_aset' => $this->kategori_aset,
                'nama_di' => $this->nama_di,
                'nama_objek' => $this->nama_objek,
                'elevasi_mdpl' => $this->elevasi_mdpl,
                'tipe_geometri' => $this->tipe_geometri,
                'meta' => $this->properties,
            ],
        ];
    }
}
