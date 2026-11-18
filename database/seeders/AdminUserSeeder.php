<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'admin@email.com'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('12345'),
                'role' => 1,
            ]
        );

        $this->command->info("Akun admin berhasil dibuat/diperbarui:");
        $this->command->info("Email    : " . $user->email);
        $this->command->info("Password : 12345");
        $this->command->info("Role     : " . $user->role . " (Admin)");
    }
}

