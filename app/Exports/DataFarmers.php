<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\FuncController;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;

class DataFarmers implements FromQuery, WithHeadings, WithMapping, WithCustomChunkSize
{
    protected $user;

    public function __construct()
    {
        $this->user = FuncController::getUser();
    }

    /**
     * Menggunakan DB::table + Join Fisik + Urutan Pasti (OrderBy)
     */
    public function query()
    {
        // Langsung tembak tabel induk petani dan hubungkan ke subdistricts & districts
        $query = DB::table('farmers')
            ->leftJoin('subdistricts', 'farmers.id_subdistrict', '=', 'subdistricts.id')
            ->leftJoin('districts', 'subdistricts.id_district', '=', 'districts.id')
            ->select([
                'farmers.nik',
                'farmers.name',
                'farmers.farmer_group',
                'farmers.land_area',
                'districts.name as nama_kecamatan',
                'subdistricts.name as nama_desa',
                'farmers.address'
            ])
            ->orderBy('farmers.id'); // <-- SUNTIKAN KUNCI UTAMA: Mengurutkan data agar library chunking berfungsi lancar

        // Saring wilayah jika yang login adalah Admin Kecamatan
        if ($this->user && isset($this->user->id_district) && !empty($this->user->id_district)) {
            $query->where('subdistricts.id_district', $this->user->id_district);
        }

        return $query;
    }

    /**
     * Mapping data object stdClass dari Query Builder
     */
    public function map($farmer): array
    {
        return [
            "'" . ($farmer->nik ?? ''), // Mengunci format angka besar NIK agar aman di CSV
            $farmer->name ?? '',
            $farmer->farmer_group ?? '',
            $farmer->land_area ?? 0,
            $farmer->nama_kecamatan ?? '',
            $farmer->nama_desa ?? '',
            $farmer->address ?? '',
        ];
    }

    public function headings(): array
    {
        return ['NIK', 'Nama', 'Kelompok Tani', 'Luas Lahan', 'Kecamatan', 'Desa', 'Alamat'];
    }

    public function chunkSize(): int
    {
        return 2000; // Ukuran cicilan ditarik per 2.000 baris agar RAM server super lega
    }
}