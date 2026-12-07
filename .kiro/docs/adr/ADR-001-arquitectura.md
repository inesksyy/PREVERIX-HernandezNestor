# ADR-001: Arquitectura por capas

Estado: Aceptado

## Contexto
PREVERIX necesita separar la interfaz, las reglas de negocio
y el acceso a la base de datos.

## Decisión
Utilizar arquitectura por capas:
Views, Controllers, Services, Repositories y Model.

## Alternativas descartadas
- Aplicación monolítica sin separación interna.
- Consultas SQL directamente desde las vistas.

## Consecuencia
El sistema será más sencillo de mantener, probar y ampliar
porque cada responsabilidad está aislada en su capa.

La contrapartida es que el PMV implica más archivos y más
puntos de coordinación que un script único. Este coste
se acepta porque la separación es necesaria para garantizar
que las reglas de evidencia (RNF-01, RNF-03) no se mezclen
con la presentación.