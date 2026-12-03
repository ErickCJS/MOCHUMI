<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'full_name' => 'Administrador',
                'dni' => '',
                'email' => 'admin@mochumi.gob.pe',
                'office_id' => null,
                'password_hash' => Hash::make('Mochumi2026!'),
                'role' => 'admin',
                'active' => true,
            ]
        );

        $this->command?->info('Administrador creado o actualizado correctamente.');
    }
}
