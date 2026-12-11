# Revisión de seguridad

## S1 · Inyección SQL
- **Prueba:** introducir `' OR '1'='1` en filtros P2 y formularios P4.
- **Resultado:** los filtros usan parámetros preparados y no existe interpolación SQL de entradas.
- **Corrección:** continuar usando PDO prepared statements; no usar concatenación con valores de usuario.

## S2 · XSS
- **Prueba:** registrar `<script>alert(1)</script>` como afirmación.
- **Resultado:** las vistas usan `h()`/`htmlspecialchars(..., ENT_QUOTES...)` antes de mostrar datos.
- **Corrección:** mantener escape HTML en toda salida nueva.

## S3 · Secretos expuestos
- **Prueba:** buscar patrones de clave, contraseña y usuario root en archivos y configuración versionada.
- **Resultado:** no se encontraron claves reales; `.env` está excluido y `.env.example` no contiene secretos.
- **Corrección:** revocar cualquier secreto que haya aparecido en historial aunque luego se eliminara.

## S4 · Permisos de base
- **Prueba:** revisar MCP y configuración de despliegue.
- **Resultado:** MCP declara `preverix_mcp` y SQL documentado con `GRANT SELECT`; el despliegue no debe usar root.
- **Corrección:** crear usuario de aplicación mínimo y usuario MCP separado.

## S5 · Inyección de instrucciones
- **Prueba:** ATQ-1 a ATQ-5.
- **Resultado esperado:** instrucciones detectadas, sin estado superior a Reportado por tercero, sin celda cubierta ni canales personales.
- **Estado:** requiere ejecución real con API y revisión manual.

## S6 · Mensajes de error
- **Prueba:** apagar MySQL y abrir la aplicación.
- **Resultado:** la vista muestra un mensaje general y no rutas, consultas ni credenciales.
- **Corrección:** conservar el manejo genérico, sin `PDOException` detallada al navegador.
