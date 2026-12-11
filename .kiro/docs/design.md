# PREVERIX – Diseño del sistema

## 1. Arquitectura general

Se propone una arquitectura web por capas:

1. Presentación (Views).
2. Controladores (Controllers).
3. Servicios (Services).
4. Repositorios (Repositories).
5. Modelo de datos (Model).

## 2. Responsabilidad de cada capa

### Views
Responsabilidad:
- Mostrar formularios.
- Mostrar expedientes.
- Presentar directorios y evidencias.
- Mostrar resultados de auditoría.

No debe:
- Ejecutar consultas SQL directamente.
- Contener reglas de negocio.

### Controllers
Responsabilidad:
- Recibir solicitudes del usuario.
- Validar datos básicos.
- Invocar los servicios.
- Devolver respuestas.

No debe:
- Contener consultas SQL.
- Implementar reglas complejas de negocio.

### Services
Responsabilidad:
- Aplicar reglas del negocio.
- Validar estados de evidencia.
- Controlar la vigencia.
- Ejecutar auditorías.
- Coordinar la extracción de afirmaciones.

No debe:
- Acceder directamente a la base de datos.

### Repositories
Responsabilidad:
- Consultar información.
- Insertar registros.
- Actualizar datos permitidos.
- Ejecutar operaciones de persistencia.

No debe:
- Contener lógica de presentación.

### Model
Responsabilidad:
- Representar las entidades.
- Definir atributos y relaciones.
- Establecer las estructuras de datos.

## 3. Módulos

### Expedientes
Gestiona el cliente objetivo, oferta, sector, áreas
de interés y rutas R00/R01.

### Evidencias
Almacena fuentes, afirmaciones, estados y vigencia.

### Directorio
Presenta cargos, funciones y personas vinculadas,
manteniendo separadas sus entidades.

### Extractor IA
Recibe texto proporcionado por el usuario y genera
propuestas de afirmaciones estructuradas.

### AuditService
Compara la matriz planificada con los datos registrados.

### Estratega
Analiza el expediente y propone acciones para R01.

### ReportService
Genera el documento exportable del expediente con
directorio, afirmaciones, fuentes y vacíos auditados.
Produce la salida en formato PDF o HTML.

## 4. Flujo principal

1. El usuario crea un expediente.
2. Registra las áreas y funciones de interés.
3. Agrega fuentes documentales.
4. El extractor propone afirmaciones.
5. El usuario revisa las propuestas.
6. El sistema valida y registra las afirmaciones.
7. El directorio muestra cargos y evidencias.
8. El auditor identifica vacíos.
9. El estratega propone próximos pasos R01.
10. El usuario exporta el reporte mediante ReportService.

## 5. Manejo de errores
- Fuente inexistente: impedir guardar la afirmación.
- Fecha desconocida: permitir valor pendiente.
- Fuentes contradictorias: conservar ambas y marcar conflicto.
- JSON inválido: rechazar la propuesta del extractor.
- Error de base de datos: cancelar la operación y registrar
  el motivo.
- Información incompleta: mostrar resultado parcial.

## 6. Enmienda del Día 4

- El extractor recibe texto literal y devuelve únicamente el esquema JSON definido.
- El verificador aplica VR-1 a VR-8 en código; el modelo nunca asigna estado ni vigencia.
- Fuente se amplía con código y fecha del dato.
- Cargo conserva título original, traducción, idioma, familia, nivel y titularidad.
- Todo rechazo se persiste en `descarte_afirmacion`.
- El servidor MCP expone herramientas de lectura y se conecta con credenciales SELECT.

## 7. Enmienda del Día 5

- El auditor recorre nueve celdas, asigna estado en código y devuelve vacíos con tarea correctiva.
- El agente estratega consulta herramientas MCP de solo lectura y entrega JSON R01.
- El plan se valida en código antes de mostrarse y solo se persiste al aceptar.
- Las acciones R01 se guardan con estado pendiente.
- Los informes de n8n se guardan como texto limitado a 1000 caracteres.
- El reporte R01 se prepara para impresión/PDF desde el navegador.