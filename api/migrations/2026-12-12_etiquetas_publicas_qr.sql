-- SYMBIO — reactivación segura de QR y etiqueta pública.
-- Idempotente y no destructivo. Ejecutar primero en DEV.

SET @has_zona := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='etiquetas_generadas' AND COLUMN_NAME='zona_conservacion');
SET @sql := IF(@has_zona=0,'ALTER TABLE `etiquetas_generadas` ADD COLUMN `zona_conservacion` VARCHAR(255) NULL AFTER `conservacion`','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_token := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='etiquetas_generadas' AND COLUMN_NAME='public_token');
SET @sql := IF(@has_token=0,'ALTER TABLE `etiquetas_generadas` ADD COLUMN `public_token` CHAR(64) NULL AFTER `lote`','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_active := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='etiquetas_generadas' AND COLUMN_NAME='public_active');
SET @sql := IF(@has_active=0,'ALTER TABLE `etiquetas_generadas` ADD COLUMN `public_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `public_token`','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_expiry := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='etiquetas_generadas' AND COLUMN_NAME='public_expires_at');
SET @sql := IF(@has_expiry=0,'ALTER TABLE `etiquetas_generadas` ADD COLUMN `public_expires_at` DATETIME NULL AFTER `public_active`','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_token_index := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='etiquetas_generadas' AND INDEX_NAME='uq_etiqueta_public_token');
SET @sql := IF(@has_token_index=0,'CREATE UNIQUE INDEX `uq_etiqueta_public_token` ON `etiquetas_generadas` (`public_token`)','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
