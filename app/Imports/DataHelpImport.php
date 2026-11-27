<?php

namespace App\Imports;

use App\Models\Farmer;
use App\Models\Program;
use App\Models\DataHelper;
use App\Exports\FailedDataExport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class DataHelpImport implements ToCollection, WithChunkReading, ShouldQueue
{
    protected $dataHelpToInsert = [];
    protected $failedFileName;

    public function __construct($failedFileName)
    {
        $this->failedFileName = $failedFileName;
    }

    public function collection(Collection $rows)
    {
        $failedData = [];
        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue;
            }

            $nik = preg_replace('/\D/', '', $row[0] ?? '');
            $programName = strtolower($row[1] ?? '');
            $year = strtolower($row[2] ?? '');
            $unit = strtolower($row[3] ?? '');
            $satuan = strtolower($row[4] ?? '');
            $status = strtolower($row[5] ?? '');

            // 🆕 KOORDINAT — sanitize sebelum disimpan (catches typo umum)
            $rawKoordinat = $row[6] ?? null;
            $koordinat = $this->sanitizeExcelCoordinate($rawKoordinat);

            $farmer = Farmer::where('nik', $nik)->first();
            if (!$farmer) {
                $row[] = 'Petani tidak ditemukan';
                $failedData[] = $row;
                continue;
            }

            $program = Program::where('name', 'like', '%' . $programName . '%')->first();
            if (!$program) {
                $row[] = 'Program tidak ditemukan';
                $failedData[] = $row;
                continue;
            }

            $existingData = DataHelper::where('farmer_id', $farmer->id)
                ->where('program_id', $program->id)
                ->where('unit', $unit)
                ->where('year', $year)
                ->first();

            if ($existingData) {
                $row[] = 'Data Bantuan sudah ditambahkan';
                $failedData[] = $row;
                continue;
            }

            $existingProgramForFarmer = DataHelper::where('farmer_id', $farmer->id)
                ->where('program_id', $program->id)
                ->first();

            if ($existingProgramForFarmer) {
                $row[] = 'Petani sudah memiliki program ini';
                $failedData[] = $row;
                continue;
            }

            $duplicateInArray = array_filter($this->dataHelpToInsert, function ($existingItem) use ($farmer, $program, $unit, $year) {
                return $existingItem['farmer_id'] === $farmer->id &&
                    $existingItem['program_id'] === $program->id &&
                    $existingItem['unit'] === $unit &&
                    $existingItem['year'] === $year;
            });

            if (!empty($duplicateInArray)) {
                $row[] = 'Data duplikat.';
                $failedData[] = $row;
                continue;
            }

            // Tambahkan data hanya sekali
            $this->dataHelpToInsert[] = [
                'farmer_id'  => $farmer->id,
                'program_id' => $program->id,
                'unit'       => $unit,
                'year'       => $year,
                'status'     => $status,
                'satuan'     => $satuan,
                'koordinat'  => $koordinat,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($this->dataHelpToInsert) >= 1000) {
                $this->bulkInsert();
            }
        }

        if (!empty($this->dataHelpToInsert)) {
            $this->bulkInsert();
        }

        Excel::store(new FailedDataExport($failedData), 'private/exports/' . $this->failedFileName, 'local');
    }

    // Tentukan jumlah baris per chunk
    public function chunkSize(): int
    {
        return 1000; // Proses 1000 baris per chunk
    }

    protected function bulkInsert()
    {
        DataHelper::insert($this->dataHelpToInsert);
        $this->dataHelpToInsert = [];
    }

    /**
     * 🆕 Sanitize koordinat dari Excel import. Pola typo yang ditangani:
     *   - Double space, leading/trailing whitespace
     *   - Titik salah ketik di tengah: "-8.428564. 114.230966" → "-8.428564, 114.230966"
     *   - Double koma, koma versi "."
     *   - Spasi doang tanpa koma akan diinjeksi koma
     *   - Garbage tetap → null
     */
    private function sanitizeExcelCoordinate($val)
    {
        if ($val === null) return null;
        $coord = is_string($val) ? trim($val) : '';
        if ($coord === '' || strtolower($coord) === 'null') return null;
        
        $coord = preg_replace('/\s+/', ' ', $coord);
        $coord = preg_replace('/^([-+]?\d+(?:\.\d+)?)\.\s+([-+]?\d+(?:\.\d+)?)$/', '$1, $2', $coord);
        $coord = preg_replace('/\s*\.\s*\.\s*/', '. ', $coord);
        $coord = preg_replace('/,{2,}/', ',', $coord);
        $coord = str_replace([';', '|'], ',', $coord);
        
        if (strpos($coord, ',') === false && preg_match('/^[-+]?\d+(?:\.\d+)?\s+[-+]?\d+(?:\.\d+)?$/', $coord)) {
            $coord = preg_replace('/\s+/', ', ', $coord, 1);
        }
        
        $coord = trim($coord, " \t\n\r\x0B,.");
        $coord = preg_replace('/,\s*/', ', ', $coord);
        
        $validPattern = '/^([-+]?([1-8]?\d(?:\.\d+)?|90(?:\.0+)?)),\s*([-+]?(?:180(?:\.0+)?|(?:(?:1[0-7]\d)|(?:[1-9]?\d))(?:\.\d+)?))$/';
        if (preg_match($validPattern, $coord, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[3];
            // Otomatis ubah lintang positif Banyuwangi (7.0 - 9.5) menjadi negatif
            if ($lat > 7.0 && $lat < 9.5) {
                $lat = -$lat;
            }
            return round($lat, 6) . ', ' . round($lng, 6);
        }
        return null;
    }
}