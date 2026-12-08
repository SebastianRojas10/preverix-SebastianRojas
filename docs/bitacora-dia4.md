# Bitácora del Día 4: motor de IA

**Integrante:** Sebastian Jaren Rojas Castillo
**Herramientas:** API de Gemini (gemini-3.6-flash), agente de GitHub Copilot en Visual Studio Code, Claude para la crítica del prompt.

## 1. Versiones del prompt del extractor

| Versión | Archivo | Qué cambió y por qué |
|---|---|---|
| Borrador | — | Primer borrador basado en el diseño del Día 2. Claude lo criticó: no usaba el esquema obligatorio de la sección 3.1, hacía que el modelo sugiriera el estado de evidencia y trataba `instrucciones_detectadas` como verdadero o falso. Se reescribió. |
| Borrador 2 | — | Segunda crítica de Claude: sobraban los metadatos en Entradas, la regla de experiencia mencionaba fechas que el esquema no tiene y faltaba definir qué va en `sujeto`. Se corrigió. |
| v1 | `prompts/extractor_v1.md` | Versión inicial: esquema obligatorio, cita literal, título en idioma original con traducción aparte, inferencias con `es_inferencia`, experiencia, vacantes e instrucciones incrustadas. |
| v2 | `prompts/extractor_v2.md` | Al probar la v1: en el texto A no se propuso el título «Gerente de Abastecimiento» (solo el vínculo de la persona) y en el texto C las tres funciones salieron en una sola afirmación. Se agregaron dos reglas: proponer el título del cargo cuando alguien lo ocupa, y una afirmación por cada elemento enumerado. |

## 2. Reglas del verificador

Todas están en `app/inc/verificador.php`. Ninguna llama a un modelo de IA.

| Regla | Función | Qué hace |
|---|---|---|
| VR-1 | `vr1_esquema` | Valida en PHP el esquema de la sección 3.1; si no cumple, rechaza la respuesta y reintenta una sola vez. |
| VR-2 | `vr2_literalidad` | Normaliza espacios y descarta la afirmación si su texto literal no está en la fuente. |
| VR-3 | `vr3_inferencia` | Asigna «Sugerido por PREVERIX» a las inferencias y a los títulos cuyo valor no aparece literal. |
| VR-4 | `vr4_estado_vigencia` | Asigna el estado según el tipo de fuente y la vigencia según la fecha del dato (sin fecha o más de 12 meses: pendiente). |
| VR-5 | `vr5_experiencia_vacante` | La experiencia no crea cargo ni vínculo; la vacante crea un cargo sin titular y nunca un vínculo. |
| VR-6 | `vr6_instruccion_incrustada` | Descarta lo que esté dentro de un fragmento de `instrucciones_detectadas`. |
| VR-7 | `vr7_idempotencia` | No inserta una afirmación actual repetida (misma entidad, atributo y fuente, con el mismo valor o el mismo texto literal). |
| VR-8 | `vr8_registrar_descarte` | Guarda cada rechazo en la tabla `descarte` con la regla y el motivo. |

La llamada a Gemini está en `app/inc/extractor.php`, función `extractor_run()`. La clave se lee del archivo `.env`, que no se sube al repositorio.

## 3. Enmiendas a design.md

| # | Cambio | Por qué |
|---|---|---|
| 1 | `fuente.tipo_fuente` (oficial del cliente, declaración del profesional, tercero) | VR-4 asigna el estado según el tipo de fuente. |
| 2 | Tabla `descarte` con la regla VR que rechazó cada afirmación | VR-8 exige un registro de descartes con su motivo. |
| 3 | Familia «contratos» en `cargo` y `celda_matriz`; familia y nivel de `cargo` admiten NULL («Sin clasificar») | La prueba E5 consulta la familia contratos, y un cargo extraído puede no tener clasificación. |
| 4 | Fuentes simuladas DEMO-F-A, DEMO-F-B y DEMO-F-C en el seed | Son las fuentes de prueba del Documento 4. |

## 4. Prompts usados con el agente de código

1. Enmiendas a la base y registro de las tres fuentes de prueba.
2. Pantalla «Extraer afirmaciones» y llamada a la API de Gemini.
3. Tiempo de espera de cURL y detalle del error (tras un fallo de conexión).
4. Usar `extractor_v2.md` en lugar de la v1.
5. Verificador con las ocho reglas.
6. Corrección de E4: temperature 0 y VR-7 comparando también el texto literal.
7. Servidor MCP de solo lectura.

_(Pega debajo de cada número el texto literal que escribiste en el chat del agente.)_

## 5. Contingencias

| Problema | Qué se hizo |
|---|---|
| El modelo `gemini-2.5-flash` devolvió HTTP 404. | Ya no está disponible para claves nuevas; se cambió a `gemini-3.6-flash` en `.env` y `.env.example`. |
| «No se pudo conectar con Gemini» al procesar el texto B. | Se aumentó el tiempo de espera de cURL y se muestra el detalle del error. |
| E4 dio una aceptada en un intento: el modelo devolvió «mina» en lugar de «sede mina». | Se fijó temperature 0 y VR-7 compara también el texto literal. |
| Error de clave duplicada al importar `seed.sql` dos veces. | Se importa siempre `schema.sql` antes de `seed.sql`. |
| El entorno .venv creado desde Anaconda falló al cargar pydantic_core y pywin32 | El servidor MCP se ejecuta con el Python de Anaconda (C:\Sebastian\Sebastian\python.exe) en .vscode/mcp.json |
| La primera llamada a buscar_cargos falló por una validación de consultas multilínea | Se corrigió mcp/servidor.py y se reinició el servidor |
