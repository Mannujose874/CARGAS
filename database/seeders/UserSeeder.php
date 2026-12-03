<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@bujic.mx',
            'password' => Hash::make('Admin12345'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Sistemas',
            'email' => 'sistemas@bujic.mx',
            'password' => Hash::make('Sistemas12345'),
            'role' => 'sistemas',
        ]);
    }
}