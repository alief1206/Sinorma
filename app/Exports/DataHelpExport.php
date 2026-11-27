<?php

namespace App\Exports;

use App\Models\DataHelper;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DataHelpExport implements FromCollection, WithHeadings, WithStyles
{
    protected $user;

    public function __construct($user = null)
    {
        $this->user = $user;
    }

    /**
     * Mengambil data yang akan diekspor dengan penanganan null-safe dan isolasi wilayah Role 2
     */
    public function collection()
    {
        $query = DataHelper::with(['farmer.subdistrict.district', 'farmerGroup.subdistrict.district', 'program']);

        if ($this->user && (int) $this->user->role === 2 && !empty($this->user->id_district)) {
            $districtId = (int) $this->user->id_district;
            $query->where(function ($q) use ($districtId) {
                $q->whereHas('farmer.subdistrict', fn ($q2) => $q2->where('id_district', $districtId))
                  ->orWhereHas('farmerGroup.subdistrict', fn ($q2) => $q2->where('id_district', $districtId));
            });
        }

        return $query->get()
            ->map(function ($dataHelp) {
                $farmer = $dataHelp->farmer;
                $subdistrict = $farmer ? $farmer->subdistrict : ($dataHelp->farmerGroup ? $dataHelp->farmerGroup->subdistrict : null);
                $district = $subdistrict ? $subdistrict->district : null;
                $program = $dataHelp->program;

                return [
                    'kecamatan'    => $this->sanitizeCell($district ? $district->name : '-'),
                    'desa'         => $this->sanitizeCell($subdistrict ? $subdistrict->name : '-'),
                    'farmer_name'  => $this->sanitizeCell($farmer ? $farmer->name : '-'),
                    'farmer_nik'   => $farmer ? ("'" . $farmer->nik) : '-',
                    'program_name' => $this->sanitizeCell($program ? $program->name : '-'),
                    'unit'         => $this->sanitizeCell($dataHelp->unit ?? '-'),
                    'year'         => $dataHelp->year ?? '-',
                    'status'       => $this->sanitizeCell($dataHelp->status ?? '-'),
                    'satuan'       => $this->sanitizeCell($dataHelp->satuan ?? '-'),
                    'koordinat'    => $this->sanitizeCell($dataHelp->koordinat ?? '-'),
                ];
            });
    }

    private function sanitizeCell($value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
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
