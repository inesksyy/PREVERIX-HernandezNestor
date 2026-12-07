# ADR-002: Uso de MySQL

Estado: Aceptado

## Contexto
El PMV necesita almacenar expedientes, fuentes, afirmaciones,
cargos, personas y acciones comerciales.

## Decisión
Utilizar MySQL en el entorno local XAMPP.

## Alternativas descartadas
- Almacenamiento exclusivo en archivos: no permite consultas
  relacionales ni integridad referencial entre entidades.
- Base de datos no relacional para esta primera versión:
  añade complejidad de configuración sin ventaja para un
  modelo de datos esencialmente relacional.
- SQLite: más ligero y sin instalación separada, pero no
  ofrece el servidor de administración gráfico (phpMyAdmin)
  que facilita la inspección y depuración manual durante el
  desarrollo del PMV. XAMPP incluye MySQL y phpMyAdmin
  como entorno integrado habitual en proyectos PHP locales.

## Consecuencia
Se podrán establecer claves primarias, foráneas,
restricciones y relaciones entre entidades.
Las consultas complejas entre expedientes, afirmaciones
y fuentes se ejecutan con SQL estándar.
La elección de XAMPP facilita el arranque sin configuración
adicional en entornos de desarrollo Windows.