# Tecnología (obligatoria, no proponer alternativas)

| Capa | Tecnología |
|---|---|
| Aplicación web | PHP 8 y MySQL 8 (o MariaDB de XAMPP) sobre XAMPP; HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON (responseSchema) |
| Acceso del agente a los datos | Servidor MCP en Python, de solo lectura |
| Orquestación | n8n |
| Versiones y diagramas | GitHub; diagramas en Mermaid dentro de los .md |

## Reglas técnicas
- Acceso a MySQL con PDO y consultas preparadas. Nada de SQL concatenado.
- Codificación utf8mb4 en base de datos y conexión.
- La clave de Gemini se lee de `.env`; `.env` está en `.gitignore`. El repositorio no contiene claves.
- El servidor MCP usa un usuario MySQL con permiso SELECT únicamente.
- No usar React, Vue, Laravel, Node, PostgreSQL, MongoDB ni ORM.
- Un solo modelo de Gemini para los tres componentes de IA, con un prompt y un esquema por componente.
