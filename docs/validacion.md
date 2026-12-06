# Validación de la especificación

## A. Del D0 a la especificación

| Requisito del D0 | Identificador en requirements.md | Cambio aplicado |
|---|---|---|
| R1 Rechazo de afirmación sin fuente (error 422) | R-01 | Se agregó la tabla `log_rechazo` como lugar del registro |
| R2 Instrucciones dentro del texto fuente | R-02 | Se fijó un texto de prueba concreto |
| R3 Resultado parcial por presupuesto o fuente | R-03 | Se fijó el límite en 30 llamadas diarias |
| R4 Una sola fuente es "Reportado por tercero" | R-04 | Se agregó el caso de fuente que cita a otra |
| R5 Inferencias como "Sugerido por PREVERIX" | R-05 | Criterio visual definido (etiqueta y estilo punteado) |
| R6 Fecha de consulta obligatoria y vigencia | R-06 | Se separó el caso de fecha del dato vacía |
| R7 Personas DEMO- | R-07 | Se agregó la ausencia de campos de correo y teléfono |
| R8 Historial sin borrar | R-08 | Se definió el mecanismo con versión e indicador de histórico |

## B. Trazabilidad de invariantes

| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
|---|---|---|
| INV-1 | R-01, R-15, R-18 | `afirmacion.fuente_id NOT NULL` + `AfirmacionValidador` (sección 2.1) |
| INV-2 | R-11 | `cargo.titulo_original`, `cargo.idioma`, `cargo.traduccion` |
| INV-3 | R-12 | Tablas `cargo`, `persona`, `vinculo`; `vinculo.cargo_id` nullable |
| INV-4 | R-06 | `fuente.fecha_consulta NOT NULL`, `fuente.fecha_dato NULL` |
| INV-5 | R-04, R-05 | `afirmacion.estado_evidencia` (7), `afirmacion.vigencia` (3), clase `.estado-sugerido` |
| INV-6 | R-08 | `afirmacion.version`, `es_historico`, `afirmacion_previa_id`; `AfirmacionRepositorio::corregir()` |
| INV-7 | R-02, R-18 | Delimitadores en `ia/prompts/extractor.md`, campo `instrucciones_detectadas`, MCP de solo lectura |
| INV-8 | R-07 | `CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')`; `persona` sin correo ni teléfono |

## C. Correcciones al contenido generado

La especificación no se generó con Kiro sino con Claude (ver bloque D). Estas son las correcciones hechas al pasar del D0 a la especificación.

| # | Qué estaba | Por qué era incorrecto o insuficiente | Cómo quedó |
|---|---|---|---|
| 1 | R5 del D0: "los sugeridos nunca aparecen junto a los confirmados" | No era comprobable: los dos tipos de dato conviven en la misma tabla del directorio | R-05: etiqueta "Sugerido" con estilo punteado, distinta de la de cualquier estado confirmado |
| 2 | R6 del D0 no decía qué pasa si la fecha del dato está vacía | Contradecía INV-4, que permite la fecha del dato vacía | R-06 criterio 2: se acepta y queda en vigencia pendiente |
| 3 | R1 del D0 hablaba de un "log" sin definirlo | El diseño no tenía dónde guardar el motivo del rechazo | Tabla `log_rechazo` con tipos de rechazo |
| 4 | El D0 no tenía requisito sobre el título literal del cargo | INV-2 quedaba sin requisito | R-11 con título original, idioma y traducción separados |
| 5 | El D0 no impedía que el agente marcara la RFQ como recibida | Se podía inventar el hito R01, que es justo lo que el reto prohíbe | R-19: solo el usuario completa la acción `rfq_recibida`, con fuente |

## D. Registro de uso de IA

| Herramienta | Prompt literal |
|---|---|
| Claude (Anthropic), usado en lugar de Kiro según la contingencia de la sección 8 | "ahora quiero que realices esta actividad, que las respuestas o contenidos san precisos y funcionales" (junto con el Documento 2 del reto) |
