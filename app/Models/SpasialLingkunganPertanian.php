<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SpasialLingkunganPertanian extends Model
{
    use HasFactory;

    protected $table = 'spasial_lingkungan_pertanian';

    protected $guarded = ['id'];

    protected $casts = [
        'gid_original' => 'integer',
        'properties' => 'array',
        'geojson' => 'array',
    ];

    /**
     * Scope query berdasarkan kelompok tema makro (hidrologi, topografi, geologi).
     *
     * @param Builder $query
     * @param string|array $tema
     * @return Builder
     */
    public function scopeTema(Builder $query, string|array $tema): Builder
    {
        if (is_array($tema)) {
            return $query->whereIn('kelompok_tema', $tema);
        }

        return $query->where('kelompok_tema', $tema);
    }

    /**
     * Scope query berdasarkan kategori layer spesifik.
     *
     * @param Builder $query
     * @param string|array $kategori
     * @return Builder
     */
    public function scopeKategori(Builder $query, string|array $kategori): Builder
    {
        if (is_array($kategori)) {
            return $query->whereIn('kategori_layer', $kategori);
        }

        return $query->where('kategori_layer', $kategori);
    }

    /**
     * Scope query fitur spasial dalam radius (meter) dari koordinat tertentu.
     * Menggunakan fungsi MySQL ST_Distance_Sphere.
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
     * Format model menjadi format GeoJSON Feature standar untuk Leaflet.js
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
                'kelompok_tema' => $this->kelompok_tema,
                'kategori_layer' => $this->kategori_layer,
                'tipe_geometri' => $this->tipe_geometri,
                'gid_original' => $this->gid_original,
                'nama' => $this->nama,
                'jenis' => $this->jenis,
                'keterangan' => $this->keterangan,
                'meta' => $this->properties,
            ],
        ];
    }
}
