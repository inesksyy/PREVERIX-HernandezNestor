# PREVERIX

> Motor de inteligencia comercial B2B para proveedores industriales.

---

## Índice

1. [Descripción general](#1-descripción-general)
2. [Problema que busca resolver](#2-problema-que-busca-resolver)
3. [Objetivo general](#3-objetivo-general)
4. [Cliente objetivo del PMV](#4-cliente-objetivo-del-pmv)
5. [Alcance y funcionalidades principales](#5-alcance-y-funcionalidades-principales)
6. [Rutas comerciales](#6-rutas-comerciales)
7. [Tecnologías utilizadas](#7-tecnologías-utilizadas)
8. [Estructura de carpetas](#8-estructura-de-carpetas)
9. [Modelo de datos y arquitectura](#9-modelo-de-datos-y-arquitectura)
10. [Reglas y restricciones del sistema](#10-reglas-y-restricciones-del-sistema)
11. [Requisitos para ejecutar el proyecto](#11-requisitos-para-ejecutar-el-proyecto)
12. [Instalación y ejecución local](#12-instalación-y-ejecución-local)
13. [Estado actual del proyecto](#13-estado-actual-del-proyecto)
14. [Documentación relacionada](#14-documentación-relacionada)

---

## 1. Descripción general

PREVERIX es un motor de inteligencia comercial B2B diseñado para que
proveedores industriales conozcan en profundidad las organizaciones a
las que desean acceder como nuevos proveedores. El sistema permite
registrar y organizar información sobre empresas, sedes, cargos,
personas y vínculos laborales, respaldando cada dato con sus fuentes
de origen y manteniendo trazabilidad completa sobre el estado y la
vigencia de cada afirmación.

El sistema no es un CRM ni una herramienta de búsqueda masiva. Su
propósito específico es construir un expediente comercial riguroso,
auditado y orientado a la acción, a partir de información verificable.

---

## 2. Problema que busca resolver

Los proveedores que intentan ingresar a grandes organizaciones
corporativas suelen enfrentarse a los siguientes obstáculos:

- Desconocen quién toma las decisiones de compra dentro de la
  organización objetivo.
- No disponen de un registro ordenado de la información recopilada
  durante su investigación previa.
- Mezclan datos confirmados con suposiciones, sin diferenciar el
  origen ni la solidez de cada afirmación.
- No tienen claridad sobre los vacíos de información que deben cubrir
  antes de iniciar contacto comercial.
- Carecen de un mecanismo que les indique cuándo están listos para
  solicitar una cotización o dar un siguiente paso.

PREVERIX aborda estos problemas proporcionando un entorno estructurado
donde cada dato tiene una fuente, cada afirmación tiene un estado de
evidencia y cada vacío queda explícitamente registrado.

---

## 3. Objetivo general

Proporcionar a un proveedor industrial un sistema de gestión de
expedientes comerciales que le permita:

- Registrar y organizar información sobre la organización objetivo
  con trazabilidad completa.
- Identificar los cargos y áreas relevantes para su oferta.
- Auditar los vacíos de información antes de iniciar contacto.
- Proponer próximos pasos comerciales basados en las evidencias
  disponibles.

---

## 4. Cliente objetivo del PMV

El Producto Mínimo Viable (PMV) está diseñado para un único caso
de uso:

| Campo | Valor |
|---|---|
| Organización objetivo | Minera Las Bambas |
| País | Perú |
| Sector | Minería |
| Oferta del proveedor | Productos FRP/PRFV: rejillas, plataformas y tuberías |
| Relación comercial previa | Sin ventas previas |
| Áreas de interés | Logística, compras, abastecimiento, contratos, materiales y almacenes |

> **Nota de alcance:** el PMV opera con un solo cliente objetivo.
> No existe gestión multi-cliente en esta versión.

---

## 5. Alcance y funcionalidades principales

### Funcionalidades y estado

El corte del día 3 implementa el núcleo de expediente, directorio,
fuentes y afirmaciones. Las funcionalidades restantes continúan
especificadas como trabajo pendiente.

| Módulo | Descripción |
|---|---|
| **Expedientes** | Crear y consultar ficha con cliente, sector, oferta, áreas de interés, ruta y objetivo. Implementado en el corte del día 3. |
| **Fuentes** | Registrar título, URL o referencia, autor, fecha del dato y fecha de consulta. Implementado en el corte del día 3. |
| **Evidencias** | Guardar afirmaciones con estados de evidencia y vigencia, asociadas obligatoriamente a fuentes. Implementado en el corte del día 3. |
| **Directorio** | Registrar y visualizar empresas y cargos. Sedes, personas y vínculos están modelados para siguientes iteraciones. |
| **Extractor IA** | Implementado en el corte del día 4: prompt versionado, salida JSON, reintento y contingencia Gemini/Groq. |
| **Auditor de vacíos** | Implementado para el día 5 con nueve celdas, estados, tareas y mapa. |
| **Agente estratega** | Implementado como Ruta A con plan R01 validado y acciones tras aceptar. |
| **Exportación de reporte** | Pendiente para siguientes iteraciones. |

### Fuera del alcance del PMV

- Búsqueda masiva automática en internet.
- Extracción de datos de redes sociales.
- Envío automático de correos o mensajes.
- Gestión de múltiples clientes objetivo.
- Procesamiento de pagos.
- Integración con CRM externos.

---

## 6. Rutas comerciales

PREVERIX estructura el proceso comercial en dos rutas progresivas:

### R00 — Conocer la organización

Objetivo: construir una visión clara de la estructura organizacional
del cliente objetivo, identificando las áreas, cargos y personas
relevantes para la oferta del proveedor.

Actividades asociadas:
- Registrar fuentes documentales públicas.
- Identificar empresas, sedes y cargos.
- Registrar vínculos laborales cuando estén disponibles.
- Auditar los vacíos de información por área y nivel.

### R01 — Conseguir la primera solicitud de cotización (RFQ)

Objetivo: a partir de las evidencias acumuladas en R00, determinar
el momento y el canal adecuado para solicitar una primera cotización,
y preparar los elementos necesarios para ese contacto.

Actividades asociadas:
- Verificar que las evidencias sobre cargos y áreas clave sean
  suficientes (al menos una afirmación confirmada o corroborada
  para empresa y cargo).
- Consultar las recomendaciones del agente estratega.
- Registrar la acción comercial planificada con su resultado.

---

## 7. Tecnologías utilizadas

| Tecnología | Uso |
|---|---|
| **PHP** | Backend: controladores, servicios y repositorios. |
| **MySQL** | Base de datos relacional. Entorno local mediante XAMPP. |
| **HTML, CSS y JavaScript** | Interfaz de usuario (vistas). |
| **Kiro** | IDE con agente de IA utilizado durante el desarrollo y la documentación del sistema. |
| **Git y GitHub** | Control de versiones y repositorio del proyecto. |
| **API Gemini** | Apoyo de inteligencia artificial para la extracción de afirmaciones estructuradas a partir de texto. |

> La integración con la API Gemini está planificada como componente
> del módulo ExtractorService. La clave de API se gestionará mediante
> variables de entorno y no debe incluirse en el repositorio.

---

## 8. Estructura de carpetas

La estructura actual incluye la aplicación del día 3 y la documentación
del diseño. Los módulos de extracción, auditoría y estrategia siguen
pendientes.

```
PFinal/
│
├── README.md
│
├── .kiro/                        # Configuración del IDE Kiro
│   ├── steering/                 # Directrices del proyecto
│   │   ├── product.md
│   │   ├── structure.md
│   │   └── tech.md
│   └── docs/                     # Documentación técnica
│       ├── requirements.md
│       ├── design.md
│       ├── data-model.md
│       ├── architecture-c4.md
│       └── adr/
│           ├── ADR-001-arquitectura.md
│           ├── ADR-002-base-datos.md
│           ├── ADR-003-evidencias.md
│           ├── ADR-004-php.md
│           └── ADR-005-gemini.md
│
├── app/
│   ├── Services/                 # Validación y reglas de negocio
│   └── Repositories/             # Persistencia PDO
│
├── public/                       # Interfaz web
│   ├── index.php
│   └── assets/                   # CSS y JavaScript
│
├── config/                       # Configuración local de base de datos
│   ├── database.php
│   └── database.example.php
│
├── sql/                          # Esquema MySQL
│   └── preverix_schema.sql
└── docs/
    └── D3-demo.md                # Guion de demostración
```

---

## 9. Modelo de datos y arquitectura

### Entidades principales

El modelo de datos define once entidades separadas. Las reglas de
integridad prohíben fusionar entidades distintas en un mismo registro.

| Entidad | Descripción |
|---|---|
| `Expediente` | Oportunidad comercial. Agrupa toda la información de un proceso de ingreso. |
| `Empresa` | Organización identificada durante la investigación. |
| `Sede` | Ubicación física de una empresa. |
| `Cargo` | Puesto relevante para el proceso comercial, con su denominación original. |
| `Persona` | Individuo identificado o simulado (prefijo `DEMO-`). |
| `VinculoLaboral` | Relación entre persona, empresa, sede y cargo. |
| `Fuente` | Origen de la información: título, URL, fecha del dato y fecha de consulta. |
| `Afirmacion` | Dato afirmado durante la investigación, con estado de evidencia y vigencia. |
| `Afirmacion_Fuente` | Tabla intermedia N:M entre afirmación y fuentes que la respaldan. |
| `Accion` | Acción comercial registrada o propuesta para el expediente. |
| `Auditoria` | Log de operaciones importantes del sistema. |

Para el detalle completo de atributos, relaciones y reglas de
integridad, consultar [docs/data-model.md](.kiro/docs/data-model.md).

### Arquitectura

PREVERIX utiliza una arquitectura web por capas:

```
Views → Controllers → Services → Repositories → MySQL
                                      ↕
                              ExtractorService → API Gemini
```

| Capa | Responsabilidad |
|---|---|
| **Views** | Formularios, expedientes y resultados. Sin SQL ni lógica de negocio. |
| **Controllers** | Reciben solicitudes, validan datos básicos, invocan servicios. |
| **Services** | Aplican reglas de negocio, validan estados de evidencia y vigencia. |
| **Repositories** | Consultas e inserciones sobre MySQL. Sin lógica de presentación. |
| **Models** | Representan entidades, atributos y relaciones. |

Para los diagramas C4 (contexto, contenedores y componentes),
consultar [docs/architecture-c4.md](.kiro/docs/architecture-c4.md).

---

## 10. Reglas y restricciones del sistema

Las siguientes reglas están definidas en los documentos de
especificación y deben respetarse durante toda la implementación:

1. **Separación de entidades.** Empresa, sede, cargo, persona,
   vínculo laboral y autoridad de compra son entidades distintas
   y no pueden almacenarse en un mismo registro.
2. **Trazabilidad obligatoria.** Toda afirmación factual debe
   estar asociada a al menos una fuente. El sistema impide guardar
   afirmaciones sin fuente.
3. **Conservación del título original.** El cargo se registra con
   su denominación exacta tal como aparece en la fuente consultada.
4. **Dos fechas independientes.** La fecha del dato y la fecha de
   consulta se almacenan en campos separados. Cuando la fecha del
   dato es desconocida, el campo puede quedar vacío; la fecha de
   consulta es siempre obligatoria.
5. **Vacío ≠ inexistencia.** Un resultado sin registros no demuestra
   que un cargo o persona no existan. El sistema declara el
   resultado como pendiente, no como inexistente.
6. **Personas simuladas.** Las personas no publicadas oficialmente
   por la organización se registran con un identificador de prefijo
   `DEMO-`. El sistema rechaza registros simulados sin ese prefijo.
7. **Sin contacto automático.** El sistema propone acciones pero
   no ejecuta envíos de correos, mensajes ni contactos comerciales.
8. **Minimización de datos personales.** No se registran correos
   electrónicos ni teléfonos personales.
9. **Sin sobrescritura de evidencia.** Los cambios en una afirmación
   generan nuevos registros; no se elimina la evidencia anterior.
10. **Instrucciones en documentos fuente.** El contenido de textos
    analizados por el extractor se trata como dato, no como
    instrucción del sistema.

---

## 11. Requisitos para ejecutar el proyecto

La aplicación se ejecuta localmente con PHP y MySQL/MariaDB mediante
XAMPP.

| Requisito | Versión mínima recomendada |
|---|---|
| PHP | 8.1 o superior |
| MySQL | 8.0 o superior |
| Apache | Incluido en XAMPP |
| XAMPP | 8.x para Windows |
| Navegador web | Cualquier navegador moderno |
| Git | 2.x |
| Clave de API Gemini | No necesaria para el corte del día 3 |

---

## 12. Instalación y ejecución local

### Pasos

1. Colocar la carpeta del proyecto dentro del directorio `htdocs`
   de XAMPP.

2. Iniciar Apache y MySQL desde el panel de control de XAMPP.

3. Importar `sql/preverix_schema.sql` desde phpMyAdmin. El script crea
   la base `preverix` y sus tablas.

4. `config/database.php` trae los valores predeterminados de XAMPP
   (`root`, contraseña vacía). Ajusta ese archivo o define las variables
   `PREVERIX_DB_HOST`, `PREVERIX_DB_NAME`, `PREVERIX_DB_USER` y
   `PREVERIX_DB_PASSWORD`.

5. Acceder al sistema desde el navegador:
   ```
   http://localhost/preverix/public/
   ```

### Flujo del prototipo

El trabajo del expediente está separado en cuatro pantallas navegables:

- **P1 · Ficha de expediente:** consulta el expediente activo y la matriz F del D0, incluidas sus prioridades y consultas propuestas (aún no ejecutadas), o crea uno.
- **P2 · Directorio:** busca y filtra expedientes por texto, país, sector y ruta; muestra la ficha completa de cada uno y conserva la gestión de empresas y cargos vinculados. Diez expedientes DEMO para probar los filtros se preparan en [sql/seed_demo_expedientes.sql](./sql/seed_demo_expedientes.sql).
- **P3 · Detalle con evidencia:** consulta afirmaciones y fuentes del elemento seleccionado; también permite registrar fuentes.
- **P4 · Registrar afirmación:** guarda un dato asociado a un elemento y al menos una fuente.
- **P5 · Extraer afirmaciones:** ejecuta el extractor IA, aplica las ocho reglas VR y muestra altas y descartes.
- **P6 · Auditor y mapa:** clasifica las nueve celdas y muestra vacíos y tareas correctivas.
- **P7 · Plan R01 y reporte:** importa y valida el JSON del agente, acepta acciones e imprime el reporte.

---

## 13. Estado actual del proyecto

| Componente | Estado |
|---|---|
| Especificación de requisitos | ✅ Documentado |
| Diseño del sistema | ✅ Documentado |
| Modelo de datos | ✅ Documentado |
| Arquitectura C4 | ✅ Documentado |
| Decisiones arquitectónicas (ADRs) | ✅ Documentado (5 ADRs) |
| Esquema SQL de la base de datos | ✅ Corte del día 4 |
| Ficha, directorio y evidencia en PHP | ✅ Corte del día 3 |
| Extractor IA y verificador de ocho reglas | ✅ Corte del día 4 |
| Servidor MCP de solo lectura | ✅ Cuatro herramientas; requiere usuario SELECT |
| Auditor, mapa y agente R01 | ✅ Implementado |
| Flujo n8n y endpoints | ✅ Implementado y exportado |
| Pruebas E1 a E5 y A1 a A5 | ⏳ Pendiente de ejecución y observación real |
| Suite del Día 6 | ✅ 15 pruebas PHPUnit en verde |
| Seguridad y gobernanza | ✅ Documentados; pruebas finales pendientes |

---

## 14. Documentación relacionada

| Documento | Descripción |
|---|---|
| [Requisitos del sistema](.kiro/docs/requirements.md) | Requisitos funcionales (RF-01 a RF-11) y no funcionales (RNF-01 a RNF-05). |
| [Diseño del sistema](.kiro/docs/design.md) | Arquitectura por capas, módulos, flujo principal y manejo de errores. |
| [Modelo de datos](.kiro/docs/data-model.md) | Entidades, atributos, relaciones y reglas de integridad. |
| [Arquitectura C4](.kiro/docs/architecture-c4.md) | Diagramas de contexto, contenedores y componentes. |
| [ADR-001 – Arquitectura por capas](.kiro/docs/adr/ADR-001-arquitectura.md) | Justificación del patrón MVC en capas. |
| [ADR-002 – MySQL y XAMPP](.kiro/docs/adr/ADR-002-base-datos.md) | Justificación de MySQL frente a SQLite y bases no relacionales. |
| [ADR-003 – Afirmaciones y fuentes](.kiro/docs/adr/ADR-003-evidencias.md) | Separación de afirmaciones y fuentes con tabla intermedia. |
| [ADR-004 – PHP como backend](.kiro/docs/adr/ADR-004-php.md) | Justificación de PHP frente a Python y Node.js. |
| [ADR-005 – API Gemini](.kiro/docs/adr/ADR-005-gemini.md) | Justificación de Gemini y comportamiento ante fallo de la API. |
| [Guion de demostración del día 3](docs/D3-demo.md) | Secuencia sugerida para grabar el video de hasta 3 minutos. |

---

*Documento actualizado el 7 de diciembre de 2026.*
*Este archivo se actualizará conforme avance la implementación del proyecto.*
