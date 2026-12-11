USE preverix;

ALTER TABLE fuente
  ADD COLUMN codigo_fuente VARCHAR(80) NULL AFTER id_fuente,
  ADD COLUMN fecha_dato DATE NULL AFTER autor;

ALTER TABLE cargo
  ADD COLUMN titulo_traduccion VARCHAR(180) NULL AFTER nombre_cargo,
  ADD COLUMN idioma ENUM('es','en') NOT NULL DEFAULT 'es' AFTER titulo_traduccion,
  ADD COLUMN familia VARCHAR(120) NULL AFTER idioma,
  ADD COLUMN nivel VARCHAR(80) NULL AFTER familia,
  ADD COLUMN sin_titular BOOLEAN NOT NULL DEFAULT FALSE AFTER nivel;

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
