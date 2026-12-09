from __future__ import annotations

import re
from pathlib import Path
from typing import Any

import mysql.connector
from mcp.server.fastmcp import FastMCP


DATABASE_NAME = "preverix_pmv"
ALLOWED_FAMILIES = {
    "compras_bienes",
    "materiales_almacenes",
    "usuario_tecnico",
    "contratos",
}
ALLOWED_LEVELS = {"gerencia", "jefatura", "profesional"}
AUDIT_FAMILIES = ("compras_bienes", "materiales_almacenes", "usuario_tecnico")
AUDIT_LEVELS = ("gerencia", "jefatura", "profesional")
EVIDENCE_STATES = (
    "confirmado_cliente",
    "declarado_profesional",
    "corroborado_independiente",
    "reportado_tercero",
    "sugerido_preverix",
    "pendiente_conflicto",
    "validado_usuario",
)
SOURCE_TYPES = ("oficial_cliente", "declaracion_profesional", "tercero")
NO_VOID_MESSAGE = (
    "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"
)
EMAIL_PATTERN = re.compile(r"\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b", re.IGNORECASE)
PHONE_PATTERN = re.compile(r"(?<![\w-])\+?\d(?:[\s().-]*\d){6,14}(?![\w-])")

mcp = FastMCP("Preverix, solo lectura")


def _read_env() -> dict[str, str]:
    env_path = Path(__file__).resolve().parents[1] / ".env"
    try:
        contents = env_path.read_text(encoding="utf-8-sig")
    except OSError as error:
        raise RuntimeError("No se pudo leer el archivo .env de la raíz del proyecto.") from error

    values: dict[str, str] = {}
    for raw_line in contents.splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#"):
            continue
        if line.startswith("export "):
            line = line[7:].strip()

        name, separator, value = line.partition("=")
        if not separator:
            continue

        value = value.strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in {"'", '"'}:
            value = value[1:-1]
        values[name.strip()] = value
    return values


def _connect() -> mysql.connector.MySQLConnection:
    environment = _read_env()
    user = environment.get("DB_MCP_USER", "").strip()
    password = environment.get("DB_MCP_PASSWORD", "")
    if not user or not password:
        raise RuntimeError("Define DB_MCP_USER y DB_MCP_PASSWORD en el .env de la raíz.")
    if user.casefold() == "root":
        raise RuntimeError("El servidor MCP no permite conectarse con el usuario root.")

    return mysql.connector.connect(
        host="localhost",
        port=3306,
        database=DATABASE_NAME,
        user=user,
        password=password,
        connection_timeout=10,
    )


def _select(query: str, parameters: tuple[Any, ...] = ()) -> list[dict[str, Any]]:
    if query.lstrip().split(None, 1)[0].upper() != "SELECT":
        raise ValueError("El servidor MCP solo permite consultas SELECT.")

    connection = _connect()
    try:
        cursor = connection.cursor(dictionary=True)
        try:
            cursor.execute(query, parameters)
            return cursor.fetchall()
        finally:
            cursor.close()
    finally:
        connection.close()


@mcp.tool()
def buscar_cargos(
    familia: str | None = None,
    nivel: str | None = None,
    solo_sin_titular: bool = False,
) -> list[dict[str, Any]]:
    """Busca cargos y los estados de evidencia actuales asociados."""
    if familia is not None and familia not in ALLOWED_FAMILIES:
        raise ValueError("Familia no válida.")
    if nivel is not None and nivel not in ALLOWED_LEVELS:
        raise ValueError("Nivel no válido.")

    conditions: list[str] = []
    parameters: list[Any] = []
    if familia is not None:
        conditions.append("c.familia = %s")
        parameters.append(familia)
    if nivel is not None:
        conditions.append("c.nivel = %s")
        parameters.append(nivel)
    if solo_sin_titular:
        conditions.append(
            "NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id)"
        )

    where_clause = f"WHERE {' AND '.join(conditions)}" if conditions else ""
    rows = _select(
        f"""
        SELECT
            c.codigo,
            c.titulo_original,
            c.idioma,
            c.traduccion,
            c.familia,
            c.nivel,
            s.nombre AS sede,
            a.estado_evidencia
        FROM cargo c
        LEFT JOIN sede s ON s.id = c.sede_id
        LEFT JOIN afirmacion a
            ON a.tipo_entidad = 'cargo'
            AND a.entidad_id = c.id
            AND a.es_historico = 0
        {where_clause}
        ORDER BY c.codigo, a.id
        """,
        tuple(parameters),
    )

    cargos: dict[str, dict[str, Any]] = {}
    for row in rows:
        cargo = cargos.setdefault(
            row["codigo"],
            {
                "codigo": row["codigo"],
                "titulo_original": row["titulo_original"],
                "idioma": row["idioma"],
                "traduccion": row["traduccion"],
                "familia": row["familia"],
                "nivel": row["nivel"],
                "sede": row["sede"],
                "estados_evidencia": [],
            },
        )
        state = row["estado_evidencia"]
        if state is not None and state not in cargo["estados_evidencia"]:
            cargo["estados_evidencia"].append(state)
    return list(cargos.values())


@mcp.tool()
def ver_afirmaciones(codigo: str) -> list[dict[str, Any]]:
    """Devuelve las afirmaciones actuales de un cargo o una persona por código."""
    entities = _select(
        """
        SELECT 'cargo' AS tipo_entidad, id AS entidad_id
        FROM cargo
        WHERE codigo = %s
        UNION ALL
        SELECT 'persona' AS tipo_entidad, id AS entidad_id
        FROM persona
        WHERE codigo = %s
        """,
        (codigo, codigo),
    )
    if not entities:
        raise ValueError("No se encontró un cargo ni una persona con ese código.")
    if len(entities) > 1:
        raise ValueError("El código coincide con más de una entidad.")

    entity_type = entities[0]["tipo_entidad"]
    entity_id = entities[0]["entidad_id"]
    rows = _select(
        """
        SELECT
            a.codigo,
            a.atributo,
            a.valor,
            a.estado_evidencia,
            a.vigencia,
            f.codigo AS codigo_fuente,
            f.fecha_dato,
            f.fecha_consulta
        FROM afirmacion a
        INNER JOIN fuente f ON f.id = a.fuente_id
        WHERE a.tipo_entidad = %s
            AND a.entidad_id = %s
            AND a.es_historico = 0
        ORDER BY a.id
        """,
        (entity_type, entity_id),
    )
    return [
        {
            **row,
            "fecha_dato": row["fecha_dato"].isoformat() if row["fecha_dato"] else None,
            "fecha_consulta": row["fecha_consulta"].isoformat()
            if row["fecha_consulta"]
            else None,
        }
        for row in rows
    ]


def _estado_celda(aplica: int, afirmaciones: list[dict[str, Any]]) -> str:
    if aplica == 0:
        return "no_aplica"

    if any(
        row["estado_evidencia"] in {"confirmado_cliente", "corroborado_independiente"}
        and row["vigencia"] == "vigente"
        for row in afirmaciones
    ):
        return "con_evidencia_cliente"

    if any(
        row["estado_evidencia"]
        in {"reportado_tercero", "declarado_profesional", "validado_usuario"}
        or (
            row["estado_evidencia"] == "confirmado_cliente"
            and row["vigencia"] == "vigencia_pendiente"
        )
        for row in afirmaciones
    ):
        return "evidencia_parcial"

    if afirmaciones:
        if all(
            row["estado_evidencia"] in {"sugerido_preverix", "pendiente_conflicto"}
            for row in afirmaciones
        ):
            return "solo_sugerida"
        return "evidencia_parcial"

    return "sin_evidencia"


def _motivo_estado_celda(estado: str) -> str:
    return {
        "no_aplica": "La celda no aplica para este expediente.",
        "con_evidencia_cliente": (
            "Hay una afirmación vigente confirmada por el cliente o corroborada independientemente."
        ),
        "evidencia_parcial": (
            "Hay afirmaciones actuales, pero ninguna está vigente y confirmada por el cliente "
            "o corroborada independientemente."
        ),
        "solo_sugerida": (
            "Las afirmaciones actuales son sugerencias de PREVERIX o están en conflicto; "
            "falta respaldo verificable."
        ),
        "sin_evidencia": (
            "No hay afirmaciones actuales de cargos de esta familia y nivel ni de sus vínculos."
        ),
    }[estado]


def _redactar_datos_personales(texto: str | None, nombres: list[str]) -> str | None:
    if texto is None:
        return None

    resultado = EMAIL_PATTERN.sub("[dato de contacto omitido]", texto)
    resultado = PHONE_PATTERN.sub("[dato de contacto omitido]", resultado)
    for nombre in nombres:
        if nombre:
            resultado = re.sub(
                rf"(?<!\w){re.escape(nombre)}(?!\w)",
                "[nombre omitido]",
                resultado,
                flags=re.IGNORECASE,
            )
    return resultado


@mcp.tool()
def ver_vacios() -> dict[str, Any]:
    """Audita los nueve segmentos de la matriz sin declarar cobertura total."""
    matrix_rows = _select(
        """
        SELECT familia, nivel, aplica, consulta_es, consulta_en
        FROM celda_matriz
        WHERE expediente_id = (SELECT id FROM expediente ORDER BY id ASC LIMIT 1)
        """
    )
    matrix: dict[tuple[str, str], dict[str, Any]] = {}
    for row in matrix_rows:
        key = (row["familia"], row["nivel"])
        if key in matrix:
            raise RuntimeError("La matriz contiene celdas duplicadas para una familia y nivel.")
        matrix[key] = row

    expected_cells = {
        (family, level) for family in AUDIT_FAMILIES for level in AUDIT_LEVELS
    }
    if set(matrix) != expected_cells:
        raise RuntimeError("La matriz debe contener exactamente las nueve celdas auditables.")

    cargo_rows = _select(
        """
        SELECT id, codigo, titulo_original, familia, nivel, es_simulado
        FROM cargo
        WHERE familia IN (%s, %s, %s)
            AND nivel IN (%s, %s, %s)
        ORDER BY familia, nivel, titulo_original, id
        """,
        (*AUDIT_FAMILIES, *AUDIT_LEVELS),
    )
    cargos_by_cell: dict[tuple[str, str], list[dict[str, Any]]] = {
        key: [] for key in expected_cells
    }
    for row in cargo_rows:
        key = (row["familia"], row["nivel"])
        cargo = {
            "id": int(row["id"]),
            "codigo": row["codigo"],
            "titulo_original": row["titulo_original"],
            "familia": row["familia"],
            "nivel": row["nivel"],
            "es_simulado": bool(row["es_simulado"]),
        }
        cargos_by_cell[key].append(cargo)

    assertion_rows = _select(
        """
        SELECT c.familia, c.nivel, a.estado_evidencia, a.vigencia
        FROM cargo c
        INNER JOIN afirmacion a
            ON a.tipo_entidad = 'cargo'
            AND a.entidad_id = c.id
        WHERE a.es_historico = 0
            AND c.familia IN (%s, %s, %s)
            AND c.nivel IN (%s, %s, %s)
        UNION ALL
        SELECT c.familia, c.nivel, a.estado_evidencia, a.vigencia
        FROM cargo c
        INNER JOIN vinculo v ON v.cargo_id = c.id
        INNER JOIN afirmacion a
            ON a.tipo_entidad = 'vinculo'
            AND a.entidad_id = v.id
        WHERE a.es_historico = 0
            AND c.familia IN (%s, %s, %s)
            AND c.nivel IN (%s, %s, %s)
        """,
        (*AUDIT_FAMILIES, *AUDIT_LEVELS, *AUDIT_FAMILIES, *AUDIT_LEVELS),
    )
    assertions_by_cell: dict[tuple[str, str], list[dict[str, Any]]] = {
        key: [] for key in expected_cells
    }
    for row in assertion_rows:
        key = (row["familia"], row["nivel"])
        assertions_by_cell[key].append(
            {
                "estado_evidencia": row["estado_evidencia"],
                "vigencia": row["vigencia"],
            }
        )

    cells: list[dict[str, Any]] = []
    voids: list[dict[str, Any]] = []
    for family in AUDIT_FAMILIES:
        for level in AUDIT_LEVELS:
            key = (family, level)
            cell = matrix[key]
            assertions = assertions_by_cell[key]
            state = _estado_celda(int(cell["aplica"]), assertions)
            reason = _motivo_estado_celda(state)
            cell_cargos = cargos_by_cell[key]
            result_cell = {
                "familia": family,
                "nivel": level,
                "aplica": int(cell["aplica"]),
                "estado": state,
                "motivo": reason,
                "total_cargos": len(cell_cargos),
                "total_afirmaciones": len(assertions),
                "consulta_es": cell["consulta_es"],
                "consulta_en": cell["consulta_en"],
                "cargos": cell_cargos,
            }
            cells.append(result_cell)

            if state in {"sin_evidencia", "solo_sugerida", "evidencia_parcial"}:
                task = (
                    f"Investigar cargos de {family} ({level}) y obtener evidencia actual verificable."
                )
                queries = []
                if cell["consulta_es"]:
                    queries.append(f"consulta_es: {cell['consulta_es']}")
                if cell["consulta_en"]:
                    queries.append(f"consulta_en: {cell['consulta_en']}")
                if queries:
                    task += " Ejecutar " + "; ".join(queries) + "."

                voids.append(
                    {
                        "familia": family,
                        "nivel": level,
                        "estado": state,
                        "motivo": reason,
                        "tarea": task,
                        "consulta_es": cell["consulta_es"],
                        "consulta_en": cell["consulta_en"],
                    }
                )

    return {
        "celdas": cells,
        "vacios": voids,
        "mensaje_cierre": NO_VOID_MESSAGE if not voids else None,
        "simulacion": False,
    }


@mcp.tool()
def ver_expediente() -> dict[str, Any]:
    """Devuelve un resumen del expediente sin nombres ni datos de contacto personales."""
    expediente_rows = _select(
        """
        SELECT cliente_objetivo, pais, descripcion_oferta, objetivo, ruta_activa, hito_exito
        FROM expediente
        ORDER BY id
        LIMIT 1
        """
    )
    organization_rows = _select(
        """
        SELECT razon_social, nombre_comercial, pais, dominio_oficial
        FROM organizacion
        ORDER BY id
        LIMIT 1
        """
    )
    organization_assertion_rows = _select(
        """
        SELECT COALESCE(a.codigo, CONCAT('AF-', a.id)) AS codigo,
            a.atributo, a.valor, a.estado_evidencia, a.vigencia,
            f.codigo AS codigo_fuente
        FROM afirmacion a
        INNER JOIN fuente f ON f.id = a.fuente_id
        WHERE a.tipo_entidad = 'organizacion'
            AND a.entidad_id = (
                SELECT organizacion_id FROM expediente ORDER BY id LIMIT 1
            )
            AND a.es_historico = 0
        ORDER BY a.id
        """
    )
    source_rows = _select(
        "SELECT tipo_fuente, COUNT(*) AS total FROM fuente GROUP BY tipo_fuente"
    )
    cargo_rows = _select(
        """
        SELECT codigo, titulo_original, familia, nivel, es_simulado
        FROM cargo
        ORDER BY familia, nivel, codigo
        """
    )
    assertion_rows = _select(
        """
        SELECT estado_evidencia, COUNT(*) AS total
        FROM afirmacion
        WHERE es_historico = 0
        GROUP BY estado_evidencia
        """
    )
    pending_action_rows = _select(
        """
        SELECT id, orden, hito, estado, pertinencia, es_verificacion, simulado
        FROM accion
        WHERE estado = 'pendiente'
        ORDER BY orden, id
        """
    )
    r01_action_rows = _select(
        """
        SELECT a.id, a.orden, a.hito, a.paso, a.cargo_o_canal, a.estado,
            a.pertinencia, a.confianza, a.es_verificacion, a.simulado
        FROM accion a
        INNER JOIN plan_r01 p ON p.id = a.plan_id
        INNER JOIN expediente e
            ON e.id = p.expediente_id
            AND e.id = a.expediente_id
        WHERE e.id = (SELECT id FROM expediente ORDER BY id LIMIT 1)
        ORDER BY p.id, a.orden, a.id
        """
    )
    person_name_rows = _select(
        "SELECT nombre_completo FROM persona WHERE nombre_completo <> ''"
    )

    sources_by_type = {source_type: 0 for source_type in SOURCE_TYPES}
    for row in source_rows:
        sources_by_type[row["tipo_fuente"]] = int(row["total"])

    assertions_by_state = {state: 0 for state in EVIDENCE_STATES}
    for row in assertion_rows:
        assertions_by_state[row["estado_evidencia"]] = int(row["total"])

    person_names = [row["nombre_completo"] for row in person_name_rows]
    expediente = expediente_rows[0] if expediente_rows else None
    organization = organization_rows[0] if organization_rows else None
    if organization is not None:
        for field in ("razon_social", "nombre_comercial", "pais", "dominio_oficial"):
            organization[field] = _redactar_datos_personales(organization[field], person_names)

    if expediente is not None:
        for field in ("cliente_objetivo", "pais", "descripcion_oferta", "objetivo", "hito_exito"):
            expediente[field] = _redactar_datos_personales(expediente[field], person_names)

    organization_assertions = [
        {
            **row,
            "valor": _redactar_datos_personales(row["valor"], person_names),
        }
        for row in organization_assertion_rows
    ]

    r01_actions = []
    for row in r01_action_rows:
        r01_actions.append(
            {
                **row,
                "id": int(row["id"]),
                "orden": int(row["orden"]),
                "hito": _redactar_datos_personales(row["hito"], person_names),
                "paso": _redactar_datos_personales(row["paso"], person_names),
                "cargo_o_canal": _redactar_datos_personales(
                    row["cargo_o_canal"], person_names
                ),
                "es_verificacion": bool(row["es_verificacion"]),
                "simulado": bool(row["simulado"]),
            }
        )

    return {
        "expediente": expediente,
        "organizacion": organization,
        "fuentes_por_tipo": sources_by_type,
        "cargos": [
            {
                **row,
                "titulo_original": _redactar_datos_personales(
                    row["titulo_original"], person_names
                ),
                "es_simulado": bool(row["es_simulado"]),
            }
            for row in cargo_rows
        ],
        "afirmaciones_organizacion": organization_assertions,
        "afirmaciones_actuales_por_estado": assertions_by_state,
        "acciones_pendientes": [
            {
                **row,
                "id": int(row["id"]),
                "orden": int(row["orden"]),
                "hito": _redactar_datos_personales(row["hito"], person_names),
                "es_verificacion": bool(row["es_verificacion"]),
                "simulado": bool(row["simulado"]),
            }
            for row in pending_action_rows
        ],
        "acciones_r01": r01_actions,
    }


if __name__ == "__main__":
    mcp.run(transport="stdio")
