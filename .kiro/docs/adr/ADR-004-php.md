# ADR-004: Uso de PHP como lenguaje del backend

Estado: Aceptado

## Contexto
El sistema necesita un lenguaje de servidor para procesar
solicitudes, aplicar reglas de negocio y comunicarse con
la base de datos MySQL. El entorno de desarrollo es local
(XAMPP en Windows).

## Decisión
Utilizar PHP como lenguaje del backend.

## Alternativas descartadas
- Python (Flask o Django): requiere configurar un entorno
  virtual y un servidor WSGI separado de XAMPP, lo que
  añade pasos de configuración para un PMV local.
- Node.js: requiere instalar un runtime adicional y
  gestionar el servidor HTTP de forma independiente.
- PHP tiene integración directa con Apache y MySQL en XAMPP,
  lo que reduce la fricción de arranque al mínimo.

## Consecuencia
El proyecto utiliza PHP con una estructura MVC manual
(sin framework completo) para mantener el número de
dependencias externas bajo. Las capas Controllers,
Services y Repositories se implementan como clases PHP.
Si en el futuro el proyecto escala, se puede migrar a
un framework PHP estándar (Laravel, Symfony) sin cambiar
la lógica de negocio central.
