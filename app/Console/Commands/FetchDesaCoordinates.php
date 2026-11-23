<?php

namespace App\Console\Commands;

use App\Models\Subdistrict;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class FetchDesaCoordinates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'desa:fetch-coordinates {--force : Tarik ulang semua meskipun koordinat sudah ada}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tarik data koordinat 217 kantor desa/kelurahan di Kabupaten Banyuwangi via Google Places API (New) — Text Search';

    /**
     * Daftar 28 nama Kelurahan resmi di Kabupaten Banyuwangi
     */
    protected array $kelurahanList = [
        // Kecamatan Banyuwangi (Seluruh 18 wilayah adalah Kelurahan)
        'PAKIS', 'SOBO', 'KEBALENAN', 'PENGANJURAN', 'TUKANGKAYU', 'KERTOSARI',
        'KARANGREJO', 'KEPATIHAN', 'PANDEREJO', 'SINGONEGARAN', 'TEMENGGUNGAN',
        'KAMPUNG MELAYU', 'KAMPUNGMANDAR', 'LATENG', 'SINGOTRUNAN', 'PENGANTIGAN',
        'SUMBERREJO', 'TAMANBARU',
        // Kecamatan Giri (4)
        'BOYOLANGU', 'MOJOPANGGUNG', 'PENATABAN', 'GIRI',
        // Kecamatan Kalipuro (4)
        'KALIPURO', 'KLATAK', 'GOMBENGSARI', 'BULUSAN',
        // Kecamatan Glagah (2)
        'BAKUNGAN', 'BANJARSARI',
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $apiKey = config('services.google.places_api_key') ?: env('GOOGLE_PLACES_API_KEY');

        if (empty($apiKey)) {
            $this->error('GOOGLE_PLACES_API_KEY tidak ditemukan di environment (.env). Pastikan key sudah diatur.');
            return 1;
        }

        $force = (bool) $this->option('force');

        $query = Subdistrict::with('district')->orderBy('id', 'asc');
        if (!$force) {
            $query->whereNull('latitude');
        }

        $desas = $query->get();
        $total = $desas->count();

        if ($total === 0) {
            $this->info('Semua desa/kelurahan sudah memiliki data latitude/longitude. Gunakan opsi --force jika ingin menarik ulang.');
            return 0;
        }

        $this->info("Memulai penarikan koordinat Google Places API untuk {$total} desa/kelurahan di Kabupaten Banyuwangi...");
        $this->newLine();

        $successList = [];
        $failedList  = [];
        $csvRecords  = [];

        $progressBar = $this->output->createProgressBar($total);
        $progressBar->start();

        $apiUrl = 'https://places.googleapis.com/v1/places:searchText';
        $locationRestriction = [
            'rectangle' => [
                'low' => [
                    'latitude'  => -8.7800,
                    'longitude' => 113.8800,
                ],
                'high' => [
                    'latitude'  => -7.8500,
                    'longitude' => 114.6500,
                ],
            ],
        ];

        foreach ($desas as $desa) {
            $kecamatanName = optional($desa->district)->name ?? '';
            $rawDesaName   = trim($desa->name);
            $normDesaName  = strtoupper($rawDesaName);
            $normKecName   = strtoupper(trim($kecamatanName));

            // Tentukan status jenis: Kelurahan atau Desa
            $isKelurahan = ($normKecName === 'BANYUWANGI') || in_array($normDesaName, $this->kelurahanList);
            $tipe = $isKelurahan ? 'Kelurahan' : 'Desa';
            $prefix = $isKelurahan ? 'Kantor Kelurahan' : 'Kantor Desa';

            $cleanDesa = ucwords(strtolower($rawDesaName));
            $cleanKec  = ucwords(strtolower($kecamatanName));

            $primaryQuery = "{$prefix} {$cleanDesa} Kecamatan {$cleanKec} Banyuwangi";

            // Eksekusi request API
            $placeData = $this->searchPlace($apiUrl, $apiKey, $primaryQuery, $locationRestriction);

            // Fallback 1 jika tidak ditemukan: coba "Balai Desa" atau tanpa kata "Kecamatan"
            if (!$placeData && !$isKelurahan) {
                $fallbackQuery = "Balai Desa {$cleanDesa} {$cleanKec} Banyuwangi";
                $placeData = $this->searchPlace($apiUrl, $apiKey, $fallbackQuery, $locationRestriction);
            }

            // Fallback 2: "Kantor [Nama] [Kecamatan] Banyuwangi"
            if (!$placeData) {
                $fallbackQuery2 = "Kantor {$cleanDesa} {$cleanKec} Banyuwangi";
                $placeData = $this->searchPlace($apiUrl, $apiKey, $fallbackQuery2, $locationRestriction);
            }

            if ($placeData) {
                $placeId   = $placeData['id'] ?? null;
                $lat       = $placeData['location']['latitude'] ?? null;
                $lng       = $placeData['location']['longitude'] ?? null;
                $formatted = $placeData['formattedAddress'] ?? ($placeData['displayName']['text'] ?? null);

                // Update subdistricts
                $desa->update([
                    'google_place_id'   => $placeId,
                    'latitude'          => $lat,
                    'longitude'         => $lng,
                    'formatted_address' => $formatted,
                ]);

                // Update kolom spatial geom jika kolom ada
                if (Schema::hasColumn('subdistricts', 'geom') && $lat !== null && $lng !== null) {
                    try {
                        DB::statement("UPDATE subdistricts SET geom = ST_PointFromText('POINT({$lng} {$lat})', 4326) WHERE id = ?", [$desa->id]);
                    } catch (\Throwable $e) {
                        // Abaikan jika database spatial error
                    }
                }

                $successList[] = [
                    'id'        => $desa->id,
                    'desa'      => $cleanDesa,
                    'kecamatan' => $cleanKec,
                    'lat'       => $lat,
                    'lng'       => $lng,
                    'place_id'  => $placeId,
                    'address'   => $formatted,
                ];

                $csvRecords[] = [
                    $desa->id,
                    $desa->id_district,
                    $cleanKec,
                    $cleanDesa,
                    $tipe,
                    $placeId,
                    $lat,
                    $lng,
                    $formatted,
                    'SUCCESS',
                ];
            } else {
                $failedList[] = [
                    'id'        => $desa->id,
                    'desa'      => $cleanDesa,
                    'kecamatan' => $cleanKec,
                    'query'     => $primaryQuery,
                ];

                $csvRecords[] = [
                    $desa->id,
                    $desa->id_district,
                    $cleanKec,
                    $cleanDesa,
                    $tipe,
                    null,
                    null,
                    null,
                    null,
                    'NOT_FOUND',
                ];
            }

            $progressBar->advance();

            // Jeda 150ms agar request stabil dan tidak melampaui rate limit
            usleep(150000);
        }

        $progressBar->finish();
        $this->newLine(2);

        // Ekspor ke CSV Backup
        $timestamp = date('Ymd_His');
        $csvFilename = "koordinat_desa_banyuwangi_{$timestamp}.csv";
        $csvPath = storage_path("app/{$csvFilename}");

        $fileHandle = fopen($csvPath, 'w');
        fputcsv($fileHandle, [
            'id',
            'id_district',
            'kecamatan',
            'nama_desa',
            'tipe',
            'google_place_id',
            'latitude',
            'longitude',
            'formatted_address',
            'status',
        ]);

        foreach ($csvRecords as $record) {
            fputcsv($fileHandle, $record);
        }
        fclose($fileHandle);

        $this->info("Backup CSV berhasil disimpan di: {$csvPath}");

        // Tampilkan Ringkasan
        $this->newLine();
        $this->info("=== RINGKASAN PENARIKAN KOORDINAT GOOGLE PLACES API ===");
        $this->line("Total Desa Diproses  : {$total}");
        $this->line("Berhasil Ditemukan   : <fg=green>" . count($successList) . "</>");
        $this->line("Gagal Ditemukan      : <fg=red>" . count($failedList) . "</>");

        if (!empty($failedList)) {
            $this->newLine();
            $this->warn("Daftar Desa/Kelurahan yang Tidak Ditemukan:");
            $this->table(['ID', 'Desa', 'Kecamatan', 'Query yang Dicoba'], $failedList);
        }

        return 0;
    }

    /**
     * Request ke Google Places API (New) Text Search
     */
    protected function searchPlace(string $url, string $apiKey, string $textQuery, array $locationRestriction): ?array
    {
        try {
            $response = Http::withHeaders([
                'Content-Type'     => 'application/json',
                'X-Goog-Api-Key'   => $apiKey,
                'X-Goog-FieldMask' => 'places.id,places.displayName,places.formattedAddress,places.location',
            ])->timeout(10)->post($url, [
                'textQuery'           => $textQuery,
                'locationRestriction' => $locationRestriction,
                'maxResultCount'      => 1,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['places']) && is_array($data['places'])) {
                    return $data['places'][0];
                }
            } else {
                \Log::warning("Google Places API error [{$response->status()}]: " . $response->body());
            }
        } catch (\Throwable $e) {
            \Log::error("Google Places API exception: " . $e->getMessage());
        }

        return null;
    }
}
