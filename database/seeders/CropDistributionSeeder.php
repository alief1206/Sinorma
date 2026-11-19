<?php

namespace Database\Seeders;

use App\Models\CropDistribution;
use App\Models\District;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CropDistributionSeeder extends Seeder
{
    /**
     * Profil 25 Kecamatan di Banyuwangi.
     */
    protected array $districtProfiles = [
        'Wongsorejo'   => ['cluster' => 'horti_dry', 'padi_base' => 1200, 'horti_base' => 3400, 'palawija_base' => 2800, 'horti_main' => 'Cabai Rawit & Bawang Merah', 'subsektor' => 'Hortikultura'],
        'Srono'        => ['cluster' => 'horti_padi', 'padi_base' => 2800, 'horti_base' => 2100, 'palawija_base' => 1100, 'horti_main' => 'Cabai Rawit & Buah Naga', 'subsektor' => 'Hortikultura'],
        'Purwoharjo'   => ['cluster' => 'horti_padi', 'padi_base' => 3100, 'horti_base' => 1850, 'palawija_base' => 950, 'horti_main' => 'Semangka, Melon & Cabai', 'subsektor' => 'Campuran'],
        'Muncar'       => ['cluster' => 'padi_horti', 'padi_base' => 2600, 'horti_base' => 1600, 'palawija_base' => 850, 'horti_main' => 'Tomat & Cabai Merah', 'subsektor' => 'Hortikultura'],
        'Glagah'       => ['cluster' => 'highland_horti', 'padi_base' => 1100, 'horti_base' => 1450, 'palawija_base' => 450, 'horti_main' => 'Bawang Daun & Sayuran', 'subsektor' => 'Hortikultura'],
        'Licin'        => ['cluster' => 'highland_horti', 'padi_base' => 950, 'horti_base' => 1350, 'palawija_base' => 350, 'horti_main' => 'Kubis, Wortel & Tomat', 'subsektor' => 'Hortikultura'],
        'Singojuruh'   => ['cluster' => 'padi_irigasi', 'padi_base' => 4200, 'horti_base' => 650, 'palawija_base' => 800, 'horti_main' => 'Cabai Selingan MT3', 'subsektor' => 'Pangan (Padi)'],
        'Genteng'      => ['cluster' => 'padi_irigasi', 'padi_base' => 3800, 'horti_base' => 750, 'palawija_base' => 700, 'horti_main' => 'Sayuran Daun & Mentimun', 'subsektor' => 'Pangan (Padi)'],
        'Rogojampi'    => ['cluster' => 'padi_irigasi', 'padi_base' => 3500, 'horti_base' => 850, 'palawija_base' => 600, 'horti_main' => 'Semangka & Cabai', 'subsektor' => 'Pangan (Padi)'],
        'Cluring'      => ['cluster' => 'padi_irigasi', 'padi_base' => 3600, 'horti_base' => 900, 'palawija_base' => 850, 'horti_main' => 'Jeruk & Sayuran', 'subsektor' => 'Pangan (Padi)'],
        'Gambiran'     => ['cluster' => 'padi_irigasi', 'padi_base' => 3200, 'horti_base' => 950, 'palawija_base' => 750, 'horti_main' => 'Buah Naga & Sayuran', 'subsektor' => 'Pangan (Padi)'],
        'Kabat'        => ['cluster' => 'padi_irigasi', 'padi_base' => 2900, 'horti_base' => 800, 'palawija_base' => 700, 'horti_main' => 'Bawang Merah & Cabai', 'subsektor' => 'Pangan (Padi)'],
        'Songgon'      => ['cluster' => 'agroforestry', 'padi_base' => 2300, 'horti_base' => 1250, 'palawija_base' => 600, 'horti_main' => 'Hortikultura Buah & Sayur', 'subsektor' => 'Campuran'],
        'Sempu'        => ['cluster' => 'padi_horti', 'padi_base' => 2700, 'horti_base' => 1100, 'palawija_base' => 900, 'horti_main' => 'Cabai Rawit & Tomat', 'subsektor' => 'Campuran'],
        'Glenmore'     => ['cluster' => 'padi_kebun', 'padi_base' => 2800, 'horti_base' => 700, 'palawija_base' => 1200, 'horti_main' => 'Pisang & Sayuran', 'subsektor' => 'Campuran'],
        'Kalibaru'     => ['cluster' => 'padi_kebun', 'padi_base' => 1900, 'horti_base' => 600, 'palawija_base' => 950, 'horti_main' => 'Sayuran Dataran Tinggi', 'subsektor' => 'Campuran'],
        'Bangorejo'    => ['cluster' => 'palawija_padi', 'padi_base' => 2900, 'horti_base' => 950, 'palawija_base' => 2100, 'horti_main' => 'Jeruk Siam & Cabai', 'subsektor' => 'Palawija & Pangan'],
        'Tegaldlimo'   => ['cluster' => 'palawija_padi', 'padi_base' => 3300, 'horti_base' => 1150, 'palawija_base' => 2600, 'horti_main' => 'Jagung, Kedelai & Semangka', 'subsektor' => 'Palawija & Pangan'],
        'Siliragung'   => ['cluster' => 'palawija_padi', 'padi_base' => 2200, 'horti_base' => 800, 'palawija_base' => 1600, 'horti_main' => 'Cabai Rawit & Jagung', 'subsektor' => 'Palawija'],
        'Pesanggaran'  => ['cluster' => 'palawija_padi', 'padi_base' => 2100, 'horti_base' => 750, 'palawija_base' => 1800, 'horti_main' => 'Jagung & Kedelai', 'subsektor' => 'Palawija'],
        'Tegalsari'    => ['cluster' => 'padi_horti', 'padi_base' => 2400, 'horti_base' => 850, 'palawija_base' => 900, 'horti_main' => 'Cabai & Sayuran Daun', 'subsektor' => 'Pangan'],
        'Blimbingsari' => ['cluster' => 'padi_pesisir', 'padi_base' => 2300, 'horti_base' => 700, 'palawija_base' => 850, 'horti_main' => 'Semangka Pesisir & Tomat', 'subsektor' => 'Pangan'],
        'Kalipuro'     => ['cluster' => 'dry_horti', 'padi_base' => 1400, 'horti_base' => 1100, 'palawija_base' => 1300, 'horti_main' => 'Cabai Rawit & Buncis', 'subsektor' => 'Hortikultura'],
        'Giri'         => ['cluster' => 'urban_fringe', 'padi_base' => 1100, 'horti_base' => 650, 'palawija_base' => 400, 'horti_main' => 'Sayuran Segar Perkotaan', 'subsektor' => 'Pangan'],
        'Banyuwangi'   => ['cluster' => 'urban', 'padi_base' => 850, 'horti_base' => 450, 'palawija_base' => 250, 'horti_main' => 'Hortikultura Hidroponik/Pekarangan', 'subsektor' => 'Konsumsi Perkotaan'],
    ];

    public function run(): void
    {
        $districtsLookup = District::pluck('id', 'name')->toArray();

        // Kosongkan tabel dulu jika ada data lama
        DB::table('crop_distributions')->truncate();

        $years = [2020, 2021, 2022, 2023, 2024, 2025, 2026];

        $yearMultipliers = [
            2020 => ['padi' => 1.05, 'horti' => 0.90, 'palawija' => 0.92, 'ndvi_boost' => 0.02, 'status' => 'HISTORIS_SATELIT'],
            2021 => ['padi' => 1.04, 'horti' => 0.93, 'palawija' => 0.95, 'ndvi_boost' => 0.01, 'status' => 'HISTORIS_SATELIT'],
            2022 => ['padi' => 1.02, 'horti' => 0.98, 'palawija' => 0.97, 'ndvi_boost' => 0.01, 'status' => 'HISTORIS_SATELIT'],
            2023 => ['padi' => 0.91, 'horti' => 1.14, 'palawija' => 1.18, 'ndvi_boost' => -0.03, 'status' => 'HISTORIS_SATELIT'],
            2024 => ['padi' => 0.98, 'horti' => 1.08, 'palawija' => 1.06, 'ndvi_boost' => 0.00, 'status' => 'HISTORIS_SATELIT'],
            2025 => ['padi' => 1.01, 'horti' => 1.05, 'palawija' => 1.02, 'ndvi_boost' => 0.01, 'status' => 'TERVALIDASI_SENTINEL-2'],
            2026 => ['padi' => 1.03, 'horti' => 1.06, 'palawija' => 1.03, 'ndvi_boost' => 0.02, 'status' => 'PROYEKSI_FAS_MODEL'],
        ];

        $seasons = [
            'MT1' => ['month' => 2, 'padi_ratio' => 0.52, 'horti_ratio' => 0.22, 'pala_ratio' => 0.24],
            'MT2' => ['month' => 6, 'padi_ratio' => 0.35, 'horti_ratio' => 0.38, 'pala_ratio' => 0.36],
            'MT3' => ['month' => 9, 'padi_ratio' => 0.13, 'horti_ratio' => 0.40, 'pala_ratio' => 0.40],
        ];

        $batch = [];

        foreach ($years as $year) {
            $ym = $yearMultipliers[$year];

            foreach ($this->districtProfiles as $dName => $prof) {
                $dId = $districtsLookup[$dName] ?? null;

                foreach ($seasons as $sCode => $sCfg) {
                    // 1. Padi Sawah
                    $luasPadi = round($prof['padi_base'] * $ym['padi'] * $sCfg['padi_ratio'], 2);
                    $padiNdvi = round(0.78 + $ym['ndvi_boost'] + (crc32($dName . 'padi') % 5) * 0.01, 3);
                    $padiLswi = round(0.68 + (crc32($dName . 'lswi') % 6) * 0.01, 3); // Air lumpur genangan

                    $batch[] = [
                        'district_id'             => $dId,
                        'kecamatan'               => $dName,
                        'tahun'                   => $year,
                        'bulan'                   => $sCfg['month'],
                        'musim_tanam'             => $sCode,
                        'kategori_komoditas'      => 'Padi Sawah',
                        'komoditi'                => 'Padi Sawah (Inpari 32 / Ciherang)',
                        'luas_ha'                 => $luasPadi,
                        'mean_ndvi'               => $padiNdvi,
                        'mean_lswi'               => $padiLswi,
                        'water_flooding_detected' => true,
                        'phenology_curve_type'    => 'Bell-Curve Simetris',
                        'confidence_score'        => round(93.5 + (crc32($dName . 'c1') % 50) * 0.1, 2),
                        'estimasi_petani'         => (int)round($luasPadi * 1.6),
                        'status_data'             => $ym['status'],
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];

                    // 2. Hortikultura
                    $luasHorti = round($prof['horti_base'] * $ym['horti'] * $sCfg['horti_ratio'], 2);
                    $hortiNdvi = round(0.73 + $ym['ndvi_boost'] + (crc32($dName . 'horti') % 6) * 0.01, 3);
                    $hortiLswi = round(0.18 + (crc32($dName . 'hlswi') % 5) * 0.01, 3); // Bebas genangan

                    $batch[] = [
                        'district_id'             => $dId,
                        'kecamatan'               => $dName,
                        'tahun'                   => $year,
                        'bulan'                   => $sCfg['month'],
                        'musim_tanam'             => $sCode,
                        'kategori_komoditas'      => 'Hortikultura',
                        'komoditi'                => $prof['horti_main'],
                        'luas_ha'                 => $luasHorti,
                        'mean_ndvi'               => $hortiNdvi,
                        'mean_lswi'               => $hortiLswi,
                        'water_flooding_detected' => false,
                        'phenology_curve_type'    => 'Plato Multi-Panen',
                        'confidence_score'        => round(92.8 + (crc32($dName . 'c2') % 50) * 0.1, 2),
                        'estimasi_petani'         => (int)round($luasHorti * 1.8),
                        'status_data'             => $ym['status'],
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];

                    // 3. Palawija
                    $luasPala = round($prof['palawija_base'] * $ym['palawija'] * $sCfg['pala_ratio'], 2);
                    $palaNdvi = round(0.69 + (crc32($dName . 'pala') % 5) * 0.01, 3);
                    $palaLswi = round(0.22 + (crc32($dName . 'plswi') % 4) * 0.01, 3);

                    $batch[] = [
                        'district_id'             => $dId,
                        'kecamatan'               => $dName,
                        'tahun'                   => $year,
                        'bulan'                   => $sCfg['month'],
                        'musim_tanam'             => $sCode,
                        'kategori_komoditas'      => 'Palawija',
                        'komoditi'                => 'Jagung Hibrida & Kedelai',
                        'luas_ha'                 => $luasPala,
                        'mean_ndvi'               => $palaNdvi,
                        'mean_lswi'               => $palaLswi,
                        'water_flooding_detected' => false,
                        'phenology_curve_type'    => 'Siklus Cepat Bebas Genangan',
                        'confidence_score'        => round(94.0 + (crc32($dName . 'c3') % 45) * 0.1, 2),
                        'estimasi_petani'         => (int)round($luasPala * 1.5),
                        'status_data'             => $ym['status'],
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];

                    if (count($batch) >= 150) {
                        DB::table('crop_distributions')->insert($batch);
                        $batch = [];
                    }
                }
            }
        }

        if (!empty($batch)) {
            DB::table('crop_distributions')->insert($batch);
        }
    }
}
