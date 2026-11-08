<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OpenMeteoService;

class FetchAgroklimatForecastCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:fetch-weather {--days=14 : Jumlah hari ramalan ke depan}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tarik ramalan cuaca agroklimat harian dari Open-Meteo untuk seluruh kecamatan Banyuwangi';

    /**
     * Execute the console command.
     */
    public function handle(OpenMeteoService $weatherService)
    {
        $days = (int)$this->option('days') ?: 14;

        $this->info("Menghubungi Open-Meteo API untuk menarik ramalan cuaca {$days} hari ke depan...");

        $res = $weatherService->syncDistrictForecasts($days);

        if ($res['success']) {
            $this->info("BERHASIL: " . $res['message']);
            return 0;
        } else {
            $this->error("GAGAL: " . $res['message']);
            return 1;
        }
    }
}
