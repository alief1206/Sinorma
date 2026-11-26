<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class SyncSiskaperbapoPricesCommand extends Command
{
    protected $signature = 'sinorma:sync-siskaperbapo
                            {--days=30 : Jumlah hari ke belakang untuk ditarik dari SISKAPERBAPO (abaikan jika --from-cache)}
                            {--end-date= : Tanggal akhir (YYYY-MM-DD), default hari ini}
                            {--workers=10 : Jumlah worker paralel untuk scraping}
                            {--refresh : Paksa tarik ulang jendela terbaru meskipun sudah ada di cache}
                            {--full-import : Impor ulang seluruh riwayat dari SQLite cache ke MariaDB}
                            {--no-export : Lewati penulisan ulang file CSV/XLSX di folder DATA}
                            {--from-cache : Hanya impor dari SQLite cache tanpa menarik ulang dari web}
                            {--csv= : Opsional path CSV harian untuk diimpor}
                            {--export-dir=/Volumes/APPLE02/SINORMATANI/DATA : Direktori ekspor CSV/XLSX}';

    protected $description = 'Sinkronkan data harga pangan & pupuk SISKAPERBAPO Kab. Banyuwangi (harian & ringkasan tren bulanan) ke database SINORMATANI';

    public function handle(): int
    {
        $fromCache = (bool) $this->option('from-cache');
        $fullImport = (bool) $this->option('full-import');
        $refresh = (bool) $this->option('refresh');
        $noExport = (bool) $this->option('no-export');
        $csvOption = $this->option('csv');
        $days = max(1, (int) $this->option('days'));
        $workers = max(1, min(16, (int) $this->option('workers')));
        $endDate = $this->option('end-date') ?: date('Y-m-d');
        $exportDir = $this->option('export-dir') ?: '/Volumes/APPLE02/SINORMATANI/DATA';

        $scriptPath = base_path('app/Console/Commands/scripts/extract_siskaperbapo.py');
        $cacheDb = storage_path('app/siskaperbapo_cache.sqlite');
        $defaultCsv = rtrim($exportDir, '/') . '/siskaperbapo_banyuwangi_5tahun_harian.csv';

        $sinceDate = null;
        if (!$fromCache && !$csvOption) {
            $this->info("Menarik data SISKAPERBAPO ({$days} hari sampai {$endDate})...");
            $pythonBin = file_exists('/usr/bin/python3') ? '/usr/bin/python3' : 'python3';
            $cmdArgs = [
                $pythonBin,
                $scriptPath,
                '--days=' . $days,
                '--end-date=' . $endDate,
                '--workers=' . $workers,
                '--cache-db=' . $cacheDb,
                '--export-dir=' . $exportDir,
            ];
            if ($refresh) {
                $cmdArgs[] = '--refresh';
            }
            if ($noExport) {
                $cmdArgs[] = '--no-export';
            }

            $process = new Process($cmdArgs);
            $process->setTimeout(600);
            $process->run(function ($type, $buffer) {
                $this->output->write($buffer);
            });

            if (!$process->isSuccessful()) {
                $this->error("Skrip ekstraksi gagal (exit {$process->getExitCode()}): " . $process->getErrorOutput());
                return 1;
            }

            if (!$fullImport) {
                $sinceDate = date('Y-m-d', strtotime($endDate . ' -' . ($days + 2) . ' days'));
            }
        }

        $csvPath = $csvOption ?: $defaultCsv;

        if (file_exists($cacheDb) && !$csvOption) {
            $imported = $this->importFromSqlite($cacheDb, $sinceDate);
        } elseif (file_exists($csvPath)) {
            $imported = $this->importFromCsv($csvPath);
        } else {
            $this->error("Tidak ditemukan sumber SQLite cache ({$cacheDb}) maupun CSV ({$csvPath}).");
            return 1;
        }

        $this->info("Total baris harian di-upsert: " . number_format($imported));

        $this->info("Membangun ulang ringkasan tren bulanan (commodity_monthly_trends)...");
        $monthlyCount = $this->rebuildMonthlyTrends();
        $this->info("Ringkasan tren bulanan siap: " . number_format($monthlyCount) . " baris.");

        Cache::flush();
        $this->info("Sinkronisasi SISKAPERBAPO selesai.");

        return 0;
    }

    private function importFromSqlite(string $sqlitePath, ?string $sinceDate = null): int
    {
        $this->info("Mengimpor dari SQLite cache: {$sqlitePath}" . ($sinceDate ? " (mulai {$sinceDate})" : ''));
        $pdo = new \PDO('sqlite:' . $sqlitePath);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        if ($sinceDate) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM prices WHERE tanggal >= ?');
            $cntStmt->execute([$sinceDate]);
            $total = (int) $cntStmt->fetchColumn();

            $stmt = $pdo->prepare("
                SELECT tanggal,
                       CAST(substr(tanggal,1,4) AS INTEGER) AS tahun,
                       CAST(substr(tanggal,6,2) AS INTEGER) AS bulan,
                       pasar_code, pasar_nama, cat_code, cat_nama, kelompok, komoditas, satuan, harga
                FROM prices
                WHERE tanggal >= ?
            ");
            $stmt->execute([$sinceDate]);
        } else {
            $total = (int) $pdo->query('SELECT COUNT(*) FROM prices')->fetchColumn();
            $stmt = $pdo->query("
                SELECT tanggal,
                       CAST(substr(tanggal,1,4) AS INTEGER) AS tahun,
                       CAST(substr(tanggal,6,2) AS INTEGER) AS bulan,
                       pasar_code, pasar_nama, cat_code, cat_nama, kelompok, komoditas, satuan, harga
                FROM prices
            ");
        }
        $this->info("Total baris yang akan di-upsert: " . number_format($total));

        $now = date('Y-m-d H:i:s');
        $batch = [];
        $count = 0;

        DB::connection()->disableQueryLog();
        DB::connection()->unsetEventDispatcher();

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $harga = $row['harga'];
            $batch[] = [
                'tanggal' => $row['tanggal'],
                'tahun' => (int) $row['tahun'],
                'bulan' => (int) $row['bulan'],
                'pasar_kode' => $row['pasar_code'],
                'pasar_nama' => $row['pasar_nama'],
                'kategori_kode' => $row['cat_code'],
                'kategori_nama' => $row['cat_nama'],
                'kelompok' => $row['kelompok'],
                'komoditas' => $row['komoditas'],
                'satuan' => $row['satuan'] ?: 'kg',
                'harga_rp' => ($harga !== null && (float) $harga > 0) ? round((float) $harga, 2) : null,
                'source' => 'siskaperbapo',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 1000) {
                $this->upsertPriceBatch($batch);
                $count += count($batch);
                $batch = [];
                if ($count % 50000 === 0) {
                    gc_collect_cycles();
                    $this->line("  Upserted " . number_format($count) . " / " . number_format($total) . " baris...");
                }
            }
        }

        if (!empty($batch)) {
            $this->upsertPriceBatch($batch);
            $count += count($batch);
        }

        return $count;
    }

    private function importFromCsv(string $csvPath): int
    {
        $this->info("Mengimpor dari CSV: {$csvPath}");
        $fh = fopen($csvPath, 'r');
        if (!$fh) {
            return 0;
        }

        $header = fgetcsv($fh);
        if (!$header) {
            fclose($fh);
            return 0;
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

        $now = date('Y-m-d H:i:s');
        $batch = [];
        $count = 0;

        DB::connection()->disableQueryLog();
        DB::connection()->unsetEventDispatcher();
        while (($cols = fgetcsv($fh)) !== false) {
            if (count($cols) < 11) {
                continue;
            }
            $hargaStr = trim($cols[10]);
            $batch[] = [
                'tanggal' => $cols[0],
                'tahun' => (int) $cols[1],
                'bulan' => (int) $cols[2],
                'pasar_kode' => $cols[3],
                'pasar_nama' => $cols[4],
                'kategori_kode' => $cols[5],
                'kategori_nama' => $cols[6],
                'kelompok' => $cols[7],
                'komoditas' => $cols[8],
                'satuan' => $cols[9] ?: 'kg',
                'harga_rp' => ($hargaStr !== '' && (float) $hargaStr > 0) ? round((float) $hargaStr, 2) : null,
                'source' => 'siskaperbapo',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 1000) {
                $this->upsertPriceBatch($batch);
                $count += count($batch);
                $batch = [];
            }
        }
        fclose($fh);

        if (!empty($batch)) {
            $this->upsertPriceBatch($batch);
            $count += count($batch);
        }

        return $count;
    }

    private function upsertPriceBatch(array $batch): void
    {
        if (empty($batch)) {
            return;
        }

        $pdo = DB::connection()->getPdo();
        $placeholders = [];
        $values = [];
        foreach ($batch as $row) {
            $placeholders[] = '(?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
            $values[] = $row['tanggal'];
            $values[] = $row['tahun'];
            $values[] = $row['bulan'];
            $values[] = $row['pasar_kode'];
            $values[] = $row['pasar_nama'];
            $values[] = $row['kategori_kode'];
            $values[] = $row['kategori_nama'];
            $values[] = $row['kelompok'];
            $values[] = $row['komoditas'];
            $values[] = $row['satuan'];
            $values[] = $row['harga_rp'];
            $values[] = $row['source'];
            $values[] = $row['created_at'];
            $values[] = $row['updated_at'];
        }

        $sql = 'INSERT INTO commodity_market_prices '
            . '(tanggal, tahun, bulan, pasar_kode, pasar_nama, kategori_kode, kategori_nama, kelompok, komoditas, satuan, harga_rp, source, created_at, updated_at) '
            . 'VALUES ' . implode(',', $placeholders)
            . ' ON DUPLICATE KEY UPDATE '
            . 'pasar_nama=VALUES(pasar_nama), kategori_nama=VALUES(kategori_nama), '
            . 'kelompok=VALUES(kelompok), satuan=VALUES(satuan), harga_rp=VALUES(harga_rp), updated_at=VALUES(updated_at)';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    }

    private function rebuildMonthlyTrends(): int
    {
        DB::statement('TRUNCATE TABLE commodity_monthly_trends');

        DB::statement("
            INSERT INTO commodity_monthly_trends (
                periode_bulan, tahun, bulan, pasar_kode, pasar_nama,
                kategori_kode, kategori_nama, kelompok, komoditas, satuan,
                harga_rata_rp, harga_min_rp, harga_max_rp, hari_tercatat,
                created_at, updated_at
            )
            SELECT
                DATE_FORMAT(tanggal, '%Y-%m') AS periode_bulan,
                tahun,
                bulan,
                pasar_kode,
                MAX(pasar_nama) AS pasar_nama,
                kategori_kode,
                MAX(kategori_nama) AS kategori_nama,
                MAX(kelompok) AS kelompok,
                komoditas,
                MAX(satuan) AS satuan,
                ROUND(AVG(harga_rp), 2) AS harga_rata_rp,
                ROUND(MIN(harga_rp), 2) AS harga_min_rp,
                ROUND(MAX(harga_rp), 2) AS harga_max_rp,
                COUNT(*) AS hari_tercatat,
                NOW(),
                NOW()
            FROM commodity_market_prices
            WHERE harga_rp IS NOT NULL AND harga_rp > 0
            GROUP BY DATE_FORMAT(tanggal, '%Y-%m'), tahun, bulan, pasar_kode, kategori_kode, komoditas
        ");

        return (int) DB::table('commodity_monthly_trends')->count();
    }
}
