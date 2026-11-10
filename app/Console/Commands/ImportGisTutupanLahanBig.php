<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportGisTutupanLahanBig extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gis:import-tutupan-lahan-big {--fresh : Kosongkan tabel sebelum impor} {--dir= : Direktori dataset shapefile}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor data spasial tutupan lahan budidaya non-sawah BIG (Perkebunan, Ladang/Tegalan, Kebun Campuran) ke MySQL';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("===================================================================");
        $this->info(" IMPOR DATA SPASIAL TUTUPAN LAHAN BIG (Rupabumi Indonesia 1:25K)   ");
        $this->info("===================================================================");

        $defaultDir = 'D:\\laragon\\OTHER\\database\\Banyuwangi_Jawa Timur_25K_LapakGIS';
        $sourceDir = $this->option('dir') ?: $defaultDir;

        if (!File::isDirectory($sourceDir)) {
            $this->error("Direktori sumber tidak ditemukan: {$sourceDir}");
            return 1;
        }

        $tempDir = storage_path('app/gis');
        if (!File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }
        $jsonOutputFile = $tempDir . DIRECTORY_SEPARATOR . 'tutupan_lahan_big.json';

        $scriptPath = app_path('Console/Commands/scripts/parse_shapefiles_big.py');
        $this->info("Memproses Shapefile & DBF via Python parser...");
        
        $escapedScript = escapeshellarg($scriptPath);
        $escapedSource = escapeshellarg($sourceDir);
        $escapedOutput = escapeshellarg($jsonOutputFile);
        
        $cmd = "python {$escapedScript} {$escapedSource} {$escapedOutput} 2>&1";
        exec($cmd, $output, $returnCode);

        if ($returnCode !== 0 || !File::exists($jsonOutputFile)) {
            $this->error("Gagal mengekstrak shapefile:");
            $this->line(implode("\n", $output));
            return 1;
        }

        $this->info("Parsing shapefile berhasil. Membaca data JSON...");
        $jsonContent = File::get($jsonOutputFile);
        $features = json_decode($jsonContent, true);

        if (!is_array($features) || empty($features)) {
            $this->error("Data JSON kosong atau tidak valid.");
            return 1;
        }

        $totalFeatures = count($features);
        $this->info("Total fitur terbaca: {$totalFeatures} poligon.");

        if ($this->option('fresh')) {
            $this->warn("Mengosongkan tabel 'spasial_tutupan_lahan_big'...");
            DB::table('spasial_tutupan_lahan_big')->truncate();
        }

        $this->info("Memasukkan data ke MySQL dengan spatial index WGS84 EPSG:4326...");
        $bar = $this->output->createProgressBar($totalFeatures);
        $bar->start();

        $successCount = 0;
        $failCount = 0;
        $chunkSize = 50;
        $chunks = array_chunk($features, $chunkSize);

        foreach ($chunks as $chunk) {
            foreach ($chunk as $item) {
                try {
                    $geomJson = json_encode($item['geometry']);
                    $escapedGeom = str_replace("'", "\\'", $geomJson);
                    $propsJson = json_encode($item['properties']);

                    DB::insert("
                        INSERT INTO spasial_tutupan_lahan_big 
                        (kategori, nama, fcode, remark, luas_ha, warna_hex, sumber, keterangan, properties, geom, geojson, created_at, updated_at)
                        VALUES (?, ?, ?, ?, 
                                ROUND(ST_Area(ST_GeomFromGeoJSON('{$escapedGeom}', 1, 4326)) / 10000.0, 4),
                                ?, ?, ?, ?, 
                                ST_GeomFromGeoJSON('{$escapedGeom}', 1, 4326), 
                                ?, NOW(), NOW())
                    ", [
                        $item['kategori'],
                        $item['nama'],
                        $item['fcode'] ?? null,
                        $item['remark'] ?? null,
                        $item['warna_hex'] ?? '#7F9C66',
                        $item['sumber'],
                        $item['keterangan'] ?? null,
                        $propsJson,
                        $geomJson
                    ]);

                    $successCount++;
                } catch (\Throwable $e) {
                    $failCount++;
                }
                $bar->advance();
            }
        }

        $bar->finish();
        $this->newLine(2);

        // Export standalone GeoJSON for frontend Leaflet
        $this->info("Membuat berkas GeoJSON mandiri untuk Leaflet...");
        $geoJsonFeatures = [];
        $records = DB::table('spasial_tutupan_lahan_big')->get();

        foreach ($records as $r) {
            $geoJsonFeatures[] = [
                'type' => 'Feature',
                'id' => $r->id,
                'properties' => [
                    'id' => $r->id,
                    'kategori' => $r->kategori,
                    'nama' => $r->nama,
                    'fcode' => $r->fcode,
                    'remark' => $r->remark,
                    'luas_ha' => (float)$r->luas_ha,
                    'warna_hex' => $r->warna_hex,
                    'sumber' => $r->sumber,
                    'keterangan' => $r->keterangan,
                ],
                'geometry' => json_decode($r->geojson, true)
            ];
        }

        $featureCollection = [
            'type' => 'FeatureCollection',
            'features' => $geoJsonFeatures
        ];

        $publicGeoJsonPath = public_path('peta_tutupan_lahan_big.geojson');
        File::put($publicGeoJsonPath, json_encode($featureCollection));
        $this->info("GeoJSON tersimpan di: {$publicGeoJsonPath}");

        // Summary table
        $summary = DB::table('spasial_tutupan_lahan_big')
            ->select('kategori', 'nama', 'warna_hex', DB::raw('COUNT(*) as total_poligon'), DB::raw('ROUND(SUM(luas_ha), 2) as total_luas_ha'))
            ->groupBy('kategori', 'nama', 'warna_hex')
            ->get();

        $rows = [];
        foreach ($summary as $s) {
            $rows[] = [
                $s->kategori,
                $s->nama,
                number_format($s->total_poligon),
                number_format($s->total_luas_ha, 2) . ' Ha',
                $s->warna_hex
            ];
        }

        $this->newLine();
        $this->table(['Kategori', 'Nama Layer', 'Jumlah Poligon', 'Total Luas (Ha)', 'Warna Peta'], $rows);

        $this->info("Selesai! {$successCount} data berhasil diimpor, {$failCount} gagal.");
        return 0;
    }
}
