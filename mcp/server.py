import json
import os
import sys
from pathlib import Path

try:
    import pymysql
except Exception:
    pymysql = None


def load_env():
    env_path = Path(__file__).resolve().parent.parent / ".env"
    if env_path.exists():
        for raw in env_path.read_text(encoding="utf-8").splitlines():
            line = raw.strip()
            if line and not line.startswith("#") and "=" in line:
                key, value = line.split("=", 1)
                os.environ.setdefault(key.strip(), value.strip().strip("\"'"))


load_env()


def connect():
    if pymysql is None:
        raise RuntimeError("Instala PyMySQL: pip install pymysql")
    return pymysql.connect(
        host=os.getenv("MCP_DB_HOST", "127.0.0.1"),
        port=int(os.getenv("MCP_DB_PORT", "3306")),
        user=os.getenv("MCP_DB_USER", "preverix_mcp"),
        password=os.getenv("MCP_DB_PASSWORD", ""),
        database=os.getenv("MCP_DB_NAME", "preverix"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
    )


TOOLS = [
    {
        "name": "buscar_cargos",
        "description": "Busca cargos por familia, nivel y titularidad.",
        "inputSchema": {
            "type": "object",
            "properties": {
                "familia": {"type": "string"},
                "nivel": {"type": "string"},
                "solo_sin_titular": {"type": "boolean", "default": False},
            },
        },
    },
    {
        "name": "ver_afirmaciones",
        "description": "Devuelve afirmaciones de un cargo o una persona por código.",
        "inputSchema": {
            "type": "object",
            "properties": {
                "codigo": {"type": "string", "description": "ID numérico o código DEMO-"},
            },
            "required": ["codigo"],
        },
    },
    {
        "name": "ver_vacios",
        "description": "Devuelve el resultado determinista del auditor de vacíos.",
        "inputSchema": {"type":"object","properties":{"expediente_id":{"type":"integer"}},"required":["expediente_id"]},
    },
    {
        "name": "ver_expediente",
        "description": "Devuelve ficha, oferta, ruta, objetivo y acciones R01.",
        "inputSchema": {"type":"object","properties":{"expediente_id":{"type":"integer"}},"required":["expediente_id"]},
    },
]


def buscar_cargos(arguments):
    familia = arguments.get("familia", "").strip()
    nivel = arguments.get("nivel", "").strip()
    solo = bool(arguments.get("solo_sin_titular", False))
    conditions = []
    params = []
    if familia:
        conditions.append("COALESCE(c.familia, c.area, '') LIKE %s")
        params.append(f"%{familia}%")
    if nivel:
        conditions.append("COALESCE(c.nivel, '') LIKE %s")
        params.append(f"%{nivel}%")
    if solo:
        conditions.append("c.sin_titular = 1")
    sql = "SELECT c.id_cargo, c.nombre_cargo AS titulo_original, c.titulo_traduccion, c.idioma, c.familia, c.nivel, c.sin_titular FROM cargo c"
    if conditions:
        sql += " WHERE " + " AND ".join(conditions)
    sql += " ORDER BY c.nombre_cargo"
    with connect() as db:
        with db.cursor() as cur:
            cur.execute(sql, params)
            return cur.fetchall()


def ver_afirmaciones(arguments):
    code = arguments["codigo"].strip()
    if code.startswith("DEMO-"):
        where = 'a.entidad_relacionada="persona" AND p.codigo_demo=%s'
        params = [code]
    elif code.isdigit():
        where = '(a.entidad_relacionada="cargo" AND a.id_entidad=%s)'
        params = [int(code)]
    else:
        where = '(a.entidad_relacionada="cargo" AND c.nombre_cargo=%s)'
        params = [code]
    sql = """
        SELECT a.id_afirmacion, a.entidad_relacionada, a.id_entidad, a.contenido,
               a.estado_evidencia, a.estado_vigencia, a.fecha_dato, a.fecha_registro,
               f.id_fuente, f.titulo AS fuente, f.url, f.fecha_publicacion, f.fecha_consulta
        FROM afirmacion a
        JOIN afirmacion_fuente af ON af.id_afirmacion=a.id_afirmacion
        JOIN fuente f ON f.id_fuente=af.id_fuente
        LEFT JOIN cargo c ON c.id_cargo=a.id_entidad AND a.entidad_relacionada="cargo"
        LEFT JOIN persona p ON p.id_persona=a.id_entidad AND a.entidad_relacionada="persona"
        WHERE """ + where + " ORDER BY a.fecha_registro DESC"
    with connect() as db:
        with db.cursor() as cur:
            cur.execute(sql, params)
            return cur.fetchall()


def ver_vacios(arguments):
    expediente_id = int(arguments["expediente_id"])
    families = ["Compras de bienes", "Contratos", "Materiales y almacenes"]
    levels = ["Gerencia", "Jefatura / Superintendencia", "Profesional"]
    vacancies = []
    cells = []
    with connect() as db:
        with db.cursor() as cur:
            cur.execute("SELECT c.*, ee.id_expediente FROM cargo c JOIN expediente_elemento ee ON ee.entidad_relacionada='cargo' AND ee.id_entidad=c.id_cargo WHERE ee.id_expediente=%s", (expediente_id,))
            cargos = cur.fetchall()
            cur.execute("SELECT a.* FROM afirmacion a WHERE a.id_expediente=%s", (expediente_id,))
            claims = cur.fetchall()
    for family in families:
        for level in levels:
            matching = []
            for cargo in cargos:
                haystack = " ".join(str(cargo.get(k) or "") for k in ("familia","area","nombre_cargo","nivel")).lower()
                family_match = family.lower() in haystack or ("compra" in haystack and family == "Compras de bienes") or ("contrat" in haystack and family == "Contratos") or (("material" in haystack or "almacen" in haystack) and family == "Materiales y almacenes")
                level_match = level == "Profesional" or level.lower() in haystack or ("gerente" in haystack and level == "Gerencia") or (("superintend" in haystack or "jefatura" in haystack) and level == "Jefatura / Superintendencia")
                if family_match and level_match:
                    matching.append(cargo)
            matching_claims = [c for c in claims if any(int(c["id_entidad"]) == int(m["id_cargo"]) and c["entidad_relacionada"] == "cargo" for m in matching)]
            if not matching_claims:
                state = "Sin evidencia"
            else:
                client = any(c["estado_evidencia"] in ("Confirmado por el cliente","Corroborado por fuentes independientes") and str(c["estado_vigencia"]).lower().find("vigente") >= 0 for c in matching_claims)
                if client:
                    state = "Con evidencia del cliente"
                elif all(c["estado_evidencia"] in ("Sugerido por PREVERIX","Pendiente o en conflicto") for c in matching_claims):
                    state = "Solo sugerida"
                else:
                    state = "Evidencia parcial"
            task = f"Buscar en el portal de proveedores el {level} de {family.lower()} y verificar función, sede y canal oficial."
            reason = {
                "Sin evidencia": "Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.",
                "Solo sugerida": "Todas las afirmaciones están sugeridas o en conflicto.",
                "Evidencia parcial": "Hay evidencia de tercero o del profesional, pero ninguna confirmada por el cliente.",
                "Con evidencia del cliente": "Hay al menos una afirmación confirmada o corroborada con vigencia vigente.",
            }[state]
            cell = {"celda":f"{family} · {level}","estado":state,"motivo":reason,"tarea_correctiva":task,"cargos":len(matching),"afirmaciones":len(matching_claims)}
            cells.append(cell)
            if state in ("Sin evidencia","Solo sugerida","Evidencia parcial"):
                vacancies.append(cell)
    result = {"celdas":cells,"vacios":vacancies}
    if not vacancies:
        result["frase_cierre"] = "Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos."
    return result


def ver_expediente(arguments):
    expediente_id = int(arguments["expediente_id"])
    with connect() as db:
        with db.cursor() as cur:
            cur.execute("SELECT * FROM expediente WHERE id_expediente=%s", (expediente_id,))
            expediente = cur.fetchone() or {}
            cur.execute("SELECT paso,accion,cargo_o_canal,pertinencia,confianza,afirmaciones_citadas,es_verificacion,simulado,estado FROM accion WHERE id_expediente=%s ORDER BY paso", (expediente_id,))
            actions = cur.fetchall()
    return {"expediente":expediente,"acciones_r01":actions}


def reply(request):
    request_id = request.get("id")
    method = request.get("method")
    if method == "initialize":
        return {"jsonrpc":"2.0","id":request_id,"result":{"protocolVersion":"2024-11-05","capabilities":{"tools":{}},"serverInfo":{"name":"preverix-mcp","version":"1.0"}}}
    if method == "notifications/initialized":
        return None
    if method == "tools/list":
        return {"jsonrpc":"2.0","id":request_id,"result":{"tools":TOOLS}}
    if method == "tools/call":
        params = request.get("params", {})
        name = params.get("name")
        arguments = params.get("arguments", {})
        try:
            handlers = {
                "buscar_cargos": buscar_cargos,
                "ver_afirmaciones": ver_afirmaciones,
                "ver_vacios": ver_vacios,
                "ver_expediente": ver_expediente,
            }
            if name not in handlers:
                raise ValueError("Herramienta desconocida")
            result = handlers[name](arguments)
            return {"jsonrpc":"2.0","id":request_id,"result":{"content":[{"type":"text","text":json.dumps(result,ensure_ascii=False,default=str)}]}}
        except Exception as exc:
            return {"jsonrpc":"2.0","id":request_id,"result":{"isError":True,"content":[{"type":"text","text":str(exc)}]}}
    return {"jsonrpc":"2.0","id":request_id,"error":{"code":-32601,"message":"Method not found"}}


def main():
    for line in sys.stdin:
        line = line.strip()
        if not line:
            continue
        try:
            request = json.loads(line)
            response = reply(request)
            if response is not None:
                sys.stdout.write(json.dumps(response,ensure_ascii=False) + "\n")
                sys.stdout.flush()
        except Exception as exc:
            sys.stdout.write(json.dumps({"jsonrpc":"2.0","id":None,"error":{"code":-32603,"message":str(exc)}}) + "\n")
            sys.stdout.flush()


if __name__ == "__main__":
    main()
