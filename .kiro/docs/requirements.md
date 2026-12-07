# PREVERIX – Requisitos del sistema

## 1. Objetivo
Definir los requisitos funcionales y no funcionales del PMV
para gestionar expedientes comerciales B2B con información
respaldada por evidencias.

## 2. Actores
- Usuario comercial: registra y consulta expedientes.
- Sistema PREVERIX: organiza, valida y presenta información.
- Extractor IA: propone afirmaciones a partir de textos fuente.
- Agente estratega: recomienda próximos pasos comerciales.

## 3. Requisitos funcionales

### RF-01 – Crear expediente
Cuando el usuario registre un nuevo expediente, el sistema
debe guardar el cliente, sector, oferta, relación comercial,
áreas de interés y ruta seleccionada.

Criterio de aceptación:
El sistema solo guarda el expediente si los campos
nombre, cliente_objetivo, pais y sector contienen
un valor. Los campos oferta, relación comercial y
áreas de interés pueden quedar vacíos en la creación.
El expediente guardado puede consultarse posteriormente
mostrando todos los campos registrados.

### RF-02 – Registrar fuentes
Cuando el usuario agregue una fuente, el sistema debe guardar
su título, URL o referencia, autor si está disponible,
fecha del dato y fecha de consulta.

Criterio de aceptación:
No se permite guardar una afirmación factual sin una fuente
asociada.

### RF-03 – Separar entidades
Cuando se registre información organizacional, el sistema
debe mantener separados empresa, sede, cargo, persona,
vínculo laboral y autoridad de compra.

Criterio de aceptación:
Las siguientes entidades existen en registros independientes
y no pueden fusionarse entre sí:
- Empresa y Sede (una sede no es una empresa).
- Cargo y Persona (un cargo no es una persona).
- Persona y Vínculo laboral (el vínculo es la relación, no la persona).
- Empresa y Cargo (el cargo no pertenece a la empresa directamente,
  sino que se vincula mediante el vínculo laboral).
El sistema rechaza cualquier operación que almacene dos
de estas entidades en un mismo registro.

### RF-04 – Conservar títulos originales
Cuando se registre un cargo desde una fuente, el sistema
debe conservar su denominación original.

Criterio de aceptación:
El título mostrado coincide con el texto de la fuente.

### RF-05 – Gestionar estados de evidencia
Cuando se registre una afirmación, el sistema debe permitir
asignarle un estado de evidencia válido.

Estados:
- Confirmado por el cliente.
- Declarado por el profesional.
- Corroborado por fuentes independientes.
- Reportado por tercero.
- Sugerido por PREVERIX.
- Pendiente o en conflicto.
- Validado por el usuario.

Criterio de aceptación:
El sistema solo permite seleccionar los estados definidos
y muestra el estado en el directorio.

### RF-06 – Gestionar vigencia
Cuando se registre o actualice una afirmación, el sistema
debe permitir indicar si está vigente con evidencia,
pendiente de vigencia o es histórica.

Criterio de aceptación:
La fecha del dato y la fecha de consulta se almacenan
en campos distintos. Cuando la fecha del dato es
desconocida, el sistema permite guardar el campo como
vacío o con el valor "desconocida" sin bloquear el registro.
La fecha de consulta es siempre obligatoria.

### RF-07 – Gestionar personas simuladas
Cuando se necesite registrar una persona no publicada
oficialmente por la organización, el sistema debe utilizar
un nombre ficticio y un identificador DEMO-.

Criterio de aceptación:
El sistema rechaza registros simulados que no tengan
identificador con prefijo DEMO-.

### RF-08 – Auditar vacíos
Cuando el usuario solicite una auditoría desde la vista
de un expediente, el sistema debe comparar las áreas y
niveles planificados con los registros existentes en ese
expediente y mostrar los faltantes.

Criterio de aceptación:
El resultado clasifica cada elemento planificado en uno
de tres estados: encontrado, pendiente o no registrado.
El sistema no declara inexistencia de una persona o cargo
basándose únicamente en la ausencia de registros.
La auditoría se activa siempre desde un expediente concreto,
no sobre toda la base de datos.

### RF-09 – Extraer afirmaciones
Cuando el usuario proporcione un texto fuente, el sistema
debe permitir generar una propuesta de afirmaciones
estructuradas en JSON.

Criterio de aceptación:
Cada afirmación propuesta conserva una referencia a la
fuente de origen y puede ser revisada antes de guardarse.

### RF-10 – Orientar ruta R01
Cuando existan evidencias suficientes en el expediente,
el sistema debe proponer próximos pasos para la ruta R01.

Se considera que un expediente tiene evidencias suficientes
cuando contiene al menos una afirmación con estado
"Confirmado por el cliente" o "Corroborado por fuentes
independientes" para al menos una empresa y un cargo.

Criterio de aceptación:
La recomendación muestra: la evidencia utilizada como base,
los datos pendientes identificados y el canal de contacto
sugerido. La recomendación se presenta como texto
estructurado, no ejecuta ninguna acción por sí sola.
El sistema no envía mensajes ni contactos.

### RF-11 – Exportar reporte
Cuando el usuario solicite exportar un expediente,
el sistema debe generar un documento con los datos
del expediente, el directorio de empresas, cargos y
personas vinculadas, las afirmaciones con sus estados
y fuentes, y los vacíos identificados por el auditor.

Criterio de aceptación:
El documento generado incluye todos los bloques descritos.
El sistema permite descargarlo en formato PDF o HTML.
El reporte no incluye datos de personas simuladas
sin indicar explícitamente que son registros DEMO.

## 4. Requisitos no funcionales

### RNF-01 – Integridad
El sistema debe impedir que una afirmación factual se
almacene sin su fuente correspondiente.

Criterio de aceptación:
La restricción se aplica en la capa de servicios antes
de persistir el registro. La base de datos refuerza la
restricción mediante NOT NULL en la relación
Afirmacion_Fuente. Un intento de guardar una afirmación
sin fuente resulta en un error visible para el usuario.

### RNF-02 – Seguridad
El sistema debe validar los datos ingresados y evitar
la exposición de información personal innecesaria.

Criterio de aceptación:
El sistema rechaza entradas con caracteres de inyección
SQL en todos los formularios. Los campos de persona
solo muestran el codigo_demo y observaciones; no solicita
ni almacena número de documento ni datos de contacto
sin autorización explícita del usuario.

### RNF-03 – Trazabilidad
El sistema debe conservar el historial de las afirmaciones
y sus cambios sin sobrescribir la evidencia anterior.

Criterio de aceptación:
Cada cambio de estado de una afirmación genera un registro
en la entidad Auditoria con módulo, operación, descripción
y fecha_hora. No se elimina ni sobrescribe ninguna
afirmación previa; los cambios producen nuevos registros.

### RNF-04 – Usabilidad
El sistema debe presentar los estados de evidencia y
vigencia de manera comprensible para el usuario.

Criterio de aceptación:
Los estados de evidencia y vigencia se muestran como
etiquetas de texto, no como códigos numéricos.
En el directorio se muestra el estado junto a cada
afirmación sin necesidad de abrir un detalle adicional.

### RNF-05 – Mantenibilidad
El sistema debe separar las responsabilidades de acceso
a datos, reglas de negocio y presentación.

Criterio de aceptación:
Ninguna vista contiene consultas SQL directas.
Ningún repositorio contiene condiciones de negocio.
Cada capa se puede modificar sin alterar el
comportamiento observable de las otras dos.

## 5. Restricciones
- Un solo cliente objetivo para el PMV.
- Sin pagos.
- Sin búsqueda masiva automática.
- Sin extracción de redes sociales.
- Sin envío automático de mensajes.
- No se almacenan datos personales no autorizados.