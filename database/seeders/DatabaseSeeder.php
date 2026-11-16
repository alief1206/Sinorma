<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\District;
use App\Models\Subdistrict;
use App\Models\FarmerGroup;
use App\Models\Farmer;
use App\Models\Program;
use App\Models\DataHelper;
use App\Models\AlsintanReport;
use App\Models\OptReport;
use App\Models\LttReport;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Buat Wilayah Kecamatan di Banyuwangi
        $districtsData = [
            'Rogojampi',
            'Genteng',
            'Giri',
            'Kabat',
            'Songgon',
            'Srono',
            'Glenmore',
            'Singojuruh',
            'Glagah',
            'Wongsorejo',
        ];

        $districtMap = [];
        foreach ($districtsData as $distName) {
            $districtMap[$distName] = District::firstOrCreate(['name' => $distName]);
        }

        // Desa-desa contoh
        $subdistrictsData = [
            ['name' => 'Gitik', 'district' => 'Rogojampi'],
            ['name' => 'Kedaleman', 'district' => 'Rogojampi'],
            ['name' => 'Aliyan', 'district' => 'Rogojampi'],
            ['name' => 'Genteng Wetan', 'district' => 'Genteng'],
            ['name' => 'Genteng Kulon', 'district' => 'Genteng'],
            ['name' => 'Setail', 'district' => 'Genteng'],
            ['name' => 'Jambesari', 'district' => 'Giri'],
            ['name' => 'Boyolangu', 'district' => 'Giri'],
            ['name' => 'Kabat', 'district' => 'Kabat'],
            ['name' => 'Bunder', 'district' => 'Kabat'],
            ['name' => 'Songgon', 'district' => 'Songgon'],
            ['name' => 'Sumberarum', 'district' => 'Songgon'],
        ];

        $subdistrictMap = [];
        foreach ($subdistrictsData as $sd) {
            $dist = $districtMap[$sd['district']];
            $subdistrictMap[$sd['name']] = Subdistrict::firstOrCreate([
                'name' => $sd['name'],
                'id_district' => $dist->id,
            ]);
        }

        // 2. Akun Pengguna Resmi & Uji Coba
        // A. Admin Utama Dinas Pertanian Banyuwangi
        User::updateOrCreate(
            ['email' => 'admin@banyuwangikab.go.id'],
            [
                'name' => 'Administrator Dinas Pertanian Banyuwangi',
                'role' => 1,
                'password' => Hash::make('password'),
                'id_district' => null,
            ]
        );

        // B. Akun Petugas Lapangan & Pengamat Hama (sesuai form login sinorma)
        $hamaUser = User::updateOrCreate(  
            ['email' => 'hama@banyuwangikab.go.id'],
            [
                'name' => 'Petugas Lapangan Pengamat Hama & OPT',
                'role' => 2,
                'password' => Hash::make('password'),
                'id_district' => $districtMap['Rogojampi']->id,
            ]
        );

        // C. Akun Standar Bawaan Uji Coba (Password: 12345)
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Dinas Pertanian',
                'role' => 1,
                'password' => Hash::make('12345'),
                'id_district' => null,
            ]
        );

        $petugasRogojampi = User::updateOrCreate(
            ['email' => 'petugaslapang@example.com'],
            [
                'name' => 'Petugas Lapangan Rogojampi',
                'role' => 2,
                'password' => Hash::make('12345'),
                'id_district' => $districtMap['Rogojampi']->id,
            ]
        );

        // Assign binaan desa
        if (isset($subdistrictMap['Gitik'])) {
            $subdistrictMap['Gitik']->update(['user_id' => $petugasRogojampi->id]);
        }
        if (isset($subdistrictMap['Kedaleman'])) {
            $subdistrictMap['Kedaleman']->update(['user_id' => $petugasRogojampi->id]);
        }
        if (isset($subdistrictMap['Aliyan'])) {
            $subdistrictMap['Aliyan']->update(['user_id' => $hamaUser->id]);
        }

        // 3. Program Bantuan Pertanian
        $progAlsintan = Program::updateOrCreate(
            ['name' => 'Bantuan Alat & Mesin Pertanian (Alsintan)'],
            [
                'year' => 2026,
                'color' => '#10B981',
                'status' => json_encode(['Diusulkan', 'Diverifikasi', 'Disetujui', 'Disalurkan']),
            ]
        );

        $progPupuk = Program::updateOrCreate(
            ['name' => 'Bantuan Pupuk Organik & Hayati'],
            [
                'year' => 2026,
                'color' => '#3B82F6',
                'status' => json_encode(['Tahap 1', 'Tahap 2', 'Selesai']),
            ]
        );

        $progBenih = Program::updateOrCreate(
            ['name' => 'Bantuan Benih Padi Unggul Inpari'],
            [
                'year' => 2026,
                'color' => '#F59E0B',
                'status' => json_encode(['Pendataan', 'Penyaluran', 'Tuntas']),
            ]
        );

        $progIrigasi = Program::updateOrCreate(
            ['name' => 'Bantuan Pompa Air & Irigasi Perpompaan'],
            [
                'year' => 2026,
                'color' => '#8B5CF6',
                'status' => json_encode(['Usulan', 'Verifikasi Lapang', 'Realisasi']),
            ]
        );

        // 4. Kelompok Tani (Poktan)
        $poktanMakmur = FarmerGroup::updateOrCreate(
            ['name' => 'Poktan Tani Makmur'],
            [
                'gapoktan' => 'Gapoktan Sri Rejeki',
                'subsektor' => 'Tanaman Pangan',
                'id_subdistrict' => $subdistrictMap['Gitik']->id,
                'address' => 'Dusun Krajan, Gitik, Rogojampi',
                'coordinate' => '-8.3054, 114.2921',
            ]
        );

        $poktanSubur = FarmerGroup::updateOrCreate(
            ['name' => 'Poktan Subur Jaya'],
            [
                'gapoktan' => 'Gapoktan Sri Rejeki',
                'subsektor' => 'Tanaman Pangan',
                'id_subdistrict' => $subdistrictMap['Kedaleman']->id,
                'address' => 'Dusun Lugonto, Kedaleman, Rogojampi',
                'coordinate' => '-8.3182, 114.2815',
            ]
        );

        $poktanHorti = FarmerGroup::updateOrCreate(
            ['name' => 'Poktan Tani Sejahtera'],
            [
                'gapoktan' => 'Gapoktan Sejahtera',
                'subsektor' => 'Hortikultura',
                'id_subdistrict' => $subdistrictMap['Genteng Wetan']->id,
                'address' => 'Genteng Wetan, Genteng',
                'coordinate' => '-8.3612, 114.1523',
            ]
        );

        $poktanSumberRejeki = FarmerGroup::updateOrCreate(
            ['name' => 'Poktan Sumber Rejeki'],
            [
                'gapoktan' => 'Gapoktan Mandiri Kabat',
                'subsektor' => 'Tanaman Pangan',
                'id_subdistrict' => $subdistrictMap['Kabat']->id,
                'address' => 'Desa Kabat, Kec. Kabat',
                'coordinate' => '-8.2678, 114.3312',
            ]
        );

        // 5. Data Petani Contoh
        $petani1 = Farmer::updateOrCreate(
            ['nik' => '3510010101850001'],
            [
                'name' => 'Bambang Sudarmono',
                'land_area' => 1.25,
                'id_subdistrict' => $subdistrictMap['Gitik']->id,
                'farmer_group' => $poktanMakmur->name,
                'farmer_group_id' => $poktanMakmur->id,
                'address' => 'RT 02 RW 01 Desa Gitik',
                'desil' => 2, // Miskin Rentan
                'subsektor' => 'Tanaman Pangan',
                'komoditas_mt1' => 'Padi',
                'komoditas_mt2' => 'Padi',
                'komoditas_mt3' => 'Kedelai',
            ]
        );

        $petani2 = Farmer::updateOrCreate(
            ['nik' => '3510010102870002'],
            [
                'name' => 'Siti Aminah',
                'land_area' => 0.75,
                'id_subdistrict' => $subdistrictMap['Gitik']->id,
                'farmer_group' => $poktanMakmur->name,
                'farmer_group_id' => $poktanMakmur->id,
                'address' => 'RT 04 RW 02 Desa Gitik',
                'desil' => 1, // Sangat Rentan
                'subsektor' => 'Tanaman Pangan',
                'komoditas_mt1' => 'Padi',
                'komoditas_mt2' => 'Jagung',
                'komoditas_mt3' => 'Bera',
            ]
        );

        $petani3 = Farmer::updateOrCreate(
            ['nik' => '3510010103900003'],
            [
                'name' => 'Suparman',
                'land_area' => 2.00,
                'id_subdistrict' => $subdistrictMap['Kedaleman']->id,
                'farmer_group' => $poktanSubur->name,
                'farmer_group_id' => $poktanSubur->id,
                'address' => 'RT 01 RW 03 Desa Kedaleman',
                'desil' => 4,
                'subsektor' => 'Tanaman Pangan',
                'komoditas_mt1' => 'Padi',
                'komoditas_mt2' => 'Padi',
                'komoditas_mt3' => 'Jagung',
            ]
        );

        $petani4 = Farmer::updateOrCreate(
            ['nik' => '3510010104920004'],
            [
                'name' => 'Ahmad Fauzi',
                'land_area' => 1.50,
                'id_subdistrict' => $subdistrictMap['Kabat']->id,
                'farmer_group' => $poktanSumberRejeki->name,
                'farmer_group_id' => $poktanSumberRejeki->id,
                'address' => 'Dusun Mantren RT 03 RW 01 Kabat',
                'desil' => 3,
                'subsektor' => 'Tanaman Pangan',
                'komoditas_mt1' => 'Padi',
                'komoditas_mt2' => 'Semangka',
                'komoditas_mt3' => 'Palawija',
            ]
        );

        // 6. Data Bantuan Contoh (DataHelper)
        DataHelper::updateOrCreate(
            [
                'farmer_id' => $petani1->id,
                'program_id' => $progAlsintan->id,
            ],
            [
                'unit' => '1',
                'satuan' => 'Unit (Hand Tractor Quick G1000)',
                'year' => 2026,
                'status' => 'Disalurkan',
                'koordinat' => '-8.3054, 114.2921',
            ]
        );

        DataHelper::updateOrCreate(
            [
                'farmer_id' => $petani2->id,
                'program_id' => $progPupuk->id,
            ],
            [
                'unit' => '250',
                'satuan' => 'Kg (Pupuk Organik Granul)',
                'year' => 2026,
                'status' => 'Selesai',
                'koordinat' => '-8.3050, 114.2915',
            ]
        );

        DataHelper::updateOrCreate(
            [
                'farmer_id' => $petani3->id,
                'program_id' => $progBenih->id,
            ],
            [
                'unit' => '50',
                'satuan' => 'Kg (Benih Inpari 32)',
                'year' => 2026,
                'status' => 'Tuntas',
                'koordinat' => '-8.3182, 114.2815',
            ]
        );

        DataHelper::updateOrCreate(
            [
                'farmer_id' => $petani4->id,
                'program_id' => $progIrigasi->id,
            ],
            [
                'unit' => '1',
                'satuan' => 'Unit Pompa Air 3 Inch',
                'year' => 2026,
                'status' => 'Realisasi',
                'koordinat' => '-8.2678, 114.3312',
            ]
        );

        // 7. Data Laporan Alsintan (AlsintanReport)
        if (class_exists(AlsintanReport::class)) {
            AlsintanReport::updateOrCreate(
                [
                    'alsintan_name' => 'Traktor Roda 2 (Quick G1000)',
                    'kelompok_tani' => 'Poktan Tani Makmur',
                    'start_date' => '2026-10-01',
                ],
                [
                    'kecamatan' => 'Rogojampi',
                    'desa' => 'Gitik',
                    'end_date' => '2026-10-15',
                    'total_area' => 12.50,
                    'condition' => 'Baik',
                    'maintenance_done' => 'Ganti oli mesin SAE 40, pembersihan saringan udara, dan pelumasan rantai traksi.',
                    'description' => 'Digunakan olah tanah MT 1 musim hujan kelompok tani di areal persawahan Dusun Krajan.',
                    'report_date' => '2026-10-16',
                    'user_and_location' => 'Anggota Poktan Tani Makmur (Blok Sawah Timur)',
                    'rental_fee' => 150000.00,
                    'evidence_photo' => null,
                    'coordinate' => '-8.3054, 114.2921',
                    'status_verifikasi' => 'Terverifikasi',
                ]
            );

            AlsintanReport::updateOrCreate(
                [
                    'alsintan_name' => 'Pompa Air 3 Inch Diesel',
                    'kelompok_tani' => 'Poktan Subur Jaya',
                    'start_date' => '2026-09-10',
                ],
                [
                    'kecamatan' => 'Rogojampi',
                    'desa' => 'Kedaleman',
                    'end_date' => '2026-09-25',
                    'total_area' => 8.00,
                    'condition' => 'Baik',
                    'maintenance_done' => 'Pembersihan klep isap dan penggantian selang hisap spiral 6 meter.',
                    'description' => 'Penyaluran air irigasi saat debit saluran primer DAM Karangdoro menurun.',
                    'report_date' => '2026-09-26',
                    'user_and_location' => 'Poktan Subur Jaya (Blok Lugonto)',
                    'rental_fee' => 75000.00,
                    'evidence_photo' => null,
                    'coordinate' => '-8.3182, 114.2815',
                    'status_verifikasi' => 'Terverifikasi',
                ]
            );

            AlsintanReport::updateOrCreate(
                [
                    'alsintan_name' => 'Combine Harvester Kecil',
                    'kelompok_tani' => 'Poktan Sumber Rejeki',
                    'start_date' => '2026-08-05',
                ],
                [
                    'kecamatan' => 'Kabat',
                    'desa' => 'Kabat',
                    'end_date' => '2026-08-20',
                    'total_area' => 18.25,
                    'condition' => 'Baik',
                    'maintenance_done' => 'Pengasahan pisau pemotong (cutter bar) dan pengecekan bearing blower gabah.',
                    'description' => 'Panen raya padi Inpari 32 serentak di hamparan sawah Kabat.',
                    'report_date' => '2026-08-21',
                    'user_and_location' => 'Poktan Sumber Rejeki (Mantren)',
                    'rental_fee' => 300000.00,
                    'evidence_photo' => null,
                    'coordinate' => '-8.2678, 114.3312',
                    'status_verifikasi' => 'Terverifikasi',
                ]
            );
        }

        // 8. Data Laporan Luas Tambah Tanam (LTT)
        if (class_exists(LttReport::class)) {
            $lttSamples = [
                ['kecamatan' => 'Rogojampi', 'komoditi' => 'Padi', 'tahun' => 2026, 'bulan' => 10, 'luas_tanam_ha' => 450.25],
                ['kecamatan' => 'Genteng', 'komoditi' => 'Padi', 'tahun' => 2026, 'bulan' => 10, 'luas_tanam_ha' => 520.10],
                ['kecamatan' => 'Kabat', 'komoditi' => 'Padi', 'tahun' => 2026, 'bulan' => 10, 'luas_tanam_ha' => 380.00],
                ['kecamatan' => 'Songgon', 'komoditi' => 'Jagung', 'tahun' => 2026, 'bulan' => 10, 'luas_tanam_ha' => 210.50],
            ];
            foreach ($lttSamples as $ltt) {
                LttReport::updateOrCreate(
                    [
                        'kecamatan' => $ltt['kecamatan'],
                        'komoditi' => $ltt['komoditi'],
                        'tahun' => $ltt['tahun'],
                        'bulan' => $ltt['bulan'],
                    ],
                    [
                        'district_id' => $districtMap[$ltt['kecamatan']]->id ?? null,
                        'periode_bulan' => "{$ltt['tahun']}-{$ltt['bulan']}-01",
                        'luas_tanam_ha' => $ltt['luas_tanam_ha'],
                    ]
                );
            }
        }

        // 9. Data Laporan Pengamatan Hama & OPT (OptReport)
        if (class_exists(OptReport::class)) {
            OptReport::updateOrCreate(
                [
                    'tahun' => 2026,
                    'bulan' => 10,
                    'kecamatan' => 'Rogojampi',
                    'desa' => 'Gitik',
                    'opt' => 'Wereng Batang Coklat (WBC)',
                ],
                [
                    'district_id' => $districtMap['Rogojampi']->id ?? null,
                    'subdistrict_id' => $subdistrictMap['Gitik']->id ?? null,
                    'periode' => 1,
                    'musim_tanam' => 'MT 1 2026/2027',
                    'kabupaten' => 'Banyuwangi',
                    'komoditas' => 'Padi',
                    'varietas' => 'Inpari 32',
                    'umur_hst' => 45,
                    'luas_tanam' => 25.00,
                    'ltsr' => 2.50,
                    'ltss' => 0.50,
                    'ltsb' => 0.00,
                    'ltsp' => 0.00,
                    'ltsj' => 3.00,
                    'hayati' => 2.00,
                    'kimia' => 1.00,
                    'eradikasi' => 0.00,
                    'cara_lain' => 0.00,
                    'jumlah_pengendali' => 3.00,
                ]
            );

            OptReport::updateOrCreate(
                [
                    'tahun' => 2026,
                    'bulan' => 10,
                    'kecamatan' => 'Genteng',
                    'desa' => 'Genteng Wetan',
                    'opt' => 'Penggerek Batang Padi (PBP)',
                ],
                [
                    'district_id' => $districtMap['Genteng']->id ?? null,
                    'subdistrict_id' => $subdistrictMap['Genteng Wetan']->id ?? null,
                    'periode' => 1,
                    'musim_tanam' => 'MT 1 2026/2027',
                    'kabupaten' => 'Banyuwangi',
                    'komoditas' => 'Padi',
                    'varietas' => 'Ciherang',
                    'umur_hst' => 35,
                    'luas_tanam' => 30.00,
                    'ltsr' => 1.75,
                    'ltss' => 0.00,
                    'ltsb' => 0.00,
                    'ltsp' => 0.00,
                    'ltsj' => 1.75,
                    'hayati' => 1.75,
                    'kimia' => 0.00,
                    'eradikasi' => 0.00,
                    'cara_lain' => 0.00,
                    'jumlah_pengendali' => 1.75,
                ]
            );
        }

        // 10. Data DTSEN untuk Uji Coba Cek NIK & Audit Kemiskinan Ekstrem
        DB::table('DTSEN')->updateOrInsert(
            ['nik' => '3510010101850001'],
            [
                'name' => 'Bambang Sudarmono',
                'district' => 'Rogojampi',
                'subdistrict' => 'Gitik',
                'age' => 41,
                'desil' => 2,
            ]
        );

        DB::table('DTSEN')->updateOrInsert(
            ['nik' => '3510010102870002'],
            [
                'name' => 'Siti Aminah',
                'district' => 'Rogojampi',
                'subdistrict' => 'Gitik',
                'age' => 39,
                'desil' => 1,
            ]
        );

        DB::table('DTSEN')->updateOrInsert(
            ['nik' => '3510019999990009'],
            [
                'name' => 'Warga Miskin Belum Tani',
                'district' => 'Rogojampi',
                'subdistrict' => 'Gitik',
                'age' => 50,
                'desil' => 1,
            ]
        );
    }
}
