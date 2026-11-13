<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\District;
use App\Models\Subdistrict;
use ZipArchive;

class ImportOptDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:opt-database {--file= : Path ke file OPT Database Pangan (92026).xlsx} {--truncate : Kosongkan tabel opt_reports sebelum mengimpor}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor seluruh 38 kolom dataset OPT Database Pangan (92026).xlsx ke tabel opt_reports sesuai standar Juknis POPT 2021';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $defaultPath = '/Volumes/APPLE02/SINORMATANI/DATA/OPT Database Pangan (92026).xlsx';
        $filePath = $this->option('file') ?: $defaultPath;
        $truncate = $this->option('truncate');

        $this->info("==========================================================");
        $this->info("  SINORMATANI - IMPOR DATABASE OPT LENGKAP 38 KOLOM       ");
        $this->info("==========================================================");
        $this->info("File Sumber : " . $filePath);

        if (!file_exists($filePath)) {
            $this->error("File tidak ditemukan di: " . $filePath);
            return 1;
        }

        // 1. Mapping Kecamatan Resmi Banyuwangi
        $districtMap = [];
        foreach (District::all() as $d) {
            $districtMap[strtolower(trim($d->name))] = [
                'id' => $d->id,
                'name' => trim($d->name),
            ];
        }

        // Penanganan variasi nama kecamatan / desa yang terdata di kolom kecamatan
        $aliasKecamatan = [
            'glenmor' => 'glenmore',
            'tegalsari' => 'tegalsari',
            'genteng' => 'genteng',
            'kabat' => 'kabat',
            'pesanggaran' => 'pesanggaran',
            'wongsorejo' => 'wongsorejo',
            'wringin' => 'gambiran',      // Desa Wringinagung
            'wonosari' => 'srono',        // Desa Wonosari
            'sumberbaru' => 'singojuruh', // Desa Sumberbaru
            'kendalrejo' => 'tegaldlimo', // Desa Kendalrejo
            'banjar' => 'glagah',         // Desa Banjarsari
        ];

        // 2. Mapping Desa Ter-scope ke Kecamatan
        $subdistricts = Subdistrict::all();
        $scopedSubdistrictMap = [];
        $uniqueSubdistricts = [];
        $subNameCounts = [];

        foreach ($subdistricts as $s) {
            $norm = $this->normalizeName($s->name);
            $scopedSubdistrictMap[$s->id_district . '_' . $norm] = $s->id;
            $subNameCounts[$norm][] = ['id' => $s->id, 'district_id' => $s->id_district];
        }
        foreach ($subNameCounts as $norm => $matches) {
            if (count($matches) === 1) {
                $uniqueSubdistricts[$norm] = $matches[0];
            }
        }

        if ($truncate) {
            $this->warn("Mengosongkan tabel opt_reports...");
            DB::table('opt_reports')->truncate();
            $this->info("Tabel opt_reports berhasil dikosongkan.");
        }

        // 3. Baca Excel secara Streaming melalui ZipArchive
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            $this->error("Gagal membuka file zip Excel: " . $filePath);
            return 1;
        }

        $sharedStrings = $this->loadSharedStrings($zip);
        $xmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (!$xmlContent) {
            $this->error("Lembar sheet1.xml tidak ditemukan di dalam arsip Excel.");
            return 1;
        }

        $xml = simplexml_load_string($xmlContent);
        unset($xmlContent);

        $rowCount = count($xml->sheetData->row);
        $this->info("Total Baris di Sheet: " . number_format($rowCount));

        $batch = [];
        $batchSize = 1000;
        $totalImported = 0;
        $totalCoordsParsed = 0;
        $now = now();

        $bar = $this->output->createProgressBar($rowCount);
        $bar->start();

        foreach ($xml->sheetData->row as $row) {
            $bar->advance();
            $cols = $this->extractRowColumns($row, $sharedStrings);

            $rawTahun = trim($cols['A'] ?? '');
            if (empty($rawTahun) || strtolower($rawTahun) === 'tahun') {
                continue; // Skip baris header
            }

            $tahun = (int)round((float)$rawTahun);
            if ($tahun < 1900) {
                continue;
            }

            $bulan = (int)round((float)($cols['B'] ?? 1));
            $periode = (int)round((float)($cols['C'] ?? 1));
            $musimTanam = $this->cleanString($cols['D'] ?? '');
            $kabupaten = $this->cleanString($cols['E'] ?? 'Banyuwangi') ?: 'Banyuwangi';

            // Normalisasi Kecamatan
            $rawKec = strtolower(trim($cols['F'] ?? ''));
            $mappedKec = $aliasKecamatan[$rawKec] ?? $rawKec;
            $distInfo = $districtMap[$mappedKec] ?? null;
            $districtId = $distInfo['id'] ?? null;
            $kecamatanName = $distInfo['name'] ?? ucwords(trim($cols['F'] ?? ''));

            $desa = $this->cleanString($cols['G'] ?? '');
            $komoditas = ucwords(strtolower(trim($cols['H'] ?? '')));
            $umurHst = (int)round((float)($cols['I'] ?? 0));
            $varietas = $this->cleanString($cols['J'] ?? '');
            $luasTanam = (float)($cols['K'] ?? 0);
            $opt = trim($cols['L'] ?? '');

            if (empty($kecamatanName) || empty($komoditas) || empty($opt)) {
                continue;
            }

            // Subdistricts matching
            $subdistrictId = null;
            if ($desa) {
                $desaNorm = $this->normalizeName($desa);
                if ($districtId && isset($scopedSubdistrictMap[$districtId . '_' . $desaNorm])) {
                    $subdistrictId = $scopedSubdistrictMap[$districtId . '_' . $desaNorm];
                } elseif (isset($uniqueSubdistricts[$desaNorm])) {
                    $subdistrictId = $uniqueSubdistricts[$desaNorm]['id'];
                }
            }

            // Sisa Serangan
            $ssr = (float)($cols['M'] ?? 0);
            $sss = (float)($cols['N'] ?? 0);
            $ssb = (float)($cols['O'] ?? 0);
            $ssp = (float)($cols['P'] ?? 0);
            $ssj = (float)($cols['Q'] ?? 0);

            // Terkendali & Panen
            $terkendali = (float)($cols['R'] ?? 0);
            $panen = (float)($cols['S'] ?? 0);
            $persentase = (float)($cols['T'] ?? 0);

            // Luas Tambah Serangan (Kasus Baru)
            $ltsr = (float)($cols['U'] ?? 0);
            $ltss = (float)($cols['V'] ?? 0);
            $ltsb = (float)($cols['W'] ?? 0);
            $ltsp = (float)($cols['X'] ?? 0);
            $ltsj = (float)($cols['Y'] ?? 0);

            // Pengendalian
            $kimia = (float)($cols['Z'] ?? 0);
            $hayati = (float)($cols['AA'] ?? 0);
            $eradikasi = (float)($cols['AB'] ?? 0);
            $caraLain = (float)($cols['AC'] ?? 0);
            $jumlahPengendali = (float)($cols['AD'] ?? 0);

            // Luas Keadaan Serangan Aktif (Standing Attack)
            $lksr = (float)($cols['AE'] ?? 0);
            $lkss = (float)($cols['AF'] ?? 0);
            $lksb = (float)($cols['AG'] ?? 0);
            $lksp = (float)($cols['AH'] ?? 0);
            $lksj = (float)($cols['AI'] ?? 0);

            // Areal Waspada & Koordinat
            $waspada = (float)($cols['AJ'] ?? 0);

            $rawLat = trim($cols['AK'] ?? '');
            $rawLon = trim($cols['AL'] ?? '');
            [$latitude, $longitude] = $this->parseCoordinates($rawLat, $rawLon);
            if ($latitude !== null && $longitude !== null) {
                $totalCoordsParsed++;
            }

            $batch[] = [
                'district_id' => $districtId,
                'subdistrict_id' => $subdistrictId,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'periode' => $periode,
                'musim_tanam' => $musimTanam,
                'kabupaten' => $kabupaten,
                'kecamatan' => $kecamatanName,
                'desa' => $desa,
                'komoditas' => $komoditas,
                'varietas' => $varietas,
                'umur_hst' => $umurHst,
                'luas_tanam' => $luasTanam,
                'opt' => $opt,
                'ssr' => $ssr,
                'sss' => $sss,
                'ssb' => $ssb,
                'ssp' => $ssp,
                'ssj' => $ssj,
                'terkendali' => $terkendali,
                'panen' => $panen,
                'persentase' => $persentase,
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
                'lksr' => $lksr,
                'lkss' => $lkss,
                'lksb' => $lksb,
                'lksp' => $lksp,
                'lksj' => $lksj,
                'waspada' => $waspada,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= $batchSize) {
                DB::table('opt_reports')->insert($batch);
                $totalImported += count($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            DB::table('opt_reports')->insert($batch);
            $totalImported += count($batch);
        }

        $bar->finish();

        $this->info("\n\n==========================================================");
        $this->info("  PROSES IMPOR DATABASE OPT SELESAI DENGAN SUKSES!       ");
        $this->info("  Total Record di tabel opt_reports : " . number_format($totalImported));
        $this->info("  Titik Koordinat Tervalidasi Spasial : " . number_format($totalCoordsParsed));
        $this->info("==========================================================");

        return 0;
    }

    /**
     * Parsing dan pembersihan koordinat GPS lapangan yang fleksibel
     */
    private function parseCoordinates(?string $rawLat, ?string $rawLon): array
    {
        if (empty($rawLat)) {
            return [null, null];
        }

        $s = trim($rawLat);
        if ($s === '0' || $s === '0.0' || $s === '-' || $s === '_' || $s === '') {
            return [null, null];
        }

        // 1. Format Desimal Gabungan di Kolom Lat (Contoh: -8,20743,114,30642, atau -8.20743, 114.30642)
        if (preg_match('/(-?8[.,]\d+)\s*[,;\s\/]+\s*(11[34][.,]\d+)/', $s, $m)) {
            $lat = (float)str_replace(',', '.', $m[1]);
            $lon = (float)str_replace(',', '.', $m[2]);
            if ($lat > 0) $lat = -$lat; // Latitude Banyuwangi selalu di belahan bumi selatan (-)
            if ($lat >= -9.0 && $lat <= -7.5 && $lon >= 113.5 && $lon <= 115.0) {
                return [round($lat, 7), round($lon, 7)];
            }
        }

        // 2. Format OpenCamera / DMS (Contoh: -8020'16'',11406'33'' atau -8o18'33'' 114o3'31'')
        if (preg_match('/(-?8)[oO0°\s]+(\d{1,2})[\'’\s]+(\d{1,2}(?:[.,]\d+)?)[\'\"”\s]*.*?(\b11[34])[oO0°\s]+(\d{1,2})[\'’\s]+(\d{1,2}(?:[.,]\d+)?)/', $s, $m)) {
            $deg1 = (float)$m[1];
            $min1 = (float)$m[2];
            $sec1 = (float)str_replace(',', '.', $m[3]);

            $deg2 = (float)$m[4];
            $min2 = (float)$m[5];
            $sec2 = (float)str_replace(',', '.', $m[6]);

            $lat = -(abs($deg1) + ($min1 / 60.0) + ($sec1 / 3600.0));
            $lon = $deg2 + ($min2 / 60.0) + ($sec2 / 3600.0);

            if ($lat >= -9.0 && $lat <= -7.5 && $lon >= 113.5 && $lon <= 115.0) {
                return [round($lat, 7), round($lon, 7)];
            }
        }

        // 3. Format Terbalik (114 21 3 E 8 11 36 S)
        if (preg_match('/(11[34])\s+(\d{1,2})\s+(\d{1,2})\s*E\s+(8)\s+(\d{1,2})\s+(\d{1,2})\s*S/i', $s, $m)) {
            $lon = (float)$m[1] + ((float)$m[2] / 60.0) + ((float)$m[3] / 3600.0);
            $lat = -((float)$m[4] + ((float)$m[5] / 60.0) + ((float)$m[6] / 3600.0));

            if ($lat >= -9.0 && $lat <= -7.5 && $lon >= 113.5 && $lon <= 115.0) {
                return [round($lat, 7), round($lon, 7)];
            }
        }

        // 4. Cek Jika Masing-Masing Lat dan Lon Adalah Angka Numerik Valid Biasa
        if (is_numeric(str_replace(',', '.', $s))) {
            $lat = (float)str_replace(',', '.', $s);
            if ($lat > 0) $lat = -$lat;
            $lon = !empty($rawLon) && is_numeric(str_replace(',', '.', $rawLon)) ? (float)str_replace(',', '.', $rawLon) : null;

            if ($lon && $lat >= -9.0 && $lat <= -7.5 && $lon >= 113.5 && $lon <= 115.0) {
                return [round($lat, 7), round($lon, 7)];
            }
        }

        return [null, null];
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
        $clean = preg_replace('/[^a-z0-9]/', '', $s);
        return $clean;
    }

    private function cleanString(?string $str): ?string
    {
        if ($str === null) return null;
        $s = trim($str);
        if ($s === '-' || $s === '0.0' || $s === '' || $s === '0') {
            return null;
        }
        return $s;
    }
}
