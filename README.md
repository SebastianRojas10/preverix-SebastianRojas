# PREVERIX, Sebastian Rojas

**Integrantes:** Sebastian Jaren Rojas Castillo

## Descripción del PMV

PREVERIX ayuda a un proveedor de productos de FRP a entender cómo entrar a Minera Las Bambas.
Recibe lo que vende el proveedor y el cliente objetivo, y arma un expediente con cargos, canales y evidencias.
Cada dato guarda su fuente, su estado de evidencia y su vigencia; nada se inventa ni se sobrescribe.
Una IA extrae afirmaciones de textos fuente, un auditor muestra los vacíos de la investigación
y un agente propone el plan para conseguir la primera solicitud de cotización (R01).
El plan puede importarse y validarse en PHP antes de aceptarlo; el reporte R01 reúne el expediente,
el mapa de cobertura, los vacíos y el último plan aceptado para imprimirlo o guardarlo como PDF.

## Instalación

1. Copia el proyecto en `C:\xampp\htdocs\preverix-SebastianRojas\`.
2. Abre el panel de control de XAMPP e inicia **Apache** y **MySQL**.
3. Abre phpMyAdmin en `http://localhost/phpmyadmin/` y selecciona la pestaña **Importar**.
4. Importa `database/schema.sql` y, después, `database/seed.sql`.
5. Copia `app/config.example.php` como `app/config.php`. Ajusta la configuración si tu instancia de MySQL usa otros valores.
6. Abre `http://localhost/preverix-SebastianRojas/app/`.

## API protegida

Define `INFORME_TOKEN` en el archivo `.env` de la raíz del proyecto y envía el mismo valor
en la cabecera `X-Preverix-Token` al llamar a `app/api/auditoria.php` o `app/api/informe.php`.
El endpoint de informes acepta solicitudes POST con JSON.

## Documentos

| Documento | Enlace |
|---|---|
| Steering: producto | [product.md](.kiro/steering/product.md) |
| Steering: tecnología | [tech.md](.kiro/steering/tech.md) |
| Steering: estructura | [structure.md](.kiro/steering/structure.md) |
| Steering: reglas | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño | [design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| D0 corregido | [D0.pdf](docs/D0.pdf) |
| Validación | [validacion.md](docs/validacion.md) |
| Despliegue InfinityFree | [despliegue.md](docs/despliegue.md) |
| Gobernanza | [gobernanza.md](docs/gobernanza.md) |
| Acta de aceptación | [acta-aceptacion.md](docs/acta-aceptacion.md) |
| Bitácora del Día 6 | [bitacora-dia6.md](docs/bitacora-dia6.md) |
| ADR-001 | [ADR-001-inv1-doble-control.md](docs/adr/ADR-001-inv1-doble-control.md) |
| ADR-002 | [ADR-002-historial-por-versiones.md](docs/adr/ADR-002-historial-por-versiones.md) |
