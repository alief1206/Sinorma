<?php

namespace App\Exports;

use App\Models\DataHelper;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DataHelpExport implements FromCollection, WithHeadings, WithStyles
{
    /**
     * Mengambil data yang akan diekspor dengan penanganan null-safe
     */
    public function collection()
    {
        return DataHelper::with(['farmer.subdistrict.district', 'program'])
            ->get()
            ->map(function ($dataHelp) {
                $farmer = $dataHelp->farmer;
                $subdistrict = $farmer ? $farmer->subdistrict : null;
                $district = $subdistrict ? $subdistrict->district : null;
                $program = $dataHelp->program;

                return [
                    'kecamatan'    => $district ? $district->name : '-',
                    'desa'         => $subdistrict ? $subdistrict->name : '-',
                    'farmer_name'  => $farmer ? $farmer->name : '-',
                    'farmer_nik'   => $farmer ? ("'" . $farmer->nik) : '-',
                    'program_name' => $program ? $program->name : '-',
                    'unit'         => $dataHelp->unit ?? '-',
                    'year'         => $dataHelp->year ?? '-',
                    'status'       => $dataHelp->status ?? '-',
                    'satuan'       => $dataHelp->satuan ?? '-',
                    'koordinat'    => $dataHelp->koordinat ?? '-',
                ];
            });
    }

    /**
     * Menentukan nama kolom (header) di file Excel (Presisi 10 kolom sesuai data)
     */
    public function headings(): array
    {
        return [
            'Kecamatan',
            'Desa',
            'Nama Petani',
            'NIK',
            'Program',
            'Unit',
            'Tahun',
            'Status',
            'Satuan',
            'Koordinat',
        ];
    }

    /**
     * Menentukan gaya untuk sheet, khususnya header.
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
