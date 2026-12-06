# ADR-001: Dónde se hace cumplir INV-1 (afirmación sin fuente no se guarda)

## Contexto
INV-1 es la regla central de PREVERIX: un dato sin evidencia no existe para el sistema. Las afirmaciones llegan por dos caminos: el formulario de `evidencias.php` y las propuestas del extractor con IA, que pueden traer `fuente_id` vacío o inventado. Si el control falla, el directorio y el plan R01 mostrarían datos sin respaldo.

## Decisión
Se aplica en ambas capas:
- Base de datos: `afirmacion.fuente_id INT NOT NULL` con clave foránea a `fuente(id)`. Ninguna inserción sin fuente válida pasa, venga de donde venga.
- Aplicación: `AfirmacionValidador::validar()` revisa la fuente antes de insertar, responde 422 con un mensaje claro y escribe el intento en `log_rechazo`.

## Alternativas descartadas
- Solo en la aplicación: un error de código o un script directo podría saltarse la regla.
- Solo en la base: la regla se cumple, pero el usuario vería un error técnico de MySQL y no quedaría registro del motivo, que exige R-01.

## Consecuencias
- Positivas: la regla se cumple incluso ante errores de la aplicación; el rechazo queda trazado.
- Negativas: la regla vive en dos lugares y hay que mantenerlos alineados. Para cargar datos de prueba siempre hay que crear primero la fuente.
