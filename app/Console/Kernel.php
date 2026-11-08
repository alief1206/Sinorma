<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // 1. Tarik Data Ramalan Agroklimat 14 Hari dari Open-Meteo Setiap Pagi Jam 05:00 WIB
        $schedule->command('sinorma:fetch-weather')->dailyAt('05:00')->runInBackground();

        // 2. Analisis Rutin Mingguan Risiko Serangan OPT vs LTT (Setiap Senin Jam 06:00 WIB)
        $schedule->command('sinorma:analyze-opt')->weeklyOn(1, '06:00')->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
