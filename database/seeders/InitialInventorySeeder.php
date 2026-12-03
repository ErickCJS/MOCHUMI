<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class InitialInventorySeeder extends Seeder
{
    public function run(): void
    {
        $exitCode = Artisan::call('inventory:import-initial', ['--force' => true]);
        $output = trim(Artisan::output());
        if ($output !== '') {
            $this->command?->line($output);
        }
        if ($exitCode !== 0) {
            throw new RuntimeException($output ?: 'No se pudo importar el inventario inicial.');
        }
    }
}
