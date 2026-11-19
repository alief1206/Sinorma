<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DistrictFertilizerAllocationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. DATA REALOKASI KEEMPAT TAHUN 2026 (KABUPATEN BANYUWANGI)
        // Format: [district_id, semula_urea, semula_npk, semula_org, semula_za, menjadi_urea, menjadi_npk, menjadi_org, menjadi_za]
        $data2026 = [
            1  => [1243.54, 1443.57, 38.58, 0.00,  1243.54, 1493.57, 38.58, 0.00], // PESANGGARAN
            2  => [2671.49, 2739.59, 0.00,  0.00,  2671.49, 2989.59, 0.00,  0.00], // BANGOREJO
            3  => [3217.38, 2981.19, 0.00,  0.00,  3217.38, 3331.19, 0.00,  0.00], // PURWOHARJO
            4  => [3996.34, 3631.49, 1.66,  0.00,  4221.34, 4006.49, 1.66,  0.00], // TEGALDLIMO
            5  => [2448.80, 1920.96, 0.00,  0.00,  2448.80, 2195.96, 0.00,  0.00], // MUNCAR
            6  => [3241.30, 2648.98, 0.00,  0.07,  3241.30, 2973.98, 0.00,  0.07], // CLURING
            7  => [1980.18, 1529.01, 0.94,  0.28,  1980.18, 1729.01, 0.94,  0.28], // GAMBIRAN
            8  => [2743.77, 2150.58, 511.02,1.58,  2743.77, 2350.58, 511.02,1.58], // SRONO
            9  => [1658.85, 1369.59, 0.00,  0.00,  1658.85, 1544.59, 0.00,  0.00], // GENTENG
            10 => [2477.61, 1896.73, 0.00,  0.00,  2477.61, 2171.73, 0.00,  0.00], // GLENMORE
            11 => [1175.47, 2417.16, 0.00,  2.26,  1175.47, 2567.16, 0.00,  2.26], // KALIBARU
            12 => [2487.43, 1802.98, 0.00,  0.41,  2487.43, 2077.98, 0.00,  0.41], // SINGOJURUH
            13 => [1459.51, 1163.67, 0.00,  0.00,  1459.51, 1313.67, 0.00,  0.00], // ROGOJAMPI
            14 => [1855.37, 1490.41, 0.00,  0.11,  1855.37, 1690.41, 0.00,  0.11], // KABAT
            15 => [975.58,  709.87,  0.00,  0.00,  975.58,  809.87,  0.00,  0.00], // GLAGAH
            16 => [384.12,  298.33,  0.00,  0.00,  384.12,  323.33,  0.00,  0.00], // BANYUWANGI
            17 => [760.39,  528.90,  0.00,  0.00,  760.39,  586.90,  0.00,  0.00], // GIRI
            18 => [2912.35, 4195.56, 7.64,  0.00,  3187.35, 4595.56, 7.64,  0.00], // WONGSOREJO
            19 => [2216.60, 1781.55, 0.00,  0.00,  2216.60, 1981.55, 0.00,  0.00], // SONGGON
            20 => [2416.00, 2026.45, 0.00,  0.30,  2416.00, 2326.45, 0.00,  0.30], // SEMPU
            21 => [660.31,  779.75,  0.00,  0.00,  660.31,  854.75,  0.00,  0.00], // KALIPURO
            22 => [2286.04, 2103.13, 58.22, 1.99,  2286.04, 2353.13, 58.22, 1.99], // SILIRAGUNG
            23 => [1906.62, 1577.93, 33.94, 0.00,  1906.62, 1802.93, 33.94, 0.00], // TEGALSARI
            24 => [1257.48, 624.57,  0.00,  0.00,  1257.48, 749.57,  0.00,  0.00], // LICIN
            25 => [1567.47, 1188.05, 0.00,  0.00,  1567.47, 1388.05, 0.00,  0.00], // BLIMBINGSARI
        ];

        foreach ($data2026 as $distId => $vals) {
            // Stage: semula
            $totSemula = $vals[0] + $vals[1] + $vals[2] + $vals[3];
            DB::table('district_fertilizer_allocations')->updateOrInsert(
                ['district_id' => $distId, 'year' => 2026, 'stage' => 'semula'],
                [
                    'sk_number' => 'Alokasi Awal 2026',
                    'urea_ton' => $vals[0],
                    'npk_ton' => $vals[1],
                    'organik_ton' => $vals[2],
                    'za_ton' => $vals[3],
                    'total_ton' => $totSemula,
                    'notes' => 'Alokasi Awal Sebelum Realokasi',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            // Stage: final (Realokasi Keempat)
            $totMenjadi = $vals[4] + $vals[5] + $vals[6] + $vals[7];
            DB::table('district_fertilizer_allocations')->updateOrInsert(
                ['district_id' => $distId, 'year' => 2026, 'stage' => 'final'],
                [
                    'sk_number' => 'Realokasi Keempat 2026',
                    'urea_ton' => $vals[4],
                    'npk_ton' => $vals[5],
                    'organik_ton' => $vals[6],
                    'za_ton' => $vals[7],
                    'total_ton' => $totMenjadi,
                    'notes' => 'SK Realokasi Keempat Pupuk Bersubsidi Tahun Anggaran 2026',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        // 2. DATA SK ALOKASI KADIS TAHUN 2025 (188/10858/KEP/429.103/2025)
        // Format: [district_id, urea_ton, npk_ton]
        $data2025 = [
            1  => [1127.39, 1147.96], // PESANGGARAN
            2  => [2395.39, 2205.30], // BANGOREJO
            3  => [2793.87, 2540.31], // PURWOHARJO
            4  => [4184.39, 3600.93], // TEGALDLIMO
            5  => [2161.03, 1862.40], // MUNCAR
            6  => [2833.93, 2380.93], // CLURING
            7  => [1725.03, 1332.90], // GAMBIRAN
            8  => [2568.91, 1735.33], // SRONO
            9  => [1550.40, 1094.57], // GENTENG
            10 => [2139.93, 1445.02], // GLENMORE
            11 => [923.51,  1604.88], // KALIBARU
            12 => [1848.68, 1341.58], // SINGOJURUH
            13 => [1425.21, 878.72],  // ROGOJAMPI
            14 => [1578.16, 1156.10], // KABAT
            15 => [925.58,  580.87],  // GLAGAH
            16 => [362.95,  255.55],  // BANYUWANGI
            17 => [667.56,  445.09],  // GIRI
            18 => [2337.35, 3736.56], // WONGSOREJO
            19 => [1711.23, 1303.46], // SONGGON
            20 => [1917.69, 1359.83], // SEMPU
            21 => [611.28,  637.39],  // KALIPURO
            22 => [1914.03, 1699.11], // SILIRAGUNG
            23 => [1743.50, 1484.64], // TEGALSARI
            24 => [1036.34, 677.09],  // LICIN
            25 => [1341.66, 1009.48], // BLIMBINGSARI
        ];

        foreach ($data2025 as $distId => $vals) {
            $tot = $vals[0] + $vals[1];
            DB::table('district_fertilizer_allocations')->updateOrInsert(
                ['district_id' => $distId, 'year' => 2025, 'stage' => 'final'],
                [
                    'sk_number' => '188/10858/KEP/429.103/2025',
                    'urea_ton' => $vals[0],
                    'npk_ton' => $vals[1],
                    'organik_ton' => 0.00,
                    'za_ton' => 0.00,
                    'total_ton' => $tot,
                    'notes' => 'Keputusan Kepala Dinas Pertanian dan Pangan Nomor: 188/10858/KEP/429.103/2025',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
