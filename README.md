# Inventario Patrimonial — Municipalidad Distrital de Mochumí

Aplicación migrada a **Laravel 12**, tomando como referencia la organización por carpetas, rutas, controladores, modelos y migraciones del proyecto `project-topicos`. Se conserva la interfaz original del prototipo y se reorganiza la lógica PHP en controladores Laravel.

## Requisitos

- PHP 8.2 o superior.
- Composer 2.
- MySQL 8 / MariaDB.
- Extensiones PHP: `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `gd`, `xml` y `curl`.
- Node.js 20+ y npm (solo para compilar assets Vite; la interfaz existente se carga desde `public/js/app.js`).

## Instalación local con Laragon

1. Coloca el proyecto en `C:\laragon\www\mochumi`.
2. Crea una base de datos llamada `inventario_mochumi` con cotejamiento `utf8mb4_unicode_ci`.
3. Copia `.env.example` a `.env` y ajusta las credenciales MySQL:

   ```env
   APP_NAME="Inventario Patrimonial Mochumí"
   APP_URL=http://localhost/mochumi/public
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inventario_mochumi
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. En la terminal, desde la carpeta del proyecto, ejecuta:

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   ```

5. Importa los datos patrimoniales incluidos en `database/imports/importar_datos_iniciales.sql`:

   ```bash
   mysql -u root inventario_mochumi < database/imports/importar_datos_iniciales.sql
   ```

   También puedes ejecutar ese archivo desde phpMyAdmin después de correr las migraciones. El archivo agrega oficinas y los registros de bienes; no crea la estructura de tablas.

6. Inicia el sistema con `php artisan serve` y abre `http://127.0.0.1:8000`.

## Acceso inicial

La semilla crea estas cuentas solo cuando la tabla de usuarios está vacía:

| Perfil | Usuario | Contraseña inicial |
|---|---|---|
| Administrador | `admin` | `mochumi2025` |
| Usuario de oficina | `usuario` | `mochumi2025` |

Cambia la contraseña inicial desde **Mi cuenta**. La cuenta de usuario requiere que el administrador le asigne una oficina para consultar el inventario de esa oficina.

## Estructura principal

- `app/Http/Controllers/Api`: controladores por módulo.
- `app/Models`: modelos Eloquent.
- `app/Services`: servicios compartidos y auditoría.
- `bootstrap`, `config`: arranque y configuración de Laravel.
- `database/migrations`, `database/seeders`: esquema y datos iniciales.
- `database/imports`: importaciones y utilidades de datos.
- `resources/views`: vistas Blade.
- `public/js`: interfaz JavaScript conservada.
- `routes`: rutas web y API.

## Módulos conservados

- Dashboard con indicadores y distribución de bienes.
- Inventario, filtros, búsqueda, alta, edición y baja lógica.
- Asignación y devolución de bienes con historial de movimientos.
- Solicitudes de devolución para usuarios y aprobación administrativa.
- Oficinas y unidades orgánicas.
- Administración de usuarios, activación y perfiles.
- Importación XLSX con vista previa, detección de duplicados y confirmación.
- Reportes PDF y Excel, incluida la ficha patrimonial.
- Historial de operaciones y cambio de contraseña.

## Notas de migración

La pantalla original se trasladó a `resources/views/app.blade.php`; las llamadas AJAX consumen rutas Laravel bajo `/api/...`, la lógica PDO se reorganizó en controladores, modelos y servicios, y el esquema se administra con migraciones. Los datos iniciales están en `database/imports/importar_datos_iniciales.sql`.

No se incluyen `vendor/`, `node_modules/` ni `.env`; se generan localmente mediante Composer/npm.

## Comandos útiles

```bash
php artisan route:list
php artisan migrate:status
php artisan test
composer dump-autoload
```
