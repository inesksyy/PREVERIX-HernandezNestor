# Bitácora del Día 4

## Prompt extractor
- `prompts/extractor_v1.md`: versión inicial con propósito, versión, entradas, salida, reglas y cambios.
- Si una prueba obliga una corrección, crear `extractor_v2.md` sin modificar la versión 1 y registrar aquí el cambio.

## Reglas VR
- VR-1 esquema y un reintento: `app/Services/ExtractorService.php::extract()` y `validSchema()`.
- VR-2 literalidad: `app/Services/EvidenceVerifier.php::vr2()`.
- VR-3 inferencia y título no literal: `EvidenceVerifier::vr3()`.
- VR-4 estado y vigencia: `EvidenceVerifier::vr4()` y `vr4Validity()`.
- VR-5 experiencia y vacante: `EvidenceVerifier::vr5Experience()` y el procesamiento de `es_vacante`.
- VR-6 instrucciones incrustadas: `EvidenceVerifier::vr6()`.
- VR-7 idempotencia: `app/Repositories/PreverixRepository.php::claimExists()`.
- VR-8 descartes: `EvidenceVerifier::verifyAndPersist()` y `PreverixRepository::addDiscard()`.

## Enmiendas
- Se añade `codigo_fuente` y `fecha_dato` a Fuente.
- Se añade título original/traducción, idioma, familia, nivel y sin titular a Cargo.
- Se añade `descarte_afirmacion` para persistir toda propuesta rechazada.
- Enmienda declarada en el diseño: el flujo del Día 4 usa extracción estructurada y verificación determinista antes de insertar.

## Seguridad
- `.env.example` documenta las claves sin valores reales.
- `.env` está excluido por `.gitignore`.
- El servidor MCP usa únicamente el usuario `preverix_mcp` con permiso SELECT.
- No se usa usuario root.

## Prompts usados con el agente
- Implementar extractor Gemini/Groq con JSON estricto y un reintento.
- Implementar las ocho reglas VR en código y persistir descartes.
- Implementar servidor MCP de stdio con buscar_cargos y ver_afirmaciones.

## Contingencias
- Gemini puede fallar por cuota o configuración.
- El servicio acepta `GROQ_API_KEY` como alternativa y declara su uso si se activa.
