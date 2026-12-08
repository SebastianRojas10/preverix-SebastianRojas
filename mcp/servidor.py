from __future__ import annotations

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


if __name__ == "__main__":
    mcp.run(transport="stdio")
