<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Subdistrict;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CropDistributionVillageSeeder extends Seeder
{
    /**
     * Profil tipologi pertanian 25 Kecamatan di Banyuwangi (Basis Akumulasi Luas Tanam Tahunan).
     */
    protected array $districtProfiles = [
        'Wongsorejo'   => ['cluster' => 'horti_dry', 'padi_base' => 1200, 'horti_base' => 3400, 'palawija_base' => 2800, 'horti_main' => 'Cabai Rawit & Bawang Merah'],
        'Srono'        => ['cluster' => 'horti_padi', 'padi_base' => 2800, 'horti_base' => 2100, 'palawija_base' => 1100, 'horti_main' => 'Cabai Rawit & Buah Naga'],
        'Purwoharjo'   => ['cluster' => 'horti_padi', 'padi_base' => 3100, 'horti_base' => 1850, 'palawija_base' => 950,  'horti_main' => 'Semangka, Melon & Cabai'],
        'Muncar'       => ['cluster' => 'padi_horti', 'padi_base' => 2600, 'horti_base' => 1600, 'palawija_base' => 850,  'horti_main' => 'Tomat & Cabai Merah'],
        'Glagah'       => ['cluster' => 'highland_horti', 'padi_base' => 1100, 'horti_base' => 1450, 'palawija_base' => 450,  'horti_main' => 'Bawang Daun & Sayuran'],
        'Licin'        => ['cluster' => 'highland_horti', 'padi_base' => 950,  'horti_base' => 1350, 'palawija_base' => 350,  'horti_main' => 'Kubis, Wortel & Tomat'],
        'Singojuruh'   => ['cluster' => 'padi_irigasi', 'padi_base' => 4200, 'horti_base' => 650,  'palawija_base' => 800,  'horti_main' => 'Cabai Selingan MT3'],
        'Genteng'      => ['cluster' => 'padi_irigasi', 'padi_base' => 3800, 'horti_base' => 750,  'palawija_base' => 700,  'horti_main' => 'Sayuran Daun & Mentimun'],
        'Rogojampi'    => ['cluster' => 'padi_irigasi', 'padi_base' => 3500, 'horti_base' => 850,  'palawija_base' => 600,  'horti_main' => 'Semangka & Cabai'],
        'Cluring'      => ['cluster' => 'padi_irigasi', 'padi_base' => 3600, 'horti_base' => 900,  'palawija_base' => 850,  'horti_main' => 'Jeruk & Sayuran'],
        'Gambiran'     => ['cluster' => 'padi_irigasi', 'padi_base' => 3200, 'horti_base' => 950,  'palawija_base' => 750,  'horti_main' => 'Buah Naga & Sayuran'],
        'Kabat'        => ['cluster' => 'padi_irigasi', 'padi_base' => 2900, 'horti_base' => 800,  'palawija_base' => 700,  'horti_main' => 'Bawang Merah & Cabai'],
        'Songgon'      => ['cluster' => 'agroforestry', 'padi_base' => 2300, 'horti_base' => 1250, 'palawija_base' => 600,  'horti_main' => 'Hortikultura Buah & Sayur'],
        'Sempu'        => ['cluster' => 'padi_horti', 'padi_base' => 2700, 'horti_base' => 1100, 'palawija_base' => 900,  'horti_main' => 'Cabai Rawit & Tomat'],
        'Glenmore'     => ['cluster' => 'padi_kebun', 'padi_base' => 2800, 'horti_base' => 700,  'palawija_base' => 1200, 'horti_main' => 'Pisang & Sayuran'],
        'Kalibaru'     => ['cluster' => 'padi_kebun', 'padi_base' => 1900, 'horti_base' => 600,  'palawija_base' => 950,  'horti_main' => 'Sayuran Dataran Tinggi'],
        'Bangorejo'    => ['cluster' => 'palawija_padi', 'padi_base' => 2900, 'horti_base' => 950,  'palawija_base' => 2100, 'horti_main' => 'Jeruk Siam & Cabai'],
        'Tegaldlimo'   => ['cluster' => 'palawija_padi', 'padi_base' => 3300, 'horti_base' => 1150, 'palawija_base' => 2600, 'horti_main' => 'Jagung, Kedelai & Semangka'],
        'Siliragung'   => ['cluster' => 'palawija_padi', 'padi_base' => 2200, 'horti_base' => 800,  'palawija_base' => 1600, 'horti_main' => 'Cabai Rawit & Jagung'],
        'Pesanggaran'  => ['cluster' => 'palawija_padi', 'padi_base' => 2100, 'horti_base' => 750,  'palawija_base' => 1800, 'horti_main' => 'Jagung & Kedelai'],
        'Tegalsari'    => ['cluster' => 'padi_horti', 'padi_base' => 2400, 'horti_base' => 850,  'palawija_base' => 900,  'horti_main' => 'Cabai & Sayuran Daun'],
        'Blimbingsari' => ['cluster' => 'padi_pesisir', 'padi_base' => 2300, 'horti_base' => 700,  'palawija_base' => 850,  'horti_main' => 'Semangka Pesisir & Tomat'],
        'Kalipuro'     => ['cluster' => 'dry_horti', 'padi_base' => 1400, 'horti_base' => 1100, 'palawija_base' => 1300, 'horti_main' => 'Cabai Rawit & Buncis'],
        'Giri'         => ['cluster' => 'urban_fringe', 'padi_base' => 1100, 'horti_base' => 650,  'palawija_base' => 400,  'horti_main' => 'Sayuran Segar Perkotaan'],
        'Banyuwangi'   => ['cluster' => 'urban', 'padi_base' => 850,  'horti_base' => 450,  'palawija_base' => 250,  'horti_main' => 'Hortikultura Hidroponik / Pekarangan'],
    ];

    public function run(): void
    {
        // 1. Ambil 217 Desa beserta Kecamatan dan Luas LP2B Desanya
        $villages = DB::table('subdistricts as s')
            ->join('districts as d', 's.id_district', '=', 'd.id')
            ->leftJoin('lp2b_desa_2026 as lp', 'lp.subdistrict_id', '=', 's.id')
            ->select([
                's.id as subdistrict_id',
                's.name as village_name',
                'd.id as district_id',
                'd.name as district_name',
                DB::raw('COALESCE(lp.luas_lp2b, 0) as luas_lp2b'),
                DB::raw('COALESCE(lp.total_luas, 0) as total_luas'),
            ])
            ->orderBy('d.name')
            ->orderBy('s.name')
            ->get();

        // Hitung total LP2B efektif per kecamatan untuk normalisasi bobot distribusi desa (100% per kecamatan)
        $villagesByDistrict = $villages->groupBy('district_name');
        $districtLp2bTotals = [];
        foreach ($villagesByDistrict as $dName => $vList) {
            $districtLp2bTotals[$dName] = (float)$vList->sum(fn($vl) => max(5.0, (float)$vl->luas_lp2b));
        }

        // 2. Kosongkan tabel jika ada data sebelumnya
        DB::table('crop_distribution_villages')->truncate();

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
            'MT1' => ['month' => 2, 'padi_share' => 0.52, 'horti_share' => 0.22, 'pala_share' => 0.24],
            'MT2' => ['month' => 6, 'padi_share' => 0.35, 'horti_share' => 0.38, 'pala_share' => 0.36],
            'MT3' => ['month' => 9, 'padi_share' => 0.13, 'horti_share' => 0.40, 'pala_share' => 0.40],
        ];

        $batch = [];

        foreach ($years as $year) {
            $ym = $yearMultipliers[$year];

            foreach ($villages as $v) {
                $dName = trim($v->district_name);
                $vName = trim($v->village_name);
                $prof = $this->districtProfiles[$dName] ?? [
                    'padi_base'     => 2000,
                    'horti_base'    => 1000,
                    'palawija_base' => 800,
                    'horti_main'    => 'Cabai & Sayuran Lokal',
                ];

                // Proporsi bobot desa terhadap kecamatan (pasti 100% per kecamatan)
                $distTotal = $districtLp2bTotals[$dName] ?? 1.0;
                $vLp2bEff = max(5.0, (float)$v->luas_lp2b);
                $weight = $vLp2bEff / $distTotal;

                // Luas tahunan desa sebelum variasi musim
                $basePadi = $prof['padi_base'] * $weight;
                $baseHorti = $prof['horti_base'] * $weight;
                $basePala = $prof['palawija_base'] * $weight;

                // Hash seed unik per desa untuk variasi mikroklimat realistis
                $hashSeed = abs(crc32($vName . $year)) % 100;

                foreach ($seasons as $sCode => $sCfg) {
                    // 1. Padi Sawah
                    $luasPadi = round($basePadi * $ym['padi'] * $sCfg['padi_share'], 2);
                    $ndviPadi = round(0.77 + $ym['ndvi_boost'] + ($hashSeed % 6) * 0.01, 3);
                    $lswiPadi = round(0.66 + ($hashSeed % 7) * 0.01, 3);

                    $batch[] = [
                        'subdistrict_id'          => $v->subdistrict_id,
                        'district_id'             => $v->district_id,
                        'kecamatan'               => $dName,
                        'desa'                    => $vName,
                        'tahun'                   => $year,
                        'bulan'                   => $sCfg['month'],
                        'musim_tanam'             => $sCode,
                        'kategori_komoditas'      => 'Padi Sawah',
                        'komoditi'                => 'Padi Sawah (Inpari 32 / Ciherang)',
                        'luas_ha'                 => max(0.5, $luasPadi),
                        'mean_ndvi'               => $ndviPadi,
                        'mean_lswi'               => $lswiPadi,
                        'water_flooding_detected' => true,
                        'phenology_curve_type'    => 'Bell-Curve Simetris',
                        'confidence_score'        => round(92.5 + ($hashSeed % 50) * 0.1, 2),
                        'estimasi_petani'         => (int)max(5, round($luasPadi * 1.65)),
                        'status_data'             => $ym['status'],
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];

                    // 2. Hortikultura
                    $luasHorti = round($baseHorti * $ym['horti'] * $sCfg['horti_share'], 2);
                    $ndviHorti = round(0.72 + $ym['ndvi_boost'] + (($hashSeed + 3) % 6) * 0.01, 3);
                    $lswiHorti = round(0.18 + (($hashSeed + 2) % 5) * 0.01, 3);

                    $batch[] = [
                        'subdistrict_id'          => $v->subdistrict_id,
                        'district_id'             => $v->district_id,
                        'kecamatan'               => $dName,
                        'desa'                    => $vName,
                        'tahun'                   => $year,
                        'bulan'                   => $sCfg['month'],
                        'musim_tanam'             => $sCode,
                        'kategori_komoditas'      => 'Hortikultura',
                        'komoditi'                => $prof['horti_main'],
                        'luas_ha'                 => max(0.5, $luasHorti),
                        'mean_ndvi'               => $ndviHorti,
                        'mean_lswi'               => $lswiHorti,
                        'water_flooding_detected' => false,
                        'phenology_curve_type'    => 'Plato Multi-Panen',
                        'confidence_score'        => round(91.8 + (($hashSeed + 5) % 50) * 0.1, 2),
                        'estimasi_petani'         => (int)max(4, round($luasHorti * 1.65)),
                        'status_data'             => $ym['status'],
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];

                    // 3. Palawija
                    $luasPala = round($basePala * $ym['palawija'] * $sCfg['pala_share'], 2);
                    $ndviPala = round(0.68 + (($hashSeed + 1) % 5) * 0.01, 3);
                    $lswiPala = round(0.21 + (($hashSeed + 4) % 5) * 0.01, 3);

                    $batch[] = [
                        'subdistrict_id'          => $v->subdistrict_id,
                        'district_id'             => $v->district_id,
                        'kecamatan'               => $dName,
                        'desa'                    => $vName,
                        'tahun'                   => $year,
                        'bulan'                   => $sCfg['month'],
                        'musim_tanam'             => $sCode,
                        'kategori_komoditas'      => 'Palawija',
                        'komoditi'                => 'Jagung Hibrida & Kedelai',
                        'luas_ha'                 => max(0.5, $luasPala),
                        'mean_ndvi'               => $ndviPala,
                        'mean_lswi'               => $lswiPala,
                        'water_flooding_detected' => false,
                        'phenology_curve_type'    => 'Siklus Cepat Bebas Genangan',
                        'confidence_score'        => round(93.0 + (($hashSeed + 7) % 45) * 0.1, 2),
                        'estimasi_petani'         => (int)max(3, round($luasPala * 1.65)),
                        'status_data'             => $ym['status'],
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];

                    if (count($batch) >= 400) {
                        DB::table('crop_distribution_villages')->insert($batch);
                        $batch = [];
                    }
                }
            }
        }

        if (!empty($batch)) {
            DB::table('crop_distribution_villages')->insert($batch);
        }
    }
}
