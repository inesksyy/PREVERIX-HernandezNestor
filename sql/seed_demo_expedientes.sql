INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-01 · Sierra de Cobre', 'Compañía Sierra de Cobre (simulada)', 'Perú', 'Minería', 'Componentes FRP/PRFV para uso industrial (ejemplo simulado)', 'No aplica: expediente ficticio', 'Compras, contratos y mantenimiento', 'R00 → R01', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-01 · Sierra de Cobre');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-02 · Viento Alto Energía', 'Viento Alto Energía (simulada)', 'Perú', 'Energía renovable', 'Rejillas y plataformas FRP para instalaciones (ejemplo simulado)', 'No aplica: expediente ficticio', 'Abastecimiento, operaciones y mantenimiento', 'R00', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-02 · Viento Alto Energía');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-03 · Puerto Nublado', 'Terminal Puerto Nublado (simulada)', 'Perú', 'Logística y puertos', 'Tuberías y componentes anticorrosivos FRP (ejemplo simulado)', 'No aplica: expediente ficticio', 'Compras, logística y proyectos', 'R01', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-03 · Puerto Nublado');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-04 · Cordillera Verde', 'Operadora Cordillera Verde (simulada)', 'Perú', 'Minería', 'Plataformas y rejillas FRP para plantas (ejemplo simulado)', 'No aplica: expediente ficticio', 'Contratos, materiales y almacenes', 'R00 → R01', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-04 · Cordillera Verde');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-05 · Sol del Altiplano', 'Sol del Altiplano Energía (simulada)', 'Perú', 'Energía renovable', 'Tuberías FRP para proyectos solares (ejemplo simulado)', 'No aplica: expediente ficticio', 'Proyectos, compras y abastecimiento', 'R00', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-05 · Sol del Altiplano');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-06 · Acero Austral', 'Acero Austral Industrial (simulada)', 'Chile', 'Manufactura', 'Rejillas y componentes FRP para plantas (ejemplo simulado)', 'No aplica: expediente ficticio', 'Abastecimiento, contratos y mantenimiento', 'R00 → R01', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-06 · Acero Austral');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-07 · Vía Norte Infraestructura', 'Vía Norte Infraestructura (simulada)', 'Perú', 'Infraestructura', 'Plataformas y tuberías FRP (ejemplo simulado)', 'No aplica: expediente ficticio', 'Licitaciones, proyectos y compras', 'R01', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-07 · Vía Norte Infraestructura');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-08 · Bosque Alto', 'Bosque Alto Procesos (simulada)', 'Ecuador', 'Silvicultura', 'Tuberías resistentes a corrosión FRP (ejemplo simulado)', 'No aplica: expediente ficticio', 'Operaciones, logística y mantenimiento', 'R00', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-08 · Bosque Alto');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-09 · Laguna Azul', 'Servicios Laguna Azul (simulada)', 'Bolivia', 'Agua y saneamiento', 'Tuberías y accesorios FRP para agua (ejemplo simulado)', 'No aplica: expediente ficticio', 'Compras, proyectos y almacenes', 'R00 → R01', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-09 · Laguna Azul');

INSERT INTO expediente (nombre, cliente_objetivo, pais, sector, oferta, relacion_comercial, areas_interes, ruta, objetivo)
SELECT 'DEMO-10 · Cumbre de Litio', 'Cumbre de Litio (simulada)', 'Argentina', 'Minería', 'Rejillas y plataformas FRP para operaciones (ejemplo simulado)', 'No aplica: expediente ficticio', 'Contratos, abastecimiento y mantenimiento', 'R00', 'Datos simulados para probar el directorio y sus filtros; no representan entidades ni contactos reales.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM expediente WHERE nombre = 'DEMO-10 · Cumbre de Litio');
