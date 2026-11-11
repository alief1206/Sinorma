<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImportLp2bCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:lp2b 
                            {--shp= : Path ke berkas LP2B .shp} 
                            {--dbf= : Path ke berkas LP2B .dbf}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor data spasial LP2B Banyuwangi 2026 (Lahan Pertanian Pangan Berkelanjutan) ke database tabel LP2B_2026';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("===================================================================");
        $this->info(" IMPOR DATA SPASIAL LP2B BANYUWANGI 2026 KE TABEL `LP2B_2026`     ");
        $this->info("===================================================================");

        $defaultShp = '/Volumes/APPLE02/SINORMATANI/DATA/shp LP2B Banyuwangi 2026 juli 26/LP2B_KAB_BANYUWANGI_JULI_2026.shp';
        $defaultDbf = '/Volumes/APPLE02/SINORMATANI/DATA/shp LP2B Banyuwangi 2026 juli 26/LP2B_KAB_BANYUWANGI_JULI_2026.dbf';

        $shpPath = $this->option('shp') ?: $defaultShp;
        $dbfPath = $this->option('dbf') ?: $defaultDbf;

        if (!File::exists($shpPath) || !File::exists($dbfPath)) {
            $this->error("Berkas SHP atau DBF tidak ditemukan!");
            $this->line("SHP: {$shpPath}");
            $this->line("DBF: {$dbfPath}");
            return 1;
        }

        $scriptPath = app_path('Console/Commands/scripts/import_lp2b.py');
        $this->info("Menjalankan script Python parser & spatial match...");

        $escapedScript = escapeshellarg($scriptPath);
        $escapedShp = escapeshellarg($shpPath);
        $escapedDbf = escapeshellarg($dbfPath);

        $cmd = "python3 {$escapedScript} {$escapedShp} {$escapedDbf} 2>&1";
        passthru($cmd, $returnCode);

        if ($returnCode !== 0) {
            $this->error("Gagal mengimpor LP2B.");
            return 1;
        }

        // Tampilkan ringkasan data dari database
        $this->newLine();
        $summary = DB::table('lp2b_2026')
            ->select('lp2b', 'lbs', DB::raw('COUNT(*) as total_poligon'), DB::raw('ROUND(SUM(luas), 2) as total_ha'))
            ->groupBy('lp2b', 'lbs')
            ->get();

        $rows = [];
        foreach ($summary as $s) {
            $rows[] = [
                $s->lp2b,
                $s->lbs,
                number_format($s->total_poligon),
                number_format($s->total_ha, 2) . ' Ha',
            ];
        }

        $this->table(['Status LP2B', 'Status LBS', 'Jumlah Poligon', 'Total Luas (Ha)'], $rows);
        $totalCount = DB::table('lp2b_2026')->count();
        $totalHa = DB::table('lp2b_2026')->sum('luas');

        $this->info("Total: " . number_format($totalCount) . " poligon, " . number_format($totalHa, 2) . " Hektar tersimpan di tabel `LP2B_2026`.");
        return 0;
    }
}
