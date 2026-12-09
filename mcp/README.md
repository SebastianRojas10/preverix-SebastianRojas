# Servidor MCP de PREVERIX

Servidor MCP de solo lectura para consultar cargos y afirmaciones de
`preverix_pmv`. Usa FastMCP por stdio y se conecta a MySQL como
`preverix_lector`; las consultas están parametrizadas y solo ejecutan `SELECT`.

## Requisitos

- Python 3.10 o posterior.
- MySQL/MariaDB con la base `preverix_pmv` ya creada.
- VS Code con soporte para servidores MCP.

## Instalar dependencias

Desde la carpeta raíz del proyecto, crea y activa un entorno virtual e instala
las dependencias:

```powershell
py -3 -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r mcp\requirements.txt
```

## Crear el usuario de solo lectura

1. En [database/usuario_mcp.sql](../database/usuario_mcp.sql), reemplaza
   `<REEMPLAZAR_CON_UNA_CONTRASENA_SEGURA>` por una contraseña fuerte.
2. Usa la misma contraseña en `DB_MCP_PASSWORD` dentro del `.env` de la raíz y
   configura `DB_MCP_USER=preverix_lector`.
3. Ejecuta el SQL en MySQL/MariaDB con una cuenta administradora que pueda crear
   usuarios y conceder permisos. El servidor MCP nunca se conecta como `root`.

`CREATE USER IF NOT EXISTS` no cambia la contraseña de un usuario que ya exista;
si ya está creado, asegúrate de que la contraseña configurada en `.env` coincida
con la de la cuenta.

## Iniciar desde VS Code

La configuración del proyecto está en `.vscode/mcp.json` y ejecuta el servidor
con `.venv` desde la carpeta del proyecto. Después de instalar las dependencias,
abre el archivo de configuración y selecciona **Start** en la entrada
`preverix-lectura` (o inicia ese servidor desde la vista MCP de VS Code).

Herramientas disponibles:

- `buscar_cargos(familia=None, nivel=None, solo_sin_titular=False)`: lista
  cargos y estados de evidencia actuales; permite filtrar por familia y nivel,
  o limitarse a cargos sin ningún vínculo.
- `ver_afirmaciones(codigo)`: devuelve las afirmaciones actuales de un cargo o
  persona, junto con su código `AF-<id>`, estado, vigencia y fechas de la fuente.
- `ver_vacios()`: audita las nueve celdas de la matriz con las mismas reglas y
  precedencia que `app/inc/auditor.php`; cuenta afirmaciones actuales de cargos
  y vínculos, e incluye motivos, consultas, tareas correctivas y cargos. Si no
  hay vacíos, devuelve en `mensaje_cierre` «Sin vacíos detectados en las fuentes
  registradas; esto no prueba que no existan otros cargos». Nunca declara
  cobertura total.
- `ver_expediente()`: devuelve los datos del expediente (`cliente_objetivo`,
  `pais`, `descripcion_oferta`, `objetivo`, `ruta_activa` e `hito_exito`), la
  organización, sus fuentes por tipo, cargos y su condición simulada, y conteos
  de afirmaciones actuales por estado. Incluye las afirmaciones actuales de la
  organización con su código AF y código de fuente para citarlas, todas las
  acciones de planes R01 con orden, hito, paso, cargo o canal, estado,
  pertinencia, confianza y marcas de verificación/simulación; conserva además
  `acciones_pendientes`. No devuelve responsables ni otros nombres de personas;
  redacta nombres conocidos, correos y teléfonos si aparecen en los textos.

Las cuatro herramientas consultan mediante `_select`, que solo acepta
instrucciones `SELECT`; la conexión usa las credenciales `DB_MCP_USER` y
`DB_MCP_PASSWORD` del `.env` y no permite el usuario `root`. Los filtros
disponibles se validan contra listas permitidas; las nuevas herramientas no
reciben parámetros.

El servidor lee `DB_MCP_USER` y `DB_MCP_PASSWORD` del `.env` ubicado en la raíz.
No registres ni compartas ese archivo.
