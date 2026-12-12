-- SYMBIO — persistencia multidispositivo de producción de menús.
-- La tabla ya existe en DEV/producción; este script garantiza estructura e índice único sin borrar datos.
CREATE TABLE IF NOT EXISTS `menu_produccion_tareas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `menu_id` INT UNSIGNED NOT NULL,
  `task_key` VARCHAR(191) NOT NULL,
  `completada` TINYINT(1) NOT NULL DEFAULT 0,
  `completed_by` INT UNSIGNED NULL,
  `completed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_menu_task` (`menu_id`,`task_key`),
  KEY `idx_menu_produccion_menu` (`menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
