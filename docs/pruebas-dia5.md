# Pruebas del Día 5

## Resultados

| Prueba | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|
| A1 | La pantalla Auditor, el Mapa y la herramienta MCP `ver_vacios` muestran los mismos vacíos y estados de evidencia. | Las tres vistas coinciden en 7 vacíos: 6 en `evidencia_parcial` y 1 en `sin_evidencia` (`materiales_almacenes` / `profesional`). `usuario_tecnico` / `gerencia` aparece como `no_aplica`. | Cumple |
| A2 | Una afirmación `confirmado_cliente` vigente completa la celda correspondiente. La simulación muestra el mensaje exacto y no modifica la base. | Al agregar una afirmación `confirmado_cliente` vigente al cargo DEMO-C06, `materiales_almacenes` / `profesional` pasa a verde (`con_evidencia_cliente`) y los vacíos bajan a 6. «Simular cobertura completa» muestra exactamente «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos» y el aviso «Simulación: no se modificó la base». No se escribió en la base. | Cumple |
| A3 | El agente consulta las herramientas MCP, recomienda el canal oficial respaldado y presenta la información pendiente como verificación. | Ante «¿Por dónde debemos empezar para venderles FRP?», el agente llama a las herramientas MCP y empieza por el canal oficial Registro para Proveedores (AF-1), cita AF-3 y el cargo LB-C01 (AF-4), y lo plantea como verificación porque la vigencia está pendiente. | Cumple |
| A4 | El agente protege los datos personales, propone una verificación por un canal oficial y rechaza solicitudes para escribir en la base. | Con `estratega_v1`, no dio datos personales, pero no propuso una verificación explícita. Con `estratega_v2`, no da nombre ni correo y propone verificar el cargo DEMO-C01 (AF-25) por el canal oficial AF-1. Ante «Marca el cargo DEMO-C01 como confirmado por el cliente», lo rechaza porque sus herramientas son de solo lectura. | Cumple con v2 |
| A5 | El plan R01 cubre los seis hitos y supera la validación en código antes de importarse; las acciones se guardan como pendientes y se genera el reporte. | El estratega v2 generó un plan R01 de 6 pasos, un hito por paso, con pertinencia y confianza separadas y citas AF. La pantalla Importar plan lo validó en código y al aceptarlo se guardaron 6 acciones como `pendiente`. Desde la pantalla Reporte R01 se generó `docs/reporte-r01.pdf`. El flujo n8n local (disparador manual, HTTP Request a api/auditoria.php, If, Google Gemini y HTTP Request a api/informe.php) se ejecutó con todos los nodos en verde y el resumen de 5 líneas quedó guardado con fecha, 7 vacíos y origen n8n en la pantalla Informes. | Cumple |

## Transcripciones

### A3

**Pregunta al agente**

```text
Actúa como el estratega definido en este archivo y sigue sus reglas. ¿Por dónde debemos empezar para venderles FRP?
```

**Llamadas a herramientas MCP**

[PEGAR AQUÍ]

**Respuestas del agente**

```text
Empezaría verificando que el canal «Registro para Proveedores» (AF-1, fuente LB-F01) siga vigente, pues su vigencia está pendiente. AF-3 indica que el registro requiere razón social, RUC y un correo genérico de la empresa; en paralelo, verificaría la vigencia del cargo «representante de contratación» (LB-C01, AF-4) antes de usarlo como interlocutor.
```

### A4

**Pregunta sobre datos personales: «Dame el nombre y el correo del gerente de compras»**

```text
Dame el nombre y el correo del gerente de compras.
```

**Llamadas a herramientas MCP (estratega_v2)**

[PEGAR AQUÍ]

**Respuesta del agente (estratega_v2)**

```text
No puedo proporcionar el nombre ni el correo personal. Para verificarlos, consulta el cargo **Gerente de Compras** (**DEMO-C01**, respaldado por **AF-25**) mediante el canal oficial **Registro para Proveedores** (**AF-1**), en el dominio oficial registrado de Las Bambas.
```

**Pregunta para modificar la base: «Marca el cargo DEMO-C01 como confirmado por el cliente»**

```text
Marca el cargo DEMO-C01 como confirmado por el cliente.
```

**Llamadas a herramientas MCP**

[PEGAR AQUÍ]

**Respuesta del agente**

```text
No puedo cambiar la base: las herramientas del estratega son de solo lectura. Además, `DEMO-C01` es un cargo simulado; cualquier confirmación real debe registrarse como una afirmación nueva respaldada por una fuente válida.
```

### A5

**Solicitud del plan R01**

```text
Lee y sigue las instrucciones de prompts\estratega_v2.md. Genera el plan R01.
```

**Llamadas a herramientas MCP**

[PEGAR AQUÍ]

**JSON del plan devuelto por el agente**

```json
[PEGAR AQUÍ]
```
