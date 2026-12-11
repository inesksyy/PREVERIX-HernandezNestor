CREATE DATABASE IF NOT EXISTS preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix;

CREATE TABLE IF NOT EXISTS expediente (
  id_expediente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(140) NOT NULL,
  cliente_objetivo VARCHAR(180) NOT NULL,
  pais VARCHAR(100) NOT NULL,
  sector VARCHAR(120) NOT NULL,
  oferta TEXT NULL,
  relacion_comercial VARCHAR(180) NULL,
  areas_interes TEXT NULL,
  ruta VARCHAR(20) NOT NULL DEFAULT 'R00 → R01',
  objetivo TEXT NULL,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS empresa (
  id_empresa INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  razon_social VARCHAR(200) NOT NULL,
  nombre_comercial VARCHAR(200) NULL,
  pais VARCHAR(100) NULL,
  sitio_web VARCHAR(500) NULL,
  descripcion TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sede (
  id_sede INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_empresa INT UNSIGNED NOT NULL,
  nombre VARCHAR(180) NOT NULL,
  direccion VARCHAR(250) NULL,
  ciudad VARCHAR(120) NULL,
  pais VARCHAR(100) NULL,
  CONSTRAINT fk_sede_empresa FOREIGN KEY (id_empresa) REFERENCES empresa(id_empresa)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cargo (
  id_cargo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre_cargo VARCHAR(180) NOT NULL,
  titulo_traduccion VARCHAR(180) NULL,
  idioma ENUM('es','en') NOT NULL DEFAULT 'es',
  familia VARCHAR(120) NULL,
  nivel VARCHAR(80) NULL,
  sin_titular BOOLEAN NOT NULL DEFAULT FALSE,
  area VARCHAR(160) NULL,
  funciones TEXT NULL
) ENGINE=InnoDB;

-- Un elemento puede pertenecer al expediente antes de que tenga evidencia.
CREATE TABLE IF NOT EXISTS expediente_elemento (
  id_expediente INT UNSIGNED NOT NULL,
  entidad_relacionada ENUM('empresa','cargo') NOT NULL,
  id_entidad INT UNSIGNED NOT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_expediente, entidad_relacionada, id_entidad),
  CONSTRAINT fk_elemento_expediente FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS persona (
  id_persona INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_demo VARCHAR(80) NOT NULL UNIQUE,
  nombre VARCHAR(160) NOT NULL,
  tipo_registro ENUM('DEMO','PUBLICADO_OFICIAL') NOT NULL DEFAULT 'DEMO',
  observaciones TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vinculo_laboral (
  id_vinculo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_persona INT UNSIGNED NOT NULL,
  id_empresa INT UNSIGNED NOT NULL,
  id_sede INT UNSIGNED NULL,
  id_cargo INT UNSIGNED NOT NULL,
  fecha_inicio DATE NULL,
  fecha_fin DATE NULL,
  estado_vinculo VARCHAR(80) NOT NULL DEFAULT 'Pendiente',
  CONSTRAINT fk_vinculo_persona FOREIGN KEY (id_persona) REFERENCES persona(id_persona),
  CONSTRAINT fk_vinculo_empresa FOREIGN KEY (id_empresa) REFERENCES empresa(id_empresa),
  CONSTRAINT fk_vinculo_sede FOREIGN KEY (id_sede) REFERENCES sede(id_sede),
  CONSTRAINT fk_vinculo_cargo FOREIGN KEY (id_cargo) REFERENCES cargo(id_cargo)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fuente (
  id_fuente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_fuente VARCHAR(80) NULL,
  tipo_fuente VARCHAR(80) NOT NULL DEFAULT 'Documento público',
  titulo VARCHAR(240) NOT NULL,
  url VARCHAR(1000) NULL,
  autor VARCHAR(180) NULL,
  fecha_dato DATE NULL,
  fecha_publicacion DATE NULL,
  fecha_consulta DATE NOT NULL,
  observaciones TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS afirmacion (
  id_afirmacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_expediente INT UNSIGNED NOT NULL,
  entidad_relacionada ENUM('empresa','sede','cargo','persona','vinculo_laboral') NOT NULL,
  id_entidad INT UNSIGNED NOT NULL,
  contenido TEXT NOT NULL,
  estado_evidencia ENUM('Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario') NOT NULL DEFAULT 'Pendiente o en conflicto',
  estado_vigencia ENUM('Vigente con evidencia','Vigencia pendiente','Histórico') NOT NULL DEFAULT 'Vigencia pendiente',
  fecha_dato DATE NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_afirmacion_expediente FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS afirmacion_fuente (
  id_afirmacion_fuente INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_afirmacion INT UNSIGNED NOT NULL,
  id_fuente INT UNSIGNED NOT NULL,
  fragmento_evidencia TEXT NULL,
  observaciones TEXT NULL,
  CONSTRAINT fk_af_fuente_afirmacion FOREIGN KEY (id_afirmacion) REFERENCES afirmacion(id_afirmacion),
  CONSTRAINT fk_af_fuente_fuente FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente),
  UNIQUE KEY uq_afirmacion_fuente (id_afirmacion, id_fuente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS descarte_afirmacion (
  id_descarte INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_expediente INT UNSIGNED NOT NULL,
  id_fuente INT UNSIGNED NOT NULL,
  regla VARCHAR(12) NOT NULL,
  motivo TEXT NOT NULL,
  afirmacion_propuesta JSON NULL,
  texto_literal TEXT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_descarte_expediente FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente),
  CONSTRAINT fk_descarte_fuente FOREIGN KEY (id_fuente) REFERENCES fuente(id_fuente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auditoria (
  id_auditoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  modulo VARCHAR(80) NOT NULL,
  operacion VARCHAR(80) NOT NULL,
  descripcion TEXT NOT NULL,
  fecha_hora TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS accion (
  id_accion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_expediente INT UNSIGNED NOT NULL,
  paso TINYINT UNSIGNED NOT NULL,
  accion TEXT NOT NULL,
  cargo_o_canal VARCHAR(180) NULL,
  pertinencia ENUM('alta','media','baja') NOT NULL,
  confianza VARCHAR(100) NOT NULL,
  afirmaciones_citadas TEXT NULL,
  es_verificacion BOOLEAN NOT NULL DEFAULT FALSE,
  simulado BOOLEAN NOT NULL DEFAULT FALSE,
  estado ENUM('pendiente','aceptada','rechazada','completada') NOT NULL DEFAULT 'pendiente',
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_accion_expediente FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS informe (
  id_informe INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_expediente INT UNSIGNED NULL,
  resumen TEXT NOT NULL,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_informe_expediente FOREIGN KEY (id_expediente) REFERENCES expediente(id_expediente)
) ENGINE=InnoDB;
