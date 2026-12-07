# Modelo de datos – PREVERIX

## 1. Objetivo

Definir la estructura de datos necesaria para registrar, organizar y
consultar la información comercial de PREVERIX, garantizando la
trazabilidad de las fuentes y la separación entre empresas, sedes,
cargos, personas y vínculos laborales.

## 2. Entidades principales

### 2.1 Expediente
Almacena la información general de cada oportunidad comercial.

Atributos:
- id_expediente (PK)
- nombre
- cliente_objetivo
- pais
- sector
- estado
- fecha_creacion

### 2.2 Empresa
Registra las organizaciones identificadas durante la investigación.

Atributos:
- id_empresa (PK)
- razon_social
- nombre_comercial
- pais
- sitio_web
- descripcion

### 2.3 Sede
Representa las ubicaciones físicas de una empresa.

Atributos:
- id_sede (PK)
- id_empresa (FK)
- nombre
- direccion
- ciudad
- pais

### 2.4 Cargo
Registra los cargos o puestos relevantes para el proceso comercial.

Atributos:
- id_cargo (PK)
- nombre_cargo
- area
- funciones

### 2.5 Persona
Almacena personas identificadas o registros demostrativos.

Atributos:
- id_persona (PK)
- codigo_demo
- nombre
- tipo_registro
- observaciones

Nota: Las personas simuladas utilizarán identificadores DEMO-.
No se inventarán datos personales ni información de contacto.

### 2.6 Vinculo laboral
Relaciona una persona con una empresa, sede y cargo.

Atributos:
- id_vinculo (PK)
- id_persona (FK)
- id_empresa (FK)
- id_sede (FK)
- id_cargo (FK)
- fecha_inicio
- fecha_fin
- estado_vinculo

### 2.7 Fuente
Registra el origen de la información recopilada.

Atributos:
- id_fuente (PK)
- tipo_fuente
- titulo
- url
- fecha_publicacion
- fecha_consulta
- observaciones

### 2.8 Afirmacion
Almacena los datos o afirmaciones obtenidos durante la investigación.

Atributos:
- id_afirmacion (PK)
- id_expediente (FK)
- entidad_relacionada
- id_entidad
- contenido
- estado_evidencia
- estado_vigencia
- fecha_registro

Nota sobre entidad_relacionada / id_entidad:
Este par implementa una referencia polimórfica. Los valores
válidos de entidad_relacionada son exactamente:
  "empresa", "sede", "cargo", "persona", "vinculo_laboral"
El campo id_entidad contiene la PK de la entidad indicada.
No se utilizan claves foráneas relacionales para esta columna;
la integridad se garantiza en la capa de servicios.

### 2.9 Afirmacion_Fuente
Relaciona las afirmaciones con las fuentes que las respaldan.

Atributos:
- id_afirmacion_fuente (PK)
- id_afirmacion (FK)
- id_fuente (FK)
- fragmento_evidencia
- observaciones

### 2.10 Accion
Registra las acciones comerciales realizadas o propuestas.

Atributos:
- id_accion (PK)
- id_expediente (FK)
- tipo_accion
- descripcion
- estado
- fecha_programada
- resultado

Estados válidos de resultado:
- Pendiente
- Realizado
- Cancelado
- Sin resultado

### 2.11 Auditoria
Registra las operaciones importantes realizadas en el sistema.

Atributos:
- id_auditoria (PK)
- modulo
- operacion
- descripcion
- fecha_hora

Nota: esta entidad funciona como log genérico del sistema.
No tiene claves foráneas a entidades operativas de forma
deliberada, para evitar que un borrado en cascada elimine
el historial de auditoría. La trazabilidad se apoya en
los campos modulo y descripcion, que identifican
textualmente el registro afectado.

## 3. Relaciones principales

- Un expediente puede contener varias afirmaciones.
- Una empresa puede tener varias sedes.
- Una persona puede tener varios vínculos laborales.
- Una empresa puede tener varios cargos asociados mediante vínculos.
- Una afirmación puede estar respaldada por varias fuentes.
- Una fuente puede respaldar varias afirmaciones.
- Un expediente puede registrar varias acciones comerciales.

## 4. Reglas de integridad

- Toda afirmación debe estar asociada a un expediente.
- Las fuentes deben conservar su título y URL original.
- La fecha de consulta debe registrarse independientemente de la fecha de publicación.
- No se debe confundir una empresa con una sede o una persona.
- Los datos no confirmados deben conservar su estado de evidencia.
- Los resultados vacíos no demuestran que una persona o cargo no exista.
- Las personas simuladas deben identificarse mediante códigos DEMO-.

## 5. Consideraciones

El modelo prioriza la trazabilidad, la integridad y la posibilidad
de verificar cada afirmación mediante sus fuentes.

Restricción de alcance del PMV: el sistema está diseñado para
operar con un único cliente objetivo en esta primera versión.
No existe una tabla de clientes ni un mecanismo multi-tenant.
El campo cliente_objetivo de Expediente es texto libre;
si en el futuro se requiere multi-cliente, deberá crearse
una entidad Cliente separada y relacionarla con Expediente.