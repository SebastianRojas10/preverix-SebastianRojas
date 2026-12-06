# Tareas de implementación: preverix-pmv

Insumo del Día 3. Hoy no se ejecuta ninguna tarea.

- [ ] 1. Base de datos
  - [ ] 1.1 Escribir `db/schema.sql` con las 12 tablas de design.md, ENUM, NOT NULL, FK y CHECK de INV-1, INV-4, INV-5 e INV-8. _(R-01, R-06, R-07)_
  - [ ] 1.2 Escribir `db/seed.sql` con la organización, dos sedes, nueve celdas de matriz y dos personas DEMO-. _(R-07)_
  - [ ] 1.3 Crear usuario MySQL `preverix_lector` con permiso SELECT. _(R-18)_
- [ ] 2. Núcleo PHP
  - [ ] 2.1 Conexión PDO leyendo `.env`. 
  - [ ] 2.2 `AfirmacionValidador` (fuente obligatoria, error 422, `log_rechazo`). _(R-01)_
  - [ ] 2.3 `AfirmacionRepositorio::corregir()` con versionado. _(R-08)_
  - [ ] 2.4 Cálculo de vigencia a 12 meses. _(R-06)_
  - [ ] 2.5 Regla de corroboración por dominio distinto. _(R-04)_
- [ ] 3. Pantallas
  - [ ] 3.1 `expediente.php` _(R-09, R-10)_
  - [ ] 3.2 `fuentes.php` _(R-06)_
  - [ ] 3.3 `evidencias.php` con historial _(R-08, R-11, R-12)_
  - [ ] 3.4 `directorio.php` con filtros y etiquetas de estado _(R-05, R-13)_
- [ ] 4. Extractor
  - [ ] 4.1 `ia/prompts/extractor.md` y `ia/schemas/extractor.json` _(R-14)_
  - [ ] 4.2 Llamada a Gemini, validación, reintento único y comprobación de texto literal _(R-14, R-15)_
  - [ ] 4.3 `extractor.php` con aprobación por afirmación _(R-14)_
  - [ ] 4.4 Fixture `tests/fixtures/inyeccion.txt` _(R-02)_
- [ ] 5. Servidor MCP
  - [ ] 5.1 Herramientas `leer_expediente`, `leer_directorio`, `leer_matriz` con usuario de solo lectura _(R-18)_
- [ ] 6. Auditor y agente en n8n
  - [ ] 6.1 Flujo auditor con webhook desde `auditor.php` _(R-16, R-17)_
  - [ ] 6.2 Flujo agente estratega y validación de `afirmacion_id` en PHP _(R-18, R-19)_
  - [ ] 6.3 Contador de presupuesto y resultado parcial _(R-03)_
  - [ ] 6.4 Exportación del plan a PDF _(R-19)_
- [ ] 7. Pruebas
  - [ ] 7.1 Un caso de prueba por cada invariante INV-1 a INV-8.
