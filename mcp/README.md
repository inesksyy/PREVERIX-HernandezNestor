# Servidor MCP de PREVERIX

Servidor de solo lectura con cuatro herramientas: `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`.

## Instalar

```powershell
py -m pip install pymysql
```

En phpMyAdmin o MySQL ejecuta:

```sql
CREATE USER 'preverix_mcp'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
GRANT SELECT ON preverix.* TO 'preverix_mcp'@'localhost';
FLUSH PRIVILEGES;
```

Luego copia `.env.example` a `.env` y configura `MCP_DB_USER`, `MCP_DB_PASSWORD` y los datos de conexión.

## Configuración en Visual Studio Code

Añade en `.vscode/mcp.json`:

```json
{
  "servers": {
    "preverix": {
      "type": "stdio",
      "command": "py",
      "args": ["${workspaceFolder}/mcp/server.py"]
    }
  }
}
```
