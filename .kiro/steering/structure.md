# Estructura y convenciones

## Carpetas del proyecto (a partir del Día 3)
```
preverix-SebastianRojas/
├─ app/
│  ├─ public/          # index.php y pantallas (punto de entrada de Apache)
│  ├─ src/             # clases PHP: repositorios, servicios, validadores
│  ├─ views/           # plantillas HTML
│  └─ assets/          # css y js
├─ db/
│  ├─ schema.sql       # creación de tablas
│  └─ seed.sql         # datos de prueba (personas DEMO-)
├─ ia/
│  ├─ prompts/         # extractor.md, auditor.md, estratega.md
│  └─ schemas/         # extractor.json, auditor.json, estratega.json
├─ mcp/                # servidor MCP en Python (solo lectura)
├─ n8n/                # flujos exportados en JSON
├─ tests/
└─ docs/
```

## Convenciones de nombres
- Archivos PHP de clases: PascalCase (`AfirmacionRepositorio.php`). Pantallas: minúsculas con guion (`directorio.php`).
- Tablas: snake_case en singular (`afirmacion`, `celda_matriz`).
- Clave primaria: `id` (INT AUTO_INCREMENT). Claves foráneas: `<tabla>_id`.
- Fechas: sufijo `_en` para marcas de sistema (`creado_en`) y prefijo `fecha_` para fechas de negocio (`fecha_consulta`).
- Booleanos: prefijo `es_` (`es_historico`, `es_simulada`).
- Enumeraciones en minúsculas con guion bajo (`confirmado_cliente`).
- Identificadores de requisitos: `R-01`... Invariantes: `INV-1`... Personas simuladas: `DEMO-001`...
