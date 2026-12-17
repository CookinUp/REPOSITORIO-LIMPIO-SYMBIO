-- Aplicar una vez en DEV. No rellena ni altera valores históricos.
ALTER TABLE `ai_usage_log`
    ADD COLUMN `cost_estimated_eur` DECIMAL(20,12) NULL,
    ADD COLUMN `cost_tariff` VARCHAR(64) NULL,
    ADD COLUMN `cost_fx_usd_per_eur` DECIMAL(11,8) NULL,
    ADD COLUMN `cost_fx_date` DATE NULL,
    ADD COLUMN `cached_input_tokens` BIGINT UNSIGNED NULL,
    ADD COLUMN `cache_write_tokens` BIGINT UNSIGNED NULL;
