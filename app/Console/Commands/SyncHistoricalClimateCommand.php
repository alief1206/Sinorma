<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OpenMeteoService;
use App\Models\OptReport;
use App\Models\AgroklimatForecast;

class SyncHistoricalClimateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:sync-climate 
                            {--year= : Tahun spesifik yang ingin ditarik (misal 2017)} 
                            {--month= : Bulan spesifik yang ingin ditarik (1-12)}
                            {--all : Sinkronkan seluruh periode tahun 2017 s/d 2025}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan data iklim historis (Open-Meteo Archive API) presisi sesuai seluruh bulan dan tahun serangan OPT di Banyuwangi';

    /**
     * Execute the console command.
     */
    public function handle(OpenMeteoService $weatherService)
    {
        $year = $this->option('year') ? (int)$this->option('year') : null;
        $month = $this->option('month') ? (int)$this->option('month') : null;

        $this->info("======================================================================");
        $this->info("    SINORMA TANI - SINKRONISASI DATA IKLIM HISTORIS DENGAN DATA OPT   ");
        $this->info("======================================================================");

        // 1. Cek ketersediaan data serangan OPT di database
        $optQuery = OptReport::select('tahun', 'bulan')
            ->when($year, fn($q) => $q->where('tahun', $year))
            ->when($month, fn($q) => $q->where('bulan', $month))
            ->groupBy('tahun', 'bulan')
            ->orderBy('tahun')
            ->orderBy('bulan');

        $periods = $optQuery->get();

        if ($periods->isEmpty()) {
            $this->error("❌ Tidak ditemukan data serangan OPT untuk kriteria tahun: " . ($year ?: 'Semua') . ", bulan: " . ($month ?: 'Semua'));
            return 1;
        }

        $yearsFound = $periods->pluck('tahun')->unique()->values()->all();
        $this->info("Ditemukan " . count($periods) . " periode bulan dengan laporan serangan OPT pada tahun: " . implode(', ', $yearsFound));
        $this->info("Memulai penarikan data iklim harian (Suhu, Hujan, RH, Angin) dari Open-Meteo Archive API untuk 25 kecamatan...");
        $this->newLine();

        $startTime = microtime(true);

        $res = $weatherService->syncHistoricalClimateForOptPeriods($year, $month, function($msg, $curr, $total) {
            $pct = round(($curr / $total) * 100);
            $this->line(" [{$curr}/{$total} - {$pct}%] {$msg}");
        });

        $elapsed = round(microtime(true) - $startTime, 2);

        $this->newLine();
        if ($res['success']) {
            $this->info("======================================================================");
            $this->info("  ✅ SINKRONISASI IKLIM SELESAI ({$elapsed} detik)");
            $this->info("  Total Rekaman Cuaca Harian Tersimpan: " . number_format($res['records_count']) . " baris");
            $this->info("  Tahun yang Berhasil Disinkronkan: " . implode(', ', $res['years_synced'] ?? []));
            $this->info("======================================================================");

            // Tampilkan Ringkasan Kondisi Iklim yang Masuk
            $summary = AgroklimatForecast::whereIn('tanggal_ramalan', function($q) use ($yearsFound) {
                $q->selectRaw("DATE(tanggal_ramalan)")
                  ->from('agroklimat_forecasts')
                  ->whereIn(OptReport::raw('YEAR(tanggal_ramalan)'), $yearsFound);
            })
            ->selectRaw('YEAR(tanggal_ramalan) as thn, COUNT(*) as cnt, ROUND(AVG(suhu_rata), 1) as avg_temp, ROUND(AVG(kelembapan_rata_persen), 1) as avg_rh, ROUND(SUM(curah_hujan_mm)/25, 1) as avg_rain_mm')
            ->groupBy('thn')
            ->orderBy('thn')
            ->get();

            if ($summary->isNotEmpty()) {
                $this->table(
                    ['Tahun', 'Total Baris Data', 'Rata-rata Suhu (°C)', 'Rata-rata RH (%)', 'Rata-rata Curah Hujan (mm/kec)'],
                    $summary->map(fn($s) => [
                        $s->thn,
                        number_format($s->cnt),
                        $s->avg_temp . ' °C',
                        $s->avg_rh . ' %',
                        number_format($s->avg_rain_mm, 1) . ' mm'
                    ])
                );
            }

            return 0;
        } else {
            $this->error("❌ Gagal: " . $res['message']);
            return 1;
        }
    }
}
