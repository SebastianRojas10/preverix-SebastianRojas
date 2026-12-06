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

La especificación se generó con Kiro. Estas son las correcciones hechas al pasar del D0 a la especificación.

| # | Qué generó Kiro | Por qué era incorrecto | Cómo quedó |
|---|---|---|---|
| 1 | Requisitos numerados del 1 al 19, con R-03 repetido y una referencia a R-19 | El reto exige conservar los identificadores del D0 | R-01 a R-08 iguales al D0; los nuevos desde R-09, sin repetir |
| 2 | Un solo requisito para la ficha de expediente | El reto pide al menos dos por componente | Dos requisitos: creación del expediente y decisiones con justificación |
| 3 | Tiempo de espera de 10 segundos para fuentes externas | El PMV no consulta internet; la lectura automática está fuera del alcance | La causa del resultado parcial la marca el usuario o el presupuesto |
| 4 | Historial con usuario_id | Supone cuentas de usuario, que están fuera del alcance | Campo de texto creado_por |
| 5 | Criterios con "SI... ENTONCES" | El reto pide "Cuando [condición], el sistema debe [respuesta]" | Todos los criterios en ese formato |

## D. Registro de uso de IA

| Herramienta | Prompt literal |
|---|---|
| Claude (Anthropic), usado en lugar de Kiro según la contingencia de la sección 8 | "ahora quiero que realices esta actividad, que las respuestas o contenidos san precisos y funcionales" (junto con el Documento 2 del reto) |
