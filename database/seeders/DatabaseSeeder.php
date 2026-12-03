<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!User::query()->exists()) {
            $adminPassword = (string) env('MOCHUMI_ADMIN_PASSWORD', '');
            if (strlen($adminPassword) < 12) {
                throw new RuntimeException('Define MOCHUMI_ADMIN_PASSWORD con al menos 12 caracteres en .env antes de ejecutar db:seed.');
            }

            User::create([
                'username' => 'admin',
                'full_name' => 'Administrador',
                'dni' => '',
                'email' => '',
                'office_id' => null,
                'password_hash' => Hash::make($adminPassword),
                'role' => 'admin',
                'active' => true,
            ]);
        }

        $this->call(InitialInventorySeeder::class);
    }
}
