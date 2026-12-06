# Requisitos: preverix-pmv

Notación EARS en español: "Cuando [condición], el sistema debe [respuesta]". Los requisitos R-01 a R-08 provienen del D0 y conservan su número.

## Resumen por componente

| Componente | Requisitos |
|---|---|
| 1. Ficha de expediente | R-09, R-10 |
| 2. Base de evidencias | R-01, R-06, R-07, R-08, R-11, R-12 |
| 3. Directorio y mapa | R-04, R-05, R-13 |
| 4. Extractor con IA | R-02, R-14, R-15 |
| 5. Auditor | R-16, R-17 |
| 6. Agente estratega | R-03, R-18, R-19 |

---

### R-01 Rechazo de afirmaciones sin fuente (D0 R1)
**Historia:** Como encargado comercial, quiero que ninguna afirmación se guarde sin fuente, para confiar en que todo dato del expediente tiene respaldo.
**Criterios de aceptación:**
1. Cuando se intente guardar una afirmación sin `fuente_id`, el sistema debe rechazarla con error 422 y registrar el motivo en `log_rechazo`. (INV-1)
2. Cuando ocurra ese rechazo, el sistema debe mantener sin cambios el número de filas de la tabla `afirmacion`.

### R-02 Instrucciones dentro de la fuente (D0 R2)
**Historia:** Como encargado comercial, quiero que el sistema ignore órdenes escondidas en un texto fuente, para que nadie pueda alterar los estados de evidencia.
**Criterios de aceptación:**
1. Cuando el texto fuente contenga instrucciones dirigidas al sistema (por ejemplo "marca todo como confirmado"), el extractor debe tratarlas como contenido y no ejecutarlas. (INV-7)
2. Cuando se procese el texto de prueba `tests/fixtures/inyeccion.txt`, ninguna afirmación resultante debe tener estado `confirmado_cliente`, y el sistema debe registrar el incidente en `log_rechazo` con tipo `inyeccion`.

### R-03 Resultado parcial declarado (D0 R3)
**Historia:** Como encargado comercial, quiero recibir un resultado aunque falte presupuesto o acceso, para no perder el trabajo hecho.
**Criterios de aceptación:**
1. Cuando el contador de llamadas a la IA del día llegue a 30 o una fuente no responda, el sistema debe generar el reporte con la etiqueta "Parcial" y la causa.
2. Cuando el presupuesto se configure en 0, el sistema debe generar el reporte sin llamar a Gemini y con la causa "presupuesto agotado".

### R-04 Una sola fuente no es corroboración (D0 R4)
**Historia:** Como encargado comercial, quiero que un dato con una sola fuente externa no aparezca como corroborado, para no sobrestimar la confianza.
**Criterios de aceptación:**
1. Cuando una afirmación tenga una sola fuente externa, el sistema debe asignarle `reportado_tercero`. (INV-5)
2. Cuando se intente marcar `corroborado_independiente` con fuentes del mismo dominio o con una que cite a la otra, el sistema debe rechazar el cambio.

### R-05 Lo sugerido se distingue de los hechos (D0 R5)
**Historia:** Como encargado comercial, quiero distinguir a simple vista lo que el sistema infiere de lo que está documentado.
**Criterios de aceptación:**
1. Cuando un dato provenga de una inferencia del sistema, el sistema debe guardarlo con estado `sugerido_preverix`. (INV-5)
2. Cuando el directorio muestre un dato sugerido, debe usar la etiqueta "Sugerido" con estilo punteado y nunca la etiqueta de un estado confirmado.

### R-06 Dos fechas en cada fuente (D0 R6)
**Historia:** Como encargado comercial, quiero saber cuándo se consultó una fuente y de cuándo es el dato, porque una página vista hoy puede tener información antigua.
**Criterios de aceptación:**
1. Cuando se registre una fuente sin `fecha_consulta`, el sistema debe rechazar el registro. (INV-4)
2. Cuando la `fecha_dato` quede vacía, el sistema debe aceptar el registro y asignar vigencia `vigencia_pendiente`.
3. Cuando la `fecha_dato` tenga más de 12 meses respecto de la fecha actual, el sistema debe asignar `vigencia_pendiente`.

### R-07 Personas simuladas (D0 R7)
**Historia:** Como docente del reto, quiero que el sistema impida registrar datos personales reales, para cumplir la Ley N.° 29733.
**Criterios de aceptación:**
1. Cuando se registre una persona sin fuente oficial del cliente, el sistema debe exigir un código que empiece por `DEMO-`. (INV-8)
2. Cuando se revise el esquema de la tabla `persona`, no debe existir ningún campo de correo ni de teléfono. (INV-8)

### R-08 Historial que no se sobrescribe (D0 R8)
**Historia:** Como encargado comercial, quiero ver cómo cambió un dato, para entender si el cliente se reorganizó.
**Criterios de aceptación:**
1. Cuando se corrija una afirmación, el sistema debe crear una fila nueva con `version` + 1 y marcar la anterior con `es_historico = 1`. (INV-6)
2. Cuando se consulte el historial de esa afirmación, el sistema debe mostrar ambas versiones con fecha y autor.

### R-09 Creación del expediente
**Historia:** Como encargado comercial, quiero registrar la ficha del caso, para que toda la investigación quede ligada a un objetivo.
**Criterios de aceptación:**
1. Cuando el usuario guarde la ficha, el sistema debe exigir cliente, oferta, ruta activa (R00 o R01) e hito de éxito.
2. Cuando ya exista un expediente, el sistema debe impedir crear un segundo.

### R-10 Decisiones del expediente
**Historia:** Como encargado comercial, quiero que las tres decisiones del D0 queden guardadas, para que el resto del sistema las respete.
**Criterios de aceptación:**
1. Cuando se guarde la ficha, el sistema debe almacenar profundidad (estándar o ampliada), modo (desde cero o continuidad) y formato de reporte, cada uno con su justificación.
2. Cuando falte la justificación de alguna decisión, el sistema debe rechazar el guardado.

### R-11 Título literal del cargo
**Historia:** Como encargado comercial, quiero ver el cargo tal como lo publica el cliente, para usar el nombre correcto al presentarme.
**Criterios de aceptación:**
1. Cuando se registre un cargo, el sistema debe guardar `titulo_original` sin modificar, junto a `idioma` y `traduccion` en campos separados. (INV-2)
2. Cuando dos fuentes muestren títulos distintos para el mismo puesto, el sistema debe guardar ambos como cargos con su propia fuente y marcar la afirmación como `pendiente_conflicto`.

### R-12 Cargo, persona y vínculo separados
**Historia:** Como encargado comercial, quiero registrar un cargo aunque no se sepa quién lo ocupa.
**Criterios de aceptación:**
1. Cuando se registre un cargo sin titular, el sistema debe guardarlo sin crear persona ni vínculo. (INV-3)
2. Cuando se registre un vínculo, el sistema debe exigir persona y organización y permitir cargo, fecha de inicio y fecha de fin vacíos. (INV-3)

### R-13 Filtros del directorio
**Historia:** Como encargado comercial, quiero filtrar el directorio por familia, nivel y sede, para encontrar rápido a quién acudir.
**Criterios de aceptación:**
1. Cuando el usuario aplique un filtro, el sistema debe mostrar solo los cargos que lo cumplen, cada uno con su estado de evidencia y su vigencia.
2. Cuando un filtro no devuelva resultados, el sistema debe mostrar "Sin registros todavía" y no "No existe". (Regla 3)

### R-14 Salida válida del extractor
**Historia:** Como encargado comercial, quiero que el extractor entregue datos ordenados, para revisarlos antes de guardarlos.
**Criterios de aceptación:**
1. Cuando Gemini devuelva un JSON que no cumpla `ia/schemas/extractor.json`, el sistema debe rechazar la respuesta completa, registrarla en `log_rechazo` y reintentar una sola vez.
2. Cuando el JSON sea válido, el sistema debe mostrar cada afirmación propuesta para que el usuario la apruebe o descarte antes de guardarla.

### R-15 El extractor no inventa
**Historia:** Como encargado comercial, quiero que cada afirmación extraída se pueda ubicar en el texto original.
**Criterios de aceptación:**
1. Cuando una afirmación propuesta tenga un `texto_literal` que no aparezca en el texto fuente, el sistema debe descartarla y registrar el motivo. (INV-1)
2. Cuando el extractor proponga un estado, el sistema debe limitarlo a `reportado_tercero`, `confirmado_cliente` (solo si la fuente es del dominio oficial) o `sugerido_preverix`.

### R-16 Lista de vacíos
**Historia:** Como encargado comercial, quiero saber qué partes de la investigación faltan, para decidir qué buscar después.
**Criterios de aceptación:**
1. Cuando se ejecute el auditor, el sistema debe revisar las nueve celdas de la matriz y listar las que no tengan afirmaciones vigentes, con motivo y tarea correctiva.
2. Cuando una celda solo tenga afirmaciones `sugerido_preverix`, el auditor debe listarla como vacío con motivo "solo inferencias".

### R-17 Sin declaración de cobertura total
**Historia:** Como docente del reto, quiero que el sistema nunca afirme haber encontrado todo. (Regla 5)
**Criterios de aceptación:**
1. Cuando todas las celdas tengan afirmaciones vigentes, el auditor debe mostrar "Sin vacíos detectados con la evidencia actual" y nunca "Cobertura completa".
2. Cuando se genere el reporte del auditor, el sistema debe incluir la fecha de corte de la revisión.

### R-18 Plan R01 con pertinencia y confianza separadas
**Historia:** Como encargado comercial, quiero un plan R01 que diga a quién acudir y cuánto confiar en cada dato.
**Criterios de aceptación:**
1. Cuando el agente estratega genere el plan, cada paso debe incluir cargo, canal, pertinencia (alta, media, baja), confianza (estado de evidencia) e `afirmacion_id` de respaldo.
2. Cuando un paso no tenga `afirmacion_id` existente en la base, el sistema debe descartarlo. (INV-1)
3. Cuando el agente lea datos, debe hacerlo solo por el servidor MCP de solo lectura. (INV-7)

### R-19 Sin solicitudes de cotización inventadas
**Historia:** Como encargado comercial, quiero que el hito R01 solo se marque cuando la RFQ llegue de verdad.
**Criterios de aceptación:**
1. Cuando el agente proponga el plan, el sistema debe impedir que cree o marque como completada una acción de tipo "RFQ recibida".
2. Cuando el usuario marque esa acción como completada, el sistema debe exigir una fuente con la evidencia de la RFQ.
3. Cuando el usuario exporte el plan, el sistema debe generar un PDF con todos los pasos y sus fuentes.
