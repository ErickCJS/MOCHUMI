<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = (string) env('MOCHUMI_ADMIN_PASSWORD', '');
        if (strlen($adminPassword) < 12) {
            throw new \RuntimeException('Define MOCHUMI_ADMIN_PASSWORD con al menos 12 caracteres en .env antes de ejecutar los seeders.');
        }

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'full_name' => 'Administrador',
                'dni' => '',
                'email' => 'admin@mochumi.gob.pe',
                'office_id' => null,
                'password_hash' => Hash::make($adminPassword),
                'role' => 'admin',
                'active' => true,
            ]
        );

        $this->command?->info('Administrador creado o actualizado correctamente.');
    }
}
