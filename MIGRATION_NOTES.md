# Notas de migración — Sistema patrimonial de Mochumí

## Criterios

- Laravel 12 como backend y AdminLTE 4 como plantilla administrativa.
- Navegación municipal por áreas: Gestión Patrimonial, Organización Municipal, Consultas y Control y Cuenta.
- Referencia visual institucional: azul principal, fondos blancos y grises, navegación azul marino, líneas finas y esquinas rectas.
- Escudo municipal en la identidad del panel y en el acceso.
- Una migración independiente por tabla; nombres de archivos y tablas en español.
- Los nombres de campos heredados se conservan para mantener compatibilidad con controladores, formularios y plantillas Excel.

## Esquema

`oficinas`, `usuarios`, `bienes`, `responsables`, `movimientos_bienes`, `registro_actividades`, `solicitudes_devolucion` y `configuraciones`.

## Datos originales

Los nueve fragmentos de `database/imports/chunks_es/` contienen 47 instrucciones para oficinas, 47 para responsables y 1,354 para bienes. La importación se realiza en una única transacción. Si falla un fragmento, se revierte la carga. El comando evita repetirla cuando ya existen bienes y ofrece `--force` para reintentar con `INSERT IGNORE`.

## Comprobaciones realizadas

- Sintaxis PHP: 56 archivos sin errores de parseo.
- Sintaxis JavaScript: comprobada con Node después de descomprimir el bundle.
- Archivos SQL: nueve fragmentos gzip válidos y recuentos esperados de inserciones.

## Pendiente en el entorno destino

- Instalar dependencias Composer y assets de AdminLTE.
- Ejecutar migraciones y seeders en una base MySQL vacía.
- Probar inicio de sesión, autorización por rol, inventario, movimientos, devoluciones, importación y exportaciones.
