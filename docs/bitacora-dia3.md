# Bitácora del Día 3: base de evidencias y aplicación núcleo

**Integrante:** Sebastian Jaren Rojas Castillo
**Fecha:** 6 de diciembre de 2026
**Herramienta:** agente de GitHub Copilot en Visual Studio Code, modo Agent

## A. Prompts

Prompts tal como se escribieron en el chat del agente, en orden. Las correcciones al agente van numeradas con letra.

### Prompt 1: esquema

```
Lee .kiro/specs/preverix-pmv/design.md y .kiro/steering/reglas-preverix.md. Genera database/schema.sql para MySQL sobre XAMPP con las nueve entidades del diseño.
Haz cumplir en la base, con restricciones, los invariantes INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8, con estos mecanismos:
- INV-1: en la tabla de afirmaciones, la referencia a la fuente es obligatoria (NOT NULL) y tiene clave foránea.
- INV-2: en la tabla de cargos hay tres campos: título original, idioma del título y traducción. La traducción admite nulo.
- INV-3: cargo, persona y vínculo son tablas distintas. En vínculo, la referencia al cargo admite nulo. La tabla de personas no tiene ningún campo de cargo.
- INV-4: en la tabla de fuentes, la fecha de consulta es obligatoria y la fecha del dato admite nulo.
- INV-5: estado de evidencia y vigencia son campos ENUM (o con CHECK) que aceptan exactamente los siete y los tres valores del caso.
- INV-6: la tabla de afirmaciones tiene número de versión e indicador de histórico. La aplicación nunca actualiza el valor de una afirmación: inserta una versión nueva.
- INV-8: todo registro simulado lleva un código que empieza por DEMO-. No existen columnas de correo ni de teléfono.
No agregues tablas ni campos que no estén en el diseño. Antes de escribir el archivo, lista cada invariante con la restricción que usarás y espera mi confirmación.
```

El agente listó las restricciones y preguntó si debía implementar 9 o 13 tablas. Respuesta:

**1a.**
```
Implementa las 13 tablas del diseño: las nueve entidades exigidas (organizacion, expediente, fuente, cargo, persona, vinculo, afirmacion, celda_matriz, accion) más las auxiliares sede, plan_r01, log_rechazo y contador_llamadas.
Confirmo tus restricciones con dos cambios, porque XAMPP puede tener MySQL en modo no estricto:
1. INV-1: además de NOT NULL y la clave foránea, agrega un disparador BEFORE INSERT en afirmacion que rechace con SIGNAL cuando fuente_id sea NULL. En modo no estricto, omitir la columna no da error.
2. INV-5: además del ENUM, agrega un CHECK con los siete estados y otro con las tres vigencias. En modo no estricto, un valor inválido en un ENUM se guarda vacío sin error.
Usa utf8mb4 y CREATE DATABASE preverix_pmv al inicio. Genera el archivo.
```
```
las 13 del diseño
```

**1b.** Revisión del primer `schema.sql`:
```
Revisé database/schema.sql y necesito cinco correcciones:
1. INV-6: en trg_afirmacion_no_sobrescribe permite que, al marcar es_historico = 1, la vigencia cambie a 'historico'. Agrega un CHECK (es_historico = 0 OR vigencia = 'historico') para que una versión histórica siempre tenga esa vigencia. Ninguna otra columna puede cambiar.
2. Agrega creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP en todas las tablas que lo tienen en el diseño original, y como mínimo en afirmacion, fuente, cargo, persona, vinculo y expediente. El historial debe mostrar fecha y autor (R-08).
3. Al inicio del archivo agrega DROP DATABASE IF EXISTS preverix_pmv; antes del CREATE DATABASE, para poder reimportar el archivo limpio.
4. texto_literal en afirmacion debe admitir NULL: las afirmaciones sugerido_preverix son inferencias y no tienen cita literal.
5. Quita los valores que no están en el diseño: 'canal' de tipo_entidad, y 'pt' y 'otro' de idioma.
Además, en expediente pon NOT NULL en pais, objetivo y formato_reporte, porque P1 los exige como obligatorios.
No cambies nada más.
```

### Prompt 2: datos semilla

```
Lee database/schema.sql, .kiro/steering/reglas-preverix.md y la sección F de docs/D0.pdf. Genera database/seed.sql (debe empezar con USE preverix_pmv;) con estos mínimos:
- Organización: 1, real. Usa exactamente estos datos, no inventes otros: razón social "Minera Las Bambas", nombre comercial "Las Bambas", alias_es "Minera Las Bambas", alias_en "Las Bambas mine", dominio oficial "lasbambas.com", país "Perú".
- Fuentes: 6. Tres oficiales reales (es_oficial_cliente = 1, código LB-F01 a LB-F03, fecha_consulta 2026-12-06, fecha_dato NULL porque las páginas no muestran fecha):
  LB-F01 https://www.lasbambas.com/proveedores (sección Proveedores): existe el canal "Registro para Proveedores", hay un Código de conducta para proveedores de bienes y servicios, y para más información se debe "comunicarse con su representante de contratación".
  LB-F02 https://www.lasbambas.com/contactenos (sección Contáctenos): oficina en Lima, "Avenida El Derby 055, Edificio Cronos, Torre 3 Piso 9, Surco"; operación en "Provincia de Cotabambas, Región Apurímac".
  LB-F03 https://www.lasbambas.com/proveedores-registro-de-proveedores (sección Registro de proveedores): el registro pide razón social, RUC y un correo genérico de la empresa, no personal.
  Y tres simuladas con código DEMO- y es_simulada = 1, con dominios ficticios y fecha_dato reciente (dentro de los últimos 12 meses), salvo una con fecha_dato de hace más de 12 meses.
- Sedes: 2 reales con fuente LB-F02 (Lima corporativo y operación en Cotabambas).
- Cargos: 10, que cubran las tres familias y los tres niveles. Uno real: "representante de contratación" (LB-F01, compras_bienes, profesional). Los otros nueve simulados con código DEMO-. Dos con título original en inglés y su traducción. Al menos dos sin titular.
- Personas: 8, todas simuladas (DEMO-) con nombres evidentemente ficticios. Dos sin cargo conocido.
- Vínculos: 8. Seis con cargo y dos con cargo_id NULL. Todos con fuentes simuladas.
- Afirmaciones: 25. Deben cubrir los siete estados de evidencia y las tres vigencias. Tres sobre la organización con fuente oficial real, usando solo los datos de arriba. Una con dos versiones: inserta primero la versión 1 vigente, luego la versión 2 con afirmacion_previa_id apuntando a la 1, y al final un UPDATE que pase la versión 1 a es_historico = 1 y vigencia 'historico' (en ese orden, porque el disparador lo exige).
- Celdas de matriz: las 9 de la sección F del D0, con su aplicabilidad, prioridad y las consultas en español e inglés de las tres celdas críticas.
- Expediente: 1, con los datos de la sección B del D0.
- Acciones: 6 hitos del plan R01, todos en estado 'pendiente': registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización.
Reglas: lo real se limita a la organización y sus tres fuentes oficiales; ninguna persona real. Las afirmaciones sobre personas y vínculos simulados apuntan solo a fuentes simuladas. Nunca atribuyas un dato inventado a una fuente real. La vigencia de cada afirmación debe ser coherente con la fecha_dato de su fuente: sin fecha o con más de 12 meses es 'vigencia_pendiente'.
Al terminar, agrega al final consultas SELECT COUNT(*) comentadas que permitan comprobar cada mínimo.
```

**2a.** Revisión del primer `seed.sql`:
```
Revisé database/seed.sql. Corrige tres cosas sin cambiar lo demás:
1. Agrega una afirmación más (actual, no histórica), para que haya 25 afirmaciones actuales además de la versión histórica. Debe respetar las mismas reglas: fuente simulada si es sobre una persona, cargo o vínculo simulado, y vigencia coherente con la fecha_dato de su fuente.
2. Quita el prefijo "DEMO: " de titulo_original en los cargos y en los valores de afirmaciones que repiten ese título. Lo simulado ya se identifica por el código DEMO- y el campo es_simulado. Mantén el título original en inglés de los dos cargos en inglés.
3. Asigna sede_id a los cargos simulados: los de compras de bienes a la sede de Lima (1) y los de materiales y almacenes y usuario técnico a la sede de Cotabambas (2). El cargo real LB-C01 queda sin sede porque la fuente oficial no la indica.
Actualiza las consultas de comprobación del final si cambian los conteos.
```

### Prompt 3: aplicación, una pantalla por prompt

**3a. P1, ficha de expediente**
```
Lee .kiro/specs/preverix-pmv/design.md, database/schema.sql y .kiro/steering/tech.md. Construye la pantalla P1, ficha de expediente, con estas reglas técnicas:
- PHP 8 sin frameworks; HTML, CSS y JavaScript sin librerías.
- Todos los archivos de la aplicación van directamente en app/ (no en app/public/).
- Crea app/config.example.php con host 127.0.0.1, puerto 3306, base preverix_pmv, usuario root y contraseña vacía. La aplicación lee app/config.php, que no se sube al repositorio: agrega app/config.php al .gitignore.
- Crea app/inc/db.php con la conexión PDO (ERRMODE_EXCEPTION, FETCH_ASSOC, EMULATE_PREPARES en false, charset utf8mb4), una función para escapar HTML y un encabezado con menú común a todas las pantallas.
- Acceso a la base solo con sentencias preparadas; nunca concatenes texto del usuario en una consulta.
- Crea app/assets/estilos.css, sencillo y legible.
- Crea app/ficha.php: crea el expediente si no existe y lo edita si ya existe (solo puede haber uno). Campos: cliente, país, oferta, objetivo, ruta activa (R00 o R01), hito de éxito, y las tres decisiones (profundidad, modo, formato de reporte), cada una con su justificación.
- Valida en el servidor que cliente, país, oferta, objetivo y las tres justificaciones no estén vacíos. Si falta alguno, no guarda, responde con código 422 y muestra en la misma pantalla qué campos faltan, conservando lo que el usuario escribió. No uses el atributo required de HTML, para que la validación del servidor se vea.
- Si se guarda bien, muestra un mensaje de confirmación.
- Crea app/index.php que redirija a directorio.php.
Al terminar, indica en qué archivo y en qué líneas se valida cada campo obligatorio y cómo se garantiza que solo exista un expediente.
```

**3b. P2, directorio**
```
Construye la pantalla P2, directorio, en app/directorio.php, usando app/inc/db.php y las mismas reglas técnicas: PDO con sentencias preparadas, sin frameworks y sin concatenar texto del usuario en las consultas.
- Muestra dos tablas: cargos y personas.
- Filtros por GET: familia, nivel, estado de evidencia y vigencia, más una casilla "Solo cargos sin titular y personas sin cargo". Acepta solo valores de las listas cerradas del esquema.
- Tabla de cargos: código, título original, idioma, traducción, familia, nivel, sede, titular (nombre de la persona por el vínculo, o la etiqueta "Sin titular" si no hay vínculo), estados de evidencia y vigencias de sus afirmaciones actuales (es_historico = 0).
- Tabla de personas: código, nombre, cargo conocido (por el vínculo, o la etiqueta "Sin cargo conocido" si el vínculo no tiene cargo), estados de evidencia y vigencias de sus afirmaciones actuales.
- Todo registro con código DEMO- lleva la etiqueta "Simulado".
- Muestra cada estado de evidencia con su nombre completo en español ("Confirmado por el cliente", "Sugerido por PREVERIX", etc.). "Sugerido por PREVERIX" debe verse claramente distinto de un hecho: borde punteado, fondo claro y cursiva. "Confirmado por el cliente" con fondo sólido.
- El título de cada cargo y el nombre de cada persona enlazan a detalle.php?tipo=cargo&id=... o detalle.php?tipo=persona&id=...
- Si un filtro no devuelve resultados, muestra "Sin registros todavía para este filtro" y nunca "No existe".
Al terminar, indica en qué líneas se muestra la etiqueta Simulado, en qué líneas se distingue lo sugerido de un hecho (INV-5) y cómo se aplican los filtros con sentencias preparadas.
```

**3b-1.** Revisión de P2:
```
Corrige tres cosas en la pantalla P2 sin cambiar lo demás:
1. La tabla de cargos no entra en pantalla y la columna Vigencias queda oculta. En estilos.css amplía .container a un máximo de 1320px. En directorio.php muestra en la columna Sede solo la parte antes de " — " (por ejemplo "Lima"), y la dirección completa en el atributo title.
2. Usa exactamente los nombres de los estados del caso: "Reportado por tercero", "Corroborado por fuentes independientes" y "Pendiente o en conflicto". Los demás ya están bien.
3. Cuando el filtro de vigencia sea 'historico', busca en las afirmaciones históricas (es_historico = 1) en lugar de las actuales. Para los otros valores sigue usando es_historico = 0.
```

**3c. P3, detalle con evidencia**
```
Construye la pantalla P3, detalle con evidencia, en app/detalle.php, con las mismas reglas técnicas. Recibe por GET tipo (cargo o persona) e id; valida ambos y responde 400 o 404 si no son válidos.
- Para un cargo muestra en campos separados: código, título original, idioma del título, traducción (o "No requiere traducción" si es nula), familia, nivel, sede, la fuente del cargo con su enlace, y los titulares por vínculo (o "Sin titular"). Etiqueta "Simulado" si el código empieza por DEMO-.
- Para una persona muestra: código, nombre, etiqueta "Simulado" y sus cargos conocidos por vínculo (o "Sin cargo conocido").
- Tabla de afirmaciones actuales (es_historico = 0), atributo por atributo: atributo, valor, texto literal, estado de evidencia (con los mismos estilos y nombres de P2), vigencia, fuente (código con enlace a la URL y etiqueta "Simulado" si es DEMO-), fecha del dato (o "Sin fecha"), fecha de consulta y versión. Cada fila con un enlace "Corregir" a afirmacion.php?corregir=ID.
- Un botón "Registrar afirmación" que lleve a afirmacion.php?tipo=...&id=...
- Sección "Historial de versiones": para cada afirmación actual con versión mayor que 1, recorre la cadena por afirmacion_previa_id y muestra todas sus versiones (versión, valor, estado, vigencia, fuente, creado_por y creado_en), con las versiones históricas visualmente atenuadas o tachadas.
Al terminar, indica en qué líneas se muestran por separado el título original y la traducción (INV-2), las dos fechas de la fuente (INV-4) y el historial de versiones (INV-6).
```

**3d. P4, registrar o corregir afirmación**
```
Construye la pantalla P4, registrar o corregir afirmación, en app/afirmacion.php, con las mismas reglas técnicas.
- Modo registrar: recibe tipo (cargo o persona) e id por GET. Modo corregir: recibe corregir=ID de una afirmación actual. Valida los parámetros y responde 400 o 404 si no son válidos.
- Campos: atributo (al corregir se muestra bloqueado, no cambia), valor, texto literal (opcional), fuente (lista desplegable con las fuentes, con una primera opción vacía "Selecciona la fuente" y marcando cuáles son simuladas), estado de evidencia (los siete) y registrado por. No uses el atributo required de HTML.
- INV-1 en la aplicación: si no se elige fuente o la fuente no existe, no guarda, responde 422, muestra "No se puede guardar una afirmación sin fuente" y registra el intento en log_rechazo con tipo 'fuente_obligatoria'.
- Regla de datos: si el sujeto es una persona, la fuente debe ser simulada; si no, rechaza con un mensaje claro.
- "Confirmado por el cliente" solo se acepta con una fuente oficial del cliente (es_oficial_cliente = 1).
- La vigencia no la elige el usuario: se calcula con la fecha_dato de la fuente. Sin fecha o con más de 12 meses es 'vigencia_pendiente'; si no, 'vigente'.
- INV-6 al corregir: dentro de una transacción, primero inserta la versión nueva (version + 1, afirmacion_previa_id = id anterior, es_historico = 0) y después marca la anterior con es_historico = 1 y vigencia 'historico'. Este orden es obligatorio por el disparador trg_afirmacion_validar_version. Nunca hagas UPDATE del valor.
- Si la base rechaza la operación, haz rollback y muestra el mensaje en la misma pantalla.
- Si se guarda bien, redirige a detalle.php con un mensaje de confirmación.
Además, en detalle.php cambia el texto que aparece cuando no hay afirmaciones por "Este registro todavía no tiene afirmaciones".
Al terminar, indica en qué líneas se hacen cumplir INV-1 (sin fuente) e INV-6 (corrección con versión nueva) en la aplicación.
```

### Prompt 4: revisión

```
Revisión final. Intenta romper cada invariante insertando o actualizando directamente en la base de datos con SQL: afirmación sin fuente, fuente sin fecha de consulta, estado de evidencia inventado, cambiar el valor de una afirmación con UPDATE, borrar una afirmación, cambiar el título original de un cargo, y crear una persona simulada sin código DEMO-. Hazlo en una base temporal y en modo no estricto (SET SESSION sql_mode = '').
Entrega una tabla con cada intento, el invariante que prueba y el mensaje exacto con que respondió la base. Si algún intento pasó, propón la restricción que falta, pero no la apliques sin mi confirmación.
Después actualiza README.md agregando una sección "Instalación" con los pasos para XAMPP en Windows: copiar el proyecto en C:\xampp\htdocs\, iniciar Apache y MySQL, importar database/schema.sql y luego database/seed.sql desde phpMyAdmin, copiar app/config.example.php como app/config.php, y abrir http://localhost/preverix-SebastianRojas/app/. No borres lo que ya tiene el README.
```

Resultado de la revisión (en modo no estricto):

| Intento directo en SQL | Invariante | Respuesta de la base |
|---|---|---|
| Insertar afirmación sin fuente | INV-1 | `INV-1: afirmacion requiere una fuente valida` |
| Insertar fuente sin fecha de consulta | INV-4 | **Aceptado**: MariaDB guardó `0000-00-00` |
| Usar un estado de evidencia inventado | INV-5 | `CONSTRAINT chk_afirmacion_estado_evidencia failed` |
| Cambiar el valor de una afirmación con UPDATE | INV-6 | `INV-6: las afirmaciones son inmutables; solo se permite marcar historico` |
| Borrar una afirmación | INV-6 | `INV-6: no se permite borrar afirmaciones` |
| Cambiar el título original de un cargo | INV-2 | `INV-2: el titulo original no se puede modificar` |
| Crear persona simulada sin código DEMO- | INV-8 | `CONSTRAINT chk_persona_codigo_demo failed` |

**4a.** Corrección del hueco encontrado:
```
Confirmo el arreglo, con dos cambios en database/schema.sql:
1. INV-4: en la tabla fuente agrega CONSTRAINT chk_fuente_fecha_consulta_valida CHECK (fecha_consulta >= '2000-01-01'). Así se rechaza la fecha 0000-00-00 que MariaDB pone en modo no estricto.
2. INV-8: en la tabla persona cambia es_simulada a DEFAULT 1, para que una persona insertada sin indicar ese campo se trate como simulada y se le exija el código DEMO-.
Vuelve a ejecutar en una base temporal, en modo no estricto, los intentos de fuente sin fecha y de persona sin es_simulada ni código DEMO-, y muéstrame la respuesta de la base. Comprueba también que database/seed.sql sigue importándose sin errores.
```

Resultado después del arreglo:

| Intento | Respuesta de la base |
|---|---|
| Insertar fuente sin fecha de consulta | `CONSTRAINT chk_fuente_fecha_consulta_valida failed` |
| Insertar persona sin indicar `es_simulada` ni código DEMO- | `CONSTRAINT chk_persona_codigo_demo failed` |

`database/seed.sql` se importó sin errores: 6 fuentes, 26 afirmaciones y 8 personas.

### Errores del agente corregidos en la revisión

| # | Qué generó el agente | Por qué estaba mal | Cómo quedó |
|---|---|---|---|
| 1 | INV-1 solo con NOT NULL y clave foránea; INV-5 solo con ENUM | En modo no estricto MySQL no rechaza una columna omitida ni un ENUM inválido | Disparador para INV-1 y CHECK para INV-5 |
| 2 | El disparador de INV-6 no dejaba cambiar la vigencia al pasar una versión a histórica | La versión 1 quedaba histórica pero con vigencia "Vigente" | CHECK `es_historico = 0 OR vigencia = 'historico'` |
| 3 | Ninguna tabla tenía fecha de creación | El historial no podía mostrar cuándo se hizo cada versión (R-08) | `creado_en` en las tablas principales |
| 4 | `CREATE DATABASE IF NOT EXISTS` sin borrar la base anterior | El archivo no se podía importar dos veces | `DROP DATABASE IF EXISTS` al inicio |
| 5 | `texto_literal` obligatorio y valores fuera del diseño (`canal`, `pt`, `otro`) | Una inferencia no tiene cita literal; el prompt pedía no agregar nada fuera del diseño | `texto_literal` opcional y valores quitados |
| 6 | Seed con 24 afirmaciones actuales, títulos con "DEMO:" delante y cargos sin sede | No cumplía el mínimo de 25, alteraba el título original (INV-2) y dejaba vacía la columna Sede | 25 actuales, títulos limpios y sedes asignadas |
| 7 | P2 con tabla cortada, nombres de estados distintos a los del caso y filtro "Histórico" sin resultados | La vigencia no se veía y los nombres no coincidían con el Documento 1 | Contenedor más ancho, nombres del caso y filtro corregido |
| 8 | Fuente sin fecha guardada como `0000-00-00` y persona sin `es_simulada` tratada como real | Rompían INV-4 e INV-8 en modo no estricto | CHECK de fecha válida y `DEFAULT 1` en `es_simulada` |

## B. Tres explicaciones

> Explicación de cada fragmento y qué invariante cumple.

### 1. La afirmación no se guarda sin fuente (`database/schema.sql`)

```sql
fuente_id INT UNSIGNED NOT NULL,
CONSTRAINT fk_afirmacion_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)

CREATE TRIGGER trg_afirmacion_fuente_obligatoria
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    IF NEW.fuente_id IS NULL OR NEW.fuente_id = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-1: afirmacion requiere una fuente valida';
    END IF;
END$$
```

**Qué hace y qué invariante cumple:** Cada afirmación debe tener una fuente existente. El campo obligatorio, la clave foránea y el disparador impiden guardar afirmaciones sin fuente (INV-1).

### 2. Corregir una afirmación crea una versión nueva (`app/afirmacion.php`)

```php
$pdo->beginTransaction();
$newVersion = (int) $lockedAssertion['version'] + 1;
$insertStatement = $pdo->prepare(
    'INSERT INTO afirmacion (..., vigencia, version, es_historico, afirmacion_previa_id, creado_por)
     VALUES (..., :vigencia, :version, 0, :afirmacion_previa_id, :creado_por)'
);
$insertStatement->execute([... 'version' => $newVersion, 'afirmacion_previa_id' => $correctionId, ...]);

$markHistoricalStatement = $pdo->prepare(
    'UPDATE afirmacion
     SET es_historico = 1, vigencia = \'historico\'
     WHERE id = :id AND es_historico = 0'
);
$markHistoricalStatement->execute(['id' => $correctionId]);
$pdo->commit();
```

**Qué hace y qué invariante cumple:** Guarda la corrección como una versión nueva y luego marca la anterior como histórica. Así conserva el valor previo y evita sobrescribirlo (INV-6).

### 3. Todo lo simulado lleva DEMO- (`database/schema.sql`)

```sql
CREATE TABLE persona (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo VARCHAR(100) NOT NULL,
    nombre_completo VARCHAR(255) NOT NULL,
    es_simulada TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persona_codigo (codigo),
    CONSTRAINT chk_persona_codigo_demo
        CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')
);
```

**Qué hace y qué invariante cumple:** Si no se indica lo contrario, la persona se considera simulada. La restricción exige que su código empiece por `DEMO-` (INV-8).

## C. Tareas de tasks.md

| Estado | Tareas | Comentario |
|---|---|---|
| Hechas hoy | 1.3 a 1.8 | `database/schema.sql` con las 9 entidades, las 4 auxiliares, restricciones y disparadores; utf8mb4; `app/config.php` en `.gitignore`. |
| Hechas hoy | 1.9 | `database/seed.sql` con los mínimos del Documento 3, que son mayores que los de la tarea original. |
| Hechas hoy | 2.1, 2.2 | Conexión PDO con excepciones, `FETCH_ASSOC`, sin emulación de sentencias y utf8mb4 en `app/inc/db.php`. |
| Hechas hoy | 3.1 a 3.3, 3.6 a 3.10 | P1 `app/ficha.php`: crea y edita el expediente con validación de campos obligatorios y de las tres justificaciones. |
| Hechas hoy | 6.1 a 6.6 | Corrección con versión nueva en P4 e historial de versiones dentro de P3. |
| Hechas hoy | 7.8 a 7.10, 8.1, 8.2, 8.5 a 8.9 | P2 `app/directorio.php` con filtros, mensaje "Sin registros todavía" y estilo distinto para lo sugerido. |
| Hechas hoy | 23.1 a 23.6, 23.8, 23.9 | `app/assets/estilos.css`. |
| Hechas hoy | 24.3 | Sección "Instalación" del `README.md`. |
| Pendientes | 1.2, 1.10 | `.env.example` con la clave de Gemini y usuario MySQL de solo lectura: Día 4. |
| Pendientes | 4.9, 9 a 19 | Extractor, detector de inyección, auditor, agente estratega, MCP y n8n: Días 4 y 5. |
| Pendientes | 6.7, 20 a 22 | Pruebas automatizadas: Día 6. Hoy las pruebas V1 a V5 se ejecutan en vivo. |
| Descartadas | 2.3 a 2.5 | Clases de excepción y `ErrorHandler`: con cuatro pantallas basta responder 422 y mostrar el mensaje en la misma pantalla. |
| Descartadas | 3.4, 3.5, 4.1 a 4.8, 4.10 a 4.13 | Clases repositorio y servicio: el PMV de hoy tiene cuatro pantallas y la regla principal vive en la base; las validaciones están en cada pantalla. |
| Descartadas | 5.1 a 5.9 | Pantallas separadas para fuente, cargo y persona: el Documento 3 pide cuatro pantallas y esos datos se cargan con `seed.sql`. |
| Descartadas | 8.3, 8.4, 8.10 | Filtros con JavaScript y `directorio_api.php`: los filtros se resuelven en el servidor por GET. |
| Movidas al Día 4 | 7.1 a 7.7 | Cálculo automático de "corroborado": se hará junto al verificador del extractor. |

## D. Enmiendas al diseño

Cada cambio quedó escrito en `.kiro/specs/preverix-pmv/design.md`.

| # | Qué decía | Qué dice ahora | Por qué |
|---|---|---|---|
| 1 | `organizacion` con nombre, descripción y país | Razón social, nombre comercial, alias en español, alias en inglés, dominio oficial y país | El Día 2 y el Documento 3 exigen esos datos; el diseño de Kiro los había omitido. |
| 2 | Familias operaciones, administración y comercial; niveles estratégico, táctico y operativo | Familias compras de bienes, materiales y almacenes, usuario técnico; niveles gerencia, jefatura y profesional | Deben coincidir con la matriz de investigación del D0 (sección F). |
| 3 | `afirmacion` solo con texto literal | Agrega `atributo` y `valor`; el texto literal queda opcional | La pantalla P3 muestra las afirmaciones atributo por atributo y la prueba V4 corrige un valor. |
| 4 | Solo la tabla `persona` tenía código DEMO- | `cargo` y `fuente` también tienen `codigo` y un indicador de simulado, con CHECK DEMO-; `persona.es_simulada` con DEFAULT 1 | La regla 3.3 exige DEMO- en todo cargo, persona o fuente que no venga de una fuente oficial real. |
| 5 | `fuente` sin autor ni sección | Agrega `autor`, `seccion` y `codigo`; CHECK de fecha de consulta válida | El Día 2 define la fuente con enlace, autor y sección; la revisión mostró que MariaDB guardaba `0000-00-00`. |
| 6 | `expediente` sin país ni objetivo | Agrega `pais`, `objetivo`, `organizacion_id` y la columna `unico` | P1 debe validar cliente, país, oferta y objetivo; solo puede existir un expediente. |
| 7 | `celda_matriz` con contadores del auditor | Agrega expediente, aplicabilidad, prioridad, celda crítica, estado de investigación y consultas | El Día 2 exige aplicabilidad, prioridad y estado de investigación. |
| 8 | `accion` colgaba solo de `plan_r01`, con el cargo como texto | Agrega expediente, hito, paso, responsable, fecha y estado; `plan_id` opcional; cargo por clave foránea | El seed exige 6 hitos en estado pendiente, y el cargo no debe ser texto (INV-3). |
| 9 | `sede` sin fuente | Agrega `fuente_id` | Toda sede real se documenta con una fuente oficial. |
| 10 | INV-1, INV-2 e INV-6 solo como restricciones simples o lógica de la aplicación | Disparadores para fuente obligatoria, título inmutable, cadena de versiones, valor que no se sobrescribe y afirmaciones que no se borran | El Documento 3 exige que los invariantes se cumplan en la base y no solo en el formulario. |
| 11 | Carpetas `db/` y `app/public/` | Carpetas `database/` y `app/`, con `app/config.example.php` | Es la estructura obligatoria del Documento 3. |
| 12 | Pantallas `historial.php`, `fuente_nueva.php` y `persona_nueva.php` | P1 `ficha.php`, P2 `directorio.php`, P3 `detalle.php` (incluye el historial) y P4 `afirmacion.php` | Son las cuatro pantallas que exige el Documento 3. |

## E. Fuentes oficiales

Las tres son páginas oficiales del cliente en su dominio `lasbambas.com`. Ninguna muestra fecha del dato, por eso `fecha_dato` queda vacía y sus afirmaciones tienen vigencia pendiente.

| Código | Enlace | Fecha de consulta | Dato tomado |
|---|---|---|---|
| LB-F01 | https://www.lasbambas.com/proveedores | 2026-12-06 | Existe un canal "Registro para Proveedores"; hay un Código de conducta para proveedores de bienes y servicios; el contacto para más información es el "representante de contratación" (cargo LB-C01). |
| LB-F02 | https://www.lasbambas.com/contactenos | 2026-12-06 | Oficina en Lima: Avenida El Derby 055, Edificio Cronos, Torre 3 Piso 9, Surco. Operación en la provincia de Cotabambas, región Apurímac. |
| LB-F03 | https://www.lasbambas.com/proveedores-registro-de-proveedores | 2026-12-06 | El registro de proveedores pide razón social, RUC y un correo genérico de la empresa, no personal. |

La razón social se guardó como "Minera Las Bambas", tal como aparece en la fuente oficial. La forma "Minera Las Bambas S.A." no figura en las fuentes oficiales consultadas, así que no se registró.

## F. Revisión crítica del prompt del extractor — Día 4

Se hicieron dos rondas de revisión crítica del prompt y se incorporaron estos cambios:

1. **Coherencia entre entrada y prompt:** se señaló que la sección de entradas mencionaba metadatos que no se proporcionaban en el prompt final. Se cambió para indicar que el modelo recibe únicamente el texto delimitado de la fuente.
2. **Alineación con el esquema obligatorio:** se señaló que las fechas de experiencia no tienen campo de salida y que `sujeto` necesitaba una definición inequívoca. Se quitaron las fechas de la regla sobre experiencia y se especificó que `sujeto` es el nombre de la organización, cargo o persona tal como aparece en la fuente; además, se aclaró que `es_vacante: true` debe aplicarse a todas las afirmaciones de un puesto anunciado como vacante, incluidas título, sede y funciones.
