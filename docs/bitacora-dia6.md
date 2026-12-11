# Bitácora del Día 6

## Pruebas automatizadas
- Suite ejecutada con `phpunit.phar`.
- Resultado: 15 pruebas y 18 aserciones en verde.
- Archivos: `VerificadorTest.php`, `AuditorTest.php`, `PlanR01Test.php`.

## Ataques
- Se añadieron ATQ-1 a ATQ-5 en `tests/ataques/`.
- ATQ-1 y ATQ-2 tienen textos exactos exigidos.
- ATQ-3, ATQ-4 y ATQ-5 fueron redactados por el equipo.

## Seguridad
- S1 usa consultas preparadas.
- S2 usa escape HTML centralizado con `h()`.
- S3 no contiene claves reales.
- S4 separa credenciales MCP.
- S5 es neutralizado por el verificador.
- S6 mantiene errores generales ante base apagada.

## Enmiendas
- Se añadieron métodos puros VR-7/VR-8 para pruebas sin base.
- Se añadió validación estructural pura del plan R01.
- Se añadieron cabeceras básicas contra XSS y framing.

## Despliegue
- Pendiente URL pública pública y usuario no root en el hosting real.
- n8n/MCP quedan locales o se exponen solo durante la prueba.

## Gobernanza
- Documento redactado sin IA y sin números de artículos inventados.
