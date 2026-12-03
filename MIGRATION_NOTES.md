# Notas de migración de Mochumí

## Decisiones aplicadas

- Se tomó `ErickCJS/project-topicos` como referencia de organización Laravel 12.
- Se preservó el HTML/CSS del panel original en `resources/views/app.blade.php`.
- El JavaScript del sistema se trasladó a `public/js/app.js`; las llamadas AJAX consumen endpoints Laravel y envían el token CSRF.
- La conexión PDO directa de `config.php` y el despachador PHP de `api.php` se reemplazaron por controladores, modelos y el servicio `ActivityLogger`.
- El esquema de `database.sql` se convirtió a una migración Laravel. Los datos iniciales se conservaron en `database/imports/importar_datos_iniciales.sql`.

## Correspondencia de módulos

| Módulo anterior | Ubicación Laravel |
|---|---|
| Inicio de sesión, registro y cuenta | `AuthController` |
| Inventario y bajas lógicas | `AssetController` |
| Asignaciones y devoluciones directas | `MovementController` |
| Solicitudes de devolución | `ReturnRequestController` |
| Oficinas y unidades orgánicas | `OfficeController` |
| Usuarios y aprobación de cuentas | `UserManagementController` |
| Importación de fichas XLSX | `InventoryImportController` |
| Historial de operaciones | `ActivityController` + `ActivityLogger` |
| Exportación Excel/PDF | `InventoryExportController` |

## Verificación realizada

- Sintaxis PHP revisada con `php -l` en 43 archivos PHP.
- Sintaxis JavaScript revisada con `node --check`.
- JSON de Composer y npm validado.
- Archivo ZIP comprobado con `unzip -t`.

No se ejecutaron `composer install`, `php artisan migrate`, `php artisan test` ni pruebas de conexión MySQL en el entorno de generación porque Composer y un servidor MySQL no estaban disponibles.

## Antes de ponerlo en producción

1. Configurar las credenciales reales en `.env`.
2. Ejecutar migraciones y seeders.
3. Importar los registros del SQL inicial.
4. Cambiar las contraseñas iniciales de `admin` y `usuario`.
5. Ejecutar pruebas funcionales con la base de datos real y revisar permisos por oficina.
