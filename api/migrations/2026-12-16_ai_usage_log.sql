CREATE TABLE IF NOT EXISTS `ai_usage_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `module` VARCHAR(48) NOT NULL,
    `action` VARCHAR(48) NOT NULL,
    `model` VARCHAR(100) NOT NULL,
    `input_tokens` BIGINT UNSIGNED DEFAULT NULL,
    `output_tokens` BIGINT UNSIGNED DEFAULT NULL,
    `total_tokens` BIGINT UNSIGNED DEFAULT NULL,
    `cost` DECIMAL(18,8) DEFAULT NULL COMMENT 'NULL cuando no hay coste conciliado',
    `status` VARCHAR(24) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ai_usage_client_created` (`client_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
