-- Requiere la migración previa de costes EUR. Aplicar una vez en DEV.
CREATE TABLE IF NOT EXISTS `ai_ecb_usd_rates` (`rate_date` DATE NOT NULL PRIMARY KEY, `usd_per_eur` DECIMAL(11,8) NOT NULL) ENGINE=InnoDB;
ALTER TABLE `ai_usage_log`
  ADD COLUMN `cost_service_tier` VARCHAR(8) NULL,
  ADD COLUMN `cost_method` VARCHAR(16) NULL,
  ADD COLUMN `cost_sample_count` INT UNSIGNED NULL;
