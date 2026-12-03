<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class AppScriptController extends Controller
{
    public function __invoke(): Response
    {
        $path = resource_path('js/mochumi-app.js.gz');
        abort_unless(is_file($path), 404, 'No se encontró el JavaScript del sistema.');
        $compressed = file_get_contents($path);
        $script = is_string($compressed) ? gzdecode($compressed) : false;
        abort_unless(is_string($script), 500, 'No se pudo leer el JavaScript del sistema.');

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
