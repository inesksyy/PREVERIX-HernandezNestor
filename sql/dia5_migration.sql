USE preverix;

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
