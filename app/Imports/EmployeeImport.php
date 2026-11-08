<?php

namespace App\Imports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Hash;

class EmployeeImport implements ToModel, WithHeadingRow
{
    /**
     * Memetakan setiap baris Excel menjadi baris baru di tabel users
     */
    public function model(array $row)
    {
        // Abaikan jika baris kosong atau email tidak diisi
        if (empty($row['email'])) {
            return null;
        }

        return new User([
            'role'        => 2, // Otomatis dikunci sebagai Petugas Lapang
            'name'        => ucwords($row['nama']),
            'email'       => trim($row['email']),
            'id_district' => $row['id_kecamatan'], // Berupa angka ID Kecamatan dari tabel districts
            'password'    => Hash::make($row['password']), // Enkripsi Bcrypt standar Laravel agar bisa login aman
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }
}