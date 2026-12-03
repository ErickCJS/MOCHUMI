<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportInitialInventory extends Command
{
    protected $signature = 'inventory:import-initial {--force : Reprocesar sentencias INSERT IGNORE sin duplicar códigos}';
    protected $description = 'Importa los datos patrimoniales originales de Mochumí desde fragmentos SQL comprimidos';

    public function handle(): int
    {
        if (!DB::getSchemaBuilder()->hasTable('bienes')) {
            $this->error('Primero ejecuta las migraciones: php artisan migrate');
            return self::FAILURE;
        }

        if (!$this->option('force') && DB::table('bienes')->exists()) {
            $this->warn('El inventario ya contiene registros. No se modificó ningún dato. Usa --force para reintentar la importación.');
            return self::SUCCESS;
        }

        $directory = database_path('imports/chunks_es');
        $files = glob($directory . '/*.sql.gz') ?: [];
        sort($files, SORT_STRING);

        if ($files === []) {
            $this->error('No se encontraron fragmentos SQL en database/imports/chunks_es.');
            return self::FAILURE;
        }

        $counts = ['oficinas' => 0, 'responsables' => 0, 'bienes' => 0];

        try {
            DB::transaction(function () use ($files, &$counts): void {
                foreach ($files as $path) {
                    $compressed = file_get_contents($path);
                    $sql = is_string($compressed) ? gzdecode($compressed) : false;

                    if (!is_string($sql) || $sql === '') {
                        throw new \RuntimeException('Fragmento inválido: ' . basename($path));
                    }

                    foreach (preg_split('/\R/', $sql) ?: [] as $line) {
                        $statement = trim($line);

                        // Los fragmentos históricos usan el nombre inglés `offices`,
                        // pero el esquema actual de la aplicación utiliza `oficinas`.
                        $statement = preg_replace('/\\bFROM\\s+offices\\b/i', 'FROM oficinas', $statement) ?? $statement;
                        foreach (array_keys($counts) as $table) {
                            if (preg_match('/^INSERT IGNORE INTO ' . $table . '\\b/i', $statement)) {
                                DB::unprepared($statement);
                                $counts[$table]++;
                                break;
                            }
                        }
                    }
                }
            }, 3);
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('La importación falló y se revirtió. Revisa storage/logs/laravel.log.');
            return self::FAILURE;
        }

        $this->info('Sentencias procesadas: ' . json_encode($counts, JSON_UNESCAPED_UNICODE));
        $this->info('Registros actuales: ' . DB::table('oficinas')->count() . ' oficinas, ' .
            DB::table('responsables')->count() . ' responsables y ' . DB::table('bienes')->count() . ' bienes.');

        return self::SUCCESS;
    }
}
