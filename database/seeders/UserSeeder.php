<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['name' => 'Admin Akademik', 'email' => 'admin@kampus.test', 'role' => User::ROLE_ADMIN, 'prodi' => 'Informatika'],
            ['name' => 'Pengelola Gedung', 'email' => 'pengelola@kampus.test', 'role' => User::ROLE_PENGELOLA, 'prodi' => 'Umum'],
            ['name' => 'Aulia Mahasiswa', 'email' => 'mahasiswa@kampus.test', 'role' => User::ROLE_MAHASISWA, 'prodi' => 'Informatika'],
            ['name' => 'Okta Mahasiswa', 'email' => 'okta@kampus.test', 'role' => User::ROLE_MAHASISWA, 'prodi' => 'Informatika'],
        ];

        foreach ($akun as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [...$data, 'password' => Hash::make('password')]
            );
        }
    }
}