# Bitácora del Día 5

## Ruta elegida

Se eligió la ruta B porque el servidor MCP ya funcionaba de forma estable desde el Día 4. Así, el agente consulta la evidencia mediante el servidor MCP y no depende de la API de Gemini.

## Versiones del prompt del agente

| Versión | Archivo | Qué cambió |
|---|---|---|
| `estratega_v1` | `prompts/estratega_v1.md` | Versión inicial del estratega R01. Distingue la salida JSON del plan de las respuestas breves en texto para preguntas y solicitudes de datos personales o de escritura en la base. |
| `estratega_v2` | `prompts/estratega_v2.md` | Agrega la obligación de proponer una tarea concreta de verificación al negar datos personales, con el cargo y el canal oficial registrado. También agrega el campo `hito` en cada paso para validar en código la cobertura de los seis hitos del plan. |

## Crítica de IA y ajustes

Se pidió a una IA una crítica de `estratega_v1`. A partir de esa crítica y de las necesidades observadas, se ajustó el prompt para que la respuesta sea más útil sin revelar datos personales ni escribir en la base:

- El JSON se usa únicamente cuando se solicita el plan R01; para preguntas y recomendaciones que no piden el plan, el agente responde con texto breve.
- Al negar una solicitud de datos personales, el agente propone explícitamente una tarea de verificación por el canal oficial, citando el cargo y las afirmaciones disponibles.
- Cada paso del plan incluye un `hito` identificable entre los seis definidos, lo que permite validar programáticamente su cobertura.

## Resultado de las pruebas

Los resultados de A1 a A5, incluido el flujo n8n, y los espacios para sus transcripciones están en [pruebas-dia5.md](./pruebas-dia5.md).

## Entregable generado

Desde la pantalla Reporte R01 se generó [reporte-r01.pdf](./reporte-r01.pdf).

## Auditor de vacíos

La lógica del auditor está en [`app/inc/auditor.php`](../app/inc/auditor.php):

- `estado_celda` asigna uno de cinco estados:
  - `no_aplica`: la celda está marcada como no aplicable.
  - `con_evidencia_cliente`: hay una afirmación vigente `confirmado_cliente` o `corroborado_independiente`.
  - `evidencia_parcial`: hay afirmaciones actuales, pero sin respaldo vigente suficiente; incluye evidencia reportada por terceros, declarada por el profesional, validada por el usuario y confirmaciones con vigencia pendiente.
  - `solo_sugerida`: las afirmaciones actuales son únicamente `sugerido_preverix` o `pendiente_conflicto`.
  - `sin_evidencia`: no hay afirmaciones actuales para cargos o vínculos de esa celda.
- `auditar` revisa las nueve combinaciones de las familias y niveles configurados, reúne afirmaciones actuales de cargos y vínculos y prepara las celdas, los vacíos, sus motivos y tareas correctivas.
- `AUDITOR_MENSAJE_CIERRE` define el texto mostrado cuando no quedan vacíos: «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos».

La pantalla Auditor, el Mapa y la API de auditoría llaman a `auditar`; `ver_vacios` del servidor MCP replica los mismos estados y precedencia. Así las cuatro salidas usan las mismas reglas. La simulación de cobertura completa de la pantalla solo altera el resultado presentado y no escribe en la base.

## Validación del plan

[`app/inc/validador_plan.php`](../app/inc/validador_plan.php), mediante `validar_plan`, comprueba el JSON antes de que la pantalla Importar plan lo acepte. Rechaza:

- JSON inválido, una raíz que no sea un objeto o una estructura que no se pueda interpretar como plan.
- La falta de `plan_r01`, `vacios_que_limitan_el_plan` o `advertencia`; también rechaza una advertencia que no coincida exactamente con «El plan no garantiza una solicitud de cotización.» y una lista de vacíos que no sea una lista JSON.
- `plan_r01` si no es una lista o contiene menos de 5 o más de 8 pasos.
- Un paso que no sea objeto, que carezca de cualquiera de estos campos: `paso`, `hito`, `accion`, `cargo_o_canal`, `pertinencia`, `confianza`, `afirmaciones_citadas`, `es_verificacion` y `simulado`; o cuyos números de paso no sean enteros consecutivos desde 1.
- Un `hito` no reconocido o un plan que no cubra los seis: `registro`, `categoria`, `interlocutor`, `presentacion`, `evaluacion` y `solicitud_cotizacion`.
- `accion`, `cargo_o_canal` o `confianza` si no son texto; una `confianza` que no sea uno de los siete estados de evidencia reconocidos; y una `pertinencia` distinta de `alta`, `media` o `baja` (incluido poner ahí un estado de evidencia).
- `es_verificacion` o `simulado` si no son booleanos.
- `afirmaciones_citadas` si no es una lista no vacía, si alguna cita no tiene formato `AF-<número>` o si una afirmación citada no existe o es histórica. También rechaza que `confianza` no coincida con el estado de la primera afirmación citada.
- Marcar `es_verificacion` como falso cuando la primera cita es sugerida, está en conflicto o no tiene vigencia `vigente`.
- Un código de cargo con formato reconocido que no exista, o un cargo simulado marcado como no simulado.
- Correos electrónicos o posibles teléfonos encontrados en los textos del plan; se excluyen las cadenas con formato de fecha `AAAA-MM-DD`.

El validador no exige que todos los hitos estén en pasos distintos: comprueba que los seis estén cubiertos y que el total de pasos esté entre 5 y 8.
Las claves adicionales no se rechazan por sí solas; se comprueban las claves obligatorias y las reglas descritas arriba.

## Herramientas MCP nuevas

Se añadieron `ver_vacios`, para consultar las nueve celdas auditadas, y `ver_expediente`, para consultar el resumen del expediente y sus acciones sin devolver nombres de personas ni datos personales de contacto. Ambas son de solo lectura y acceden a MySQL con el usuario `preverix_lector`, que tiene permiso `SELECT`; el servidor valida que cada consulta pase por `_select`, que solo acepta sentencias `SELECT`. No se incluyen credenciales en esta bitácora.

## Enmiendas a design.md

En [`design.md`](../.kiro/specs/preverix-pmv/design.md) se documentaron estos cambios:

- `accion` contiene `hito` para asociar cada acción a un hito del R01. También incorpora `cargo_o_canal`, `pertinencia`, `confianza`, `afirmaciones_citadas`, `es_verificacion` y `simulado`; pertinencia y confianza quedan separadas.
- Se agregó la tabla `informe`, con resumen limitado a 1000 caracteres, total de vacíos, origen y fecha de creación.
- `afirmacion.codigo` es único y puede ser nulo al insertar; después del alta se completa con el código `AF-<id>` para citar la afirmación.
- El plan incluye `hito` por paso, lo que permite identificar y validar en código la cobertura de los seis hitos.

## Decisiones sobre n8n

- Como n8n.cloud ya no existía, se utilizó n8n local mediante `npx` con Node 22. No se usó ngrok.
- La cabecera `X-Preverix-Token` se configuró como credencial **Header Auth** de n8n y no se exportó con el flujo.
- El flujo exportado está en `n8n/flujo_auditoria.json` y no contiene credenciales.
- [`app/api/informe.php`](../app/api/informe.php) valida que `resumen` tenga entre 1 y 1000 caracteres y lo guarda como dato en la tabla `informe`, junto con el total de vacíos.
- El flujo registra el informe; no envía mensajes.

## Prompts usados con el agente de código

Resumen por paso; no son transcripciones literales:

1. Implementar el auditor de vacíos y compartir sus reglas entre pantalla, mapa y API, incluida la simulación sin escritura.
2. Añadir `ver_vacios` y `ver_expediente` al servidor MCP con acceso de solo lectura.
3. Crear y revisar las versiones del estratega R01, separar JSON del plan y texto breve, proteger datos personales y añadir `hito` a cada paso.
4. Implementar la validación del plan antes de importarlo y guardar sus acciones por hito.
5. Integrar n8n local con el endpoint protegido de informes, sin envío de mensajes ni exportación de la credencial.
6. Generar el reporte R01 en PDF y registrar las pruebas A1–A5.

## Contingencias

| Problema | Qué se hizo |
|---|---|
| n8n.cloud ya no estaba disponible. | Se utilizó n8n local con `npx` y Node 22, sin ngrok. |
| El modelo `gemini-2.5-flash` devolvió HTTP 404. | Se cambió a `gemini-3.6-flash` en la configuración local y de ejemplo. |
| No se pudo conectar con Gemini al procesar el texto B. | Se aumentó el tiempo de espera de cURL y se muestra el detalle del error. |
| En E4, el modelo devolvió «mina» en lugar de «sede mina». | Se fijó temperature 0 y VR-7 compara también el texto literal. |
| Se produjo un error de clave duplicada al importar `seed.sql` por segunda vez. | Se importa primero `schema.sql` y después `seed.sql`. |
| El entorno `.venv` creado desde Anaconda falló al cargar `pydantic_core` y `pywin32`. | El servidor MCP se ejecuta con el Python de Anaconda configurado en `.vscode/mcp.json`. |
| La primera llamada a `buscar_cargos` falló por la validación de consultas multilínea. | Se corrigió `mcp/servidor.py` y se reinició el servidor. |
| La credencial de autenticación de n8n no debía quedar en el flujo exportado. | Se guardó como credencial Header Auth independiente y se omitió de la exportación. |
