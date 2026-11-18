<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BppCenter;
use App\Models\ServiceFacility;
use Illuminate\Support\Facades\DB;

class RefineOfficeCoordinatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:refine-office-coordinates {--dry-run : Preview changes without saving to database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perbarui dan rapikan koordinat kantor pelayanan (BPP, Puskeswan, RPH) berdasarkan verifikasi Google Maps API (Places & Geocoding)';

    /**
     * Peta koordinat hasil verifikasi Google Maps API
     */
    public static array $verifiedCoordinates = [
        'bpp' => [
            1  => ['name' => 'BPP BANGOREJO',   'lat' => -8.4616659, 'lng' => 114.1632672, 'poi' => 'BPP BANGOREJO (Jl. Blokagung No.19 Kebondalem)'],
            2  => ['name' => 'BPP CLURING',      'lat' => -8.4284491, 'lng' => 114.2308241, 'poi' => 'BPP Cluring (Purwosari Benculuk)'],
            3  => ['name' => 'BPP GENTENG',      'lat' => -8.3668683, 'lng' => 114.1666809, 'poi' => 'BPP GENTENG (Dusun Cangaan Genteng Wetan)'],
            4  => ['name' => 'BPP GIRI',         'lat' => -8.2074916, 'lng' => 114.3585993, 'poi' => 'BPP GIRI BANYUWANGI (Mojopanggung Giri)'],
            5  => ['name' => 'BPP GLAGAH',       'lat' => -8.2167694, 'lng' => 114.3318948, 'poi' => 'Balai Penyuluhan Pertanian Glagah (Jl. Raya Lijen No.80 Rejosari)'],
            6  => ['name' => 'BPP KABAT',        'lat' => -8.2773296, 'lng' => 114.3175533, 'poi' => 'BPP Kecamatan Kabat (Jl. Raya Jember No.280 Kabat)'],
            7  => ['name' => 'BPP KALIBARU',     'lat' => -8.2854874, 'lng' => 113.9732663, 'poi' => 'BPP KALIBARU (Jl. Malangsari No.34 Kalibaru Kulon)'],
            8  => ['name' => 'BPP MUNCAR',       'lat' => -8.4803351, 'lng' => 114.3142920, 'poi' => 'BPP Muncar (Dusun Sidomulyo Sumberberas)'],
            9  => ['name' => 'BPP Pesanggaran',  'lat' => -8.5650405, 'lng' => 114.0889550, 'poi' => 'BPP Pesanggaran (Jl. Sukomade No.105 Sumbermulyo)'],
            10 => ['name' => 'BPP PURWOHARJO',   'lat' => -8.5488533, 'lng' => 114.2623786, 'poi' => 'BPP PURWOHARJO (Sumberasri Purwoharjo)'],
            11 => ['name' => 'BPP ROGOJAMPI',    'lat' => -8.3121380, 'lng' => 114.2801445, 'poi' => 'Balai Penyuluhan Pertanian (BPP) Rogojampi (Lemahbangdewo)'],
            12 => ['name' => 'BPP SEMPU',        'lat' => -8.3385562, 'lng' => 114.1490419, 'poi' => 'BPP Sempu (Jl. Raya Kalisetail Genteng Kulon)'],
            13 => ['name' => 'BPP SILIRAGUNG',   'lat' => -8.5549369, 'lng' => 114.1117278, 'poi' => 'BPP Kecamatan Siliragung (Dusun Krajan Siliragung)'],
            14 => ['name' => 'BPP SINGOJURUH',   'lat' => -8.3102471, 'lng' => 114.2391095, 'poi' => 'Balai Penyuluh Pertanian Singojuruh (Suruh)'],
            15 => ['name' => 'BPP SONGGON',      'lat' => -8.2355098, 'lng' => 114.2039184, 'poi' => 'Balai Penyuluhan Pertanian Songgon (Jl. Ahmad Yani Songgon)'],
            16 => ['name' => 'BPP SRONO',        'lat' => -8.4069521, 'lng' => 114.2747648, 'poi' => 'BPP KECAMATAN SRONO (Jl. Srono - Muncar)'],
            17 => ['name' => 'BPP TEGALSARI',    'lat' => -8.4403885, 'lng' => 114.1583693, 'poi' => 'BPP TEGALSARI (Jl. Tegalsari Dusun Gembolo)'],
            18 => ['name' => 'BPP WONGSOREJO',   'lat' => -7.9626595, 'lng' => 114.3976505, 'poi' => 'BPP Kecamatan Wongsorejo (Curahuse Sumberanyar)'],
            19 => ['name' => 'BPP TEGALDLIMO',   'lat' => -8.5131368, 'lng' => 114.2827835, 'poi' => 'BPP KEC. TEGALDLIMO (Sumbermulyo Tegaldlimo)'],
            20 => ['name' => 'BPP KALIPURO',     'lat' => -8.1675080, 'lng' => 114.3584604, 'poi' => 'Kantor Bersama Puskeswan dan BPP Kalipuro (Wr. Kopat)'],
        ],
        'facilities' => [
            // RPH (7 Lokasi)
            1  => ['name' => 'RPH WONGSOREJO',       'lat' => -7.9381113, 'lng' => 114.3885941, 'poi' => 'Pasar Hewan / RPH Bajulmati (Jl. Cempaka)'],
            2  => ['name' => 'RPH BANYUWANGI',       'lat' => -8.2209844, 'lng' => 114.3762783, 'poi' => 'RPH Karangrejo (Jl. Ikan Wader Pari Karangrejo) [FIX: Dari Lereng Ijen]'],
            3  => ['name' => 'RPH ROGOJAMPI',        'lat' => -8.3129733, 'lng' => 114.2975114, 'poi' => 'RPH Rogojampi (Maras Rogojampi)'],
            4  => ['name' => 'RPH GENTENG',          'lat' => -8.3432890, 'lng' => 114.1669995, 'poi' => 'RPH Genteng (Dusun Resomulyo Genteng Wetan)'],
            5  => ['name' => 'RPH GLENMORE',         'lat' => -8.3016425, 'lng' => 114.0541070, 'poi' => 'RPH GLENMORE (Sepanjang Wetan Glenmore)'],
            6  => ['name' => 'RPH KALIBARU',         'lat' => -8.2878200, 'lng' => 113.9878710, 'poi' => 'RPH Kalibaru (Jl. Raung Kalibaruwetan)'],
            7  => ['name' => 'RPH PURWOHARJO',       'lat' => -8.4798144, 'lng' => 114.2301329, 'poi' => 'RPH PURWOHARJO (Curah Pecak Purwoharjo) [FIX: Dari Lereng Utara]'],

            // PUSKESWAN (12 Lokasi)
            8  => ['name' => 'PUSKESWAN WONGSOREJO', 'lat' => -8.0158210, 'lng' => 114.4083994, 'poi' => 'Puskeswan Wongsorejo (Krajan Alasbulu) [FIX: Dari Lereng Ijen/Baluran]'],
            9  => ['name' => 'PUSKESWAN KALIPURO',   'lat' => -8.1675080, 'lng' => 114.3584604, 'poi' => 'Kantor Bersama Puskeswan dan BPP Kalipuro (Jl. Surabaya)'],
            10 => ['name' => 'PUSKESWAN BANYUWANGI', 'lat' => -8.2110861, 'lng' => 114.3790235, 'poi' => 'RUMAH SAKIT HEWAN / Puskeswan Banyuwangi (Jl. R.A. Kartini Kepatihan) [FIX: Dari Lereng Ijen]'],
            11 => ['name' => 'PUSKESWAN LICIN',      'lat' => -8.1887328, 'lng' => 114.2616269, 'poi' => 'Puskeswan Licin (Jl. Raya Licin Krajan) [FIX: Dari Kawah Ijen]'],
            12 => ['name' => 'PUSKESWAN ROGOJAMPI',  'lat' => -8.3128550, 'lng' => 114.2971797, 'poi' => 'Puskeswan Rogojampi (Jl. Agung Wilis Concrong)'],
            13 => ['name' => 'PUSKESWAN SONGGON',    'lat' => -8.2640963, 'lng' => 114.2376569, 'poi' => 'Pusat Kesehatan Hewan Songgon (Dusun Derwono Balak)'],
            14 => ['name' => 'PUSKESWAN MUNCAR',     'lat' => -8.4800767, 'lng' => 114.3142070, 'poi' => 'PUSKESWAN MUNCAR (Dusun Sidomulyo Sumberberas)'],
            15 => ['name' => 'PUSKESWAN GAMBIRAN',   'lat' => -8.4416655, 'lng' => 114.1836783, 'poi' => 'Puskeswan Gambiran (Jl. Juanda Jajag)'],
            16 => ['name' => 'PUSKESWAN GENTENG',    'lat' => -8.3616540, 'lng' => 114.1593446, 'poi' => 'Puskeswan Genteng (Jl. KH Hasyim Asyari Genteng Wetan)'],
            17 => ['name' => 'PUSKESWAN KALIBARU',   'lat' => -8.2749667, 'lng' => 113.9588360, 'poi' => 'Puskeswan Kalibaru (Dusun Barurejo Kalibaru Manis)'],
            18 => ['name' => 'PUSKESWAN PURWOHARJO', 'lat' => -8.5115794, 'lng' => 114.2236260, 'poi' => 'Puskeswan Purwoharjo (Sidoagung Karetan)'],
            19 => ['name' => 'PUSKESWAN PESANGGARAN', 'lat' => -8.5740936, 'lng' => 114.0851161, 'poi' => 'Puskeswan Pesanggaran (Dusun Ringinagung)'],
            20 => ['name' => 'RPH PESANGGARAN',       'lat' => -8.5648336, 'lng' => 114.0885839, 'poi' => 'RPH Pesanggaran (Dusun Mulyoasri Sumbermulyo)'],
        ],
    ];

    /**
     * Hitung jarak Haversine (meter)
     */
    protected function calculateDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $this->info("===============================================================================");
        $this->info("  PERBAIKAN & PENERTIBAN KOORDINAT KANTOR PELAYANAN (BPP, PUSKESWAN, RPH)     ");
        $this->info("===============================================================================");
        if ($isDryRun) {
            $this->warn("MODE: DRY RUN (Hanya simulasi, data di database tidak diubah)\n");
        } else {
            $this->info("MODE: LIVE UPDATE (Menerapkan koordinat hasil verifikasi Google Maps ke DB)\n");
        }

        $bppUpdated = 0;
        $facUpdated = 0;

        // 1. Proses BPP Centers
        $this->info("--- 1. PROSES KOORDINAT BALAI PENYULUHAN PERTANIAN (BPP: 20 LOKASI) ---");
        $bpps = BppCenter::all();
        foreach ($bpps as $bpp) {
            $ref = self::$verifiedCoordinates['bpp'][$bpp->id] ?? null;
            if (!$ref) continue;

            $oldLat = (float) $bpp->latitude;
            $oldLng = (float) $bpp->longitude;
            $newLat = (float) $ref['lat'];
            $newLng = (float) $ref['lng'];

            $dist = $this->calculateDistance($oldLat, $oldLng, $newLat, $newLng);
            $distFormatted = ($dist >= 1000) ? sprintf('%.2f km', $dist / 1000) : sprintf('%.0f m', $dist);

            $this->line(sprintf("  [%2d] %-18s (Kec. %-12s) | Jarak Geser: %-8s", $bpp->id, $bpp->name, $bpp->district_name, $distFormatted));
            $this->line(sprintf("       Lama : %10.7f, %11.7f", $oldLat, $oldLng));
            $this->line(sprintf("       Baru : %10.7f, %11.7f -> %s", $newLat, $newLng, $ref['poi']));

            if (!$isDryRun) {
                $bpp->update([
                    'latitude'  => $newLat,
                    'longitude' => $newLng,
                ]);
            }
            $bppUpdated++;
        }

        // 2. Proses Fasilitas Pelayanan (RPH & Puskeswan)
        $this->info("\n--- 2. PROSES KOORDINAT FASILITAS KESWAN (RPH & PUSKESWAN: 19 LOKASI) ---");
        $facilities = ServiceFacility::all();
        foreach ($facilities as $fac) {
            $ref = self::$verifiedCoordinates['facilities'][$fac->id] ?? null;
            if (!$ref) continue;

            $oldLat = (float) $fac->latitude;
            $oldLng = (float) $fac->longitude;
            $newLat = (float) $ref['lat'];
            $newLng = (float) $ref['lng'];

            $dist = $this->calculateDistance($oldLat, $oldLng, $newLat, $newLng);
            $distFormatted = ($dist >= 1000) ? sprintf('%.2f km', $dist / 1000) : sprintf('%.0f m', $dist);
            $tag = ($dist > 5000) ? '<fg=red;options=bold>[TERLEMPAR KE LERENG/SALAH]</>' : '<fg=green>[SEKITAR]</>';

            $this->line(sprintf("  [%2d] %-10s %-22s | Geser: %-8s %s", $fac->id, $fac->type, $fac->name, $distFormatted, $tag));
            $this->line(sprintf("       Lama : %10.7f, %11.7f", $oldLat, $oldLng));
            $this->line(sprintf("       Baru : %10.7f, %11.7f -> %s", $newLat, $newLng, $ref['poi']));

            if (!$isDryRun) {
                $fac->update([
                    'latitude'  => $newLat,
                    'longitude' => $newLng,
                ]);
            }
            $facUpdated++;
        }

        $this->info("\n===============================================================================");
        if ($isDryRun) {
            $this->warn("Simulasi selesai. Ditemukan {$bppUpdated} BPP dan {$facUpdated} Fasilitas siap dirapikan.");
            $this->warn("Jalankan tanpa flag --dry-run untuk menerapkan ke database.");
        } else {
            $this->info("BERHASIL! {$bppUpdated} BPP dan {$facUpdated} Fasilitas telah diperbarui dengan koordinat presisi.");
        }
        $this->info("===============================================================================");

        return 0;
    }
}
