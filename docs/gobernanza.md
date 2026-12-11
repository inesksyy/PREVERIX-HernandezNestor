# Gobernanza de PREVERIX

## A. Finalidad y usuarios
PREVERIX ayuda a proveedores industriales a construir expedientes comerciales B2B verificables y a preparar una primera solicitud de cotización. Lo usan el usuario comercial y el equipo que investiga. Apoya decisiones, pero no garantiza ventas, licitaciones ni contacto automático.

## B. Datos personales
Esta versión guarda nombres DEMO, cargos, sedes, fuentes y afirmaciones simuladas. No solicita documentos ni contactos personales. Para datos reales se requiere identificar el responsable, propósito y base legal conforme a la Ley N.º 29733, minimizar datos, informar al titular, protegerlos y habilitar sus derechos; aplicación, consentimiento o excepción deben evaluarse con responsable legal.

## C. Uso responsable de IA
La IA interviene en extracción, propuesta R01 y resumen n8n. El código verifica esquemas y literalidad, asigna estados, audita vacíos y valida citas. La persona acepta el plan y el código persiste las acciones. No se permiten contactos automáticos.

## D. Matriz de riesgos

| Riesgo | Probabilidad | Impacto | Control implementado |
|---|---|---|---|
| Alucinación | Media | Alta | JSON obligatorio, VR-2 literalidad, citas obligatorias y revisión humana |
| Evidencia desactualizada | Media | Alta | Fecha del dato, vigencia y auditoría vigente |
| Inyección de instrucciones | Alta | Alta | instrucciones_detectadas, VR-6 y batería ATQ-1 a ATQ-5 |
| Sesgo por presencia pública | Media | Media | Auditoría por matriz, estado separado de pertinencia y cierre conservador |
| Dependencia de proveedor IA | Media | Media | Contingencia Groq, funciones deterministas y no persistencia directa por IA |

## E. Límites conocidos
El PMV no confirma personas reales, no demuestra cobertura total, no contacta terceros, no mantiene datos personales reales ni garantiza una RFQ. Las acciones requieren aceptación humana y el despliegue puede necesitar ngrok o n8n local.
