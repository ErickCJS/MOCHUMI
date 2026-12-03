<?php

namespace App\\Http\\Controllers;

use Illuminate\\Http\\Response;

class AppScriptController extends Controller
{
    public function __invoke(): Response
    {
        // Los módulos se mantienen en archivos fuente para poder corregir y
        // probar la navegación sin depender de un paquete comprimido antiguo.
        $parts = [];

        for ($index = 1; $index <= 7; $index++) {
            $path = public_path(sprintf('js/app-part-%02d.js', $index));
            abort_unless(is_file($path), 404, 'No se encontró un módulo del sistema.');

            $content = file_get_contents($path);
            abort_unless(is_string($content), 500, 'No se pudo leer un módulo del sistema.');

            $parts[] = $content;
        }

        return response(implode("\\n;\\n", $parts), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
