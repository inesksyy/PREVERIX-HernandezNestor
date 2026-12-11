# Despliegue

## Opción elegida
Contingencia: XAMPP local expuesto mediante ngrok durante la demostración, hasta contar con hosting PHP/MySQL permanente.

## Dirección
Pendiente de registrar la URL pública generada en la sesión de demostración.

## Base DEMO
1. Instalar Apache y MySQL.
2. Importar `sql/preverix_schema.sql`.
3. Importar `sql/dia4_migration.sql` y `sql/dia5_migration.sql`.
4. Opcionalmente cargar datos DEMO.
5. Crear el usuario `preverix_app` con permisos mínimos DML sobre `preverix` y no usar root.
6. Crear `preverix_mcp` con solo `SELECT`.

## Configuración
- Copiar `.env.example` a `.env`.
- No subir claves ni contraseñas.
- Configurar `PREVERIX_DB_*` en el entorno de despliegue.
- n8n y MCP pueden quedar locales; ngrok expone solo durante la prueba.

## Problemas conocidos
- Windows puede no tener todos los drivers PDO/PHP instalados.
- XAMPP requiere iniciar Apache y MySQL.
- Una URL de ngrok expira y debe verificarse desde incógnito.
