<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\SpasialLingkunganPertanian;

class ImportGisBagos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gis:import-bagos 
                            {--layer= : Kategori layer spesifik (opsional: danau, waduk, sungai_besar, sungai_kecil, ketinggian, das, geologi, morfologi, sumber_mata_air)}
                            {--truncate : Kosongkan data tabel/layer sebelum impor}
                            {--chunk=100 : Ukuran batch insert chunk (default: 100)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch, parse, dan simpan 9 layer data spasial lingkungan WebGIS BAGOS Banyuwangi via WFS GeoServer langsung ke MySQL';

    /**
     * Base URL GeoServer WFS Banyuwangi
     */
    protected string $baseUrl = 'https://gis.banyuwangikab.go.id/peta/banyuwangi/ows';

    /**
     * Konfigurasi mapping 9 layer spasial lingkungan BAGOS Banyuwangi.
     * Dilengkapi pengelompokan tematik (tema) dan fallback typeName.
     *
     * @var array<string, array>
     */
    protected array $layers = [
        'danau' => [
            'label' => 'Perairan Lain / Danau',
            'tema' => 'hidrologi',
            'typeName' => 'banyuwangi:a72_danau_2024',
            'fallbacks' => ['a72_danau_2024', 'a71_danau_2024', 'banyuwangi:a71_danau_2024', 'danau_2024'],
            'default_jenis' => 'Danau / Situ',
        ],
        'waduk' => [
            'label' => 'Waduk',
            'tema' => 'hidrologi',
            'typeName' => 'banyuwangi:a74_waduk_2024',
            'fallbacks' => ['a74_waduk_2024', 'a71_waduk_2024', 'banyuwangi:a71_waduk_2024', 'waduk_2024'],
            'default_jenis' => 'Waduk',
        ],
        'sungai_besar' => [
            'label' => 'Sungai Besar',
            'tema' => 'hidrologi',
            'typeName' => 'banyuwangi:a70_sungai_besar_2024',
            'fallbacks' => ['a70_sungai_besar_2024', 'a71_sungai_besar_2024', 'banyuwangi:a71_sungai_besar_2024', 'sungai_besar_2024'],
            'default_jenis' => 'Sungai Besar',
        ],
        'sungai_kecil' => [
            'label' => 'Sungai Kecil',
            'tema' => 'hidrologi',
            'typeName' => 'banyuwangi:a71_sungai_kecil_2024',
            'fallbacks' => ['a71_sungai_kecil_2024', 'sungai_kecil_2024'],
            'default_jenis' => 'Sungai Kecil',
        ],
        'ketinggian' => [
            'label' => 'Ketinggian (Kontur)',
            'tema' => 'topografi',
            'typeName' => 'banyuwangi:a81_ketinggian_2024',
            'fallbacks' => ['a81_ketinggian_2024', 'a71_ketinggian_2024', 'kontur_2024', 'ketinggian_2024'],
            'default_jenis' => 'Garis Kontur',
        ],
        'das' => [
            'label' => 'Daerah Aliran Sungai (DAS)',
            'tema' => 'hidrologi',
            'typeName' => 'banyuwangi:a174_daerah_aliran_sungai_2024',
            'fallbacks' => ['a174_daerah_aliran_sungai_2024', 'a71_das_2024', 'daerah_aliran_sungai_2024', 'das_2024'],
            'default_jenis' => 'Daerah Aliran Sungai',
        ],
        'geologi' => [
            'label' => 'Geologi',
            'tema' => 'geologi',
            'typeName' => 'banyuwangi:a180_geologi_2024',
            'fallbacks' => ['a180_geologi_2024', 'a71_geologi_2024', 'geologi_2024'],
            'default_jenis' => 'Formasi Geologi',
        ],
        'morfologi' => [
            'label' => 'Morfologi',
            'tema' => 'topografi',
            'typeName' => 'banyuwangi:a179_morfologi_2024',
            'fallbacks' => ['a179_morfologi_2024', 'a71_morfologi_2024', 'morfologi_2024'],
            'default_jenis' => 'Bentuk Morfologi',
        ],
        'sumber_mata_air' => [
            'label' => 'Sumber Mata Air',
            'tema' => 'hidrologi',
            'typeName' => 'banyuwangi:a181_sumber_mata_air_2024',
            'fallbacks' => ['a181_sumber_mata_air_2024', 'a71_sumber_mata_air_2024', 'sumber_mata_air_2024'],
            'default_jenis' => 'Sumber Mata Air',
        ],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = microtime(true);
        $layerFilter = $this->option('layer');
        $truncate = (bool) $this->option('truncate');
        $chunkSize = max(10, (int) ($this->option('chunk') ?: 100));

        $this->outputBanner();

        // Tentukan target layers yang akan diproses
        $targets = $this->resolveTargetLayers($layerFilter);
        if ($targets === null) {
            return self::FAILURE;
        }

        // Handle truncate jika diminta user
        if ($truncate) {
            $this->handleTruncate($targets, $layerFilter);
        }

        $summary = [];

        foreach ($targets as $key => $config) {
            $this->newLine();
            $this->info("┌─────────────────────────────────────────────────────────────┐");
            $this->info(sprintf("│ MEMPROSES LAYER: %-42s │", strtoupper($config['label'])));
            $this->info(sprintf("│ Kunci: %-10s | Tema: %-10s | TypeName: %-17s │", $key, $config['tema'], $config['typeName']));
            $this->info("└─────────────────────────────────────────────────────────────┘");

            $result = $this->processLayer($key, $config, $chunkSize);
            $summary[] = $result;
        }

        $this->displaySummaryTable($summary, $startTime);

        return self::SUCCESS;
    }

    /**
     * Tampilkan banner informasi command
     */
    protected function outputBanner(): void
    {
        $this->line("");
        $this->info("╔═══════════════════════════════════════════════════════════════╗");
        $this->info("║        WEBGIS BAGOS BANYUWANGI - SPATIAL DATA IMPORTER        ║");
        $this->info("║             Geospatial WFS GeoServer to MySQL 8.4             ║");
        $this->info("╚═══════════════════════════════════════════════════════════════╝");
        $this->line(" Endpoint : <comment>{$this->baseUrl}</comment>");
        $this->line(" Tabel DB : <comment>spasial_lingkungan_pertanian</comment>");
        $this->line(" Chunk    : <comment>" . ($this->option('chunk') ?: 100) . " records per batch insert</comment>");
        $this->line("");
    }

    /**
     * Resolusi target layer berdasarkan opsi --layer dari input user.
     * Mendukung alias (e.g. 'sungai-kecil', 'a71_danau_2024', dll).
     */
    protected function resolveTargetLayers(?string $layerFilter): ?array
    {
        if (empty($layerFilter)) {
            $this->line(" Menjalankan impor untuk <info>9 LAYER LENGKAP</info> secara berurutan.");
            return $this->layers;
        }

        $clean = strtolower(trim(str_replace(['-', ' '], '_', $layerFilter)));

        // 1. Cek kecocokan langsung key
        if (isset($this->layers[$clean])) {
            return [$clean => $this->layers[$clean]];
        }

        // 2. Cek kecocokan typeName atau fallback
        foreach ($this->layers as $key => $cfg) {
            if ($cfg['typeName'] === $clean || in_array($clean, $cfg['fallbacks'], true)) {
                return [$key => $cfg];
            }
            if (str_contains(strtolower($cfg['typeName']), $clean)) {
                return [$key => $cfg];
            }
        }

        $this->error("Layer '{$layerFilter}' tidak ditemukan dalam daftar konfigurasi.");
        $this->line("Pilihan layer yang valid:");
        foreach ($this->layers as $key => $cfg) {
            $this->line(" - <info>{$key}</info> ({$cfg['label']} [Tema: {$cfg['tema']}] -> {$cfg['typeName']})");
        }

        return null;
    }

    /**
     * Handle pembersihan data sebelum import
     */
    protected function handleTruncate(array $targets, ?string $layerFilter): void
    {
        if (empty($layerFilter)) {
            $this->warn(" Mengosongkan seluruh tabel spasial_lingkungan_pertanian...");
            DB::table('spasial_lingkungan_pertanian')->truncate();
            $this->info(" Seluruh tabel berhasil dikosongkan.");
        } else {
            $keys = array_keys($targets);
            $this->warn(" Menghapus data layer: " . implode(', ', $keys) . "...");
            DB::table('spasial_lingkungan_pertanian')->whereIn('kategori_layer', $keys)->delete();
            $this->info(" Data layer terkait berhasil dibersihkan.");
        }
    }

    /**
     * Memproses satu layer: fetch dari WFS GeoServer, parsing GeoJSON, dan batch insert.
     */
    protected function processLayer(string $kategori, array $config, int $chunkSize): array
    {
        $layerStart = microtime(true);
        $typeNameToUse = $this->discoverWorkingTypeName($config);

        if (!$typeNameToUse) {
            $this->error(" Gagal menemukan typeName yang valid di GeoServer untuk {$config['label']}.");
            return [
                'layer' => $kategori,
                'tema' => $config['tema'],
                'label' => $config['label'],
                'found' => 0,
                'imported' => 0,
                'failed' => 0,
                'time' => round(microtime(true) - $layerStart, 2) . 's',
                'status' => 'ERROR_LAYER_NOT_FOUND',
            ];
        }

        $this->line(" Mengunduh GeoJSON dari GeoServer (typeName: <comment>{$typeNameToUse}</comment>)...");

        // Fetch payload GeoJSON dengan HTTP Client timeout(300) dan withoutVerifying()
        $geoJson = $this->fetchGeoJson($typeNameToUse);
        if (!$geoJson || !isset($geoJson['features'])) {
            $this->error(" Respons dari GeoServer bukan GeoJSON valid atau kosong.");
            return [
                'layer' => $kategori,
                'tema' => $config['tema'],
                'label' => $config['label'],
                'found' => 0,
                'imported' => 0,
                'failed' => 0,
                'time' => round(microtime(true) - $layerStart, 2) . 's',
                'status' => 'FETCH_FAILED',
            ];
        }

        $features = $geoJson['features'];
        $totalFound = count($features);
        $this->info(" Ditemukan <info>{$totalFound}</info> fitur geografis. Memulai parsing dan batch insert...");

        if ($totalFound === 0) {
            return [
                'layer' => $kategori,
                'tema' => $config['tema'],
                'label' => $config['label'],
                'found' => 0,
                'imported' => 0,
                'failed' => 0,
                'time' => round(microtime(true) - $layerStart, 2) . 's',
                'status' => 'EMPTY',
            ];
        }

        // Inisialisasi progress bar
        $progressBar = $this->output->createProgressBar($totalFound);
        $progressBar->setFormat(" [%bar%] %current%/%max% (%percent:3s%%) | Waktu: %elapsed:6s% | Estimasi sisa: %estimated:-6s%");
        $progressBar->start();

        $importedCount = 0;
        $failedCount = 0;
        $chunks = array_chunk($features, $chunkSize);

        $now = now();

        foreach ($chunks as $chunk) {
            $batchRows = [];

            foreach ($chunk as $feature) {
                $geom = $feature['geometry'] ?? null;
                $props = $feature['properties'] ?? [];

                if (empty($geom) || empty($geom['type']) || empty($geom['coordinates'])) {
                    $failedCount++;
                    $progressBar->advance();
                    continue;
                }

                // Parse atribut umum
                $gid = $this->extractGid($props);
                $nama = $this->extractNama($kategori, $props);
                $jenis = $this->extractJenis($kategori, $props, $config);
                $keterangan = $this->extractKeterangan($kategori, $props);

                $geomJsonString = json_encode($geom, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $escapedGeom = addslashes($geomJsonString);

                $batchRows[] = [
                    'kategori_layer' => $kategori,
                    'kelompok_tema' => $config['tema'] ?? 'umum',
                    'tipe_geometri' => $geom['type'] ?? 'Unknown',
                    'gid_original' => $gid,
                    'nama' => $nama,
                    'jenis' => $jenis,
                    'keterangan' => $keterangan,
                    'properties' => json_encode($props, JSON_UNESCAPED_UNICODE),
                    'geom' => DB::raw("ST_GeomFromGeoJSON('{$escapedGeom}', 1, 4326)"),
                    'geojson' => $geomJsonString,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($batchRows)) {
                try {
                    // Coba batch insert langsung
                    DB::table('spasial_lingkungan_pertanian')->insert($batchRows);
                    $importedCount += count($batchRows);
                    $progressBar->advance(count($batchRows));
                } catch (\Exception $e) {
                    // Jika batch gagal, coba satu per satu dengan try-catch agar baris valid tetap tersimpan
                    foreach ($batchRows as $singleRow) {
                        try {
                            DB::table('spasial_lingkungan_pertanian')->insert($singleRow);
                            $importedCount++;
                        } catch (\Exception $singleEx) {
                            $failedCount++;
                        }
                        $progressBar->advance();
                    }
                }
            }
        }

        $progressBar->finish();
        $this->newLine();

        $elapsed = round(microtime(true) - $layerStart, 2);
        $this->info(" Selesai: <info>{$importedCount}</info> tersimpan, <comment>{$failedCount}</comment> gagal/dilewati ({$elapsed} detik).");

        return [
            'layer' => $kategori,
            'tema' => $config['tema'],
            'label' => $config['label'],
            'found' => $totalFound,
            'imported' => $importedCount,
            'failed' => $failedCount,
            'time' => $elapsed . 's',
            'status' => ($failedCount === 0) ? 'SUCCESS' : 'SUCCESS_WITH_SKIPS',
        ];
    }

    /**
     * Uji coba primary typeName dan daftar fallback untuk menemukan nama layer yang aktif di GeoServer.
     */
    protected function discoverWorkingTypeName(array $config): ?string
    {
        $candidates = array_unique(array_merge([$config['typeName']], $config['fallbacks']));

        foreach ($candidates as $typeName) {
            try {
                $res = Http::withoutVerifying()
                    ->timeout(15)
                    ->get($this->baseUrl, [
                        'service' => 'WFS',
                        'version' => '1.0.0',
                        'request' => 'GetFeature',
                        'outputFormat' => 'application/json',
                        'typeName' => $typeName,
                        'maxFeatures' => 1,
                    ]);

                $body = $res->body();
                // Validasi apakah respons benar-benar GeoJSON
                if ($res->successful() && str_starts_with(trim($body), '{')) {
                    $json = json_decode($body, true);
                    if (isset($json['features']) || isset($json['type'])) {
                        return $typeName;
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }

    /**
     * Request payload GeoJSON penuh dari GeoServer WFS.
     */
    protected function fetchGeoJson(string $typeName): ?array
    {
        try {
            $response = Http::withoutVerifying()
                ->timeout(300)
                ->get($this->baseUrl, [
                    'service' => 'WFS',
                    'version' => '1.0.0',
                    'request' => 'GetFeature',
                    'outputFormat' => 'application/json',
                    'typeName' => $typeName,
                ]);

            if (!$response->successful()) {
                $this->error(" HTTP Error {$response->status()}: " . substr(strip_tags($response->body()), 0, 150));
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            $this->error(" Exception saat mengambil data WFS: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Ekstraksi GID asli dari berbagai variasi field GeoServer
     */
    protected function extractGid(array $props): ?int
    {
        $candidates = ['gid', 'objectid', 'id', 'fid_', 'ogc_fid'];
        foreach ($candidates as $cand) {
            if (isset($props[$cand]) && is_numeric($props[$cand])) {
                return (int) $props[$cand];
            }
        }
        return null;
    }

    /**
     * Ekstraksi nama fitur spasial cerdas berdasarkan jenis layer
     */
    protected function extractNama(string $kategori, array $props): ?string
    {
        if (!empty($props['nama']) && is_string($props['nama'])) {
            return trim($props['nama']);
        }

        switch ($kategori) {
            case 'danau':
            case 'waduk':
                return !empty($props['jenis']) ? trim($props['jenis']) : ucfirst($kategori);

            case 'sungai_besar':
                return 'Sungai Besar';

            case 'sungai_kecil':
                return 'Sungai Kecil';

            case 'ketinggian':
                if (!empty($props['interval'])) {
                    return "Kontur Interval {$props['interval']}m";
                }
                return 'Garis Kontur';

            case 'das':
                if (!empty($props['layer'])) {
                    return trim($props['layer']);
                }
                return 'Daerah Aliran Sungai';

            case 'geologi':
                if (!empty($props['namobj'])) {
                    return trim($props['namobj']);
                }
                if (!empty($props['remark'])) {
                    return trim($props['remark']);
                }
                return 'Formasi Geologi';

            case 'morfologi':
                if (!empty($props['morfologi'])) {
                    return "Morfologi " . trim($props['morfologi']);
                }
                if (!empty($props['klas'])) {
                    return "Morfologi " . trim($props['klas']);
                }
                return 'Bentuk Morfologi';

            case 'sumber_mata_air':
                if (!empty($props['layer'])) {
                    return "Mata Air (" . trim($props['layer']) . ")";
                }
                return 'Sumber Mata Air';

            default:
                return $props['layer'] ?? ($props['namobj'] ?? null);
        }
    }

    /**
     * Ekstraksi klasifikasi / jenis fitur spasial
     */
    protected function extractJenis(string $kategori, array $props, array $config): ?string
    {
        if (!empty($props['jenis']) && is_string($props['jenis'])) {
            return trim($props['jenis']);
        }

        switch ($kategori) {
            case 'ketinggian':
                return 'Garis Kontur';

            case 'das':
                return 'Daerah Aliran Sungai';

            case 'geologi':
                return $props['simobj'] ?? ($props['umurobj'] ?? $config['default_jenis']);

            case 'morfologi':
                return $props['klas'] ?? ($props['kelerengan'] ?? $config['default_jenis']);

            case 'sumber_mata_air':
                return 'Mata Air';

            default:
                return $config['default_jenis'];
        }
    }

    /**
     * Bangun teks keterangan informatif (debit, formasi geologi, elevasi/interval, luas, sumber)
     */
    protected function extractKeterangan(string $kategori, array $props): ?string
    {
        $parts = [];

        switch ($kategori) {
            case 'danau':
            case 'waduk':
                if (!empty($props['luas'])) {
                    $parts[] = "Luas: " . number_format((float) $props['luas'], 0, ',', '.') . " m²";
                }
                if (!empty($props['panjang'])) {
                    $parts[] = "Keliling/Panjang: " . number_format((float) $props['panjang'], 0, ',', '.') . " m";
                }
                if (!empty($props['sumber'])) {
                    $parts[] = "Sumber: {$props['sumber']}";
                }
                break;

            case 'sungai_besar':
            case 'sungai_kecil':
                if (!empty($props['panjang'])) {
                    $parts[] = "Panjang: " . number_format((float) $props['panjang'], 0, ',', '.') . " m";
                }
                if (!empty($props['luas'])) {
                    $parts[] = "Luas Area: " . number_format((float) $props['luas'], 0, ',', '.') . " m²";
                }
                if (!empty($props['sumber'])) {
                    $parts[] = "Sumber: {$props['sumber']}";
                }
                break;

            case 'ketinggian':
                if (!empty($props['interval'])) {
                    $parts[] = "Interval Kontur: {$props['interval']} m";
                }
                if (!empty($props['panjang'])) {
                    $parts[] = "Panjang Garis: " . number_format((float) $props['panjang'], 0, ',', '.') . " m";
                }
                if (!empty($props['sumber'])) {
                    $parts[] = "Sumber: {$props['sumber']}";
                }
                break;

            case 'das':
                if (!empty($props['luas'])) {
                    $parts[] = "Luas DAS: " . number_format((float) $props['luas'], 0, ',', '.') . " ha/m²";
                }
                if (!empty($props['sumber'])) {
                    $parts[] = "Sumber: {$props['sumber']}";
                }
                break;

            case 'geologi':
                if (!empty($props['remark'])) {
                    $parts[] = "Formasi: {$props['remark']}";
                }
                if (!empty($props['umurobj'])) {
                    $parts[] = "Umur: {$props['umurobj']}";
                }
                if (!empty($props['simobj'])) {
                    $parts[] = "Simbol: {$props['simobj']}";
                }
                break;

            case 'morfologi':
                if (!empty($props['kelerengan'])) {
                    $parts[] = "Kelerengan: {$props['kelerengan']}";
                }
                if (!empty($props['morfologi'])) {
                    $parts[] = "Bentuk: {$props['morfologi']}";
                }
                if (!empty($props['klas'])) {
                    $parts[] = "Klasifikasi: {$props['klas']}";
                }
                if (!empty($props['sumber'])) {
                    $parts[] = "Sumber: {$props['sumber']}";
                }
                break;

            case 'sumber_mata_air':
                if (!empty($props['layer'])) {
                    $parts[] = "Kapasitas/Debit: {$props['layer']}";
                }
                break;
        }

        return !empty($parts) ? implode(' | ', $parts) : null;
    }

    /**
     * Tampilkan rekap tabel hasil impor pada console
     */
    protected function displaySummaryTable(array $summary, float $startTime): void
    {
        $headers = ['Kategori Layer', 'Tema', 'Nama Lengkap Layer', 'GeoServer Total', 'Tersimpan', 'Gagal/Skip', 'Durasi', 'Status'];
        $rows = [];

        $totalFound = 0;
        $totalImported = 0;
        $totalFailed = 0;

        foreach ($summary as $item) {
            $totalFound += $item['found'];
            $totalImported += $item['imported'];
            $totalFailed += $item['failed'];

            $statusFormatted = match ($item['status']) {
                'SUCCESS' => '<info>SUCCESS</info>',
                'SUCCESS_WITH_SKIPS' => '<comment>PARTIAL</comment>',
                'EMPTY' => '<comment>EMPTY</comment>',
                default => '<error>' . $item['status'] . '</error>',
            };

            $rows[] = [
                $item['layer'],
                strtoupper($item['tema']),
                $item['label'],
                number_format($item['found']),
                number_format($item['imported']),
                number_format($item['failed']),
                $item['time'],
                $statusFormatted,
            ];
        }

        $totalElapsed = round(microtime(true) - $startTime, 2);

        $this->newLine();
        $this->line("==========================================================================================");
        $this->info("                               RINGKASAN IMPOR DATA SPASIAL                               ");
        $this->line("==========================================================================================");
        $this->table($headers, $rows);

        $this->info(sprintf(
            "TOTAL KESELURUHAN: %s fitur ditemukan, %s berhasil diimpor, %s gagal/skip. Total waktu: %s detik.",
            number_format($totalFound),
            number_format($totalImported),
            number_format($totalFailed),
            $totalElapsed
        ));
        $this->line("==========================================================================================");
    }
}
