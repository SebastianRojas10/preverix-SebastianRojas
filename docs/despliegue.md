# Despliegue de PREVERIX en InfinityFree

## Resumen

- **Opción:** hosting gratuito InfinityFree con PHP y MySQL, usando la base DEMO del Día 3.
- **Aplicación pública:** [PREVERIX](https://preverix-sebastian.infinityfreeapp.com/app/).
- **Base creada desde el panel:** `if0_43658848_preverix`.
- **Correo:** se indicó en el panel que no se permite el envío de correos. PREVERIX no contacta a nadie.

Este despliegue publica la aplicación PHP y una copia de demostración de la base de datos. El servidor MCP y el flujo de n8n no se desplegaron: permanecen en la PC local.

## Procedimiento realizado

1. Se creó la cuenta de InfinityFree y la base de datos desde el panel de hosting. No se intentó crear la base mediante SQL.
2. Se importaron, en ese orden, [`database/schema_hosting.sql`](../database/schema_hosting.sql) y [`database/seed_hosting.sql`](../database/seed_hosting.sql), seleccionando previamente la base en phpMyAdmin. Estos scripts no contienen `DROP DATABASE`, `CREATE DATABASE` ni `USE`, porque el hosting no permite crear bases mediante SQL.
3. Se subieron a `htdocs` la carpeta `app`, `index.php`, `.htaccess` y `.env`. El `index.php` de la raíz redirige a `app/`; `.htaccess` bloquea el acceso a `.env` y deshabilita el listado de carpetas.
4. Se configuró `app/config.php` con el host y los datos MySQL entregados por el panel. Para conectar se usa el usuario asignado por el hosting (prefijo `if0_...`), no `root`.
5. Se colocó en `.env` únicamente la configuración de Gemini: `GEMINI_API_KEY` y `GEMINI_MODEL`.

`app/config.php` y `.env` no forman parte del repositorio. No se deben publicar ni agregar a control de versiones; tampoco se incluyen aquí contraseñas, claves ni valores de conexión privados.

## Comprobaciones

En una ventana de incógnito se verificó que cargaran las pantallas **Ficha**, **Directorio**, **Auditor**, **Mapa** y **Reporte R01** con los datos DEMO. Auditor mostró los 7 vacíos previstos. Una solicitud a `/.env` no devolvió su contenido (resultado observado: `ERR_EMPTY_RESPONSE`).

**Extracción con Gemini desde InfinityFree: no funciona.** El hosting bloquea la conexión a la API, por lo que la extracción no queda disponible en este despliegue. Las pantallas anteriores sí cargaron con los datos ya importados.

## Limitaciones y controles

### Triggers e invariantes

InfinityFree denegó la creación de triggers con el error `#1142 TRIGGER command denied`. Por eso, los triggers no están activos en la base desplegada. En este entorno:

- **INV-1, INV-4 e INV-5** siguen respaldadas por restricciones de base de datos: `NOT NULL`, claves foráneas, `ENUM` y `CHECK`.
- **INV-2 e INV-6** dependen solo del código PHP; la aplicación no actualiza ni borra afirmaciones.
- En XAMPP se mantienen los cinco triggers. [`database/triggers_hosting.sql`](../database/triggers_hosting.sql) queda como referencia para el hosting, donde no se pudieron crear.

Esta diferencia reduce las garantías de integridad frente al entorno local, especialmente si se modifica la base fuera de la aplicación.

### Otras limitaciones

- El panel solo permite subir archivos dentro de `htdocs`.
- Un dominio nuevo puede tardar en propagarse.
- El servidor MCP `preverix_lector` (solo `SELECT`) y n8n con Node 22 se ejecutan localmente en la PC; no forman parte del hosting. ngrok queda como contingencia si se necesita exponer temporalmente un servicio local.

