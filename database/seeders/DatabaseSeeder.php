<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\District;
use App\Models\Subdistrict;
use App\Models\FarmerGroup;
use App\Models\Farmer;
use App\Models\Program;
use App\Models\DataHelper;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Buat Wilayah Contoh (Kecamatan & Desa di Banyuwangi)
        $districtRogojampi = District::firstOrCreate(['name' => 'Rogojampi']);
        $districtGenteng   = District::firstOrCreate(['name' => 'Genteng']);
        $districtGiri      = District::firstOrCreate(['name' => 'Giri']);

        $desaGitik = Subdistrict::firstOrCreate([
            'name' => 'Gitik',
            'id_district' => $districtRogojampi->id,
        ]);
        $desaKedaleman = Subdistrict::firstOrCreate([
            'name' => 'Kedaleman',
            'id_district' => $districtRogojampi->id,
        ]);
        $desaGentengWetan = Subdistrict::firstOrCreate([
            'name' => 'Genteng Wetan',
            'id_district' => $districtGenteng->id,
        ]);
        $desaJambesari = Subdistrict::firstOrCreate([
            'name' => 'Jambesari',
            'id_district' => $districtGiri->id,
        ]);

        // 2. Akun Pengguna (Admin & Petugas Lapangan)
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Dinas Pertanian',
                'role' => 1,
                'password' => bcrypt('12345'),
                'id_district' => null,
            ]
        );

        $petugas = User::firstOrCreate(
            ['email' => 'petugaslapang@example.com'],
            [
                'name' => 'Petugas Lapangan Rogojampi',
                'role' => 2,
                'password' => bcrypt('12345'),
                'id_district' => $districtRogojampi->id,
            ]
        );

        // Assign petugas ke desa
        $desaGitik->update(['user_id' => $petugas->id]);
        $desaKedaleman->update(['user_id' => $petugas->id]);

        // 3. Program Bantuan
        $progAlsintan = Program::firstOrCreate(
            ['name' => 'Bantuan Alat & Mesin Pertanian (Alsintan)'],
            [
                'year' => 2026,
                'color' => '#10B981',
                'status' => json_encode(['Diusulkan', 'Diverifikasi', 'Disetujui', 'Disalurkan']),
            ]
        );

        $progPupuk = Program::firstOrCreate(
            ['name' => 'Bantuan Pupuk Organik & Hayati'],
            [
                'year' => 2026,
                'color' => '#3B82F6',
                'status' => json_encode(['Tahap 1', 'Tahap 2', 'Selesai']),
            ]
        );

        $progBenih = Program::firstOrCreate(
            ['name' => 'Bantuan Benih Padi Unggul Inpari'],
            [
                'year' => 2026,
                'color' => '#F59E0B',
                'status' => json_encode(['Pendataan', 'Penyaluran', 'Tuntas']),
            ]
        );

        // 4. Kelompok Tani (Poktan)
        $poktanMakmur = FarmerGroup::firstOrCreate(
            ['name' => 'Poktan Tani Makmur'],
            [
                'gapoktan' => 'Gapoktan Sri Rejeki',
                'subsektor' => 'Tanaman Pangan',
                'id_subdistrict' => $desaGitik->id,
                'address' => 'Dusun Krajan, Gitik, Rogojampi',
                'coordinate' => '-8.3054, 114.2921',
            ]
        );

        $poktanSubur = FarmerGroup::firstOrCreate(
            ['name' => 'Poktan Subur Jaya'],
            [
                'gapoktan' => 'Gapoktan Sri Rejeki',
                'subsektor' => 'Tanaman Pangan',
                'id_subdistrict' => $desaKedaleman->id,
                'address' => 'Dusun Lugonto, Kedaleman, Rogojampi',
                'coordinate' => '-8.3182, 114.2815',
            ]
        );

        $poktanHorti = FarmerGroup::firstOrCreate(
            ['name' => 'Poktan Tani Sejahtera'],
            [
                'gapoktan' => 'Gapoktan Sejahtera',
                'subsektor' => 'Hortikultura',
                'id_subdistrict' => $desaGentengWetan->id,
                'address' => 'Genteng Wetan, Genteng',
                'coordinate' => '-8.3612, 114.1523',
            ]
        );

        // 5. Data Petani Contoh
        $petani1 = Farmer::firstOrCreate(
            ['nik' => '3510010101850001'],
            [
                'name' => 'Bambang Sudarmono',
                'land_area' => 1.25,
                'id_subdistrict' => $desaGitik->id,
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

        $petani2 = Farmer::firstOrCreate(
            ['nik' => '3510010102870002'],
            [
                'name' => 'Siti Aminah',
                'land_area' => 0.75,
                'id_subdistrict' => $desaGitik->id,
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

        $petani3 = Farmer::firstOrCreate(
            ['nik' => '3510010103900003'],
            [
                'name' => 'Suparman',
                'land_area' => 2.00,
                'id_subdistrict' => $desaKedaleman->id,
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

        // 6. Data Bantuan Contoh
        DataHelper::firstOrCreate(
            [
                'farmer_id' => $petani1->id,
                'program_id' => $progAlsintan->id,
            ],
            [
                'unit' => '1',
                'satuan' => 'Unit (Hand Tractor)',
                'year' => 2026,
                'status' => 'Disalurkan',
                'koordinat' => '-8.3054, 114.2921',
            ]
        );

        DataHelper::firstOrCreate(
            [
                'farmer_id' => $petani2->id,
                'program_id' => $progPupuk->id,
            ],
            [
                'unit' => '200',
                'satuan' => 'Kg',
                'year' => 2026,
                'status' => 'Selesai',
                'koordinat' => '-8.3050, 114.2915',
            ]
        );

        // 7. Data DTSEN untuk Uji Coba Cek NIK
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
