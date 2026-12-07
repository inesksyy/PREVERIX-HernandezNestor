# ADR-003: Separación de afirmaciones y fuentes

Estado: Aceptado

## Contexto
Una afirmación comercial debe tener trazabilidad y puede
estar respaldada por más de una fuente.

## Decisión
Crear entidades independientes para afirmaciones y fuentes,
relacionadas mediante una tabla intermedia.

## Alternativas descartadas
- Guardar toda la evidencia como texto dentro del cargo.
- Sobrescribir afirmaciones anteriores al recibir nuevos datos.

## Consecuencia
Se conservará la trazabilidad y será posible identificar
conflictos entre fuentes.

Cuando dos fuentes ofrezcan información contradictoria
sobre una misma afirmación, el sistema conserva ambos
registros en Afirmacion_Fuente y asigna el estado
"Pendiente o en conflicto" a la afirmación. El usuario
es quien resuelve el conflicto cambiando el estado
tras su revisión. El sistema no descarta ni sobreescribe
ninguna fuente de forma automática.