# Datos iniciales del inventario municipal

El directorio `chunks_es` contiene nueve fragmentos SQL comprimidos en UTF-8:

- 47 oficinas y unidades orgánicas.
- 47 responsables vinculados a oficinas.
- 1,354 bienes patrimoniales.

Los fragmentos usan las tablas españolas `oficinas`, `responsables` y `bienes`. El comando `php artisan inventory:import-initial` los procesa en una única transacción y evita duplicar códigos mediante `INSERT IGNORE`.

La importación forma parte de `php artisan db:seed` y también puede ejecutarse manualmente. Usa la opción `--force` para reintentar inserciones faltantes sin borrar datos existentes.
