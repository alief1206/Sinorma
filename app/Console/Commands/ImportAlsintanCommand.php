<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\Program;
use App\Models\DataHelper;
use App\Models\AlsintanReport;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\District;
use App\Models\Subdistrict;

class ImportAlsintanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:alsintan-data 
                            {--file2026= : Path ke file Excel penerima alsintan 2026}
                            {--file2025= : Path ke file Excel alsintan 2023-2025}
                            {--dry-run : Menjalankan simulasi tanpa menyimpan ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data penerima alat mesin pertanian (Alsintan) ke tabel programs, data_helps, dan alsintan_reports';

    public function handle(): int
    {
        $this->info("=======================================================================");
        $this->info("  PROSES IMPORT DATA PENERIMA ALSINTAN KE SINORMATANI                  ");
        $this->info("=======================================================================");

        $isDryRun = $this->option('dry-run');
        if ($isDryRun) {
            $this->warn("MODUL DALAM MODE SIMULASI (DRY RUN) - Data tidak disimpan ke database.");
        }

        $default2026 = '/Users/cloud4rozen/Documents/SINORMATANI/DATA/penerima alsintan 2026.xlsx';
        $default2025 = '/Users/cloud4rozen/Documents/SINORMATANI/DATA/alsintan 2023-2025.xlsx';

        $file2026 = $this->option('file2026') ?: $default2026;
        $file2025 = $this->option('file2025') ?: $default2025;

        // 1. Setup Master Program
        $program = null;
        if (!$isDryRun) {
            $program = Program::firstOrCreate(
                ['name' => 'Bantuan Alat Mesin Pertanian (Alsintan)'],
                [
                    'status'      => json_encode(['Penyaluran', 'Selesai']),
                    'color'       => '#059669',
                    'year'        => 2026,
                    'description' => 'Program Bantuan Sarana & Prasarana Alat Mesin Pertanian (Alsintan) APBN & APBD Kabupaten Banyuwangi'
                ]
            );
            $this->info("Master Program: {$program->name} (ID: {$program->id})");
        } else {
            $this->info("Master Program: Bantuan Alat Mesin Pertanian (Alsintan) [SIMULASI]");
        }

        // Cache Master Wilayah
        $districts = District::all();
        $subdistricts = Subdistrict::with('district')->get();

        // 2. Import File 2026 (BAST)
        $this->newLine();
        $this->info("--> Memproses Berkas: " . basename($file2026));
        $count2026 = $this->processFile2026($file2026, $program, $districts, $subdistricts, $isDryRun);

        // 3. Import File 2023-2025
        $this->newLine();
        $this->info("--> Memproses Berkas: " . basename($file2025));
        $count2025 = $this->processFile2025($file2025, $program, $districts, $subdistricts, $isDryRun);

        $this->newLine();
        $this->info("=======================================================================");
        $this->info("  IMPORT SELESAI!");
        $this->info("  Total Record 2026 Diproses: {$count2026['total']} (Bantuan: {$count2026['bantuan']}, Laporan: {$count2026['laporan']})");
        $this->info("  Total Record 2023-2025: {$count2025['total']} (Bantuan: {$count2025['bantuan']}, Laporan: {$count2025['laporan']})");
        $this->info("=======================================================================");

        return 0;
    }

    protected function processFile2026(string $filePath, $program, $districts, $subdistricts, bool $isDryRun): array
    {
        if (!file_exists($filePath)) {
            $this->error("Berkas {$filePath} tidak ditemukan!");
            return ['total' => 0, 'bantuan' => 0, 'laporan' => 0];
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $stats = ['total' => 0, 'bantuan' => 0, 'laporan' => 0];

        DB::beginTransaction();
        try {
            for ($r = 2; $r <= $highestRow; $r++) {
                $no          = trim((string)$sheet->getCell("A{$r}")->getValue());
                $hari        = trim((string)$sheet->getCell("B{$r}")->getValue());
                $tglWord     = trim((string)$sheet->getCell("C{$r}")->getValue());
                $blnWord     = trim((string)$sheet->getCell("D{$r}")->getValue());
                $thnWord     = trim((string)$sheet->getCell("E{$r}")->getValue());
                $nomorSurat  = trim((string)$sheet->getCell("F{$r}")->getValue());
                $namaKetua   = trim((string)$sheet->getCell("G{$r}")->getValue());
                $nikKetua    = trim((string)$sheet->getCell("H{$r}")->getValue());
                $jenisKel    = trim((string)$sheet->getCell("I{$r}")->getValue());
                $namaKelompok= trim((string)$sheet->getCell("J{$r}")->getValue());
                $desa        = trim((string)$sheet->getCell("K{$r}")->getValue());
                $kecamatan   = trim((string)$sheet->getCell("L{$r}")->getValue());
                $jenisBarang = trim((string)$sheet->getCell("M{$r}")->getValue());
                $merkType    = trim((string)$sheet->getCell("N{$r}")->getValue());
                $unit        = (int)trim((string)$sheet->getCell("O{$r}")->getValue()) ?: 1;
                $rangka      = trim((string)$sheet->getCell("P{$r}")->getValue());
                $mesin       = trim((string)$sheet->getCell("Q{$r}")->getValue());

                if (empty($namaKelompok) && empty($namaKetua)) {
                    continue;
                }

                $stats['total']++;
                $bastDate = $this->parseIndonesianDate($tglWord, $blnWord, $thnWord);
                $year = (int)date('Y', strtotime($bastDate));

                // Resolve Wilayah & Kelompok Tani
                $district = $this->findDistrict($districts, $kecamatan);
                $subdistrict = $this->findSubdistrict($subdistricts, $desa, $district ? $district->id : null);
                $fg = $this->findOrCreateFarmerGroup($namaKelompok, $desa, $kecamatan, $subdistrict, $isDryRun);

                // Resolve Petani (Ketua)
                $farmer = $this->findOrCreateFarmer($nikKetua, $namaKetua, $fg, $desa, $kecamatan, $subdistrict, $isDryRun);

                if (!$isDryRun && $program && $farmer) {
                    // 1. Simpan ke data_helps
                    $dataHelp = DataHelper::firstOrCreate(
                        [
                            'farmer_id'  => $farmer->id,
                            'program_id' => $program->id,
                            'year'       => $year,
                            'unit'       => (string)$unit,
                        ],
                        [
                            'status'     => 'Selesai',
                            'satuan'     => 'Unit',
                            'koordinat'  => $fg ? $fg->coordinate : null,
                        ]
                    );
                    $stats['bantuan']++;

                    // 2. Simpan ke alsintan_reports
                    $fullName = trim($jenisBarang . ' ' . $merkType);
                    $existsReport = AlsintanReport::where('kelompok_tani', $namaKelompok)
                        ->where('alsintan_name', $fullName)
                        ->where('report_date', $bastDate)
                        ->first();

                    if (!$existsReport) {
                        AlsintanReport::create([
                            'bantuan_id'        => $dataHelp->id,
                            'alsintan_name'     => $fullName,
                            'kelompok_tani'     => $namaKelompok,
                            'kecamatan'         => $district ? $district->name : $kecamatan,
                            'desa'              => $subdistrict ? $subdistrict->name : $desa,
                            'start_date'        => $bastDate,
                            'end_date'          => $bastDate,
                            'total_area'        => 0.00,
                            'condition'         => 'Baik',
                            'maintenance_done'  => 'Serah Terima Unit Baru (BAST No: ' . $nomorSurat . ')',
                            'description'       => "BAST No: {$nomorSurat} | No Rangka: {$rangka} | No Mesin: {$mesin} | Ketua: {$namaKetua} (NIK: {$nikKetua})",
                            'report_date'       => $bastDate,
                            'user_and_location' => "Ketua: {$namaKetua} (Desa {$desa}, Kec. {$kecamatan})",
                            'rental_fee'        => 0.00,
                            'coordinate'        => $fg ? $fg->coordinate : null,
                            'status_verifikasi' => 'Terverifikasi',
                        ]);
                        $stats['laporan']++;
                    }
                }
            }

            if (!$isDryRun) {
                DB::commit();
            } else {
                DB::rollBack();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Gagal memproses berkas 2026: " . $e->getMessage());
        }

        return $stats;
    }

    protected function processFile2025(string $filePath, $program, $districts, $subdistricts, bool $isDryRun): array
    {
        if (!file_exists($filePath)) {
            $this->error("Berkas {$filePath} tidak ditemukan!");
            return ['total' => 0, 'bantuan' => 0, 'laporan' => 0];
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $stats = ['total' => 0, 'bantuan' => 0, 'laporan' => 0];

        DB::beginTransaction();
        try {
            for ($r = 2; $r <= $highestRow; $r++) {
                $no          = trim((string)$sheet->getCell("A{$r}")->getValue());
                $sumber      = trim((string)$sheet->getCell("B{$r}")->getValue());
                $tahun       = (int)trim((string)$sheet->getCell("C{$r}")->getValue()) ?: 2025;
                $praPasca    = trim((string)$sheet->getCell("D{$r}")->getValue());
                $jenisAlat   = trim((string)$sheet->getCell("E{$r}")->getValue());
                $unit        = (int)trim((string)$sheet->getCell("F{$r}")->getValue()) ?: 1;
                $merkType    = trim((string)$sheet->getCell("G{$r}")->getValue());
                $poktanType  = trim((string)$sheet->getCell("H{$r}")->getValue());
                $namaKelompok= trim((string)$sheet->getCell("I{$r}")->getValue());
                $namaKetua   = trim((string)$sheet->getCell("J{$r}")->getValue());
                $desa        = trim((string)$sheet->getCell("K{$r}")->getValue());
                $kecamatan   = trim((string)$sheet->getCell("L{$r}")->getValue());

                if (empty($namaKelompok) && empty($namaKetua)) {
                    continue;
                }

                $stats['total']++;

                // Resolve Wilayah & Kelompok Tani
                $district = $this->findDistrict($districts, $kecamatan);
                $subdistrict = $this->findSubdistrict($subdistricts, $desa, $district ? $district->id : null);
                $fg = $this->findOrCreateFarmerGroup($namaKelompok, $desa, $kecamatan, $subdistrict, $isDryRun);

                // Resolve Petani (Ketua / Penanggung Jawab)
                $farmer = $this->findOrCreateFarmer(null, $namaKetua, $fg, $desa, $kecamatan, $subdistrict, $isDryRun);

                if (!$isDryRun && $program && $farmer) {
                    // 1. Simpan ke data_helps
                    $dataHelp = DataHelper::firstOrCreate(
                        [
                            'farmer_id'  => $farmer->id,
                            'program_id' => $program->id,
                            'year'       => $tahun,
                            'unit'       => (string)$unit,
                        ],
                        [
                            'status'     => 'Selesai',
                            'satuan'     => 'Unit',
                            'koordinat'  => $fg ? $fg->coordinate : null,
                        ]
                    );
                    $stats['bantuan']++;

                    // 2. Simpan ke alsintan_reports
                    $fullName = trim($jenisAlat . ' ' . $merkType);
                    $existsReport = AlsintanReport::where('kelompok_tani', $namaKelompok)
                        ->where('alsintan_name', $fullName)
                        ->whereYear('start_date', $tahun)
                        ->first();

                    if (!$existsReport) {
                        AlsintanReport::create([
                            'bantuan_id'        => $dataHelp->id,
                            'alsintan_name'     => $fullName,
                            'kelompok_tani'     => $namaKelompok,
                            'kecamatan'         => $district ? $district->name : $kecamatan,
                            'desa'              => $subdistrict ? $subdistrict->name : $desa,
                            'start_date'        => "{$tahun}-01-01",
                            'end_date'          => "{$tahun}-12-31",
                            'total_area'        => 0.00,
                            'condition'         => 'Baik',
                            'maintenance_done'  => "Penyaluran Bantuan {$sumber} ({$praPasca})",
                            'description'       => "Sumber Dana: {$sumber} | Tahap: {$praPasca} | Jenis: {$jenisAlat} | Merk: {$merkType} | Ketua: {$namaKetua}",
                            'report_date'       => "{$tahun}-12-31",
                            'user_and_location' => "Ketua: {$namaKetua} (Desa {$desa}, Kec. {$kecamatan})",
                            'rental_fee'        => 0.00,
                            'coordinate'        => $fg ? $fg->coordinate : null,
                            'status_verifikasi' => 'Terverifikasi',
                        ]);
                        $stats['laporan']++;
                    }
                }
            }

            if (!$isDryRun) {
                DB::commit();
            } else {
                DB::rollBack();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Gagal memproses berkas 2023-2025: " . $e->getMessage());
        }

        return $stats;
    }

    protected function findDistrict($districts, string $kecamatan)
    {
        $clean = strtolower(trim(preg_replace('/^kec(\.|amatan)?\s+/i', '', $kecamatan)));
        return $districts->first(function ($d) use ($clean) {
            return strtolower(trim($d->name)) === $clean || strpos(strtolower(trim($d->name)), $clean) !== false;
        });
    }

    protected function findSubdistrict($subdistricts, string $desa, ?int $districtId)
    {
        $clean = strtolower(trim(preg_replace('/^(desa|kel(\.|urahan)?)\s+/i', '', $desa)));
        return $subdistricts->first(function ($s) use ($clean, $districtId) {
            $matchName = strtolower(trim($s->name)) === $clean || strpos(strtolower(trim($s->name)), $clean) !== false;
            if ($districtId) {
                return $matchName && $s->id_district == $districtId;
            }
            return $matchName;
        });
    }

    protected function findOrCreateFarmerGroup(string $namaKelompok, string $desa, string $kecamatan, $subdistrict, bool $isDryRun)
    {
        $cleanName = trim(preg_replace('/^(poktan|gapoktan|kelompok tani|gabungan kelompok tani)\s+/i', '', $namaKelompok));
        // normalisasi typo umum
        $cleanName = str_ireplace(['shinta', 'karyo'], ['sinta', 'karyo'], $cleanName);

        $query = FarmerGroup::query();
        if ($subdistrict) {
            $query->where('id_subdistrict', $subdistrict->id);
        }
        $fg = $query->where('name', 'like', "%{$cleanName}%")->first();

        if (!$fg) {
            // Coba tanpa filter subdistrict
            $fg = FarmerGroup::where('name', 'like', "%{$cleanName}%")->first();
        }

        if (!$fg && !$isDryRun) {
            // Buat record kelompok tani baru / instansi BPP jika belum terdaftar
            $subdistrictId = $subdistrict ? $subdistrict->id : 1; // default fallback
            $fg = FarmerGroup::create([
                'name'           => $namaKelompok,
                'gapoktan'       => stripos($namaKelompok, 'gapoktan') !== false ? $namaKelompok : null,
                'id_subdistrict' => $subdistrictId,
                'subsektor'      => stripos($namaKelompok, 'bpp') !== false ? 'Brigade Alsintan Dinas' : 'Tanaman Pangan',
                'address'        => "{$desa}, Kec. {$kecamatan}",
                'coordinate'     => null,
            ]);
        }

        return $fg;
    }

    protected function findOrCreateFarmer(?string $nik, string $namaKetua, $fg, string $desa, string $kecamatan, $subdistrict, bool $isDryRun)
    {
        $cleanNik = $nik ? preg_replace('/\D/', '', $nik) : null;
        $farmer = null;

        if ($cleanNik && strlen($cleanNik) >= 15) {
            $farmer = Farmer::where('nik', $cleanNik)->first();
        }

        if (!$farmer && !empty($namaKetua)) {
            $cleanKetua = strtolower(trim(preg_replace('/\b(s\.?pt|s\.?p|s\.?agr|m\.?tr\.?p)\b/i', '', $namaKetua)));
            $cleanKetua = trim(preg_replace('/[^a-zA-Z\s]/', '', $cleanKetua));

            if ($fg) {
                $farmer = Farmer::where('farmer_group_id', $fg->id)
                    ->whereRaw('LOWER(name) LIKE ?', ["%{$cleanKetua}%"])
                    ->first();
            }

            if (!$farmer && $subdistrict) {
                $farmer = Farmer::where('id_subdistrict', $subdistrict->id)
                    ->whereRaw('LOWER(name) LIKE ?', ["%{$cleanKetua}%"])
                    ->first();
            }
        }

        if (!$farmer && !$isDryRun) {
            $subdistrictId = $subdistrict ? $subdistrict->id : ($fg ? $fg->id_subdistrict : 1);
            $fgId = $fg ? $fg->id : null;
            $fgName = $fg ? $fg->name : 'Kelompok Alsintan';

            // Generate NIK jika belum ada (3510 + 6 digit kelompok + 4 digit acak)
            $placeholderNik = $cleanNik ?: ('3510' . str_pad($fgId ?: 1, 6, '0', STR_PAD_LEFT) . rand(1000, 9999));

            // Pastikan NIK unik
            while (Farmer::where('nik', $placeholderNik)->exists()) {
                $placeholderNik = '3510' . str_pad($fgId ?: 1, 6, '0', STR_PAD_LEFT) . rand(1000, 9999);
            }

            $farmer = Farmer::create([
                'name'            => !empty($namaKetua) ? $namaKetua : ("Ketua {$fgName}"),
                'nik'             => $placeholderNik,
                'farmer_group_id' => $fgId,
                'farmer_group'    => $fgName,
                'id_subdistrict'  => $subdistrictId,
                'land_area'       => 0.0,
                'desil'           => 1,
                'address'         => "{$desa}, Kec. {$kecamatan}",
                'subsektor'       => 'Tanaman Pangan',
            ]);
        }

        return $farmer;
    }

    protected function parseIndonesianDate($tglStr, $blnStr, $thnStr): string
    {
        $wordMap = [
            'satu' => 1, 'dua' => 2, 'tiga' => 3, 'empat' => 4, 'lima' => 5,
            'enam' => 6, 'tujuh' => 7, 'delapan' => 8, 'sembilan' => 9, 'sepuluh' => 10,
            'sebelas' => 11, 'dua belas' => 12, 'tiga belas' => 13, 'empat belas' => 14,
            'lima belas' => 15, 'enam belas' => 16, 'tujuh belas' => 17, 'delapan belas' => 18,
            'sembilan belas' => 19, 'dua puluh' => 20, 'dua puluh satu' => 21,
            'dua puluh dua' => 22, 'dua puluh tiga' => 23, 'dua puluh empat' => 24,
            'dua puluh lima' => 25, 'dua puluh enam' => 26, 'dua puluh tujuh' => 27,
            'dua puluh delapan' => 28, 'dua puluh sembilan' => 29, 'tiga puluh' => 30,
            'tiga puluh satu' => 31
        ];

        $bulanMap = [
            'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6,
            'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12
        ];

        $tglClean = strtolower(trim((string)$tglStr));
        $blnClean = strtolower(trim((string)$blnStr));
        $thnClean = strtolower(trim((string)$thnStr));

        $day = is_numeric($tglClean) ? (int)$tglClean : ($wordMap[$tglClean] ?? 1);
        $month = is_numeric($blnClean) ? (int)$blnClean : ($bulanMap[$blnClean] ?? 1);
        $year = 2026;
        if (strpos($thnClean, 'dua puluh lima') !== false) {
            $year = 2025;
        } elseif (is_numeric($thnClean) && (int)$thnClean > 2000) {
            $year = (int)$thnClean;
        }

        return sprintf("%04d-%02d-%02d", $year, $month, $day);
    }
}
