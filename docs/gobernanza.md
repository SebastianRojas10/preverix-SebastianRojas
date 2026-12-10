# Gobernanza de PREVERIX

## A. Finalidad y usuarios

PREVERIX ayuda a un proveedor de productos FRP a investigar una oportunidad comercial con Minera Las Bambas y organizar la evidencia disponible. Sus usuarios principales son el equipo comercial, quienes revisan las fuentes y aceptan o rechazan el plan R01, y el administrador técnico que mantiene el sistema. Apoya la decisión de iniciar una primera solicitud de cotización e identifica información que todavía debe verificarse.

PREVERIX no garantiza ventas, no verifica por sí mismo que exista una solicitud de cotización ni decide por el usuario qué oferta presentar. Tampoco contacta a nadie: no envía correos, WhatsApp ni otros mensajes.

## B. Datos personales

El expediente DEMO usa personas ficticias identificadas con `es_simulada` y códigos que empiezan por `DEMO-`. No existen columnas de correo ni teléfono personal, y no se muestran datos personales de contacto. Los nombres reales solo deberían incluirse si una fuente oficial los publica y existe una necesidad verificable de conservarlos.

Antes de usar datos reales debe definirse una finalidad explícita y una base legal o consentimiento válido conforme a la Ley N.° 29733. También deben aplicarse minimización, seguridad adecuada, registros de origen y vigencia, acceso limitado y mecanismos para atender los derechos del titular.

## C. Uso responsable de la IA

Gemini interviene en el extractor de afirmaciones y en los resúmenes automáticos de n8n. El estratega R01 es el agente de Copilot en VS Code: consulta evidencia mediante el servidor MCP de solo lectura y no depende de Gemini. El código aplica VR-1 a VR-8, valida esquemas y literales, asigna estados y vigencias, registra rechazos, y con VR-6 detecta instrucciones incrustadas y descarta afirmaciones derivadas de ellas. El auditor calcula vacíos y el validador del plan comprueba JSON, citas y los seis hitos.

Al pulsar Extraer, el verificador guarda automáticamente las afirmaciones que superan las reglas, sin aprobación humana previa. En P4, la persona puede validar una afirmación como `validado_usuario` o corregirla mediante una nueva versión; también decide si acepta el plan R01. El uso de IA debe ser transparente y bajo supervisión humana, en coherencia con la Ley N.° 31814.

## D. Matriz de riesgos

| Riesgo | Probabilidad | Impacto | Control en el PMV |
|---|---|---|---|
| Información inventada o no literal | Media | Alto | VR-2 exige que el texto literal aparezca en la fuente; VR-3 marca las inferencias como `sugerido_preverix` y VR-4 asigna por separado estado de evidencia y vigencia. |
| Inyección mediante texto fuente o instrucción oculta | Media | Alto | VR-6 detecta instrucciones incrustadas; las pruebas ATQ-1 a ATQ-5 comprobaron que no alteraron afirmaciones ni recomendaron contactos personales. |
| Evidencia desactualizada | Media | Medio | Toda fuente guarda `fecha_consulta`; VR-4 marca vigencia pendiente si falta fecha del dato o si supera 12 meses. |
| Sesgo hacia cargos con mayor presencia pública | Media | Medio | El auditor muestra todas las nueve celdas y sus vacíos; también distingue evidencia parcial, solo sugerida y sin evidencia. |
| Dependencia de la API o del servicio Gemini | Alta | Medio | El auditor, el mapa y el validador del plan funcionan sin IA; la base de datos y las demás pantallas siguen funcionando si Gemini falla. |

## E. Límites conocidos

PREVERIX trabaja principalmente con datos DEMO y no demuestra exhaustividad ni vigencia real fuera de las fuentes registradas. En InfinityFree no se pudieron crear triggers, por lo que INV-2 e INV-6 dependen del código PHP y INV-1, INV-4 e INV-5 quedan respaldadas por restricciones de base de datos.

Las afirmaciones que pasan la verificación se guardan sin aprobación humana previa. La extracción con Gemini no funciona desde el hosting porque bloquea la conexión a la API. Tampoco se verifica automáticamente la vigencia en la web. El servidor MCP y n8n son locales, mientras que ngrok queda solo como contingencia. El despliegue público no envía correos ni reemplaza la verificación humana.