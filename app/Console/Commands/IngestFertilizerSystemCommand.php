<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\RetailKiosk;
use App\Models\Subdistrict;

class IngestFertilizerSystemCommand extends Command
{
    protected $signature = 'sinorma:ingest-fertilizer-system
                            {--kiosks : Ingest master pengecer resmi}
                            {--erdkk-2025 : Ingest usulan e-RDKK 2025}
                            {--erdkk-2026 : Ingest usulan e-RDKK 2026}
                            {--everval-2025 : Ingest penebusan e-VerVal 2025}
                            {--everval-2026 : Ingest penebusan e-VerVal 2026}
                            {--all : Ingest seluruh data end-to-end}';

    protected $description = 'Ingest sistem pupuk bersubsidi: Kios, Usulan e-RDKK 2025/2026, dan Penebusan e-VerVal 2025/2026';

    protected array $subMap = [];
    protected array $flatSubMap = [];
    protected array $subCentroids = [];
    protected array $farmerNikMap = [];
    protected array $groupMap = [];

    public function handle()
    {
        ini_set('memory_limit', '2048M');
        set_time_limit(0);

        $doAll = $this->option('all') || (!$this->option('kiosks') && !$this->option('erdkk-2025') && !$this->option('erdkk-2026') && !$this->option('everval-2025') && !$this->option('everval-2026'));

        $this->info('Memuat kamus referensi (Subdistricts, Farmers, Groups)...');
        $this->loadDictionaries();

        if ($doAll || $this->option('kiosks')) {
            $this->info('1. Mengingest Master Kios Pengecer Resmi PIHC...');
            $this->ingestKiosks();
        }

        if ($doAll || $this->option('erdkk-2025')) {
            $this->info('2. Mengingest Usulan e-RDKK 2025...');
            $this->ingestErdkk2025();
        }

        if ($doAll || $this->option('erdkk-2026')) {
            $this->info('3. Mengingest Usulan e-RDKK 2026 (Enrich Kuota MT1-MT3)...');
            $this->ingestErdkk2026();
        }

        if ($doAll || $this->option('everval-2025')) {
            $this->info('4. Mengingest Realisasi Penebusan e-VerVal 2025...');
            $this->ingestEverval(2025);
        }

        if ($doAll || $this->option('everval-2026')) {
            $this->info('5. Mengingest Realisasi Penebusan e-VerVal 2026...');
            $this->ingestEverval(2026);
        }

        $this->info('Seluruh proses ingestion pupuk bersubsidi selesai!');
        return 0;
    }

    protected function loadDictionaries(): void
    {
        // Subdistricts
        $subs = DB::table('subdistricts as s')
            ->join('districts as d', 'd.id', '=', 's.id_district')
            ->select('s.id as sub_id', 's.name as sub_name', 'd.id as dist_id', 'd.name as dist_name', 's.coordinate')
            ->get();

        foreach ($subs as $s) {
            $k = strtoupper(trim($s->dist_name));
            $d = strtoupper(trim($s->sub_name));
            $this->subMap[$k][$d] = ['sub_id' => $s->sub_id, 'dist_id' => $s->dist_id];
            $this->flatSubMap[$d] = ['sub_id' => $s->sub_id, 'dist_id' => $s->dist_id];
            $this->subCentroids[$s->sub_id] = $s->coordinate ?: '-8.2192, 114.3692';
        }

        // Groups: [subId_name] => id
        $groups = DB::table('farmer_groups')->select('id', 'name', 'id_subdistrict')->get();
        foreach ($groups as $g) {
            $clean = strtoupper(trim($g->name));
            $this->groupMap[$g->id_subdistrict . '_' . $clean] = $g->id;
            if (!isset($this->groupMap[$clean])) {
                $this->groupMap[$clean] = $g->id;
            }
        }

        // Farmers: [nik] => id
        $farmers = DB::select('SELECT id, nik FROM farmers');
        foreach ($farmers as $f) {
            $this->farmerNikMap[(string) trim($f->nik)] = $f->id;
        }
        $this->info('   Tercatat ' . count($this->farmerNikMap) . ' petani unik di master.');
    }

    protected function ingestKiosks(): void
    {
        $csvPath = '/Users/cloud4rozen/Documents/SINORMATANI/DATA/MASTER_PENGECER_ERDKK_2026-11-16.csv';
        if (!file_exists($csvPath)) {
            $this->error('File master pengecer tidak ditemukan!');
            return;
        }

        $f = fopen($csvPath, 'r');
        $h = fgetcsv($f);

        $inserted = 0;
        $batch = [];

        while (($row = fgetcsv($f)) !== false) {
            $code = trim($row[0] ?? '');
            if ($code === '' || !str_starts_with($code, 'RT')) continue;

            $name = trim($row[1] ?? '');
            $desa = strtoupper(trim($row[3] ?? ''));
            $kec = strtoupper(trim($row[4] ?? ''));

            $subInfo = $this->subMap[$kec][$desa] ?? ($this->flatSubMap[$desa] ?? null);
            $subId = $subInfo ? $subInfo['sub_id'] : null;
            $distId = $subInfo ? $subInfo['dist_id'] : null;
            $coord = $subId ? ($this->subCentroids[$subId] ?? null) : null;

            $batch[$code] = [
                'code' => $code,
                'name' => $name,
                'id_district' => $distId,
                'id_subdistrict' => $subId,
                'coordinate' => $coord,
                'distributor' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) >= 1000) {
                DB::table('retail_kiosks')->upsert(array_values($batch), ['code'], ['name', 'id_district', 'id_subdistrict', 'coordinate', 'updated_at']);
                $inserted += count($batch);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            DB::table('retail_kiosks')->upsert(array_values($batch), ['code'], ['name', 'id_district', 'id_subdistrict', 'coordinate', 'updated_at']);
            $inserted += count($batch);
        }
        fclose($f);

        $this->info("   Total kios resmi terdaftar: {$inserted}");
    }

    protected function ingestErdkk2025(): void
    {
        $csvPath = '/Users/cloud4rozen/Documents/SINORMATANI/DATA/erdkk 2025.csv';
        if (!file_exists($csvPath)) {
            $this->error('File erdkk 2025.csv tidak ditemukan!');
            return;
        }

        $f = fopen($csvPath, 'r');
        $header = fgetcsv($f);

        $batchFarmers = [];
        $batchAllocs = [];
        $totalRows = 0;
        $newFarmers = 0;

        while (($row = fgetcsv($f)) !== false) {
            $totalRows++;
            $nik = (string) trim($row[11] ?? '');
            if ($nik === '' || strlen($nik) !== 16 || !ctype_digit($nik)) continue;

            $farmerName = trim($row[10] ?? '');
            $desa = strtoupper(trim($row[2] ?? ''));
            $kec = strtoupper(trim($row[4] ?? ''));
            $subInfo = $this->subMap[$kec][$desa] ?? ($this->flatSubMap[$desa] ?? null);
            $subId = $subInfo ? $subInfo['sub_id'] : 4;

            $grpName = trim($row[9] ?? '');
            $cleanGrp = strtoupper($grpName);
            $groupId = $this->groupMap[$subId . '_' . $cleanGrp] ?? ($this->groupMap[$cleanGrp] ?? null);

            if (!$groupId && $grpName !== '') {
                $groupId = DB::table('farmer_groups')->insertGetId([
                    'id_subdistrict' => $subId,
                    'name' => $grpName,
                    'subsektor' => trim($row[17] ?? 'TANAMAN PANGAN'),
                    'coordinate' => $this->subCentroids[$subId] ?? '-8.2192, 114.3692',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->groupMap[$subId . '_' . $cleanGrp] = $groupId;
            }

            // Check if farmer exists in master
            $farmerId = $this->farmerNikMap[$nik] ?? null;
            $luasTotal = (float) str_replace(',', '.', trim($row[18] ?? '0'));
            if (!$farmerId) {
                $desil = is_numeric(trim($row[12] ?? '')) ? (int) trim($row[12]) : null;
                $farmerId = DB::table('farmers')->insertGetId([
                    'nik' => $nik,
                    'name' => $farmerName,
                    'farmer_group_id' => $groupId,
                    'farmer_group' => $grpName,
                    'id_subdistrict' => $subId,
                    'land_area' => $luasTotal,
                    'total_land_area' => $luasTotal,
                    'subsektor' => trim($row[17] ?? 'TANAMAN PANGAN'),
                    'desil' => $desil,
                    'address' => trim($row[16] ?? '') ?: $desa,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->farmerNikMap[$nik] = $farmerId;
                $newFarmers++;
            }

            // Allocation Kuota MT1, MT2, MT3
            $kioskCode = trim($row[6] ?? '');
            $kioskName = trim($row[7] ?? '');
            $subsektor = trim($row[17] ?? 'TANAMAN PANGAN');

            $mt1_luas = (float) str_replace(',', '.', trim($row[20] ?? '0'));
            $mt1_urea = (float) str_replace(',', '.', trim($row[21] ?? '0'));
            $mt1_npk  = (float) str_replace(',', '.', trim($row[22] ?? '0'));
            $mt1_npkf = (float) str_replace(',', '.', trim($row[23] ?? '0'));
            $mt1_org  = (float) str_replace(',', '.', trim($row[24] ?? '0'));
            $mt1_za   = (float) str_replace(',', '.', trim($row[25] ?? '0'));

            $mt2_luas = (float) str_replace(',', '.', trim($row[27] ?? '0'));
            $mt2_urea = (float) str_replace(',', '.', trim($row[28] ?? '0'));
            $mt2_npk  = (float) str_replace(',', '.', trim($row[29] ?? '0'));
            $mt2_npkf = (float) str_replace(',', '.', trim($row[30] ?? '0'));
            $mt2_org  = (float) str_replace(',', '.', trim($row[31] ?? '0'));
            $mt2_za   = (float) str_replace(',', '.', trim($row[32] ?? '0'));

            $mt3_luas = (float) str_replace(',', '.', trim($row[34] ?? '0'));
            $mt3_urea = (float) str_replace(',', '.', trim($row[35] ?? '0'));
            $mt3_npk  = (float) str_replace(',', '.', trim($row[36] ?? '0'));
            $mt3_npkf = (float) str_replace(',', '.', trim($row[37] ?? '0'));
            $mt3_org  = (float) str_replace(',', '.', trim($row[38] ?? '0'));
            $mt3_za   = (float) str_replace(',', '.', trim($row[39] ?? '0'));

            $totUrea = $mt1_urea + $mt2_urea + $mt3_urea;
            $totNpk  = $mt1_npk  + $mt2_npk  + $mt3_npk;
            $totOrg  = $mt1_org  + $mt2_org  + $mt3_org;
            $totZa   = $mt1_za   + $mt2_za   + $mt3_za;

            $batchAllocs[] = [
                'farmer_id' => $farmerId,
                'farmer_group_id' => $groupId,
                'year' => 2025,
                'farmer_group_name' => $grpName,
                'kiosk_code' => $kioskCode,
                'kiosk_name' => $kioskName,
                'subsektor' => $subsektor,
                'land_area' => (float) str_replace(',', '.', trim($row[18] ?? '0')),
                'is_subsidized' => 1,
                'komoditas_mt1' => trim($row[19] ?? '') ?: null,
                'luas_mt1' => $mt1_luas, 'urea_mt1' => $mt1_urea, 'npk_mt1' => $mt1_npk, 'npk_formula_mt1' => $mt1_npkf, 'organik_mt1' => $mt1_org, 'za_mt1' => $mt1_za,
                'komoditas_mt2' => trim($row[26] ?? '') ?: null,
                'luas_mt2' => $mt2_luas, 'urea_mt2' => $mt2_urea, 'npk_mt2' => $mt2_npk, 'npk_formula_mt2' => $mt2_npkf, 'organik_mt2' => $mt2_org, 'za_mt2' => $mt2_za,
                'komoditas_mt3' => trim($row[33] ?? '') ?: null,
                'luas_mt3' => $mt3_luas, 'urea_mt3' => $mt3_urea, 'npk_mt3' => $mt3_npk, 'npk_formula_mt3' => $mt3_npkf, 'organik_mt3' => $mt3_org, 'za_mt3' => $mt3_za,
                'total_urea' => $totUrea, 'total_npk' => $totNpk, 'total_organik' => $totOrg, 'total_za' => $totZa,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batchAllocs) >= 1000) {
                DB::table('farmer_allocations')->insert($batchAllocs);
                $batchAllocs = [];
                if ($totalRows % 20000 === 0) {
                    $this->info("   Proses e-RDKK 2025: {$totalRows} baris...");
                }
            }
        }
        if (!empty($batchAllocs)) {
            DB::table('farmer_allocations')->insert($batchAllocs);
        }
        fclose($f);

        $this->info("   Selesai e-RDKK 2025: Total {$totalRows} baris, {$newFarmers} petani baru ditambahkan.");
    }

    protected function ingestErdkk2026(): void
    {
        $csv2026 = '/tmp/erdkk_2026_extracted.csv';
        if (!file_exists($csv2026)) {
            $this->info('   Mengekstrak erdkk 2026.xlsx ke CSV streaming...');
            exec('python3 -c "
import zipfile, xml.etree.ElementTree as ET, csv

path = \'/Users/cloud4rozen/Documents/SINORMATANI/DATA/erdkk 2026.xlsx\'
with zipfile.ZipFile(path, \'r\') as z:
    shared_strings = []
    if \'xl/sharedStrings.xml\' in z.namelist():
        tree = ET.parse(z.open(\'xl/sharedStrings.xml\'))
        for elem in tree.iter(\'{http://schemas.openxmlformats.org/spreadsheetml/2006/main}si\'):
            shared_strings.append(\'\'.join(elem.itertext()))
            
    sheet_tree = ET.iterparse(z.open(\'xl/worksheets/sheet1.xml\'), events=(\'end\',))
    with open(\'/tmp/erdkk_2026_extracted.csv\', \'w\', newline=\'\', encoding=\'utf-8\') as out:
        writer = csv.writer(out)
        for event, elem in sheet_tree:
            if elem.tag.endswith(\'row\'):
                row_data = [\'\'] * 40
                for cell in elem:
                    ref = cell.attrib.get(\'r\', \'\')
                    col_letters = \'\'.join([c for c in ref if c.isalpha()])
                    # convert col letters to 0-based index
                    idx = 0
                    for char in col_letters:
                        idx = idx * 26 + (ord(char.upper()) - ord(\'A\') + 1)
                    idx -= 1
                    
                    cell_type = cell.attrib.get(\'t\')
                    v = cell.find(\'{http://schemas.openxmlformats.org/spreadsheetml/2006/main}v\')
                    val = v.text if v is not None else \'\'
                    if cell_type == \'s\' and val.isdigit():
                        val = shared_strings[int(val)]
                    if idx < 40:
                        row_data[idx] = val
                elem.clear()
                writer.writerow(row_data)
"');
        }

        $f = fopen($csv2026, 'r');
        $header = fgetcsv($f);

        $totalRows = 0;
        $batchAllocs = [];

        // Hapus alokasi lama 2026 yang kuotanya kosong agar digantikan oleh alokasi 2026 resmi yang berkuota lengkap
        $this->info('   Menghapus alokasi 2026 parsial lama untuk diganti dengan data usulan 2026 resmi berkuota...');
        DB::table('farmer_allocations')->where('year', 2026)->where('is_subsidized', 1)->delete();

        while (($row = fgetcsv($f)) !== false) {
            $totalRows++;
            $nik = (string) trim($row[11] ?? '');
            if ($nik === '' || strlen($nik) !== 16 || !ctype_digit($nik)) continue;

            $farmerName = trim($row[10] ?? '');
            $desa = strtoupper(trim($row[2] ?? ''));
            $kec = strtoupper(trim($row[4] ?? ''));
            $subInfo = $this->subMap[$kec][$desa] ?? ($this->flatSubMap[$desa] ?? null);
            $subId = $subInfo ? $subInfo['sub_id'] : 4;

            $grpName = trim($row[9] ?? '');
            $cleanGrp = strtoupper($grpName);
            $groupId = $this->groupMap[$subId . '_' . $cleanGrp] ?? ($this->groupMap[$cleanGrp] ?? null);

            $farmerId = $this->farmerNikMap[$nik] ?? null;
            $luasTotal = (float) str_replace(',', '.', trim($row[18] ?? '0'));
            if (!$farmerId) {
                $desil = is_numeric(trim($row[12] ?? '')) ? (int) trim($row[12]) : null;
                $farmerId = DB::table('farmers')->insertGetId([
                    'nik' => $nik,
                    'name' => $farmerName,
                    'farmer_group_id' => $groupId,
                    'farmer_group' => $grpName,
                    'id_subdistrict' => $subId,
                    'land_area' => $luasTotal,
                    'total_land_area' => $luasTotal,
                    'subsektor' => trim($row[17] ?? 'TANAMAN PANGAN'),
                    'desil' => $desil,
                    'address' => trim($row[16] ?? '') ?: $desa,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->farmerNikMap[$nik] = $farmerId;
            }

            $kioskCode = trim($row[6] ?? '');
            $kioskName = trim($row[7] ?? '');
            $subsektor = trim($row[17] ?? 'TANAMAN PANGAN');

            $mt1_luas = (float) str_replace(',', '.', trim($row[20] ?? '0'));
            $mt1_urea = (float) str_replace(',', '.', trim($row[21] ?? '0'));
            $mt1_npk  = (float) str_replace(',', '.', trim($row[22] ?? '0'));
            $mt1_npkf = (float) str_replace(',', '.', trim($row[23] ?? '0'));
            $mt1_org  = (float) str_replace(',', '.', trim($row[24] ?? '0'));
            $mt1_za   = (float) str_replace(',', '.', trim($row[25] ?? '0'));

            $mt2_luas = (float) str_replace(',', '.', trim($row[27] ?? '0'));
            $mt2_urea = (float) str_replace(',', '.', trim($row[28] ?? '0'));
            $mt2_npk  = (float) str_replace(',', '.', trim($row[29] ?? '0'));
            $mt2_npkf = (float) str_replace(',', '.', trim($row[30] ?? '0'));
            $mt2_org  = (float) str_replace(',', '.', trim($row[31] ?? '0'));
            $mt2_za   = (float) str_replace(',', '.', trim($row[32] ?? '0'));

            $mt3_luas = (float) str_replace(',', '.', trim($row[34] ?? '0'));
            $mt3_urea = (float) str_replace(',', '.', trim($row[35] ?? '0'));
            $mt3_npk  = (float) str_replace(',', '.', trim($row[36] ?? '0'));
            $mt3_npkf = (float) str_replace(',', '.', trim($row[37] ?? '0'));
            $mt3_org  = (float) str_replace(',', '.', trim($row[38] ?? '0'));
            $mt3_za   = (float) str_replace(',', '.', trim($row[39] ?? '0'));

            $totUrea = $mt1_urea + $mt2_urea + $mt3_urea;
            $totNpk  = $mt1_npk  + $mt2_npk  + $mt3_npk;
            $totOrg  = $mt1_org  + $mt2_org  + $mt3_org;
            $totZa   = $mt1_za   + $mt2_za   + $mt3_za;

            $batchAllocs[] = [
                'farmer_id' => $farmerId,
                'farmer_group_id' => $groupId,
                'year' => 2026,
                'farmer_group_name' => $grpName,
                'kiosk_code' => $kioskCode,
                'kiosk_name' => $kioskName,
                'subsektor' => $subsektor,
                'land_area' => (float) str_replace(',', '.', trim($row[18] ?? '0')),
                'is_subsidized' => 1,
                'komoditas_mt1' => trim($row[19] ?? '') ?: null,
                'luas_mt1' => $mt1_luas, 'urea_mt1' => $mt1_urea, 'npk_mt1' => $mt1_npk, 'npk_formula_mt1' => $mt1_npkf, 'organik_mt1' => $mt1_org, 'za_mt1' => $mt1_za,
                'komoditas_mt2' => trim($row[26] ?? '') ?: null,
                'luas_mt2' => $mt2_luas, 'urea_mt2' => $mt2_urea, 'npk_mt2' => $mt2_npk, 'npk_formula_mt2' => $mt2_npkf, 'organik_mt2' => $mt2_org, 'za_mt2' => $mt2_za,
                'komoditas_mt3' => trim($row[33] ?? '') ?: null,
                'luas_mt3' => $mt3_luas, 'urea_mt3' => $mt3_urea, 'npk_mt3' => $mt3_npk, 'npk_formula_mt3' => $mt3_npkf, 'organik_mt3' => $mt3_org, 'za_mt3' => $mt3_za,
                'total_urea' => $totUrea, 'total_npk' => $totNpk, 'total_organik' => $totOrg, 'total_za' => $totZa,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batchAllocs) >= 1000) {
                DB::table('farmer_allocations')->insert($batchAllocs);
                $batchAllocs = [];
                if ($totalRows % 20000 === 0) {
                    $this->info("   Proses e-RDKK 2026: {$totalRows} baris...");
                }
            }
        }
        if (!empty($batchAllocs)) {
            DB::table('farmer_allocations')->insert($batchAllocs);
        }
        fclose($f);

        $this->info("   Selesai e-RDKK 2026: Total {$totalRows} baris usulan terisi lengkap dengan kuota MT1-MT3.");
    }

    protected function ingestEverval(int $year): void
    {
        $dir = "/Users/cloud4rozen/Documents/SINORMATANI/DATA/everval {$year}";
        if (!is_dir($dir)) {
            $this->error("Direktori everval {$year} tidak ditemukan!");
            return;
        }

        $files = glob($dir . '/*.csv');
        $this->info("   Memproses " . count($files) . " file bulanan penebusan tahun {$year}...");

        $totalInserted = 0;
        $batch = [];

        foreach ($files as $file) {
            $f = fopen($file, 'r');
            $h = fgetcsv($f);

            while (($row = fgetcsv($f)) !== false) {
                $trxId = trim($row[4] ?? '');
                if ($trxId === '') continue;

                $nik = (string) trim($row[6] ?? '');
                $farmerId = $this->farmerNikMap[$nik] ?? null;

                $dateRaw = trim($row[16] ?? '');
                $dateObj = null;
                if ($dateRaw !== '') {
                    $timestamp = strtotime($dateRaw);
                    if ($timestamp) {
                        $dateObj = date('Y-m-d', $timestamp);
                    }
                }

                // Parse month from file name or transaction date
                $month = 1;
                if ($dateObj) {
                    $month = (int) date('m', strtotime($dateObj));
                } elseif (preg_match('/BULAN_(\d+)_/', basename($file), $m)) {
                    $month = (int) $m[1];
                }

                $batch[] = [
                    'transaction_id' => $trxId,
                    'transaction_no' => trim($row[5] ?? ''),
                    'nik' => $nik,
                    'farmer_id' => $farmerId,
                    'kiosk_code' => trim($row[2] ?? ''),
                    'year' => $year,
                    'month' => $month,
                    'redemption_date' => $dateObj,
                    'urea' => (float) trim($row[8] ?? '0'),
                    'npk' => (float) trim($row[9] ?? '0'),
                    'sp36' => (float) trim($row[10] ?? '0'),
                    'za' => (float) trim($row[11] ?? '0'),
                    'npk_formula' => (float) trim($row[12] ?? '0'),
                    'organik' => (float) trim($row[13] ?? '0'),
                    'redemption_type' => (int) trim($row[19] ?? '1'),
                    'representative_nik' => trim($row[20] ?? '') ?: null,
                    'proof_url' => trim($row[21] ?? '') ?: null,
                    'status' => 'approved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($batch) >= 1000) {
                    DB::table('fertilizer_redemptions')->insertOrIgnore($batch);
                    $totalInserted += count($batch);
                    $batch = [];
                    if ($totalInserted % 50000 === 0) {
                        $this->info("   Penebusan {$year}: {$totalInserted} transaksi...");
                    }
                }
            }
            fclose($f);
        }
        if (!empty($batch)) {
            DB::table('fertilizer_redemptions')->insertOrIgnore($batch);
            $totalInserted += count($batch);
        }

        $this->info("   Selesai e-VerVal {$year}: Total {$totalInserted} transaksi penebusan tersimpan.");
    }
}
