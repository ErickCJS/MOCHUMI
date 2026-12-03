<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Mantiene una cuenta administradora idempotente y carga el inventario
        // histórico sin duplicar códigos patrimoniales.
        $this->call([
            AdminUserSeeder::class,
            InitialInventorySeeder::class,
        ]);
    }
}
