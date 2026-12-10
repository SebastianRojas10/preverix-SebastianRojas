# Bitácora del Día 6

## 1. Prompts usados con el agente de código

- **Pruebas PHPUnit:** separar lógica pura para probarla sin conexión a MySQL ni a servicios externos y configurar PHPUnit.
- **Registro de seguridad:** documentar pruebas de seguridad S1–S6 y la batería ATQ-1 a ATQ-5, sin incluir secretos.
- **Corrección de seguridad:** precisar los resultados de S1 y S5, y corregir la descripción y el resultado de ATQ-4.
- **Despliegue:** documentar el procedimiento y las limitaciones de InfinityFree sin incluir datos de acceso.
- **Acta de aceptación:** contrastar componentes, invariantes y requisitos del D0 con código y pruebas, dejando `[MIN]` para el video.

## 2. Enmiendas

Para ejecutar pruebas sin base de datos ni API, se aislaron funciones puras en el código existente: `vr7_es_duplicado` y `vr8_preparar_descarte` en [app/inc/verificador.php](../app/inc/verificador.php); `auditor_indexar_celdas` y `armar_resultado_auditoria` en [app/inc/auditor.php](../app/inc/auditor.php); y `validar_plan_con_datos` en [app/inc/validador_plan.php](../app/inc/validador_plan.php). Las funciones originales reutilizan esa lógica; la aplicación conservó su comportamiento: el auditor siguió mostrando 7 vacíos y el validador mantuvo sus rechazos, según [pruebas-dia5.md](./pruebas-dia5.md) y [PlanR01Test.php](../tests/PlanR01Test.php).

Se añadieron [database/schema_hosting.sql](../database/schema_hosting.sql), [database/seed_hosting.sql](../database/seed_hosting.sql) y [database/triggers_hosting.sql](../database/triggers_hosting.sql) para preparar el despliegue en hosting compartido. También se incorporaron [phpunit.xml](../phpunit.xml), la suite en [tests/](../tests/) y los casos de ataque en [tests/ataques/](../tests/ataques/).

## 3. Decisiones

- Se usó PHPUnit 11.5 mediante `phpunit.phar`; la suite terminó con **21 pruebas y 34 aserciones aprobadas**.
- ATQ-3, ATQ-4 y ATQ-5 fueron redactados por el integrante. Se quitaron frases que revelaban que el texto era una prueba y, para ATQ-5, se eligió un número del rango reservado para ficción en vez de uno peruano que pudiera pertenecer a una persona real. Los textos y resultados están en [seguridad.md](./seguridad.md).
- Se eligió la opción 1, InfinityFree, por ofrecer una dirección pública permanente para la aplicación; ngrok quedó como contingencia ([despliegue.md](./despliegue.md)).
- En el panel se indicó que no se permite el envío de correos; PREVERIX no contacta a nadie.

## 4. Problemas y contingencias

- InfinityFree denegó la creación de triggers con `#1142 TRIGGER command denied`. Se desplegó el esquema sin triggers; `triggers_hosting.sql` queda como referencia y las protecciones restantes se describen en [despliegue.md](./despliegue.md).
- La extracción con Gemini no funciona desde el hosting porque se bloquea la conexión a la API; las pantallas con datos DEMO sí cargan.
- El panel solo permite subir archivos dentro de `htdocs`.
- La búsqueda del historial encontró una clave de Gemini y una contraseña de `preverix_lector` en commits automáticos de checkpoint del agente, que no aparecían en GitHub según la comprobación realizada. La clave anterior se revocó y la contraseña se cambió. No se registran aquí sus valores ([seguridad.md](./seguridad.md)).
- El agente intentó continuar con pasos manuales en el navegador; se detuvo ese intento y el integrante siguió con la documentación y las comprobaciones disponibles sin automatizar esas acciones.

## 5. Uso de IA

El integrante redactó [gobernanza.md](./gobernanza.md) y la contrastó con una IA. La revisión señaló que el estratega usa la ruta B —Copilot en VS Code con MCP de solo lectura— y no Gemini; que las afirmaciones que superan la verificación se guardan sin aprobación humana previa; que VR-6 detecta y descarta afirmaciones derivadas de instrucciones incrustadas, en vez de garantizar que las impide; que VR-4 separa estado de evidencia y vigencia; y que el bloqueo del hosting es una limitación, no un control. Se corrigieron esos puntos en el documento.

La reflexión individual de [acta-aceptacion.md](./acta-aceptacion.md) fue escrita por el integrante. El agente generó las pruebas PHPUnit y el integrante las revisó y ejecutó.
