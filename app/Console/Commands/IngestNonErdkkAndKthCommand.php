<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Farmer;
use App\Models\FarmerGroup;
use App\Models\FarmerAllocation;
use App\Models\Subdistrict;

class IngestNonErdkkAndKthCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:ingest-non-erdkk-kth
                            {--dry-run : Simulasi tanpa menyimpan ke database}
                            {--skip-simluhtan : Lewati import SIMLUHTAN non-eRDKK}
                            {--skip-kth : Lewati import KTH}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest data Poktan & Petani non-eRDKK (SIMLUHTAN KWT, Ternak, dll.) dan KTH terverifikasi (e-RDKK / DTSEN)';

    // Dictionaries
    protected array $subMap = [];
    protected array $flatSubMap = [];
    protected array $subCentroids = [];
    protected array $farmerNikMap = [];
    protected array $existingGroupKeys = [];
    protected array $groupMap = [];
    protected array $existingAllocations = [];

    // KTH village manual overrides
    protected array $kthVillageOverrides = [
        'LPHD KEDUNGASRI' => 'KEDUNGASRI',
        'KTH WONO ASIH MAKMUR SEJAHTERA' => 'SUMBERAGUNG',
        'LMDH MITRA HUTAN LESTARI' => 'JAMBEWANGI',
        'GAPOKTANHUT DESA KEDUNGASRI' => 'KEDUNGASRI',
        'KTH BARUREJO MAKMUR SEJAHTERA' => 'BARUREJO',
        'LMDH KTH BARUREJO RAHAYU MAKMUR' => 'BARUREJO',
        'KTH TAMBAK AGUNG' => 'PESANGGARAN',
        'LMDH GREEN BAYU MANDIRI' => 'BAYU',
        'LMDH MELATI PUTIH' => 'MARGOMULYO',
        'LMDH BUMI AYU' => 'TEGALHARJO',
        'LMDH RIMBA MAKMUR' => 'BENGKAK',
        'LMDH MAJU JAYA' => 'ALASBULUH',
        'LMDH RIMBA MULYA' => 'SIDOWANGI',
        'LMDH LINTAS GUMITIR' => 'KALIBARUMANIS',
        'LMDH JATI SARI' => 'ALASBULUH',
        'LMDH BAKTI RIMBA' => 'KAJARHARJO',
        'LMDH RUKUN MAKMUR' => 'KALIPURO',
        'LMDH KTH SUMBER MAKMUR SEJAHTERA' => 'BULUAGUNG',
        'LMDH RIMBA LESTARI' => 'KEBONREJO',
        'LMDH WONO LANGGENG' => 'SENEPOREJO',
        'LMDH KEMUNING ASRI' => 'GOMBENGSARI',
        'LMDH WONO LESTARI' => 'KETAPANG',
        'LMDH JATI LESTARI' => 'ALASBULUH',
        'LMDH KARANGREJO' => 'WONGSOREJO',
        'LMDH SOBO WONO' => 'BUMIHARJO',
        'GAPOKTANHUT PURWO MAJU SEJAHTERA' => 'KALIPAIT',
        'KTH RIMBA RAYA' => 'KENDALREJO',
        'KTH WIJAYA' => 'PURWOAGUNG',
        'KTH BEDUL ASRI' => 'SUMBERASRI',
        'LMDH SIDO MULYO' => 'GLAGAHAGUNG',
        'LMDH SIDO MAJU' => 'TEMUREJO',
        'LMDH HUTAN LESTARI' => 'KARETAN',
        'LMDH JATI MULYO' => 'PESANGGARAN',
        'LMDH LINTAS GUMITIR MAKMUR' => 'KALIBARUMANIS',
        'LMDH WONOASRI' => 'BANYUANYAR',
        'LMDH KIDANG KELING' => 'BANGUNSARI',
    ];

    public function handle()
    {
        ini_set('memory_limit', '1024M');

        $isDryRun = $this->option('dry-run');
        if ($isDryRun) {
            $this->warn('*** DRY RUN MODE (Tidak ada data yang diubah di database) ***');
        }

        $this->info('1. Memuat kamus wilayah (Districts & Subdistricts)...');
        $this->loadSubdistricts();

        $this->info('2. Memuat data eksisting kelompok tani & petani...');
        $this->loadExistingData();

        if ($isDryRun) {
            if (!$this->option('skip-simluhtan')) {
                $this->info('3. Memproses data SIMLUHTAN non-eRDKK (KWT, Ternak, Horti/Kebun Non-Subsidi)...');
                $this->processSimluhtan(true);
            }

            if (!$this->option('skip-kth')) {
                $this->info('4. Memproses data KTH (Hanya NIK tervalidasi di e-RDKK / DTSEN)...');
                $this->processKth(true);
            }
        } else {
            DB::beginTransaction();
            try {
                if (!$this->option('skip-simluhtan')) {
                    $this->info('3. Memproses data SIMLUHTAN non-eRDKK (KWT, Ternak, Horti/Kebun Non-Subsidi)...');
                    $this->processSimluhtan(false);
                }

                if (!$this->option('skip-kth')) {
                    $this->info('4. Memproses data KTH (Hanya NIK tervalidasi di e-RDKK / DTSEN)...');
                    $this->processKth(false);
                }
                DB::commit();
                $this->info('   Transaksi database berhasil di-commit!');
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->error('   Terjadi kesalahan, transaksi di-rollback: ' . $e->getMessage());
                throw $e;
            }
        }

        $this->info('Semua tahapan selesai dengan sukses!');
        return 0;
    }

    protected function loadSubdistricts(): void
    {
        $subs = DB::table('subdistricts as s')
            ->join('districts as d', 'd.id', '=', 's.id_district')
            ->select('s.id as sub_id', 's.name as sub_name', 'd.id as dist_id', 'd.name as dist_name', 's.coordinate', 's.geom')
            ->get();

        foreach ($subs as $s) {
            $k = strtoupper(trim($s->dist_name));
            $d = strtoupper(trim($s->sub_name));
            $this->subMap[$k][$d] = $s->sub_id;
            $this->flatSubMap[$d] = $s->sub_id;
            $this->subCentroids[$s->sub_id] = [
                'coordinate' => $s->coordinate ?: '-8.2192, 114.3692',
                'geom' => $s->geom,
            ];
        }
        $this->info("   Total subdistricts terindeks: " . count($this->flatSubMap));
    }

    protected function loadExistingData(): void
    {
        // 1. Groups map
        $groups = DB::table('farmer_groups')->select('id', 'name', 'id_subdistrict', 'subsektor', 'coordinate')->get();
        foreach ($groups as $g) {
            $cleanName = strtoupper(trim($g->name));
            $key = $g->id_subdistrict . '_' . $cleanName;
            $this->groupMap[$key] = $g->id;
            $this->existingGroupKeys[$key] = true;
            if (!isset($this->groupMap[$cleanName])) {
                $this->groupMap[$cleanName] = $g->id;
            }
        }
        $this->info("   Total kelompok tani eksisting: " . count($groups));

        // 2. Farmers map: [nik] => id
        // Gunakan cursor / chunk PDO untuk hemat memori
        $rows = DB::select('SELECT id, nik FROM farmers');
        foreach ($rows as $r) {
            $this->farmerNikMap[(string) trim($r->nik)] = $r->id;
        }
        $this->info("   Total petani eksisting: " . count($this->farmerNikMap));

        // 3. Existing allocations: [farmerId_groupId] => true
        $allocs = DB::select('SELECT farmer_id, farmer_group_id FROM farmer_allocations');
        foreach ($allocs as $a) {
            $this->existingAllocations[$a->farmer_id . '_' . $a->farmer_group_id] = true;
        }
        $this->info("   Total alokasi/keanggotaan eksisting: " . count($this->existingAllocations));
    }

    protected function processSimluhtan(bool $isDryRun): void
    {
        $simDir = base_path('../DATA/SIMLUHTAN');
        if (!is_dir($simDir)) {
            $simDir = '/Users/cloud4rozen/Documents/SINORMATANI/DATA/SIMLUHTAN';
        }
        $files = glob($simDir . '/*.csv');
        $this->info("   Ditemukan " . count($files) . " file kecamatan SIMLUHTAN.");

        // Fase 1: Identifikasi kelompok non-eRDKK murni (tidak ada di master kelompok tani awal)
        $simluhtanRows = [];
        $nonErdkkGroups = [];
        $uniqueNiksToLookup = [];

        foreach ($files as $file) {
            $handle = fopen($file, 'r');
            $header = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                if (!isset($row[3]) || !isset($row[8])) continue;
                $grpName = trim($row[3]);
                $cleanGrpName = strtoupper($grpName);
                if ($cleanGrpName === '') continue;

                $kec = strtoupper(trim($row[0] ?? ''));
                $desa = strtoupper(trim($row[1] ?? ''));
                $subId = $this->subMap[$kec][$desa] ?? ($this->flatSubMap[$desa] ?? null);
                if (!$subId) continue;

                $groupKey = $subId . '_' . $cleanGrpName;

                // Hanya proses kelompok yang BELUM ADA di database e-RDKK awal
                $isNewGroup = !isset($this->existingGroupKeys[$groupKey]);

                // Update koordinat kelompok eksisting jika belum ada
                if (!$isNewGroup) {
                    $groupId = $this->groupMap[$groupKey] ?? null;
                    $coord = trim($row[24] ?? '');
                    if ($groupId && $coord && $coord !== 'Belum ada koordinat' && !$isDryRun) {
                        DB::table('farmer_groups')
                            ->where('id', $groupId)
                            ->where(function ($q) {
                                $q->whereNull('coordinate')->orWhere('coordinate', 'Belum ada koordinat');
                            })
                            ->update([
                                'coordinate' => $coord,
                                'updated_at' => now(),
                            ]);
                    }
                    continue; // Lewati anggota poktan e-RDKK lama agar data bersih
                }

                // Ini adalah kelompok non-eRDKK (KWT, Ternak, KTH, Kebun/Horti non-subsidi)
                $nik = (string) trim($row[8]);
                if (strlen($nik) !== 16 || !ctype_digit($nik)) continue;

                if (!isset($nonErdkkGroups[$groupKey])) {
                    $coord = trim($row[24] ?? '');
                    if ($coord === '' || $coord === 'Belum ada koordinat') {
                        $coord = $this->subCentroids[$subId]['coordinate'] ?? null;
                    }
                    $komoditas1 = trim($row[14] ?? '');
                    $subsektor = $this->determineSubsektor($grpName, $komoditas1);

                    $nonErdkkGroups[$groupKey] = [
                        'name' => $grpName,
                        'id_subdistrict' => $subId,
                        'subsektor' => $subsektor,
                        'coordinate' => $coord,
                    ];
                }

                $simluhtanRows[] = [
                    'group_key' => $groupKey,
                    'grp_name' => $grpName,
                    'sub_id' => $subId,
                    'nik' => $nik,
                    'name' => trim($row[7] ?? ($row[6] ?? '')),
                    'address' => trim($row[10] ?? ''),
                    'land_area' => (float) str_replace(',', '.', trim($row[21] ?? ($row[15] ?? '0'))),
                    'komoditas_mt1' => trim($row[14] ?? ''),
                    'komoditas_mt2' => trim($row[16] ?? ''),
                    'komoditas_mt3' => trim($row[18] ?? ''),
                ];

                if (!isset($this->farmerNikMap[$nik])) {
                    $uniqueNiksToLookup[$nik] = true;
                }
            }
            fclose($handle);
        }

        $this->info("   Kelompok non-eRDKK teridentifikasi: " . count($nonErdkkGroups));
        $this->info("   Total anggota kelompok non-eRDKK: " . count($simluhtanRows));
        $this->info("   NIK calon petani baru yang akan dicek ke DTSEN: " . count($uniqueNiksToLookup));

        // Lookup calon petani baru ke DTSEN untuk ambil nama & desil
        $dtsenLookup = $this->batchLookupDtsen(array_keys($uniqueNiksToLookup));

        // Fase 2: Daftarkan kelompok non-eRDKK ke farmer_groups
        $newGroupsCount = 0;
        foreach ($nonErdkkGroups as $key => $g) {
            if (!$isDryRun) {
                $groupId = DB::table('farmer_groups')->insertGetId([
                    'id_subdistrict' => $g['id_subdistrict'],
                    'name' => $g['name'],
                    'subsektor' => $g['subsektor'],
                    'coordinate' => $g['coordinate'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->updateGroupGeom($groupId, $g['coordinate']);
            } else {
                $groupId = 999000 + $newGroupsCount;
            }
            $this->groupMap[$key] = $groupId;
            $this->groupMap[strtoupper($g['name'])] = $groupId;
            $newGroupsCount++;
        }

        // Fase 3: Ingest anggota
        $newFarmersCount = 0;
        $linkedCount = 0;

        foreach ($simluhtanRows as $r) {
            $nik = $r['nik'];
            $groupId = $this->groupMap[$r['group_key']];
            $groupInfo = $nonErdkkGroups[$r['group_key']];
            $subsektor = $groupInfo['subsektor'];

            $farmerId = $this->farmerNikMap[$nik] ?? null;

            if (!$farmerId) {
                $dtsen = $dtsenLookup[$nik] ?? null;
                $cleanName = $dtsen ? $dtsen->name : preg_replace('/\s+Ubah\s+Hapus$/i', '', $r['name']);
                $desil = $dtsen ? $dtsen->desil : null;

                if (!$isDryRun) {
                    $farmerId = DB::table('farmers')->insertGetId([
                        'nik' => $nik,
                        'name' => $cleanName,
                        'farmer_group_id' => $groupId,
                        'farmer_group' => $r['grp_name'],
                        'id_subdistrict' => $r['sub_id'],
                        'land_area' => $r['land_area'],
                        'total_land_area' => $r['land_area'],
                        'subsektor' => $subsektor,
                        'komoditas_mt1' => $r['komoditas_mt1'] ?: null,
                        'komoditas_mt2' => $r['komoditas_mt2'] ?: null,
                        'komoditas_mt3' => $r['komoditas_mt3'] ?: null,
                        'address' => $r['address'] ?: 'Banyuwangi',
                        'desil' => $desil,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $farmerId = 888000 + $newFarmersCount;
                }
                $this->farmerNikMap[$nik] = $farmerId;
                $newFarmersCount++;
            }

            // Link allocation (non-subsidized)
            $allocKey = $farmerId . '_' . $groupId;
            if (!isset($this->existingAllocations[$allocKey])) {
                if (!$isDryRun) {
                    DB::table('farmer_allocations')->insert([
                        'farmer_id' => $farmerId,
                        'farmer_group_id' => $groupId,
                        'farmer_group_name' => $r['grp_name'],
                        'land_area' => $r['land_area'],
                        'subsektor' => $subsektor,
                        'is_subsidized' => false,
                        'komoditas_mt1' => $r['komoditas_mt1'] ?: null,
                        'komoditas_mt2' => $r['komoditas_mt2'] ?: null,
                        'komoditas_mt3' => $r['komoditas_mt3'] ?: null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $this->existingAllocations[$allocKey] = true;
                $linkedCount++;
            }
        }

        $this->info("   [SIMLUHTAN non-eRDKK Hasil]:");
        $this->info("   - Kelompok non-eRDKK baru didaftarkan: {$newGroupsCount}");
        $this->info("   - Petani baru non-eRDKK diinsert ke master: {$newFarmersCount}");
        $this->info("   - Keanggotaan/alokasi baru terhubung: {$linkedCount}");
    }

    protected function processKth(bool $isDryRun): void
    {
        $kthCsv = '/tmp/kth_records.csv';
        if (!file_exists($kthCsv)) {
            $this->error("   File /tmp/kth_records.csv tidak ditemukan!");
            return;
        }

        $handle = fopen($kthCsv, 'r');
        $header = fgetcsv($handle);

        $kthRows = [];
        $uniqueNiks = [];
        while (($row = fgetcsv($handle)) !== false) {
            $nik = (string) trim($row[2] ?? '');
            if ($nik === '') continue;
            $kthRows[] = [
                'no' => $row[0] ?? '',
                'name' => trim($row[1] ?? ''),
                'nik' => $nik,
                'group' => trim($row[3] ?? ''),
                'address' => trim($row[4] ?? ''),
            ];
            $uniqueNiks[$nik] = true;
        }
        fclose($handle);
        $this->info("   Total baris KTH: " . count($kthRows) . ", NIK unik: " . count($uniqueNiks));

        // Fast lookup via indexed DTSEN
        $dtsenVerified = $this->batchLookupDtsen(array_keys($uniqueNiks));
        $this->info("   NIK KTH terverifikasi di DTSEN: " . count($dtsenVerified));

        // Unverified export
        $unverifiedCsv = '/Users/cloud4rozen/Documents/SINORMATANI/DATA/kth_unverified_review.csv';
        $unvFile = fopen($unverifiedCsv, 'w');
        fputcsv($unvFile, ['no', 'name', 'nik', 'group_name', 'address', 'reason']);

        $kthNewGroupsCount = 0;
        $kthNewFarmersCount = 0;
        $kthLinkedCount = 0;
        $kthSkippedCount = 0;

        foreach ($kthRows as $r) {
            $nik = $r['nik'];
            $grpName = $r['group'];
            $cleanGrpName = strtoupper($grpName);

            $inFarmers = isset($this->farmerNikMap[$nik]);
            $inDtsen = isset($dtsenVerified[$nik]);

            // ATURAN PENGGUNA: Skip jika tidak ada di e-RDKK dan tidak ada di DTSEN
            if (!$inFarmers && !$inDtsen) {
                fputcsv($unvFile, [$r['no'], $r['name'], $nik, $grpName, $r['address'], 'Tidak ada di e-RDKK maupun DTSEN']);
                $kthSkippedCount++;
                continue;
            }

            // Tentukan Desa / Subdistrict
            $desaName = $this->kthVillageOverrides[$cleanGrpName] ?? null;
            if (!$desaName && $inDtsen) {
                $desaName = strtoupper(trim($dtsenVerified[$nik]->subdistrict));
            }
            if (!$desaName) {
                $desaName = strtoupper(trim($r['address']));
            }
            $subId = $this->flatSubMap[$desaName] ?? 4; // fallback Pesanggaran

            $coord = $this->subCentroids[$subId]['coordinate'] ?? '-8.2192, 114.3692';

            // Check / Create Group
            $groupKey = $subId . '_' . $cleanGrpName;
            $groupId = $this->groupMap[$groupKey] ?? ($this->groupMap[$cleanGrpName] ?? null);

            if (!$groupId) {
                if (!$isDryRun) {
                    $groupId = DB::table('farmer_groups')->insertGetId([
                        'id_subdistrict' => $subId,
                        'name' => $grpName,
                        'subsektor' => 'KEHUTANAN / KTH',
                        'coordinate' => $coord,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->updateGroupGeom($groupId, $coord);
                } else {
                    $groupId = 777000 + $kthNewGroupsCount;
                }
                $this->groupMap[$groupKey] = $groupId;
                $this->groupMap[$cleanGrpName] = $groupId;
                $kthNewGroupsCount++;
            }

            // Farmer handling
            $farmerId = $this->farmerNikMap[$nik] ?? null;

            if (!$farmerId) {
                $dtsenInfo = $dtsenVerified[$nik];
                $cleanName = !empty($dtsenInfo->name) ? $dtsenInfo->name : $r['name'];
                $farmerSubId = $this->flatSubMap[strtoupper(trim($dtsenInfo->subdistrict))] ?? $subId;

                if (!$isDryRun) {
                    $farmerId = DB::table('farmers')->insertGetId([
                        'nik' => $nik,
                        'name' => $cleanName,
                        'farmer_group_id' => $groupId,
                        'farmer_group' => $grpName,
                        'id_subdistrict' => $farmerSubId,
                        'land_area' => 0,
                        'total_land_area' => 0,
                        'subsektor' => 'KEHUTANAN / KTH',
                        'komoditas_mt1' => 'Tanaman Hutan / Agroforestry',
                        'address' => $r['address'] ?: ($dtsenInfo->subdistrict ?? 'Banyuwangi'),
                        'desil' => $dtsenInfo->desil,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $farmerId = 666000 + $kthNewFarmersCount;
                }
                $this->farmerNikMap[$nik] = $farmerId;
                $kthNewFarmersCount++;
            }

            // Link allocation
            $allocKey = $farmerId . '_' . $groupId;
            if (!isset($this->existingAllocations[$allocKey])) {
                if (!$isDryRun) {
                    DB::table('farmer_allocations')->insert([
                        'farmer_id' => $farmerId,
                        'farmer_group_id' => $groupId,
                        'farmer_group_name' => $grpName,
                        'land_area' => 0,
                        'subsektor' => 'KEHUTANAN / KTH',
                        'is_subsidized' => false,
                        'komoditas_mt1' => 'Tanaman Hutan / Agroforestry',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $this->existingAllocations[$allocKey] = true;
                $kthLinkedCount++;
            }
        }
        fclose($unvFile);

        $this->info("   [KTH Hasil]:");
        $this->info("   - Kelompok KTH baru ditambahkan: {$kthNewGroupsCount}");
        $this->info("   - Petani KTH baru tervalidasi DTSEN diinsert: {$kthNewFarmersCount}");
        $this->info("   - Keanggotaan KTH terhubung (termasuk petani eksisting): {$kthLinkedCount}");
        $this->info("   - Baris KTH belum terverifikasi (disimpan untuk kaji ulang): {$kthSkippedCount}");
        $this->info("   - File review disimpan di: {$unverifiedCsv}");
    }

    protected function batchLookupDtsen(array $niks): array
    {
        if (empty($niks)) return [];

        $dtsenMap = [];
        $chunks = array_chunk($niks, 1000);

        foreach ($chunks as $chunk) {
            $bindings = array_map('strval', $chunk);
            $placeholders = implode(',', array_fill(0, count($bindings), '?'));
            $rows = DB::select("SELECT nik, name, district, subdistrict, desil FROM DTSEN WHERE nik IN ({$placeholders})", $bindings);
            foreach ($rows as $r) {
                $dtsenMap[(string)$r->nik] = $r;
            }
        }
        return $dtsenMap;
    }

    protected function determineSubsektor(string $grpName, string $komoditas): string
    {
        if (stripos($grpName, 'KWT') !== false || stripos($grpName, 'WANITA TANI') !== false) {
            return 'KWT / Pekarangan';
        }
        if (preg_match('/TERNAK|SAPI|KAMBING|DOMBA|UNGGAS/i', $grpName) || preg_match('/Sapi|Kambing|Ayam|Itik/i', $komoditas)) {
            return 'PETERNAKAN';
        }
        if (preg_match('/KTH|LMDH|HUTAN/i', $grpName)) {
            return 'KEHUTANAN / KTH';
        }
        if (preg_match('/KOPI|KAKAO|KELAPA|KARET|CENGKEH|TEMBAKAU/i', $komoditas)) {
            return 'PERKEBUNAN';
        }
        if (preg_match('/CABAI|BAWANG|BUAH NAGA|JERUK|SEMANGKA|MELON|SAYUR/i', $komoditas)) {
            return 'HORTIKULTURA';
        }
        return 'TANAMAN PANGAN';
    }

    protected function updateGroupGeom(int $groupId, ?string $coord): void
    {
        if (!$coord || strpos($coord, ',') === false) return;
        $parts = explode(',', $coord);
        if (count($parts) !== 2) return;
        $lat = (float) trim($parts[0]);
        $lng = (float) trim($parts[1]);
        if ($lat == 0 || $lng == 0) return;

        DB::statement('UPDATE farmer_groups SET geom = ST_GeomFromText(?, 4326) WHERE id = ?', ["POINT({$lng} {$lat})", $groupId]);
    }
}
