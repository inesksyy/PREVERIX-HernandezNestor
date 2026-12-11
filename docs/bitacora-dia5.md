# Bitácora del Día 5

## Ruta elegida
- **Ruta A:** agente dentro de la aplicación PHP.
- Motivo: el Día 4 ya incluye llamada Gemini y permite mostrar la propuesta y el botón de aceptación sin requerir chat externo.

## Auditor
- Implementación: `app/Services/AuditService.php`, método `audit()`.
- Es determinista: cuenta cargos y afirmaciones por familia/nivel y asigna los cinco estados sin modelo.

## Validación del plan
- Implementación: `app/Services/StrategistService.php::validatePlan()`.
- Valida cinco a ocho pasos, citas existentes, pertinencia/confianza separadas, seis hitos R01 y advertencia obligatoria.

## Herramientas MCP
- `buscar_cargos` y `ver_afirmaciones` del Día 4.
- `ver_vacios` y `ver_expediente` añadidas en `mcp/server.py`.
- Todas usan el usuario exclusivamente SELECT.

## Enmiendas
- Se añaden tabla `accion` y tabla `informe`.
- Se añade P6 para el auditor/mapa y P7 para el plan y reporte.
- Se declaran endpoints de auditoría e informe.

## n8n
- Flujo exportado en `n8n/flujo_auditoria.json`.
- Contiene disparador, HTTP de auditoría, IF, Gemini y HTTP de informe.
- No tiene credenciales ni envía correo/mensajes.
- En XAMPP local se usan URLs de localhost; en nube se requiere ngrok o n8n local.

## Seguridad y prompts
- `prompts/estratega_v1.md` contiene propósito, versión, herramientas, salida, reglas y cambios.
- El agente no escribe directamente en base.
- `.env` conserva las claves fuera del repositorio.
