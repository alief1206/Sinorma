<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PestAiService;

class AnalyzePestRiskWeeklyCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:analyze-opt {--year= : Tahun analisis} {--month= : Bulan analisis} {--force : Jalankan paksa bypass cache}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Jalankan analisis mingguan AI (Gemini / Local Heuristic) terhadap risiko serangan OPT dan LTT';

    /**
     * Execute the console command.
     */
    public function handle(PestAiService $aiService)
    {
        $year = $this->option('year') ? (int)$this->option('year') : null;
        $month = $this->option('month') ? (int)$this->option('month') : null;

        $this->info("Memulai proses analisis inferensi AI untuk data LTT & OPT...");

        $res = $aiService->analyzePeriod($year, $month, 'cron');

        $this->info("Analisis Selesai! Sumber: " . strtoupper($res['source']));
        $this->info("Tingkat Risiko: " . strtoupper($res['risk_level']));
        $this->info("Hama Dominan: " . $res['dominant_opt']);
        $this->info("Total Serangan: " . number_format($res['attack_area_ha'], 2) . " Ha");
        $this->info("Rasio Pengendalian: " . number_format($res['control_ratio'], 2) . "%");
        $this->line("\nRingkasan Eksekutif:\n" . $res['executive_summary']);

        $this->line("\nRekomendasi Mitigasi:");
        foreach ($res['mitigation_recommendations'] as $i => $rec) {
            $this->line(($i + 1) . ". " . $rec);
        }

        return 0;
    }
}
