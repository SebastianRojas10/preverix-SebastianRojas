# ADR-002: Cómo se implementa el historial que no sobrescribe (INV-6)

## Contexto
Los cargos y las áreas de Las Bambas cambian con el tiempo. Si una corrección reemplaza el dato anterior, se pierde la evidencia de una reestructuración y no se puede auditar quién cambió qué. INV-6 exige que la versión anterior pase a histórico.

## Decisión
Versionado en la misma tabla `afirmacion`. Corregir un dato significa insertar una fila nueva con `version` + 1 y `afirmacion_previa_id` apuntando a la anterior, y marcar la anterior con `es_historico = 1` y `vigencia = 'historico'`. Las dos operaciones van en una transacción. La aplicación no tiene ninguna sentencia UPDATE sobre `valor`, `atributo` ni `fuente_id`.

## Alternativas descartadas
- Tabla espejo `afirmacion_historial` con triggers: duplica el esquema y los triggers son difíciles de probar en XAMPP en el tiempo del reto.
- Registro de eventos (event sourcing): exige reconstruir el estado para cada consulta; demasiado para un PMV de seis días.
- UPDATE con una columna de "valor anterior": guarda solo un nivel de historia.

## Consecuencias
- Positivas: todo el historial se consulta con un SELECT por cadena de `afirmacion_previa_id`; es simple de explicar y probar.
- Negativas: la tabla crece con cada corrección, y todas las consultas del directorio deben filtrar `es_historico = 0`. Se agrega un índice en (`sujeto_tipo`, `sujeto_id`, `es_historico`).
