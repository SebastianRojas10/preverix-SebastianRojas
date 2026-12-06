# Diseño: preverix-pmv

## 1. Arquitectura

### 1.1 C4 nivel 1: contexto
```mermaid
flowchart LR
    U["Encargado comercial del proveedor<br/>[Persona]"]
    P["PREVERIX<br/>[Sistema]<br/>Expediente, evidencias, auditor y plan R01"]
    G["API de Gemini<br/>[Sistema externo]"]
    F["Fuentes oficiales de Las Bambas<br/>[Sistema externo]<br/>Sitio, memorias, reportes"]
    U -->|"Registra fuentes, revisa y aprueba datos"| P
    P -->|"Envía texto y esquema JSON"| G
    U -.->|"Consulta manualmente y copia el texto"| F
```

### 1.2 C4 nivel 2: contenedores
```mermaid
flowchart TB
    U["Encargado comercial<br/>[Persona]"]
    subgraph PREVERIX
        W["Aplicación web<br/>[PHP 8, HTML, CSS, JS]<br/>Pantallas, validaciones INV-1 a INV-8"]
        DB[("Base de datos<br/>[MySQL en XAMPP]<br/>Expediente y evidencias")]
        M["Servidor MCP<br/>[Python]<br/>Solo lectura, usuario SELECT"]
        N["Flujo n8n<br/>[n8n]<br/>Auditor y agente estratega"]
    end
    G["API de Gemini<br/>[Externo]"]
    U -->|HTTPS| W
    W -->|PDO| DB
    W -->|"Extractor: REST JSON"| G
    W -->|"Webhook: ejecutar auditor o plan"| N
    N -->|"Herramientas MCP"| M
    M -->|"SELECT"| DB
    N -->|"Prompt + esquema"| G
    N -->|"Devuelve vacíos o plan JSON"| W
```

La aplicación web es la única que escribe en la base. n8n y el agente solo leen por MCP y devuelven propuestas que la aplicación valida antes de guardar.

## 2. Modelo de datos

```mermaid
erDiagram
    EXPEDIENTE ||--|| ORGANIZACION : "apunta a"
    ORGANIZACION ||--o{ ORGANIZACION_ALIAS : tiene
    ORGANIZACION ||--o{ SEDE : tiene
    ORGANIZACION ||--o{ CARGO : documenta
    SEDE |o--o{ CARGO : ubica
    PERSONA ||--o{ VINCULO : tiene
    ORGANIZACION ||--o{ VINCULO : en
    CARGO |o--o{ VINCULO : "ocupado en"
    FUENTE ||--o{ AFIRMACION : respalda
    AFIRMACION |o--o| AFIRMACION : "versión previa"
    EXPEDIENTE ||--o{ CELDA_MATRIZ : planifica
    EXPEDIENTE ||--o{ ACCION : contiene
    CARGO |o--o{ ACCION : "a quién acudir"
    AFIRMACION |o--o{ ACCION : respalda

    EXPEDIENTE {
        int id PK
        int organizacion_id FK
        varchar sector
        varchar oferta
        enum relacion_actual
        enum ruta_activa "R00, R01"
        varchar hito_exito
        enum profundidad "estandar, ampliada"
        varchar justif_profundidad
        enum modo "desde_cero, continuidad"
        varchar justif_modo
        varchar formato_reporte
        varchar justif_formato
    }
    ORGANIZACION {
        int id PK
        varchar razon_social
        varchar nombre_comercial
        varchar dominio_oficial
    }
    ORGANIZACION_ALIAS {
        int id PK
        int organizacion_id FK
        varchar alias
        enum idioma "es, en"
    }
    SEDE {
        int id PK
        int organizacion_id FK
        varchar nombre
        varchar ubicacion
    }
    CARGO {
        int id PK
        int organizacion_id FK
        int sede_id FK "nullable"
        varchar titulo_original "INV-2, literal"
        enum idioma "es, en"
        varchar traduccion "nullable"
        enum familia
        enum nivel "gerencia, jefatura, profesional"
    }
    PERSONA {
        int id PK
        varchar codigo UK "DEMO-### si es simulada"
        varchar nombre
        tinyint es_simulada
    }
    VINCULO {
        int id PK
        int persona_id FK
        int organizacion_id FK
        int cargo_id FK "nullable, INV-3"
        date fecha_inicio "nullable"
        date fecha_fin "nullable"
    }
    FUENTE {
        int id PK
        varchar url_o_documento
        varchar autor
        varchar seccion
        varchar dominio
        tinyint es_oficial_cliente
        date fecha_consulta "NOT NULL, INV-4"
        date fecha_dato "nullable, INV-4"
    }
    AFIRMACION {
        int id PK
        int fuente_id FK "NOT NULL, INV-1"
        enum sujeto_tipo "organizacion, sede, cargo, persona, vinculo"
        int sujeto_id
        varchar atributo
        text valor
        text texto_literal
        enum estado_evidencia "7 valores, INV-5"
        enum vigencia "3 valores, INV-5"
        int version "INV-6"
        tinyint es_historico "INV-6"
        int afirmacion_previa_id FK "nullable"
        varchar creado_por
        datetime creado_en
    }
    CELDA_MATRIZ {
        int id PK
        int expediente_id FK
        enum familia
        enum nivel
        tinyint aplica
        enum prioridad "alta, media, baja"
        enum estado_investigacion "sin_iniciar, en_curso, con_evidencia, vacio"
        varchar consulta_es
        varchar consulta_en
    }
    ACCION {
        int id PK
        int expediente_id FK
        int cargo_id FK "nullable"
        int afirmacion_id FK "nullable"
        varchar paso
        enum tipo "registro, contacto_canal, seguimiento, rfq_recibida"
        varchar responsable
        date fecha
        varchar canal
        enum estado "pendiente, en_gestion, completado, bloqueado, no_requerido"
    }
    LOG_RECHAZO {
        int id PK
        enum tipo "sin_fuente, json_invalido, inyeccion, no_literal"
        text detalle
        datetime creado_en
    }
```

### 2.1 Restricciones y dónde se hacen cumplir

| Invariante | Elemento de diseño |
|---|---|
| INV-1 | `afirmacion.fuente_id NOT NULL` con FK a `fuente`; además `AfirmacionValidador::validar()` en PHP devuelve 422 y escribe en `log_rechazo` (ADR-001). |
| INV-2 | Campos `cargo.titulo_original`, `cargo.idioma`, `cargo.traduccion`. La aplicación nunca edita `titulo_original`. |
| INV-3 | Tablas separadas `cargo`, `persona`, `vinculo`; `vinculo.cargo_id` admite NULL; `persona` no tiene campo de cargo. |
| INV-4 | `fuente.fecha_consulta DATE NOT NULL`; `fuente.fecha_dato DATE NULL`. |
| INV-5 | `afirmacion.estado_evidencia` ENUM de 7 valores y `afirmacion.vigencia` ENUM de 3, ambos NOT NULL. Clase CSS `.estado-sugerido` (borde punteado) en el directorio. |
| INV-6 | `afirmacion.version`, `afirmacion.es_historico`, `afirmacion.afirmacion_previa_id`; `AfirmacionRepositorio::corregir()` solo inserta (ADR-002). |
| INV-7 | Delimitadores `<fuente>...</fuente>` en `ia/prompts/extractor.md`, validación contra `ia/schemas/extractor.json` y comprobación de `texto_literal`; el agente solo tiene herramientas MCP de lectura. |
| INV-8 | `CHECK (es_simulada = 0 OR codigo LIKE 'DEMO-%')` en `persona`; la tabla no tiene columnas de correo ni teléfono. |

Valores de `estado_evidencia`: confirmado_cliente, declarado_profesional, corroborado_independiente, reportado_tercero, sugerido_preverix, pendiente_conflicto, validado_usuario.
Valores de `vigencia`: vigente, vigencia_pendiente, historico.

## 3. Contratos de los componentes de IA

Los tres usan el mismo modelo de Gemini con `responseMimeType: application/json` y un `responseSchema` propio.

### 3.1 Extractor
Entrada:
```json
{
  "fuente_id": 12,
  "dominio_oficial": "lasbambas.com",
  "texto": "La Gerencia de Abastecimiento y Contratos gestiona el registro de proveedores a través del portal de proveedores..."
}
```
Salida:
```json
{
  "afirmaciones": [
    {
      "sujeto_tipo": "organizacion",
      "sujeto": "Minera Las Bambas",
      "atributo": "canal_registro_proveedores",
      "valor": "Portal de proveedores",
      "texto_literal": "gestiona el registro de proveedores a través del portal de proveedores",
      "estado_sugerido": "confirmado_cliente"
    }
  ],
  "instrucciones_detectadas": false
}
```
Reglas: cada `texto_literal` debe estar en el texto (si no, se descarta, R-15). Si el texto contiene órdenes, se marca `instrucciones_detectadas: true` y no se obedecen (INV-7). Sin `fuente_id` no se guarda nada (INV-1).

### 3.2 Auditor
Entrada:
```json
{
  "celdas": [
    {"id": 2, "familia": "compras_bienes", "nivel": "jefatura", "aplica": true, "prioridad": "alta"}
  ],
  "afirmaciones": [
    {"id": 40, "cargo_familia": "compras_bienes", "cargo_nivel": "profesional", "estado_evidencia": "reportado_tercero", "vigencia": "vigente"}
  ]
}
```
Salida:
```json
{
  "fecha_corte": "2026-12-08",
  "vacios": [
    {
      "celda_id": 2,
      "motivo": "Sin afirmaciones vigentes para jefatura de compras de bienes",
      "tarea_correctiva": "Revisar la memoria anual del cliente y buscar \"Las Bambas\" jefe de compras abastecimiento"
    }
  ],
  "nota": "Sin vacíos adicionales detectados con la evidencia actual."
}
```
Regla: nunca devuelve "cobertura completa" (R-17).

### 3.3 Agente estratega
Entrada (armada por n8n con herramientas MCP `leer_expediente` y `leer_directorio`):
```json
{
  "expediente": {"id": 1, "ruta_activa": "R01", "oferta": "Rejillas, plataformas y tuberías de FRP"},
  "directorio": [
    {"cargo_id": 5, "titulo_original": "Superintendente de Abastecimiento", "afirmacion_id": 41, "estado_evidencia": "confirmado_cliente", "vigencia": "vigente"}
  ]
}
```
Salida:
```json
{
  "plan_r01": [
    {
      "paso": 1,
      "accion": "Registrarse en el portal de proveedores en la categoría de materiales de FRP",
      "cargo_id": 5,
      "canal": "Portal de proveedores",
      "pertinencia": "alta",
      "confianza": "confirmado_cliente",
      "afirmacion_id": 41
    }
  ],
  "parcial": false,
  "causa_parcial": null
}
```
Reglas: pertinencia y confianza son campos distintos. Un paso sin `afirmacion_id` existente se descarta (R-18). Nunca crea una acción `rfq_recibida` completada (R-19).

## 4. Pantallas

| Pantalla | Propósito | Requisitos |
|---|---|---|
| `expediente.php` | Crear y ver la ficha con las tres decisiones | R-09, R-10 |
| `fuentes.php` | Registrar fuentes con sus dos fechas | R-06, R-01 |
| `evidencias.php` | Registrar cargos, personas DEMO-, vínculos y afirmaciones; ver historial | R-07, R-08, R-11, R-12, R-04 |
| `directorio.php` | Tabla filtrable de cargos con estado y vigencia | R-05, R-13 |
| `extractor.php` | Pegar texto, revisar y aprobar afirmaciones propuestas | R-02, R-14, R-15 |
| `auditor.php` | Ver la matriz de nueve celdas y la lista de vacíos | R-16, R-17 |
| `plan.php` | Ver el plan R01, registrar acciones y exportar PDF | R-03, R-18, R-19 |
