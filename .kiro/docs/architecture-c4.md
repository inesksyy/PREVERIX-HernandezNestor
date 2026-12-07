# Arquitectura C4 – PREVERIX

## 1. Objetivo

Representar la arquitectura del sistema PREVERIX mediante el modelo
C4, identificando el contexto, los contenedores y los componentes
principales de la solución.

## 2. Nivel 1: Diagrama de contexto

Representa la interacción entre el usuario, PREVERIX y los sistemas
externos. Se muestran únicamente los actores y sistemas externos;
los contenedores internos se detallan en el Nivel 2.

```mermaid
flowchart TD
    U["Usuario comercial"]
    P["PREVERIX\nMotor de inteligencia comercial B2B"]
    DB[("Base de datos MySQL")]
    GEM["API Gemini\n(Sistema externo)"]

    U -->|"Registra y consulta información"| P
    P -->|"Almacena y consulta datos"| DB
    P -->|"Solicita extracción y análisis"| GEM
    GEM -->|"Devuelve resultados estructurados"| P
    P -->|"Presenta expediente y recomendaciones"| U
```

## 3. Nivel 2: Diagrama de contenedores

Representa los principales contenedores tecnológicos del sistema.

\`\`\`mermaid
flowchart TD
    U["Usuario comercial"]
    WEB["Aplicación web PHP"]
    SERV["Servicios de negocio"]
    DB[("MySQL")]
    IA["Servicio de extracción IA"]
    GEM["API Gemini"]

    U --> WEB
    WEB --> SERV
    SERV --> DB
    SERV --> IA
    IA --> GEM
    GEM --> IA
    IA --> SERV
    SERV --> WEB
\`\`\`

### Descripción de contenedores

- Aplicación web PHP: permite registrar expedientes, consultar
  información y visualizar resultados.
- Servicios de negocio: ejecutan las reglas y procesos principales.
- MySQL: almacena expedientes, empresas, sedes, cargos, personas,
  fuentes, afirmaciones y acciones.
- Servicio de extracción IA: procesa información y solicita a
  Gemini la extracción estructurada cuando corresponda.
- API Gemini: apoya el análisis y la extracción de información.

## 4. Nivel 3: Diagrama de componentes

Representa los componentes internos de la aplicación.

```mermaid
flowchart TD
    subgraph APP["Aplicación PREVERIX"]
        C["Controllers"]
        V["Views"]
        E["ExpedienteService"]
        D["DirectoryService"]
        F["EvidenceService"]
        A["AuditService"]
        X["ExtractorService"]
        S["StrategyService"]
        RPT["ReportService"]
        R["Repositories"]
    end

    DB[("MySQL")]
    IA["API Gemini"]

    V --> C
    C --> E
    C --> D
    C --> F
    C --> A
    C --> X
    C --> S
    C --> RPT

    E --> R
    D --> R
    F --> R
    A --> R
    X --> R
    S --> R
    RPT --> R

    R --> DB
    X --> IA
```

### Descripción de componentes

- Controllers: reciben las solicitudes del usuario y coordinan las operaciones.
- Views: muestran formularios, expedientes y resultados.
- ExpedienteService: administra los expedientes comerciales.
- DirectoryService: gestiona empresas, sedes, cargos y personas.
- EvidenceService: administra fuentes, afirmaciones y estados de evidencia.
- AuditService: registra las operaciones importantes y detecta vacíos en el expediente.
- ExtractorService: coordina la extracción de información mediante IA.
- StrategyService: genera recomendaciones y próximos pasos comerciales.
- ReportService: genera el documento exportable del expediente en PDF o HTML.
- Repositories: gestionan las consultas y operaciones sobre MySQL.

## 5. Consideraciones arquitectónicas

- La aplicación utiliza una arquitectura organizada por capas.
- La base de datos centraliza la información del expediente.
- La integración con Gemini se realiza mediante un servicio independiente.
- Las afirmaciones deben conservar su relación con las fuentes.
- Las recomendaciones de PREVERIX deben diferenciarse de los datos confirmados.
- El sistema no realiza contactos comerciales automáticos.