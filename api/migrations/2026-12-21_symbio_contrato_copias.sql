-- Tabla nueva; no modifica filas de contratos, licencias ni facturas.
CREATE TABLE IF NOT EXISTS symbio_contrato_copias (
  contrato_id INT UNSIGNED NOT NULL,
  mime VARCHAR(32) NOT NULL,
  contenido MEDIUMBLOB NOT NULL,
  sha256 CHAR(64) NOT NULL,
  subido_por INT UNSIGNED NOT NULL,
  subido_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contrato_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
