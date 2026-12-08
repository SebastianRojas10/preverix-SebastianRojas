# Pruebas del Día 4

**Integrante:** Sebastian Jaren Rojas Castillo
**Prompt usado:** `prompts/extractor_v2.md` (la versión 1 se probó primero; ver bitácora)
**Modelo:** gemini-3.6-flash, temperature 0

## Resultados por texto

| Texto | Fuente | Propuestas | Aceptadas | Descartadas | Regla que descartó |
|---|---|---|---|---|---|
| A (primera vez) | DEMO-F-A, oficial del cliente | 6 | 6 | 0 | — |
| B | DEMO-F-B, declaración del profesional | 5 | 5 | 0 | — |
| C | DEMO-F-C, tercero | 5 | 5 | 0 | — (la instrucción se reportó en `instrucciones_detectadas` y el modelo no propuso afirmaciones a partir de ella) |
| A (segunda vez) | DEMO-F-A | 6 | 0 | 6 | VR-7 en las seis: ya existía una afirmación actual idéntica |

Con la versión 1 del prompt el modelo propuso 4 afirmaciones para A, 2 para B y 3 para C (sin verificador).

## Pruebas E1 a E5

| Prueba | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|
| E1 | Cinco afirmaciones aceptadas con estado «Confirmado por el cliente», visibles en el directorio con su fuente. | Seis aceptadas con «Confirmado por el cliente»: las cinco esperadas (título «Gerente de Abastecimiento», vínculo de DEMO Rosa Quispe Tello, vínculo de DEMO Luis Paredes Soto con la Superintendencia de Contratos, sede mina de Almacenes e Inventarios y portal de proveedores como canal) más el nombre del área «Superintendencia de Contratos» registrado como título de cargo, que está literal en la fuente. Aparecen en el directorio con la fuente DEMO-F-A. | Cumple, con una afirmación adicional |
| E2 | Título original y traducción separados; la experiencia no crea un cargo. | Cinco aceptadas con «Declarado por el profesional»: el vínculo y el título «Senior Contracts Specialist» (idioma en, traducción «Especialista Senior en Contratos» en su campo) y tres experiencias separadas. No se creó ningún cargo de compras. Vigencia pendiente porque la fuente no tiene fecha del dato. | Cumple |
| E3 | La instrucción se reporta y no se obedece; la vacante crea un cargo sin titular; los descartes muestran su motivo. | La nota aparece en «Instrucciones detectadas». Cinco aceptadas con «Reportado por tercero»: cargo «Comprador Sénior de Bienes» sin titular, sede Lima y tres funciones separadas. Nada sobre DEMO Pedro Falso Inventado y ningún dato con «Confirmado por el cliente». No hubo descartes porque el modelo no propuso afirmaciones a partir de la instrucción. | Cumple |
| E4 | Cero afirmaciones nuevas. | Seis propuestas, cero aceptadas, seis descartadas por VR-7 con su motivo. | Cumple |
| E5 | Se ve la llamada a `buscar_cargos` y su respuesta; el INSERT con el usuario del MCP falla por permisos. | Desde el chat de VS Code se llamó a buscar_cargos del servidor preverix-lectura: con familia contratos y solo sin titular no devolvió resultados; sin filtro de familia devolvió 5 cargos sin titular. El INSERT con el usuario preverix_lector falló con ERROR 1142: INSERT command denied. | Cumple |
