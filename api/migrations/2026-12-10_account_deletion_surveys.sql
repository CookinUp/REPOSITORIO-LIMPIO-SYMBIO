CREATE TABLE IF NOT EXISTS `account_deletion_surveys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `deletion_month` CHAR(7) NOT NULL,
  `reason` ENUM('no_uso','demasiado_caro','faltan_funcionalidades','otra_plataforma','problemas_tecnicos','cierre_negocio','otro') NOT NULL,
  `comment_redacted` VARCHAR(500) NULL,
  `plan_category` VARCHAR(50) NULL,
  `product_version` VARCHAR(30) NOT NULL,
  `usage_days_bucket` ENUM('0-7','8-30','31-90','91-365','365+') NOT NULL,
  `restaurants_bucket` ENUM('0','1','2-5','6+') NOT NULL,
  `recipes_bucket` ENUM('0','1-25','26-100','101-500','500+') NOT NULL,
  `products_bucket` ENUM('0','1-100','101-500','501-2000','2000+') NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ads_month_reason` (`deletion_month`,`reason`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
