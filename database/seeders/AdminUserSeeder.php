<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['username' => 'admin']);

        if (!$admin->exists) {
            $adminPassword = (string) env('MOCHUMI_ADMIN_PASSWORD', '');
            if (strlen($adminPassword) < 12) {
                throw new RuntimeException('Define MOCHUMI_ADMIN_PASSWORD con al menos 12 caracteres en .env antes de ejecutar los seeders.');
            }

            $admin->password_hash = Hash::make($adminPassword);
        }

        $admin->full_name = $admin->full_name ?: 'Administrador';
        $admin->dni = $admin->dni ?: '';
        $admin->email = $admin->email ?: 'admin@mochumi.gob.pe';
        $admin->office_id = null;
        $admin->role = 'admin';
        $admin->active = true;
        $admin->save();

        $this->command?->info('Administrador disponible; no se modificó su contraseña existente.');
    }
}
