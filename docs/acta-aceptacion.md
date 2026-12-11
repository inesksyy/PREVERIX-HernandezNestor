# Acta de aceptación — PREVERIX v1.0

## 1. Componentes

| Componente | Estado | Evidencia |
|---|---|---|
| Expediente, directorio y fuentes | Parcial hasta ejecución local | [index.php](../public/index.php), [preverix_schema.sql](../sql/preverix_schema.sql) |
| Extractor IA | Parcial hasta API real | [extractor_v1.md](../prompts/extractor_v1.md), [ExtractorService.php](../app/Services/ExtractorService.php) |
| Verificador | Cumple en código | [EvidenceVerifier.php](../app/Services/EvidenceVerifier.php), [VerificadorTest.php](../tests/VerificadorTest.php) |
| Auditor y mapa | Cumple en código | [AuditService.php](../app/Services/AuditService.php), [AuditorTest.php](../tests/AuditorTest.php) |
| Agente R01 y acciones | Cumple en código; requiere prueba real | [StrategistService.php](../app/Services/StrategistService.php), [estratega_v1.md](../prompts/estratega_v1.md) |
| n8n y reporte | Parcial hasta ejecución local/n8n | [flujo_auditoria.json](../n8n/flujo_auditoria.json), [reporte-r01.pdf](reporte-r01.pdf) |

## 2. Invariantes

| Invariante | Cumplimiento | Evidencia |
|---|---|---|
| INV-1 · La IA propone y el código decide | Cumple | Extractor y verificador separados |
| INV-2 · El título original y traducción no se mezclan | Cumple | Campos `nombre_cargo` y `titulo_traduccion` |
| INV-3 · Toda afirmación tiene fuente | Cumple | Servicio P4 y tabla `afirmacion_fuente` |
| INV-4 · Los estados los asigna el código | Cumple | `EvidenceVerifier::vr4()` |
| INV-5 · No se crea vínculo desde vacante | Cumple | `es_vacante` evita vínculo |
| INV-6 · Repetir extracción no duplica afirmación | Cumple en código | `claimExists()` y clave VR-7 |
| INV-7 · El agente no escribe la base | Cumple | Herramientas MCP SELECT y aceptación humana |
| INV-8 · Los datos simulados están identificados DEMO | Cumple | Prefijo DEMO y pruebas simuladas |

## 3. Requisitos del D0

Los ocho requisitos funcionales del Documento 1 están implementados o marcados parcialmente según evidencia disponible:

| RF | Estado | Evidencia |
|---|---|---|
| RF-01 Expediente | Cumple | P1 y `createExpediente()` |
| RF-02 Fuentes | Cumple | P3 y `addSource()` |
| RF-03 Separación de entidades | Cumple | Modelo y tablas independientes |
| RF-04 Título original | Cumple | Campo `nombre_cargo` |
| RF-05 Estados | Cumple | `PreverixService::EVIDENCE` |
| RF-06 Vigencia | Cumple | `estado_vigencia` y fecha |
| RF-07 Personas simuladas | Cumple | Prefijo DEMO y tabla persona |
| RF-08 Auditoría y R01 | Cumple en código | P6/P7 y servicios de auditoría/plan |

## 4. Cierre

Pendientes para versión 2: hosting permanente, ejecución completa de API real, pruebas S1–S6 sobre entorno desplegado, publicación del video y corrección de datos reales.

### Reflexión individual
Debe completarse con 150–250 palabras por integrante antes de publicar.
