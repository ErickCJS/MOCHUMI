<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->exists()) return;

        User::create([
            'username' => 'admin', 'full_name' => 'Administrador', 'dni' => '', 'email' => '',
            'office_id' => null, 'password_hash' => Hash::make('mochumi2025'),
            'role' => 'admin', 'active' => true,
        ]);

        User::create([
            'username' => 'usuario', 'full_name' => 'Usuario de oficina', 'dni' => '', 'email' => '',
            'office_id' => null, 'password_hash' => Hash::make('mochumi2025'),
            'role' => 'usuario', 'active' => true,
        ]);
    }
}
