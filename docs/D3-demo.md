# Día 3 — Guion de demostración (máximo 3 minutos)

La entrega del día 3 demuestra que PREVERIX guarda y consulta la ficha, el directorio y afirmaciones respaldadas por fuentes. Esta versión no incluye funciones de IA.

## Preparación

1. Inicia Apache y MySQL en XAMPP.
2. Importa `sql/preverix_schema.sql` desde phpMyAdmin.
3. Copia el proyecto dentro de `htdocs/PFinal`.
4. Abre `http://localhost/PFinal/public/`.
5. Crea la ficha usando el caso de Minera Las Bambas. El formulario ya trae sus datos de contexto.

## Guion sugerido

- **0:00–0:35 — Ficha:** crea el expediente y muestra cliente, sector, oferta, relación comercial, ruta y áreas de interés.
- **0:35–1:15 — Directorio:** registra un cargo conservando el título original. Luego registra la organización si hace falta. La lista muestra cada entidad como elemento separado.
- **1:15–2:20 — Fuente y afirmación:** registra una fuente con URL o referencia y fecha de consulta. Añade una afirmación, selecciónala para el cargo o empresa y asocia la fuente. Muestra el estado de evidencia, vigencia, fechas y enlace.
- **2:20–2:50 — Trazabilidad:** muestra la afirmación guardada y su fuente en el mismo expediente. Intenta enviar una afirmación sin fuente para mostrar el rechazo.
- **2:50–3:00 — Cierre:** resume que los datos quedan en MySQL y que no se automatiza la búsqueda ni el contacto.

## Reglas visibles en la demo

- La afirmación no se guarda si no tiene fuente asociada.
- La fecha del dato y la fecha de consulta son distintas; la del dato puede quedar vacía.
- Los estados se muestran en texto legible.
- La interfaz solo permite añadir empresas y cargos en este corte; las demás entidades permanecen en el modelo de datos para siguientes iteraciones.
