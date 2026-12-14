-- SYMBIO — Trazabilidad de tareas de menús de eventos en operativas
-- Idempotente y no destructiva.

SET @schema_name := DATABASE();

SET @has_menu_id := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='operativa_tareas' AND COLUMN_NAME='menu_id'
);
SET @sql := IF(@has_menu_id=0,
  'ALTER TABLE `operativa_tareas` ADD COLUMN `menu_id` INT UNSIGNED NULL AFTER `limpieza_cat_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_menu_task_key := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='operativa_tareas' AND COLUMN_NAME='menu_task_key'
);
SET @sql := IF(@has_menu_task_key=0,
  'ALTER TABLE `operativa_tareas` ADD COLUMN `menu_task_key` VARCHAR(191) NULL AFTER `menu_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_menu_index := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='operativa_tareas' AND INDEX_NAME='idx_ot_menu'
);
SET @sql := IF(@has_menu_index=0,
  'CREATE INDEX `idx_ot_menu` ON `operativa_tareas` (`menu_id`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_origin_unique := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='operativa_tareas' AND INDEX_NAME='uq_ot_operativa_menu_task'
);
SET @sql := IF(@has_origin_unique=0,
  'CREATE UNIQUE INDEX `uq_ot_operativa_menu_task` ON `operativa_tareas` (`operativa_id`,`menu_id`,`menu_task_key`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
