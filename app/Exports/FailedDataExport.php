<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FailedDataExport implements FromArray, WithHeadings
{
    protected $failedData;

    public function __construct(array $failedData)
    {
        $this->failedData = $failedData;
    }

    public function array(): array
    {
        return $this->failedData;
    }

    public function headings(): array
    {
        return [
            'NIK', 'Program', 'Tahun', 'Unit', 'Satuan', 'Status', 'Koordinat', 'Pesan Error'
        ];
    }
}
