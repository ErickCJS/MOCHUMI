# Inventario Patrimonial — Municipalidad Distrital de Mochumí

Aplicación migrada a **Laravel 12**, tomando como referencia la organización por carpetas, rutas, controladores, modelos y migraciones del proyecto `project-topicos`. Se conserva la interfaz del sistema y se reorganiza la lógica PHP en controladores Laravel.

## Requisitos

- PHP 8.2 o superior.
- Composer 2.
- MySQL 8 / MariaDB.
- Extensiones PHP: `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `gd`, `xml` y `curl`.

## Instalación local con Laragon

1. Coloca el proyecto en `C:\laragon\www\mochumi`.
2. Crea una base de datos llamada `inventario_mochumi` con cotejamiento `utf8mb4_unicode_ci`.
3. Copia `.env.example` a `.env` y ajusta las credenciales MySQL.
4. Ejecuta desde la carpeta del proyecto:

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate
   php artisan db:seed
   php artisan serve
   ```

5. Abre `http://127.0.0.1:8000`.

## Acceso inicial

La semilla crea estas cuentas solo cuando la tabla de usuarios está vacía:

| Perfil | Usuario | Contraseña inicial |
|---|---|---|
| Administrador | `admin` | `mochumi2025` |
| Usuario | `usuario` | `mochumi2025` |

Cambia la contraseña inicial desde **Mi cuenta**. Asigna una oficina a las cuentas de usuario para limitar su consulta de inventario.

## Estructura principal

- `app/Http/Controllers/Api`: controladores por módulo.
- `app/Models`: modelos Eloquent.
- `app/Services`: servicios compartidos y auditoría.
- `bootstrap`, `config`: arranque y configuración de Laravel.
- `database/migrations`, `database/seeders`: esquema y usuarios iniciales.
- `resources/views`: vistas Blade.
- `public/js/app-part-*.js`: JavaScript del panel, separado en módulos.
- `routes`: rutas web y API.

## Módulos migrados

- Dashboard e indicadores de inventario.
- Inventario, filtros, búsqueda, alta, edición y baja lógica.
- Asignaciones, devoluciones e historial de movimientos.
- Solicitudes de devolución y su aprobación administrativa.
- Oficinas y unidades orgánicas.
- Administración de usuarios, activación y perfiles.
- Importación XLSX con vista previa y detección de duplicados.
- Reportes PDF y Excel.
- Historial de operaciones y cambio de contraseña.

## Estado de los datos

El repositorio contiene la migración del esquema y el seeder de usuarios iniciales. **La carga de los registros patrimoniales originales del SQL heredado todavía no está incorporada a este commit.** Por ello, después de migrar la base de datos el inventario comienza vacío hasta importar la información patrimonial.

## Verificación pendiente

El código se publicó en GitHub, pero falta ejecutar `composer install`, migraciones y pruebas funcionales contra MySQL en un entorno local. No se considera todavía una puesta en producción verificada.

## Comandos útiles

```bash
php artisan route:list
php artisan migrate:status
php artisan test
composer dump-autoload
```
