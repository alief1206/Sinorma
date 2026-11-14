<?php

namespace App\Services;

use App\Models\AgroklimatForecast;
use App\Models\District;
use App\Models\Lp2b2026;
use App\Models\SpasialInfrastrukturIrigasi;
use App\Models\SpasialJenisTanah;
use App\Models\Subdistrict;
use Illuminate\Support\Facades\DB;

class KalenderTanamService
{
    /**
     * Data Normal Klimatologi Curah Hujan Bulanan (mm/bulan) Kabupaten Banyuwangi
     * Berdasarkan Data Stasiun Klimatologi BMKG Karangploso / Banyuwangi (Rata-rata 10 Tahun).
     * Digunakan sebagai baseline jika data harian belum lengkap.
     */
    protected array $climatologyRainfall = [
        'BANYUWANGI'  => [1 => 295, 2 => 260, 3 => 210, 4 => 140, 5 => 95,  6 => 65,  7 => 45,  8 => 25,  9 => 35,  10 => 90,  11 => 180, 12 => 270],
        'SINGOJURUH'  => [1 => 340, 2 => 310, 3 => 270, 4 => 180, 5 => 120, 6 => 85,  7 => 60,  8 => 35,  9 => 50,  10 => 130, 11 => 230, 12 => 320],
        'ROGOJAMPI'   => [1 => 310, 2 => 280, 3 => 230, 4 => 150, 5 => 100, 6 => 70,  7 => 50,  8 => 30,  9 => 40,  10 => 105, 11 => 200, 12 => 290],
        'GENTENG'     => [1 => 350, 2 => 320, 3 => 280, 4 => 190, 5 => 130, 6 => 90,  7 => 65,  8 => 40,  9 => 55,  10 => 140, 11 => 240, 12 => 330],
        'CLURING'     => [1 => 280, 2 => 250, 3 => 200, 4 => 130, 5 => 85,  6 => 60,  7 => 40,  8 => 20,  9 => 30,  10 => 80,  11 => 165, 12 => 255],
        'TEGALDLIMO'  => [1 => 260, 2 => 230, 3 => 180, 4 => 110, 5 => 70,  6 => 45,  7 => 30,  8 => 15,  9 => 20,  10 => 65,  11 => 140, 12 => 230],
        'BANGOREJO'   => [1 => 290, 2 => 260, 3 => 210, 4 => 135, 5 => 90,  6 => 60,  7 => 40,  8 => 25,  9 => 35,  10 => 85,  11 => 170, 12 => 260],
        'KABAT'       => [1 => 300, 2 => 270, 3 => 220, 4 => 145, 5 => 95,  6 => 68,  7 => 48,  8 => 28,  9 => 38,  10 => 95,  11 => 185, 12 => 280],
        'SRONO'       => [1 => 285, 2 => 255, 3 => 205, 4 => 135, 5 => 88,  6 => 62,  7 => 42,  8 => 22,  9 => 32,  10 => 82,  11 => 168, 12 => 258],
        'GLENMORE'    => [1 => 380, 2 => 350, 3 => 310, 4 => 220, 5 => 150, 6 => 110, 7 => 80,  8 => 50,  9 => 70,  10 => 165, 11 => 270, 12 => 360],
        'PESANGGARAN' => [1 => 270, 2 => 240, 3 => 190, 4 => 125, 5 => 80,  6 => 55,  7 => 35,  8 => 20,  9 => 25,  10 => 75,  11 => 150, 12 => 240],
    ];

    /**
     * Kapasitas Pasokan Debit Irigasi per KORSDA (Indeks Ketersediaan Air Jaringan PU)
     * Skor 1.0 = baseline normal mencukupi 100% sawah baku teknis KORSDA.
     */
    protected array $korsdaIrrigationCapacity = [
        'SINGOJURUH'  => ['skor' => 1.25, 'status' => 'Sangat Mantap (Hulu Kali Badeng & Sumber Alami)', 'debit_level' => 'Tinggi'],
        'GENTENG'     => ['skor' => 1.20, 'status' => 'Mantap (D.I Karangdoro & Setail Hulu)', 'debit_level' => 'Tinggi'],
        'GLENMORE'    => ['skor' => 1.30, 'status' => 'Sangat Berlimpah (Lereng Raung)', 'debit_level' => 'Sangat Tinggi'],
        'ROGOJAMPI'   => ['skor' => 1.15, 'status' => 'Mantap (D.I Rogojampi & Kali Tambong)', 'debit_level' => 'Tinggi'],
        'KABAT'       => ['skor' => 1.10, 'status' => 'Cukup Mantap (Kali Tambong Hilir)', 'debit_level' => 'Sedang-Tinggi'],
        'CLURING'     => ['skor' => 1.05, 'status' => 'Cukup (D.I Cluring & Saluran Sekunder)', 'debit_level' => 'Sedang'],
        'BANGOREJO'   => ['skor' => 0.95, 'status' => 'Sedang (Perlu Gilir Air pada MT-2/MT-3)', 'debit_level' => 'Sedang'],
        'SRONO'       => ['skor' => 1.00, 'status' => 'Cukup (Pemanfaatan Suplesi Silir)', 'debit_level' => 'Sedang'],
        'BANYUWANGI'  => ['skor' => 0.90, 'status' => 'Sedang (Daerah Perkotaan & Saluran Campuran)', 'debit_level' => 'Sedang-Rendah'],
        'TEGALDLIMO'  => ['skor' => 0.80, 'status' => 'Terbatas (Ujung Hilir D.I Karangdoro, Wajib Gilir Ketat)', 'debit_level' => 'Rendah-Sedang'],
        'PESANGGARAN' => ['skor' => 0.85, 'status' => 'Terbatas (Pesisir Selatan, Rawan Defisit Kemarau)', 'debit_level' => 'Rendah-Sedang'],
    ];

    /**
     * Hitung Rekomendasi Lengkap Kalender Tanam Spasial Dinamis (KATAM SDSS).
     */
    public function generateKatamAnalysis(?int $districtId = null, ?int $subdistrictId = null, string $selectedMt = 'MT1'): array
    {
        $district = $districtId ? District::find($districtId) : null;
        $subdistrict = $subdistrictId ? Subdistrict::find($subdistrictId) : null;
        $districtName = $district ? $district->name : ($subdistrict && $subdistrict->district ? $subdistrict->district->name : null);

        $korsda = PolicyCopilotService::resolveKorsda($districtName);
        $korsdaInfo = $this->korsdaIrrigationCapacity[$korsda] ?? $this->korsdaIrrigationCapacity['BANYUWANGI'];

        // 1. Hitung Neraca Air 12 Bulan (Januari s.d. Desember)
        $waterBalance12Months = $this->calculateWaterBalance12Months($districtName, $korsda);

        // 2. Timeline 36 Dasarian (Gantt Chart Katam)
        $timelineDasarian = $this->generateDasarianTimeline($waterBalance12Months, $korsda);

        // 3. Matriks Rekomendasi per Musim Tanam (MT-1, MT-2, MT-3)
        $seasonSchedules = $this->calculateSeasonSchedules($districtName, $korsda, $waterBalance12Months);

        // 4. Rekomendasi Spesifik Wilayah Terpilih (Kecamatan/Desa)
        $zoneRecommendation = $this->generateZoneRecommendation($districtName, $korsda, $selectedMt, $seasonSchedules);

        // 5. Analisis Hubungan Karakteristik Tanah SPT dengan Tata Kelola Air
        $sptWaterDynamics = $this->analyzeSptWaterDynamics($districtName);

        // 6. Ringkasan Aset Irigasi PU Terkait
        $irrigationAssets = SpasialInfrastrukturIrigasi::where('korsda', $korsda)
            ->select('kategori_aset', DB::raw('COUNT(*) as total'))
            ->groupBy('kategori_aset')
            ->pluck('total', 'kategori_aset')
            ->toArray();

        // 7. Data Agroklimat Real-time 14 Hari Terkini
        $recentForecast = AgroklimatForecast::when($districtName, fn($q) => $q->where('kecamatan', $districtName))
            ->orderBy('tanggal_ramalan', 'asc')
            ->limit(14)
            ->get();

        return [
            'district_name' => $districtName ?: 'Kabupaten Banyuwangi (Agregat)',
            'subdistrict_name' => $subdistrict ? $subdistrict->name : null,
            'korsda' => $korsda,
            'korsda_info' => $korsdaInfo,
            'selected_mt' => $selectedMt,
            'water_balance_12_months' => $waterBalance12Months,
            'timeline_dasarian' => $timelineDasarian,
            'season_schedules' => $seasonSchedules,
            'zone_recommendation' => $zoneRecommendation,
            'spt_water_dynamics' => $sptWaterDynamics,
            'irrigation_assets' => $irrigationAssets,
            'recent_forecast' => $recentForecast,
            'generated_at' => now()->format('d M Y H:i'),
        ];
    }

    /**
     * Hitung Neraca Air 12 Bulan (Januari s.d. Desember).
     * Membandingkan Kebutuhan Air Tanaman (ETc + Perkolasi + Olah Tanah)
     * terhadap Pasokan Air (Curah Hujan Efektif + Kontribusi Irigasi KORSDA).
     */
    protected function calculateWaterBalance12Months(?string $districtName, string $korsda): array
    {
        $rainfallData = $this->climatologyRainfall[$korsda] ?? $this->climatologyRainfall['BANYUWANGI'];
        $korsdaCap = $this->korsdaIrrigationCapacity[$korsda]['skor'] ?? 1.0;

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $results = [];

        foreach ($months as $num => $namaBulan) {
            $ch = $rainfallData[$num] ?? 100;
            // Curah Hujan Efektif (Metode FAO/USDA: ~70% dari curah hujan bulanan)
            $chEfektif = round($ch * 0.70, 1);

            // Kontribusi Air Irigasi KORSDA (mm ekivalen lahan)
            // Musim hujan suplai tinggi, musim kemarau suplai bergantung status KORSDA
            $baseIrrigationSupply = match(true) {
                in_array($num, [11, 12, 1, 2]) => 120 * $korsdaCap,
                in_array($num, [3, 4, 5])       => 90 * $korsdaCap,
                in_array($num, [6, 7])          => 60 * $korsdaCap,
                default                         => 35 * $korsdaCap, // Agt - Okt
            };
            $irrigationSupply = round($baseIrrigationSupply, 1);

            $totalPasokan = round($chEfektif + $irrigationSupply, 1);

            // Kebutuhan Air Standar Padi Sawah (ETc ~ 120-140 mm + Perkolasi ~ 40 mm)
            // Puncak pengolahan tanah (Nov/Des dan Mar/Apr) butuh ~200-240 mm
            $kebutuhanPadi = in_array($num, [11, 12, 3, 4]) ? 220 : 160;
            // Kebutuhan Air Palawija/Jagung (~70-90 mm/bulan)
            $kebutuhanPalawija = 85;

            // Indeks Kecukupan Air (Water Sufficiency Index) untuk Padi
            $wsiPadi = round($totalPasokan / $kebutuhanPadi, 2);

            // Status Kesesuaian Komoditas Berdasarkan Neraca Air
            $statusKesesuaian = 'SANGAT_LAYAK_PADI';
            $badgeColor = '#10b981'; // Green
            $label = 'Aman Padi Sawah Mantap';

            if ($wsiPadi >= 1.25) {
                $statusKesesuaian = 'SANGAT_LAYAK_PADI';
                $badgeColor = '#10b981';
                $label = 'Surplus Air - Sangat Layak Padi';
            } elseif ($wsiPadi >= 1.0) {
                $statusKesesuaian = 'LAYAK_PADI_BERSYARAT';
                $badgeColor = '#3b82f6';
                $label = 'Cukup Air - Layak Padi (Gilir Berselang)';
            } elseif ($wsiPadi >= 0.70) {
                $statusKesesuaian = 'REKOMENDASI_PALAWIJA';
                $badgeColor = '#f59e0b';
                $label = 'Defisit Air Padi - Wajib Palawija/Jagung';
            } else {
                $statusKesesuaian = 'RAWAN_KEKERINGAN_BERA';
                $badgeColor = '#ef4444';
                $label = 'Defisit Kritis - Palawija Tahan Kering / Bera';
            }

            $results[] = [
                'month_num' => $num,
                'month_name' => $namaBulan,
                'curah_hujan_mm' => $ch,
                'ch_efektif_mm' => $chEfektif,
                'irigasi_korsda_mm' => $irrigationSupply,
                'total_pasokan_mm' => $totalPasokan,
                'kebutuhan_padi_mm' => $kebutuhanPadi,
                'kebutuhan_palawija_mm' => $kebutuhanPalawija,
                'wsi_padi' => $wsiPadi,
                'status_kesesuaian' => $statusKesesuaian,
                'badge_color' => $badgeColor,
                'label' => $label,
            ];
        }

        return $results;
    }

    /**
     * Matriks Jadwal Rekomendasi per Musim Tanam (MT-1, MT-2, MT-3).
     */
    protected function calculateSeasonSchedules(?string $districtName, string $korsda, array $wb): array
    {
        $korsdaCap = $this->korsdaIrrigationCapacity[$korsda]['skor'] ?? 1.0;

        // MT-1 (Rendengan / Musim Hujan)
        // Hulu (Singojuruh, Genteng, Glenmore) mulai lebih awal (Okt III - Nov I)
        // Hilir (Tegaldlimo, Cluring, Wongsorejo) menunggu suplesi air stabil (Nov II - Des I)
        $mt1Start = match($korsda) {
            'SINGOJURUH', 'GLENMORE', 'GENTENG' => ['olah' => '20 Okt – 10 Nov', 'tanam' => '11 Nov – 25 Nov', 'panen' => 'Februari Dasarian II s.d. III'],
            'ROGOJAMPI', 'KABAT', 'SRONO'       => ['olah' => '01 Nov – 20 Nov', 'tanam' => '21 Nov – 05 Des', 'panen' => 'Maret Dasarian I'],
            'CLURING', 'BANGOREJO'              => ['olah' => '10 Nov – 30 Nov', 'tanam' => '01 Des – 15 Des', 'panen' => 'Maret Dasarian II s.d. III'],
            'TEGALDLIMO', 'PESANGGARAN'         => ['olah' => '20 Nov – 10 Des', 'tanam' => '11 Des – 25 Des', 'panen' => 'April Dasarian I'],
            default                             => ['olah' => '05 Nov – 25 Nov', 'tanam' => '26 Nov – 10 Des', 'panen' => 'Maret Dasarian I'],
        };

        // MT-2 (Gadu 1 / Peralihan)
        $mt2Start = match($korsda) {
            'SINGOJURUH', 'GLENMORE', 'GENTENG' => ['olah' => '01 Mar – 20 Mar', 'tanam' => '21 Mar – 05 Apr', 'panen' => 'Juni Dasarian II', 'pola' => 'Padi Sawah (Varietas Genjah)'],
            'ROGOJAMPI', 'KABAT'                => ['olah' => '10 Mar – 30 Mar', 'tanam' => '01 Apr – 15 Apr', 'panen' => 'Juli Dasarian I', 'pola' => 'Padi Sawah (Gilir Air Berselang)'],
            'CLURING', 'SRONO', 'BANGOREJO'     => ['olah' => '20 Mar – 10 Apr', 'tanam' => '11 Apr – 25 Apr', 'panen' => 'Juli Dasarian II', 'pola' => 'Padi Sawah (Hulu) / Jagung Hibrida (Hilir)'],
            'TEGALDLIMO', 'PESANGGARAN'         => ['olah' => '01 Apr – 20 Apr', 'tanam' => '21 Apr – 05 Mei', 'panen' => 'Agustus Dasarian I', 'pola' => 'Palawija / Jagung / Kedelai (Sangat Disarankan)'],
            default                             => ['olah' => '15 Mar – 05 Apr', 'tanam' => '06 Apr – 20 Apr', 'panen' => 'Juli Dasarian I', 'pola' => 'Padi Sawah Varietas Genjah / Palawija'],
        };

        // MT-3 (Gadu 2 / Kemarau Kering)
        $mt3Start = match($korsda) {
            'SINGOJURUH', 'GLENMORE'            => ['olah' => '20 Jun – 10 Jul', 'tanam' => '11 Jul – 25 Jul', 'panen' => 'Oktober Dasarian I', 'pola' => 'Padi Sawah Terbatas / Palawija Produktif'],
            'GENTENG', 'ROGOJAMPI'              => ['olah' => '01 Jul – 20 Jul', 'tanam' => '21 Jul – 05 Agu', 'panen' => 'Oktober Dasarian II', 'pola' => 'Palawija Prioritas (Jagung Hibrida, Kedelai Anjasmoro)'],
            'CLURING', 'SRONO', 'KABAT'         => ['olah' => '10 Jul – 30 Jul', 'tanam' => '01 Agu – 15 Agu', 'panen' => 'Oktober Dasarian III', 'pola' => 'Jagung, Bawang Merah, Semangka, Kedelai'],
            'TEGALDLIMO', 'BANGOREJO', 'PESANGGARAN' => ['olah' => '15 Jul – 05 Agu', 'tanam' => '06 Agu – 20 Agu', 'panen' => 'November Dasarian I', 'pola' => 'Palawija Sangat Hemat Air / Bera Terkendali Sanitasi Hama'],
            default                             => ['olah' => '10 Jul – 30 Jul', 'tanam' => '01 Agu – 15 Agu', 'panen' => 'Oktober Dasarian III', 'pola' => 'Palawija Hemat Air (Jagung / Kedelai / Bera)'],
        };

        return [
            'MT1' => [
                'musim' => 'MT-1 (Musim Hujan / Rendengan)',
                'periode' => 'Oktober s.d. Maret',
                'karakteristik_air' => 'Curah hujan tinggi didukung pasokan penuh D.I KORSDA. Bebas defisit air, waspada drainase berlebih.',
                'jadwal_olah_tanah' => $mt1Start['olah'],
                'jadwal_sebar_tanam' => $mt1Start['tanam'],
                'estimasi_panen' => $mt1Start['panen'],
                'rekomendasi_komoditas' => 'Padi Sawah (100% Hamparan)',
                'varietas_anjuran' => 'Inpari 32 HDB, Inpari 42 GSR, Ciherang, Mekongga (Tahan Rebah & Tahan Blas)',
                'pupuk_dasar' => 'Urea 100 kg/ha + NPK Ponska 250 kg/ha (Aplikasi 7-10 HST)',
                'mitigasi_opt' => 'Gropyokan tikus serentak saat pengolahan tanah sebelum pesemaian.',
                'status_kesesuaian' => 'SANGAT_OPTIMAL',
                'badge' => 'success',
            ],
            'MT2' => [
                'musim' => 'MT-2 (Peralihan / Gadu 1)',
                'periode' => 'April s.d. Juli',
                'karakteristik_air' => 'Hujan mulai menurun tajam. Pasokan D.I KORSDA masih dapat diandalkan namun memerlukan jadwal gilir air.',
                'jadwal_olah_tanah' => $mt2Start['olah'],
                'jadwal_sebar_tanam' => $mt2Start['tanam'],
                'estimasi_panen' => $mt2Start['panen'],
                'rekomendasi_komoditas' => $mt2Start['pola'],
                'varietas_anjuran' => 'Padi Umur Genjah (Cakrabuana, Pajajaran Agritan, Inpari 13) atau Jagung Hibrida (BISI 18, NK 212)',
                'pupuk_dasar' => 'NPK 300 kg/ha + Pupuk Organik hayati untuk menjaga kelembaban perakaran.',
                'mitigasi_opt' => 'Waspada ledakan Wereng Batang Coklat (WBC) & Penggerek Batang Padi.',
                'status_kesesuaian' => ($korsdaCap >= 1.1) ? 'OPTIMAL_PADI_GENJAH' : 'PALAWIJA_DISARANKAN',
                'badge' => ($korsdaCap >= 1.1) ? 'primary' : 'warning',
            ],
            'MT3' => [
                'musim' => 'MT-3 (Kemarau Kering / Gadu 2)',
                'periode' => 'Agustus s.d. Oktober',
                'karakteristik_air' => 'Periode terkering. Pasokan debit saluran sekunder turun drastis. Rawan fuso jika memaksakan tanam padi.',
                'jadwal_olah_tanah' => $mt3Start['olah'],
                'jadwal_sebar_tanam' => $mt3Start['tanam'],
                'estimasi_panen' => $mt3Start['panen'],
                'rekomendasi_komoditas' => $mt3Start['pola'],
                'varietas_anjuran' => 'Jagung Hibrida tahan kering (Pertiwi 3, P27), Kedelai Anjasmoro, Kacang Hijau Vima 1, Semangka',
                'pupuk_dasar' => 'Aplikasi pupuk daun & kalium tinggi untuk meningkatkan daya tahan stomata terhadap cekaman air.',
                'mitigasi_opt' => 'Gilir varietas non-padi untuk memutus siklus hidup Wereng & Hama Tikus secara tuntas.',
                'status_kesesuaian' => 'WAJIB_PALAWIJA_HEMAT_AIR',
                'badge' => 'danger',
            ],
        ];
    }

    /**
     * Timeline 36 Dasarian (Jan I .. Des III) untuk Gantt Chart.
     */
    protected function generateDasarianTimeline(array $wb, string $korsda): array
    {
        $timeline = [];
        $monthRoman = [1 => 'I', 2 => 'II', 3 => 'III'];

        foreach ($wb as $m) {
            $monthNum = $m['month_num'];
            $monthName = $m['month_name'];

            for ($d = 1; $d <= 3; $d++) {
                $dasarianCode = "B{$monthNum}-D{$d}";
                $label = "{$monthName} {$monthRoman[$d]}";

                // Tentukan fase dominan berdasarkan kalender tanam daerah
                $activity = $this->resolveDasarianActivity($monthNum, $d, $korsda);

                $timeline[] = [
                    'code' => $dasarianCode,
                    'month_num' => $monthNum,
                    'month_name' => $monthName,
                    'dasarian' => $d,
                    'label' => $label,
                    'activity' => $activity['activity'],
                    'activity_label' => $activity['label'],
                    'color_hex' => $activity['color'],
                    'target_commodity' => $activity['commodity'],
                    'water_status' => $m['status_kesesuaian'],
                ];
            }
        }

        return $timeline;
    }

    /**
     * Tentukan aktivitas agronomi per dasarian.
     */
    protected function resolveDasarianActivity(int $month, int $dasarian, string $korsda): array
    {
        // Siklus Baku Kabupaten Banyuwangi:
        // Okt D3 - Nov D2: Olah Tanah MT-1
        // Nov D3 - Feb D3: Pertumbuhan Vegetatif/Generatif MT-1
        // Mar D1 - Mar D3: Panen MT-1 & Olah Tanah MT-2
        // Apr D1 - Jun D3: Pertumbuhan MT-2
        // Jul D1 - Jul D2: Panen MT-2 & Olah Tanah MT-3
        // Jul D3 - Sep D3: Palawija MT-3
        // Okt D1 - Okt D2: Panen MT-3 & Persiapan Saluran Air Bersih

        if ($month == 10 && $dasarian >= 3 || $month == 11 && $dasarian <= 2) {
            return ['activity' => 'OLAH_TANAH_MT1', 'label' => 'Olah Tanah & Pembibitan (MT-1)', 'color' => '#8b5cf6', 'commodity' => 'Padi Sawah'];
        }
        if ($month == 11 && $dasarian == 3 || $month == 12 || $month == 1 || $month == 2 && $dasarian <= 2) {
            return ['activity' => 'VEGETATIF_MT1', 'label' => 'Tanam & Vegetatif Aktif (MT-1)', 'color' => '#10b981', 'commodity' => 'Padi Sawah'];
        }
        if ($month == 2 && $dasarian == 3 || $month == 3 && $dasarian <= 2) {
            return ['activity' => 'PANEN_MT1', 'label' => 'Generatif Akhir & Panen Raya MT-1', 'color' => '#eab308', 'commodity' => 'Padi Sawah'];
        }
        if ($month == 3 && $dasarian == 3 || $month == 4 && $dasarian == 1) {
            return ['activity' => 'OLAH_TANAH_MT2', 'label' => 'Jeda Cepat & Olah Tanah MT-2', 'color' => '#ec4899', 'commodity' => 'Padi Genjah / Palawija'];
        }
        if ($month == 4 && $dasarian >= 2 || $month == 5 || $month == 6) {
            return ['activity' => 'VEGETATIF_MT2', 'label' => 'Pertumbuhan MT-2 (Gilir Air)', 'color' => '#06b6d4', 'commodity' => 'Padi Genjah / Jagung'];
        }
        if ($month == 7 && $dasarian <= 2) {
            return ['activity' => 'PANEN_MT2', 'label' => 'Panen MT-2 & Pembersihan Lahan', 'color' => '#f97316', 'commodity' => 'Padi / Jagung'];
        }
        if ($month == 7 && $dasarian == 3 || $month == 8 || $month == 9) {
            return ['activity' => 'PALAWIJA_MT3', 'label' => 'Budidaya Palawija Hemat Air (MT-3)', 'color' => '#84cc16', 'commodity' => 'Jagung / Kedelai / Horti'];
        }

        return ['activity' => 'BERA_SANITASI', 'label' => 'Panen MT-3 & Bera Sanitasi Hama', 'color' => '#94a3b8', 'commodity' => 'Bera Terkendali'];
    }

    /**
     * Rekomendasi Spasial Wilayah Terpilih (Kecamatan/Desa).
     */
    protected function generateZoneRecommendation(?string $districtName, string $korsda, string $selectedMt, array $schedules): array
    {
        $sched = $schedules[$selectedMt] ?? $schedules['MT1'];
        $korsdaInfo = $this->korsdaIrrigationCapacity[$korsda] ?? $this->korsdaIrrigationCapacity['BANYUWANGI'];

        return [
            'wilayah' => $districtName ?: 'Seluruh Banyuwangi',
            'korsda_pengairan' => "KORSDA {$korsda}",
            'korsda_status' => $korsdaInfo['status'],
            'musim_aktif' => $sched['musim'],
            'rentang_periode' => $sched['periode'],
            'rekomendasi_utama' => $sched['rekomendasi_komoditas'],
            'jadwal_olah_tanah_optimal' => $sched['jadwal_olah_tanah'],
            'jadwal_sebar_tanam_optimal' => $sched['jadwal_sebar_tanam'],
            'estimasi_panen_raya' => $sched['estimasi_panen'],
            'varietas_unggulan' => $sched['varietas_anjuran'],
            'tata_kelola_air' => $sched['karakteristik_air'],
            'dosis_pupuk_dasar' => $sched['pupuk_dasar'],
            'peringatan_opt' => $sched['mitigasi_opt'],
            'status_kesesuaian' => $sched['status_kesesuaian'],
            'badge_class' => $sched['badge'],
        ];
    }

    /**
     * Analisis Keterkaitan 15 SPT dengan Dinamika Air Olah Tanah.
     */
    protected function analyzeSptWaterDynamics(?string $districtName): array
    {
        $sptList = SpasialJenisTanah::orderBy('spt')->get();
        $dynamics = [];

        foreach ($sptList as $s) {
            $drainase = strtolower((string)$s->drainase);
            $tekstur = strtolower((string)$s->tekstur_tanah);

            // Klasifikasi Respon Tanah Terhadap Irigasi & Waktu Olah Tanah
            if (str_contains($drainase, 'terhambat') || str_contains($tekstur, 'liat')) {
                $airOlah = 'Efisien Air (Retensi Sangat Tinggi)';
                $risiko = 'Rentan genangan berlebih dan busuk akar saat puncak musim hujan.';
                $anjuranOlah = 'Dapat olah tanah lebih awal, gunakan bedengan saluran pembuang air.';
                $warna = '#059669';
            } elseif (str_contains($drainase, 'cepat') || str_contains($tekstur, 'pasir')) {
                $airOlah = 'Boros Air (Perkolasi Tinggi >5mm/hari)';
                $risiko = 'Cepat mengering saat jeda hujan, boros pupuk nitrogen akibat pelindian.';
                $anjuranOlah = 'Gunakan sistem irigasi macak-macak atau prioritaskan palawija hemat air.';
                $warna = '#d97706';
            } else {
                $airOlah = 'Ideal / Seimbang (Perkolasi Sedang 2-3mm/hari)';
                $risiko = 'Risiko rendah, fleksibel untuk padi sawah maupun palawija gadu.';
                $anjuranOlah = 'Ikuti jadwal standar buka pintu air bendung KORSDA.';
                $warna = '#2563eb';
            }

            $dynamics[] = [
                'spt' => $s->spt,
                'nama_tanah' => $s->nama_tanah,
                'ordo' => $s->ordo_tanah,
                'tekstur' => $s->tekstur_tanah,
                'drainase' => $s->drainase,
                'luas_ha' => (float)$s->luas_ha,
                'karakter_air' => $airOlah,
                'risiko_lapang' => $risiko,
                'anjuran_olah' => $anjuranOlah,
                'color' => $warna,
                'wilayah' => $s->wilayah_sebaran,
            ];
        }

        return $dynamics;
    }
}
