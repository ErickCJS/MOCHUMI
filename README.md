# Sistema de Gestión Patrimonial — Municipalidad Distrital de Mochumí

Aplicación municipal construida con Laravel 12, AdminLTE 4 y Bootstrap 5.3. La interfaz organiza las funciones por áreas municipales y toma como referencia el material institucional compartido: azul institucional, fondos blancos y grises, navegación azul marino, líneas finas y componentes rectangulares. Se incorpora el escudo de la Municipalidad Distrital de Mochumí.

## Módulos

- Panel de control e indicadores del inventario.
- Gestión patrimonial: bienes, asignaciones, movimientos, devoluciones e importación de fichas.
- Organización municipal: oficinas y unidades orgánicas, responsables, usuarios y perfiles.
- Consultas y control: reportes, exportaciones e historial de auditoría.
- Cuenta: seguridad y cambio de contraseña.

## Requisitos

PHP 8.2 o superior, Composer 2, MySQL 8 o MariaDB compatible, Node.js 20 o superior y npm.

## Instalación

1. Crea una base de datos vacía llamada `inventario_mochumi` con cotejamiento `utf8mb4_unicode_ci`.
2. Copia `.env.example` a `.env` y configura las credenciales de tu servidor MySQL.
3. Define `MOCHUMI_ADMIN_PASSWORD` con una contraseña propia y segura de al menos 12 caracteres.
4. Ejecuta:

```bash
composer install
php artisan key:generate
npm install
php artisan adminlte:install --only=vendor_assets
php artisan migrate --seed
php artisan serve
```

Abre `http://127.0.0.1:8000`. El usuario inicial es `admin`; la contraseña es el valor que configuraste en `MOCHUMI_ADMIN_PASSWORD`. No se publica una contraseña predeterminada.

## Migraciones independientes en español

Cada tabla se crea desde su propio archivo de migración, en orden para respetar las claves foráneas:

1. `crear_tabla_oficinas`
2. `crear_tabla_usuarios`
3. `crear_tabla_bienes`
4. `crear_tabla_responsables`
5. `crear_tabla_movimientos_bienes`
6. `crear_tabla_registro_actividades`
7. `crear_tabla_solicitudes_devolucion`
8. `crear_tabla_configuraciones`

Las tablas físicas son `oficinas`, `usuarios`, `bienes`, `responsables`, `movimientos_bienes`, `registro_actividades`, `solicitudes_devolucion` y `configuraciones`. Los modelos, consultas, validaciones y el registro de auditoría se vinculan a esos nombres. Se mantienen los nombres de campos heredados para no romper los formularios, reportes y plantillas Excel existentes.

## Importación de datos patrimoniales originales

El directorio `database/imports/chunks_es/` contiene nueve archivos SQL comprimidos. En conjunto incluyen 47 oficinas, 47 responsables y 1,354 bienes patrimoniales. El seeder ejecuta el comando `inventory:import-initial`, que procesa los fragmentos dentro de una transacción.

También puedes ejecutarlo manualmente:

```bash
php artisan inventory:import-initial
```

El comando no vuelve a cargar el inventario si ya existen bienes. Usa `--force` para reintentar las sentencias `INSERT IGNORE` sin duplicar los códigos existentes.

## Estructura principal

- `app/Http/Controllers/Api`: autenticación y operaciones de bienes, movimientos, devoluciones, oficinas, usuarios, auditoría e importación/exportación.
- `app/Models`: modelos Eloquent vinculados a las tablas españolas.
- `app/Services`: registro de auditoría.
- `database/migrations`: una migración independiente por tabla.
- `database/seeders` y `app/Console/Commands`: usuario inicial e importación patrimonial.
- `config/adminlte.php`: identidad municipal, menú y apariencia del panel.
- `public/css/municipal-theme.css`: tema visual municipal.
- `resources/js/mochumi-app.js.gz`: interfaz original comprimida, servida por un controlador Laravel.

## Estado de validación

Se comprobó la sintaxis de 56 archivos PHP y la sintaxis del JavaScript comprimido después de descomprimirlo. También se verificaron los nueve fragmentos SQL y sus recuentos de inserciones. No se ejecutaron todavía Composer, las migraciones contra MySQL ni pruebas funcionales integradas; deben ejecutarse en el entorno destino antes de poner el sistema en producción.
