-- Idempotente: añade soporte de archivado a operativas_diarias sin borrar datos.
SET @db := DATABASE();
SET @sql := IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='operativas_diarias' AND COLUMN_NAME='is_active'),
  'SELECT 1',
  'ALTER TABLE operativas_diarias ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER estado, ADD INDEX idx_od_active (client_id,is_active)'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
