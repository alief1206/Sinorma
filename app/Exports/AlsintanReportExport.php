<?php

namespace App\Exports;

use App\Models\AlsintanReport;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AlsintanReportExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    protected $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = AlsintanReport::query();

        if (!empty($this->filters['kecamatan'])) {
            $kec = $this->filters['kecamatan'];
            if (is_array($kec)) {
                $query->whereIn('kecamatan', array_filter($kec));
            } else {
                $kecs = array_filter(explode(',', $kec));
                if (count($kecs) > 1) {
                    $query->whereIn('kecamatan', $kecs);
                } else {
                    $query->where('kecamatan', $kec);
                }
            }
        }

        if (!empty($this->filters['desa'])) {
            $query->where('desa', $this->filters['desa']);
        }

        if (!empty($this->filters['condition'])) {
            $query->where('condition', $this->filters['condition']);
        }

        if (!empty($this->filters['status_verifikasi'])) {
            $query->where('status_verifikasi', $this->filters['status_verifikasi']);
        }

        if (!empty($this->filters['year'])) {
            $query->whereYear('report_date', $this->filters['year']);
        }

        if (!empty($this->filters['month'])) {
            $query->whereMonth('report_date', $this->filters['month']);
        }

        if (!empty($this->filters['search'])) {
            $s = $this->filters['search'];
            $query->where(function ($q) use ($s) {
                $q->where('alsintan_name', 'like', "%{$s}%")
                    ->orWhere('kelompok_tani', 'like', "%{$s}%")
                    ->orWhere('user_and_location', 'like', "%{$s}%")
                    ->orWhere('kecamatan', 'like', "%{$s}%")
                    ->orWhere('desa', 'like', "%{$s}%");
            });
        }

        $reports = $query->orderBy('report_date', 'desc')->get();

        return $reports->map(function ($row, $index) {
            return [
                'no'                 => $index + 1,
                'report_date'        => optional($row->report_date)->format('Y-m-d') ?? '-',
                'alsintan_name'      => $this->sanitizeCell($row->alsintan_name),
                'kelompok_tani'      => $this->sanitizeCell($row->kelompok_tani),
                'kecamatan'          => $this->sanitizeCell($row->kecamatan),
                'desa'               => $this->sanitizeCell($row->desa),
                'start_date'         => optional($row->start_date)->format('Y-m-d') ?? '-',
                'end_date'           => optional($row->end_date)->format('Y-m-d') ?? '-',
                'total_area'         => (float) $row->total_area,
                'condition'          => $this->sanitizeCell($row->condition),
                'rental_fee'         => $row->rental_fee ? (float) $row->rental_fee : 0,
                'maintenance_done'   => $this->sanitizeCell($row->maintenance_done),
                'user_and_location'  => $this->sanitizeCell($row->user_and_location),
                'coordinate'         => $this->sanitizeCell($row->coordinate ?? '-'),
                'status_verifikasi'  => $this->sanitizeCell($row->status_verifikasi),
                'description'        => $this->sanitizeCell($row->description ?? '-'),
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

    public function headings(): array
    {
        return [
            'No',
            'Tgl Lapor',
            'Nama/Jenis Alsintan',
            'Kelompok Tani',
            'Kecamatan',
            'Desa',
            'Tgl Mulai',
            'Tgl Selesai',
            'Luas Garapan (Ha)',
            'Kondisi',
            'Biaya Sewa (Rp/Ha)',
            'Perawatan Yang Dilakukan',
            'Pengguna & Lokasi Kerja',
            'Titik Koordinat',
            'Status Verifikasi',
            'Keterangan',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2E7D32'],
                ],
            ],
        ];
    }
}
