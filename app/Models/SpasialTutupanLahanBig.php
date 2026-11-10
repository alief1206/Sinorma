<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SpasialTutupanLahanBig extends Model
{
    use HasFactory;

    protected $table = 'spasial_tutupan_lahan_big';

    protected $fillable = [
        'kategori',
        'nama',
        'fcode',
        'remark',
        'luas_ha',
        'warna_hex',
        'sumber',
        'keterangan',
        'properties',
        'geom',
        'geojson',
    ];

    protected $casts = [
        'properties' => 'array',
        'luas_ha'    => 'float',
    ];

    /**
     * Scope: Hanya Lahan Perkebunan
     */
    public function scopePerkebunan($query)
    {
        return $query->where('kategori', 'perkebunan');
    }

    /**
     * Scope: Hanya Lahan Ladang / Tegalan
     */
    public function scopeLadang($query)
    {
        return $query->where('kategori', 'ladang');
    }

    /**
     * Scope: Hanya Lahan Tanaman / Kebun Campuran
     */
    public function scopeTanamanCampur($query)
    {
        return $query->where('kategori', 'tanaman_campur');
    }

    /**
     * Scope: Cek titik koordinat [lat, lng] berada di dalam poligon tutupan lahan mana
     */
    public function scopePointDiLahan($query, float $latitude, float $longitude)
    {
        return $query->whereRaw("ST_Contains(geom, ST_SRID(ST_PointFromText('POINT(? ?)'), 4326))", [
            $longitude,
            $latitude,
        ]);
    }

    /**
     * Format ke GeoJSON Feature tunggal untuk Leaflet
     */
    public function toGeoJsonFeature(): array
    {
        $geometry = json_decode($this->geojson, true);

        return [
            'type' => 'Feature',
            'id' => $this->id,
            'properties' => [
                'id' => $this->id,
                'kategori' => $this->kategori,
                'nama' => $this->nama,
                'fcode' => $this->fcode,
                'remark' => $this->remark,
                'luas_ha' => $this->luas_ha,
                'warna_hex' => $this->warna_hex,
                'sumber' => $this->sumber,
                'keterangan' => $this->keterangan,
                'metadata' => $this->properties,
            ],
            'geometry' => $geometry,
        ];
    }

    /**
     * Export koleksi ke FeatureCollection GeoJSON
     */
    public static function toGeoJsonCollection($models): array
    {
        $features = [];
        foreach ($models as $model) {
            $features[] = $model->toGeoJsonFeature();
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
    }
}
