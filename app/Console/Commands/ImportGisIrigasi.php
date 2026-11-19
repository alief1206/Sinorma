<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use SimpleXMLElement;

class ImportGisIrigasi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gis:import-irigasi 
                            {--korsda= : Wilayah KORSDA spesifik (misal: singojuruh, genteng, rogojampi, kabat, banyuwangi, cluring, pesanggaran, srono, bangorejo, tegaldlimo, glenmore)}
                            {--path= : Lokasi path folder ##KIRIM MAS YOSI}
                            {--truncate : Kosongkan tabel/korsda sebelum impor}
                            {--chunk=100 : Ukuran batch insert chunk (default: 100)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data spasial jaringan dan infrastruktur irigasi pertanian 11 KORSDA Banyuwangi ke MySQL';

    /**
     * Default path data survei KORSDA
     */
    protected string $defaultDir = 'D:/laragon/OTHER/database/##KIRIM MAS YOSI';

    /**
     * Daftar 11 KORSDA resmi Dinas PU Pengairan Banyuwangi
     */
    protected array $validKorsda = [
        'SINGOJURUH' => 'KORSDA Singojuruh',
        'ROGOJAMPI' => 'KORSDA Rogojampi',
        'KABAT' => 'KORSDA Kabat',
        'BANYUWANGI' => 'KORSDA Banyuwangi',
        'CLURING' => 'KORSDA Cluring',
        'GENTENG' => 'KORSDA Genteng',
        'PESANGGARAN' => 'KORSDA Pesanggaran',
        'SRONO' => 'KORSDA Srono',
        'BANGOREJO' => 'KORSDA Bangorejo',
        'TEGALDLIMO' => 'KORSDA Tegaldlimo',
        'GLENMORE' => 'KORSDA Glenmore',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = microtime(true);
        $korsdaFilter = $this->option('korsda');
        $truncate = (bool) $this->option('truncate');
        $chunkSize = max(10, (int) ($this->option('chunk') ?: 100));
        $baseDir = rtrim(str_replace('\\', '/', $this->option('path') ?: $this->defaultDir), '/');

        $this->outputBanner($baseDir);

        $kmlPath = $baseDir . '/PROJECT PENGAIRAN GIS.kml';
        if (!file_exists($kmlPath)) {
            $this->error("Berkas master KML tidak ditemukan di: {$kmlPath}");
            return self::FAILURE;
        }

        $normalizedFilter = $korsdaFilter ? strtoupper(trim(str_ireplace('KORSDA', '', $korsdaFilter))) : null;
        if ($normalizedFilter && !isset($this->validKorsda[$normalizedFilter])) {
            $this->error("KORSDA '{$korsdaFilter}' tidak valid. Pilihan yang tersedia:");
            foreach ($this->validKorsda as $code => $name) {
                $this->line(" - <info>{$code}</info> ({$name})");
            }
            return self::FAILURE;
        }

        // Handle truncate
        if ($truncate) {
            if ($normalizedFilter) {
                $this->warn("Menghapus data eksisting untuk KORSDA {$normalizedFilter}...");
                DB::table('spasial_infrastruktur_irigasi')->where('korsda', $normalizedFilter)->delete();
            } else {
                $this->warn("Mengosongkan seluruh tabel spasial_infrastruktur_irigasi...");
                DB::table('spasial_infrastruktur_irigasi')->truncate();
            }
            $this->info("Pembersihan data selesai.");
        }

        $this->info("Membaca berkas master: " . basename($kmlPath) . " (" . round(filesize($kmlPath) / (1024 * 1024), 2) . " MB)...");
        $xml = simplexml_load_file($kmlPath);
        if (!$xml || !isset($xml->Document)) {
            $this->error("Gagal mem-parsing XML dari berkas KML.");
            return self::FAILURE;
        }

        $allFeatures = [];
        $this->parseKmlNode($xml->Document, 'BANYUWANGI', '', $allFeatures);

        $this->info("Total fitur terbaca dari KML: <info>" . count($allFeatures) . "</info> fitur.");

        // Filter KORSDA jika opsi --korsda ditentukan
        if ($normalizedFilter) {
            $allFeatures = array_values(array_filter($allFeatures, fn($f) => $f['korsda'] === $normalizedFilter));
            $this->info("Fitur difilter untuk KORSDA <comment>{$normalizedFilter}</comment>: <info>" . count($allFeatures) . "</info> fitur.");
        }

        if (empty($allFeatures)) {
            $this->warn("Tidak ada data fitur yang cocok untuk diimpor.");
            return self::SUCCESS;
        }

        // Kelompokkan per KORSDA
        $grouped = [];
        foreach ($allFeatures as $item) {
            $grouped[$item['korsda']][] = $item;
        }

        $summary = [];

        foreach ($grouped as $korsdaName => $items) {
            $this->newLine();
            $this->info("┌─────────────────────────────────────────────────────────────┐");
            $this->info(sprintf("│ MEMPROSES: %-48s │", "KORSDA " . $korsdaName));
            $this->info(sprintf("│ Jumlah Fitur: %-45s │", count($items) . " fitur"));
            $this->info("└─────────────────────────────────────────────────────────────┘");

            $res = $this->importKorsdaChunk($korsdaName, $items, $chunkSize);
            $summary[$korsdaName] = $res;
        }

        $this->displaySummaryTable($summary, $startTime);

        return self::SUCCESS;
    }

    /**
     * Tampilkan banner command
     */
    protected function outputBanner(string $dir): void
    {
        $this->line("");
        $this->info("╔═══════════════════════════════════════════════════════════════╗");
        $this->info("║     DINAS PU PENGAIRAN BANYUWANGI - GIS IRIGASI IMPORTER      ║");
        $this->info("║             11 Wilayah KORSDA Pengairan to MySQL 8.4          ║");
        $this->info("╚═══════════════════════════════════════════════════════════════╝");
        $this->line(" Sumber Data : <comment>{$dir}</comment>");
        $this->line(" Tabel DB    : <comment>spasial_infrastruktur_irigasi</comment>");
        $this->line(" Batch Chunk : <comment>" . max(10, (int) ($this->option('chunk') ?: 100)) . " records per insert</comment>");
        $this->line("");
    }

    /**
     * Rekursif parsing node dan folder KML
     */
    protected function parseKmlNode(SimpleXMLElement $node, string $currentKorsda, string $currentFolder, array &$features): void
    {
        $name = (string) $node->name;

        // Deteksi level KORSDA
        if (stripos($name, 'KORSDA') !== false) {
            $cleanKorsda = trim(preg_replace('/^(\d+\.\s*)?KORSDA\s*/i', '', $name));
            $cleanKorsda = trim(preg_replace('/\s*GIS$/i', '', $cleanKorsda));
            $currentKorsda = strtoupper($cleanKorsda);
        }

        $folderContext = $currentFolder;
        if ($node->getName() === 'Folder') {
            $folderContext = $name;
        }

        foreach ($node->Placemark as $pm) {
            $pmName = trim((string) $pm->name);
            $kategori = $this->resolveKategoriAset($folderContext, $pmName);
            $namaDi = $this->extractNamaDi($pmName);

            $geomType = null;
            $coordinates = null;
            $elevation = null;

            if (isset($pm->Point)) {
                $geomType = 'Point';
                $coordStr = trim((string) $pm->Point->coordinates);
                $parts = explode(',', $coordStr);
                if (count($parts) >= 2) {
                    $lng = (float) $parts[0];
                    $lat = (float) $parts[1];
                    $elev = isset($parts[2]) ? (float) $parts[2] : null;
                    $coordinates = [$lng, $lat];
                    $elevation = ($elev && $elev != 0) ? $elev : null;
                }
            } elseif (isset($pm->LineString)) {
                $geomType = 'LineString';
                $coordStr = trim((string) $pm->LineString->coordinates);
                $rawPoints = preg_split('/\s+/', $coordStr);
                $coords = [];
                foreach ($rawPoints as $pt) {
                    $p = explode(',', trim($pt));
                    if (count($p) >= 2) {
                        $coords[] = [(float) $p[0], (float) $p[1]];
                    }
                }
                if (count($coords) >= 2) {
                    $coordinates = $coords;
                }
            }

            if ($geomType && $coordinates) {
                $features[] = [
                    'korsda' => $currentKorsda,
                    'folder_asal' => $folderContext,
                    'kategori_aset' => $kategori,
                    'nama_di' => $namaDi,
                    'nama_objek' => $pmName,
                    'elevasi_mdpl' => $elevation,
                    'tipe_geometri' => $geomType,
                    'geojson' => [
                        'type' => $geomType,
                        'coordinates' => $coordinates,
                    ],
                    'properties' => [
                        'korsda' => $currentKorsda,
                        'folder' => $folderContext,
                        'nama' => $pmName,
                        'elevasi_gps' => $elevation,
                    ],
                ];
            }
        }

        foreach ($node->Folder as $subFolder) {
            $this->parseKmlNode($subFolder, $currentKorsda, $folderContext, $features);
        }
    }

    /**
     * Resolusi kategori aset irigasi berdasarkan nama folder dan nama placemark
     */
    protected function resolveKategoriAset(string $folder, string $name): string
    {
        $f = strtoupper($folder);
        $n = strtoupper($name);

        if (str_contains($f, 'SALURAN') || str_contains($n, 'SALURAN') || str_contains($n, 'SAL.')) {
            return 'saluran';
        }
        if (str_contains($f, 'SADAP') || str_contains($f, 'BAGI') || str_contains($n, 'PA ') || str_contains($n, 'PA1') || str_contains($n, 'PA 1') || str_contains($n, 'P.A')) {
            return 'sadap_bagi';
        }
        if (str_contains($f, 'ASET PA') || str_contains($n, 'ASET PA') || str_contains($n, 'KANTOR') || str_contains($n, 'POS JAGA')) {
            return 'aset_pa';
        }
        if (str_contains($f, 'LAIN') || str_contains($n, 'UKUR DEBIT') || str_contains($n, 'TALANG') || str_contains($n, 'KANTONG LUMPUR') || str_contains($n, 'PENGATUR DEBIT') || str_contains($n, 'SIPHON') || str_contains($n, 'GORONG')) {
            return 'pelengkap';
        }
        if (str_contains($f, 'D.I') || str_contains($f, 'DI') || str_contains($n, 'D.I') || str_contains($n, 'DAM') || str_contains($n, 'BENDUNG') || str_contains($n, 'INTAKE')) {
            return 'bangunan_utama';
        }

        return 'bangunan_utama';
    }

    /**
     * Ekstraksi nama Daerah Irigasi (D.I) dari nama fitur
     */
    protected function extractNamaDi(string $name): ?string
    {
        // Tangkap pola "( D.I NAMA )" atau "D.I NAMA"
        if (preg_match('/(?:[\(\[\s]|^)D\.?I\.?\s+([A-Za-z0-9\s]+?)(?:\s*[\)\]]|\s*$)/i', $name, $m)) {
            $clean = trim($m[1]);
            // Buang kata tambahan jika ada
            $clean = preg_replace('/\s+(KA|KI|KIRI|KANAN)$/i', '', $clean);
            return 'D.I ' . strtoupper($clean);
        }

        // Tangkap pola "DAM K"
        if (preg_match('/DAM\s+([A-Za-z0-9]+)/i', $name, $m)) {
            return 'DAM ' . strtoupper(trim($m[1]));
        }

        return null;
    }

    /**
     * Eksekusi batch insert per KORSDA dengan progress bar
     */
    protected function importKorsdaChunk(string $korsdaName, array $items, int $chunkSize): array
    {
        $korsdaStart = microtime(true);
        $total = count($items);

        $bar = $this->output->createProgressBar($total);
        $bar->setFormat(" [%bar%] %current%/%max% (%percent:3s%%) | Waktu: %elapsed:6s%");
        $bar->start();

        $chunks = array_chunk($items, $chunkSize);
        $now = now();
        $pdo = DB::connection()->getPdo();

        $kategoriCounts = [
            'bangunan_utama' => 0,
            'sadap_bagi' => 0,
            'pelengkap' => 0,
            'saluran' => 0,
            'aset_pa' => 0,
        ];
        $importedCount = 0;
        $failedCount = 0;

        foreach ($chunks as $chunk) {
            $batchRows = [];

            foreach ($chunk as $item) {
                $geomJson = json_encode($item['geojson'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
                $quotedGeom = $pdo->quote($geomJson);

                $batchRows[] = [
                    'korsda' => $korsdaName,
                    'kategori_aset' => $item['kategori_aset'],
                    'nama_di' => $item['nama_di'],
                    'nama_objek' => $item['nama_objek'],
                    'elevasi_mdpl' => $item['elevasi_mdpl'],
                    'tipe_geometri' => $item['tipe_geometri'],
                    'geom' => DB::raw("ST_GeomFromGeoJSON({$quotedGeom}, 1, 4326)"),
                    'geojson' => $geomJson,
                    'properties' => json_encode($item['properties'], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($batchRows)) {
                try {
                    DB::table('spasial_infrastruktur_irigasi')->insert($batchRows);
                    $importedCount += count($batchRows);
                    foreach ($chunk as $item) {
                        if (isset($kategoriCounts[$item['kategori_aset']])) {
                            $kategoriCounts[$item['kategori_aset']]++;
                        }
                    }
                    $bar->advance(count($batchRows));
                } catch (\Throwable $e) {
                    // Fallback row-by-row
                    foreach ($batchRows as $idx => $row) {
                        try {
                            DB::table('spasial_infrastruktur_irigasi')->insert($row);
                            $importedCount++;
                            $kat = $chunk[$idx]['kategori_aset'] ?? null;
                            if ($kat && isset($kategoriCounts[$kat])) {
                                $kategoriCounts[$kat]++;
                            }
                        } catch (\Throwable $ex) {
                            $failedCount++;
                        }
                        $bar->advance();
                    }
                }
            }
        }

        $bar->finish();
        $this->newLine();

        $elapsed = round(microtime(true) - $korsdaStart, 2);
        if ($failedCount > 0) {
            $this->warn(" Selesai: <info>{$importedCount}</info> tersimpan, <comment>{$failedCount}</comment> gagal ({$elapsed} detik).");
        } else {
            $this->info(" Selesai: <info>{$importedCount}</info> tersimpan ({$elapsed} detik).");
        }

        return [
            'total' => $importedCount,
            'counts' => $kategoriCounts,
            'duration' => $elapsed . 's',
        ];
    }

    /**
     * Tampilkan tabel rekapitulasi data hasil impor KORSDA
     */
    protected function displaySummaryTable(array $summary, float $startTime): void
    {
        $headers = ['KORSDA', 'Bgn Utama (DAM)', 'Sadap / Bagi', 'Pelengkap', 'Saluran (Garis)', 'Aset PA', 'Total', 'Durasi'];
        $rows = [];

        $totBgn = 0;
        $totSadap = 0;
        $totPelengkap = 0;
        $totSaluran = 0;
        $totAset = 0;
        $grandTotal = 0;

        foreach ($summary as $korsda => $data) {
            $c = $data['counts'];
            $totBgn += $c['bangunan_utama'];
            $totSadap += $c['sadap_bagi'];
            $totPelengkap += $c['pelengkap'];
            $totSaluran += $c['saluran'];
            $totAset += $c['aset_pa'];
            $grandTotal += $data['total'];

            $rows[] = [
                $korsda,
                number_format($c['bangunan_utama']),
                number_format($c['sadap_bagi']),
                number_format($c['pelengkap']),
                number_format($c['saluran']),
                number_format($c['aset_pa']),
                '<info>' . number_format($data['total']) . '</info>',
                $data['duration'],
            ];
        }

        $totalElapsed = round(microtime(true) - $startTime, 2);

        $this->newLine();
        $this->line("==========================================================================================================");
        $this->info("                       REKAPITULASI IMPOR INFRASTRUKTUR IRIGASI KORSDA BANYUWANGI                          ");
        $this->line("==========================================================================================================");
        $this->table($headers, $rows);

        $this->info(sprintf(
            "TOTAL: %s Bangunan Utama, %s Sadap/Bagi, %s Pelengkap, %s Saluran, %s Aset PA. Total %s fitur tersimpan dalam %s detik.",
            number_format($totBgn),
            number_format($totSadap),
            number_format($totPelengkap),
            number_format($totSaluran),
            number_format($totAset),
            number_format($grandTotal),
            $totalElapsed
        ));
        $this->line("==========================================================================================================");
    }
}