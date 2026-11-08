<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\District;
use App\Models\Subdistrict;
use ZipArchive;
use DateTime;

class ImportLttOptCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:ltt-opt {--ltt-path= : Path to LTT_2026.xlsx} {--opt-path= : Path to OPT_BWI.xlsx} {--truncate : Truncate tables before importing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import dataset LTT (Luas Tambah Tanam) dan OPT (Organisme Pengganggu Tumbuhan) dari Excel ke Database dengan Scoped Matching Wilayah';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $defaultLtt = 'D:\\laragon\\OTHER\\DATA LTT DAN OPT\\LTT_2026.xlsx';
        $defaultOpt = 'D:\\laragon\\OTHER\\DATA LTT DAN OPT\\OPT_BWI.xlsx';

        $lttPath = $this->option('ltt-path') ?: $defaultLtt;
        $optPath = $this->option('opt-path') ?: $defaultOpt;
        $truncate = $this->option('truncate');

        $this->info("==================================================");
        $this->info("  SINORMATANI - IMPOR DATA LTT DAN OPT BANYUWANGI ");
        $this->info("==================================================");

        // 1. Build District Map
        $districtMap = [];
        foreach (District::all() as $d) {
            $districtMap[strtolower(trim($d->name))] = $d->id;
        }
        // Handle common Excel typo
        $districtMap['sehmu'] = $districtMap['sempu'] ?? null;
        $districtMap['semhu'] = $districtMap['sempu'] ?? null;

        // 2. Build Scoped Subdistrict Map (district_id + '_' + normalized_desa)
        // This prevents cross-linking duplicate village names like Watukebo (Wongsorejo vs Blimbingsari),
        // Karangrejo (Banyuwangi vs Blimbingsari), and Tamansari (Tegalsari vs Licin).
        $scopedSubdistrictMap = [];
        $subdistricts = Subdistrict::all();

        foreach ($subdistricts as $s) {
            $norm = $this->normalizeName($s->name);
            $scopedSubdistrictMap[$s->id_district . '_' . $norm] = $s->id;

            // Handle common vowel/spelling variations in Banyuwangi
            if (str_contains($norm, 'kebonrejo')) {
                $scopedSubdistrictMap[$s->id_district . '_' . str_replace('kebonrejo', 'kebunrejo', $norm)] = $s->id;
            }
            if (str_contains($norm, 'ringintelu')) {
                $scopedSubdistrictMap[$s->id_district . '_' . 'wringintelu'] = $s->id;
            }
        }

        $rogojampiId = $districtMap['rogojampi'] ?? null;
        $blimbingsariId = $districtMap['blimbingsari'] ?? null;

        $this->info("Data Wilayah Termuat: " . count($districtMap) . " Kecamatan, " . count($subdistricts) . " Desa/Kelurahan.");
        $this->info("Peta Relasi Wilayah Terverifikasi (Scoped District-Subdistrict Active).");

        if ($truncate) {
            $this->warn("Mengosongkan tabel ltt_reports dan opt_reports...");
            DB::table('ltt_reports')->truncate();
            DB::table('opt_reports')->truncate();
            $this->info("Tabel berhasil dikosongkan.");
        }

        // 1. IMPORT LTT
        if (file_exists($lttPath)) {
            $this->info("\n[1/2] Memproses Impor Data LTT dari: {$lttPath} ...");
            $this->importLtt($lttPath, $districtMap);
        } else {
            $this->error("File LTT tidak ditemukan di: {$lttPath}");
        }

        // 2. IMPORT OPT
        if (file_exists($optPath)) {
            $this->info("\n[2/2] Memproses Impor Data OPT dari: {$optPath} ...");
            $this->importOpt($optPath, $districtMap, $scopedSubdistrictMap, $rogojampiId, $blimbingsariId);
        } else {
            $this->error("File OPT tidak ditemukan di: {$optPath}");
        }

        $totalLtt = DB::table('ltt_reports')->count();
        $totalOpt = DB::table('opt_reports')->count();

        $this->info("\n==================================================");
        $this->info("  PROSES IMPOR BERHASIL SELESAI!");
        $this->info("  Total Record di tabel ltt_reports : " . number_format($totalLtt));
        $this->info("  Total Record di tabel opt_reports : " . number_format($totalOpt));
        $this->info("==================================================");

        return 0;
    }

    /**
     * Fast XML Stream Import for LTT
     */
    private function importLtt(string $filePath, array $districtMap): void
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            $this->error("Gagal membuka file zip Excel LTT.");
            return;
        }

        $sharedStrings = $this->loadSharedStrings($zip);
        $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();

        $batch = [];
        $batchSize = 1000;
        $totalImported = 0;
        $now = now();

        $bar = $this->output->createProgressBar(13800);
        $bar->start();

        foreach ($xml->sheetData->row as $row) {
            $cols = $this->extractRowColumns($row, $sharedStrings);

            $kecamatan = trim($cols['A'] ?? '');
            if (empty($kecamatan) || strtolower($kecamatan) === 'kecamatan') {
                continue; // Skip header or empty
            }

            $komoditi = trim($cols['B'] ?? '');
            $rawDate = $cols['C'] ?? '';
            $luasTanam = (float)($cols['D'] ?? 0);

            // Convert Excel serial date
            if (is_numeric($rawDate)) {
                $dt = (new DateTime('1899-12-30'))->modify("+" . round((float)$rawDate) . " days");
            } else {
                $dt = new DateTime($rawDate ?: 'now');
            }

            $periodeBulan = $dt->format('Y-m-d');
            $tahun = (int)$dt->format('Y');
            $bulan = (int)$dt->format('n');

            $districtId = $districtMap[strtolower($kecamatan)] ?? null;

            $batch[] = [
                'district_id' => $districtId,
                'kecamatan' => $kecamatan,
                'komoditi' => $komoditi,
                'periode_bulan' => $periodeBulan,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'luas_tanam_ha' => $luasTanam,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= $batchSize) {
                DB::table('ltt_reports')->insert($batch);
                $totalImported += count($batch);
                $bar->advance(count($batch));
                $batch = [];
            }
        }

        if (!empty($batch)) {
            DB::table('ltt_reports')->insert($batch);
            $totalImported += count($batch);
            $bar->advance(count($batch));
        }

        $bar->finish();
        $this->info("\n  -> Berhasil mengimpor " . number_format($totalImported) . " baris data LTT.");
    }

    /**
     * Fast XML Stream Import for OPT with Scoped Subdistricts
     */
    private function importOpt(string $filePath, array $districtMap, array $scopedSubdistrictMap, ?int $rogojampiId, ?int $blimbingsariId): void
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            $this->error("Gagal membuka file zip Excel OPT.");
            return;
        }

        $sharedStrings = $this->loadSharedStrings($zip);
        $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();

        $batch = [];
        $batchSize = 1000;
        $totalImported = 0;
        $now = now();

        $bar = $this->output->createProgressBar(17526);
        $bar->start();

        foreach ($xml->sheetData->row as $row) {
            $cols = $this->extractRowColumns($row, $sharedStrings);

            $rawTahun = trim($cols['A'] ?? '');
            if (empty($rawTahun) || strtolower($rawTahun) === 'tahun') {
                continue; // Skip header
            }

            $tahun = (int)round((float)$rawTahun);
            $bulan = (int)round((float)($cols['B'] ?? 1));
            $periode = (int)round((float)($cols['C'] ?? 1));
            $musimTanam = $this->cleanString($cols['D'] ?? '');
            $kabupaten = $this->cleanString($cols['E'] ?? 'Banyuwangi') ?: 'Banyuwangi';
            $kecamatan = $this->cleanString($cols['F'] ?? '');
            $desa = $this->cleanString($cols['G'] ?? '');
            $komoditas = $this->cleanString($cols['H'] ?? '');
            $varietas = $this->cleanString($cols['I'] ?? '');
            $umurHst = (int)round((float)($cols['J'] ?? 0));
            $luasTanam = (float)($cols['K'] ?? 0);
            $opt = $this->cleanString($cols['L'] ?? '');
            $ltsr = (float)($cols['M'] ?? 0);
            $ltss = (float)($cols['N'] ?? 0);
            $ltsb = (float)($cols['O'] ?? 0);
            $ltsp = (float)($cols['P'] ?? 0);
            $ltsj = (float)($cols['Q'] ?? 0);
            $kimia = (float)($cols['R'] ?? 0);
            $hayati = (float)($cols['S'] ?? 0);
            $eradikasi = (float)($cols['T'] ?? 0);
            $caraLain = (float)($cols['U'] ?? 0);
            $jumlahPengendali = (float)($cols['V'] ?? 0);

            // 1. Resolve District ID
            $kecNorm = strtolower($kecamatan);
            $districtId = $districtMap[$kecNorm] ?? null;

            // 2. Resolve Subdistrict ID strictly scoped to District ID
            $subdistrictId = null;
            if ($desa) {
                $desaNorm = $this->normalizeName($desa);

                // A. Direct scoped lookup in same district
                if ($districtId && isset($scopedSubdistrictMap[$districtId . '_' . $desaNorm])) {
                    $subdistrictId = $scopedSubdistrictMap[$districtId . '_' . $desaNorm];
                }
                // B. Historical pemekaran Rogojampi -> Blimbingsari (e.g. 2017 data recorded under Rogojampi)
                elseif ($districtId == $rogojampiId && $blimbingsariId && isset($scopedSubdistrictMap[$blimbingsariId . '_' . $desaNorm])) {
                    $subdistrictId = $scopedSubdistrictMap[$blimbingsariId . '_' . $desaNorm];
                }
                // C. Blimbingsari -> Rogojampi reciprocal
                elseif ($districtId == $blimbingsariId && $rogojampiId && isset($scopedSubdistrictMap[$rogojampiId . '_' . $desaNorm])) {
                    $subdistrictId = $scopedSubdistrictMap[$rogojampiId . '_' . $desaNorm];
                }
            }

            $batch[] = [
                'district_id' => $districtId,
                'subdistrict_id' => $subdistrictId,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'periode' => $periode,
                'musim_tanam' => $musimTanam,
                'kabupaten' => $kabupaten,
                'kecamatan' => $kecamatan,
                'desa' => $desa,
                'komoditas' => $komoditas,
                'varietas' => $varietas,
                'umur_hst' => $umurHst,
                'luas_tanam' => $luasTanam,
                'opt' => $opt,
                'ltsr' => $ltsr,
                'ltss' => $ltss,
                'ltsb' => $ltsb,
                'ltsp' => $ltsp,
                'ltsj' => $ltsj,
                'kimia' => $kimia,
                'hayati' => $hayati,
                'eradikasi' => $eradikasi,
                'cara_lain' => $caraLain,
                'jumlah_pengendali' => $jumlahPengendali,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= $batchSize) {
                DB::table('opt_reports')->insert($batch);
                $totalImported += count($batch);
                $bar->advance(count($batch));
                $batch = [];
            }
        }

        if (!empty($batch)) {
            DB::table('opt_reports')->insert($batch);
            $totalImported += count($batch);
            $bar->advance(count($batch));
        }

        $bar->finish();
        $this->info("\n  -> Berhasil mengimpor " . number_format($totalImported) . " baris data OPT.");
    }

    private function loadSharedStrings(ZipArchive $zip): array
    {
        $sharedStrings = [];
        if (($xmlIndex = $zip->locateName('xl/sharedStrings.xml')) !== false) {
            $xml = simplexml_load_string($zip->getFromIndex($xmlIndex));
            foreach ($xml->si as $si) {
                $sharedStrings[] = (string)($si->t ?? ($si->r ? implode('', array_map(fn($r) => (string)$r->t, iterator_to_array($si->r))) : ''));
            }
        }
        return $sharedStrings;
    }

    private function extractRowColumns($row, array $sharedStrings): array
    {
        $cols = [];
        foreach ($row->c as $c) {
            $attr = $c->attributes();
            $t = (string)($attr['t'] ?? '');
            $r = (string)$attr['r'];
            $colLetter = preg_replace('/[0-9]/', '', $r);
            $v = (string)$c->v;
            $val = ($t === 's') ? ($sharedStrings[(int)$v] ?? $v) : $v;
            $cols[$colLetter] = $val;
        }
        return $cols;
    }

    private function normalizeName(?string $name): string
    {
        if (!$name) return '';
        $s = strtolower(trim($name));
        // Fix known transcription/OCR anomalies where 'mp' was rendered as 'mh' (e.g. TaMHo -> Tampo, PlaMHangrejo -> Plampangrejo)
        $s = str_replace('mh', 'mp', $s);
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    private function cleanString(?string $str): ?string
    {
        if ($str === null) return null;
        $s = trim($str);
        if ($s === '-' || $s === '0.0' || $s === '') {
            return null;
        }
        return $s;
    }
}
