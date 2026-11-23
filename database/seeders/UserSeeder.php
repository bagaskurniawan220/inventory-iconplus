<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@pln.com'],
            [
                'name' => 'Admin iconplus',
                'password' => Hash::make('bagas12345'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'petugas@pln.com'],
            [
                'name' => 'Petugas gudang',
                'password' => Hash::make('bagas12345'),
                'role' => 'petugas',
            ]
        );
    }
}
