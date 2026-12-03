<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('about:mochumi', function () {
    $this->info('Inventario Patrimonial de la Municipalidad Distrital de Mochumí');
})->purpose('Muestra información del sistema Mochumí.');
