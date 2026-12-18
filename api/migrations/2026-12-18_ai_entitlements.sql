-- Bloque A. Solo configuración por tenant: no cambia el acceso ni cobra.
CREATE TABLE IF NOT EXISTS `ai_entitlements` (
    `client_id` INT UNSIGNED NOT NULL,
    `status` ENUM('not_contracted','active','suspended','cancelled') NOT NULL,
    `mode` ENUM('commercial','test') NOT NULL,
    `monthly_price_eur` DECIMAL(9,2) NOT NULL,
    `monthly_limit` INT UNSIGNED NOT NULL,
    `daily_limit` INT UNSIGNED NOT NULL,
    `concurrency_limit` INT UNSIGNED NOT NULL,
    `starts_on` DATE NULL,
    `ends_on` DATE NULL,
    `updated_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`client_id`),
    CONSTRAINT `fk_ai_entitlements_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
