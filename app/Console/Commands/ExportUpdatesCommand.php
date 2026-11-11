<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;

class ExportUpdatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:export-updates 
                            {--output= : Path atau nama file output} 
                            {--no-gzip : Simpan sebagai file teks .sql biasa (tanpa kompresi .gz)}
                            {--with-migrations : Sertakan juga record tabel migrations}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export tabel-tabel data baru/perubahan (opt_reports, ltt_reports, agroklimat, ai_pest, alsintan) ke file SQL siap import ke web';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tables = [
            'alsintan_reports',
            'ltt_reports',
            'opt_reports',
            'agroklimat_forecasts',
            'ai_pest_analyses',
        ];

        if ($this->option('with-migrations')) {
            $tables[] = 'migrations';
        }

        $timestamp = date('Ymd_His');
        $useGzip = !$this->option('no-gzip') && function_exists('gzopen');
        $ext = $useGzip ? 'sql.gz' : 'sql';
        
        $customOutput = $this->option('output');
        if ($customOutput) {
            $outputPath = $customOutput;
        } else {
            $outputPath = base_path("sinorma_updates_{$timestamp}.{$ext}");
        }

        $this->info("==================================================================");
        $this->info("       SINORMATANI - EXPORT TABEL PERUBAHAN KE SERVER WEB         ");
        $this->info("==================================================================");
        $this->line("Tabel yang akan diexport:");
        foreach ($tables as $t) {
            $this->line(" • {$t}");
        }
        $this->newLine();
        $this->line("Target File : {$outputPath}");
        $this->line("Format      : " . ($useGzip ? "Kompresi GZIP (.sql.gz) - Hemat Bandwidth & Anti Timeout" : "SQL Plain (.sql)"));
        $this->newLine();

        $pdo = DB::connection()->getPdo();
        $handle = $useGzip ? gzopen($outputPath, 'w9') : fopen($outputPath, 'w');

        if (!$handle) {
            $this->error("Gagal membuka file output untuk penulisan di: {$outputPath}");
            return 1;
        }

        $write = function ($str) use ($handle, $useGzip) {
            if ($useGzip) {
                gzwrite($handle, $str);
            } else {
                fwrite($handle, $str);
            }
        };

        // Header SQL
        $write("-- ========================================================\n");
        $write("-- SINORMATANI SQL DUMP - TABEL PERUBAHAN / MODUL BARU\n");
        $write("-- Dibuat otomatis oleh: php artisan sinorma:export-updates\n");
        $write("-- Waktu Export: " . date('Y-m-d H:i:s') . "\n");
        $write("-- ========================================================\n\n");
        $write("SET FOREIGN_KEY_CHECKS=0;\n");
        $write("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
        $write("SET time_zone = '+07:00';\n");
        $write("SET NAMES utf8mb4;\n\n");

        foreach ($tables as $table) {
            // Cek keberadaan tabel
            $exists = DB::select("SHOW TABLES LIKE '{$table}'");
            if (empty($exists)) {
                $this->warn("Tabel '{$table}' tidak ditemukan, dilewati.");
                continue;
            }

            $count = DB::table($table)->count();
            $this->info("Memproses tabel [{$table}] ({$count} data)...");

            // Ambil CREATE TABLE statement
            $createRes = DB::select("SHOW CREATE TABLE `{$table}`");
            if (!empty($createRes)) {
                $createRow = (array)$createRes[0];
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? null;

                $write("-- --------------------------------------------------------\n");
                $write("-- Struktur Tabel `{$table}`\n");
                $write("-- --------------------------------------------------------\n\n");
                $write("DROP TABLE IF EXISTS `{$table}`;\n");
                $write($createSql . ";\n\n");
            }

            if ($count === 0) {
                $write("-- (Tabel `{$table}` kosong)\n\n");
                continue;
            }

            $write("-- Isi Data Tabel `{$table}`\n");

            // Progress bar
            $bar = $this->output->createProgressBar($count);
            $bar->start();

            // Export data per batch (500 baris) agar memory efisien
            DB::table($table)->orderBy('id')->chunk(500, function ($rows) use ($write, $table, $pdo, $bar) {
                if ($rows->isEmpty()) {
                    return;
                }

                $firstRow = (array)$rows[0];
                $columns = array_keys($firstRow);
                $colNames = implode('`, `', $columns);

                $valuesList = [];
                foreach ($rows as $row) {
                    $rowArray = (array)$row;
                    $valStrings = [];
                    foreach ($columns as $col) {
                        $val = $rowArray[$col] ?? null;
                        if ($val === null) {
                            $valStrings[] = "NULL";
                        } elseif (is_numeric($val) && !is_string($val)) {
                            $valStrings[] = $val;
                        } else {
                            $valStrings[] = $pdo->quote($val);
                        }
                    }
                    $valuesList[] = "(" . implode(', ', $valStrings) . ")";
                    $bar->advance();
                }

                $write("INSERT INTO `{$table}` (`{$colNames}`) VALUES\n" . implode(",\n", $valuesList) . ";\n\n");
            });

            $bar->finish();
            $this->newLine();
        }

        $write("SET FOREIGN_KEY_CHECKS=1;\n");

        if ($useGzip) {
            gzclose($handle);
        } else {
            fclose($handle);
        }

        $fileSizeMb = round(filesize($outputPath) / (1024 * 1024), 2);
        $this->newLine();
        $this->info("==================================================================");
        $this->info("   BERHASIL! FILE EXPORT SELESAI DIBUAT                           ");
        $this->info("   Lokasi File : {$outputPath}");
        $this->info("   Ukuran File : {$fileSizeMb} MB");
        $this->info("   Status      : Siap langsung di-import di phpMyAdmin Web Server ");
        $this->info("==================================================================");

        return 0;
    }
}
