-- SYMBIO APPCC V2 — esquema no destructivo.
-- No modifica ni elimina appcc_registros ni sus históricos.
-- Ejecutar primero en DEV con MySQL 8.

CREATE TABLE IF NOT EXISTS `appcc_v2_tipos` (
  `codigo` VARCHAR(50) NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `familia` VARCHAR(40) NOT NULL,
  `tabla_detalle` VARCHAR(64) NOT NULL,
  `schema_version` SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` SMALLINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `uq_appcc_v2_tipo_orden` (`sort_order`),
  KEY `idx_appcc_v2_tipo_familia` (`familia`,`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `appcc_v2_tipos` (`codigo`,`nombre`,`familia`,`tabla_detalle`,`schema_version`,`activo`,`sort_order`) VALUES
('camara_refrigerada','Cámara frigorífica','temperatura','appcc_v2_temperaturas',2,1,1),
('camara_congelacion','Cámara de congelación','temperatura','appcc_v2_temperaturas',2,1,2),
('bano_maria','Baño María','temperatura','appcc_v2_temperaturas',2,1,3),
('horno','Horno','temperatura','appcc_v2_temperaturas',2,1,4),
('plancha','Plancha','temperatura','appcc_v2_temperaturas',2,1,5),
('servicio','Control de servicio','temperatura','appcc_v2_temperaturas',2,1,6),
('abatidor','Abatimiento','abatimiento','appcc_v2_abatimientos',2,1,7),
('aceite_fritura','Aceite de fritura','aceite','appcc_v2_aceites',2,1,8),
('agua_cloro','Cloro del agua','agua','appcc_v2_agua',2,1,9),
('limpieza_superficies','Limpieza de superficies','limpieza','appcc_v2_limpiezas',2,1,10),
('limpieza_utensilios','Limpieza de utensilios','limpieza','appcc_v2_limpiezas',2,1,11),
('lavavajillas','Control de lavavajillas','lavavajillas','appcc_v2_lavavajillas',2,1,12),
('plagas','Control de plagas','plagas','appcc_v2_plagas',2,1,13),
('formacion_personal','Formación del personal','formacion','appcc_v2_formacion',2,1,14),
('trazabilidad','Trazabilidad','trazabilidad','appcc_v2_trazabilidad',2,1,15),
('recepcion_mercancias','Recepción de mercancías','recepcion','appcc_v2_recepcion',2,1,16),
('anisakis','Control de Anisakis','anisakis','appcc_v2_anisakis',2,1,17),
('desinfeccion_verduras','Desinfección de verduras','verduras','appcc_v2_verduras',2,1,18),
('produccion','Control de producción','produccion','appcc_v2_produccion',2,1,19)
ON DUPLICATE KEY UPDATE
 `nombre`=VALUES(`nombre`),`familia`=VALUES(`familia`),`tabla_detalle`=VALUES(`tabla_detalle`),`schema_version`=2,`activo`=VALUES(`activo`),`sort_order`=VALUES(`sort_order`);

CREATE TABLE IF NOT EXISTS `appcc_registros_v2` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `restaurant_id` INT UNSIGNED NOT NULL,
  `equipo_id` INT UNSIGNED NULL,
  `tipo_registro` VARCHAR(50) NOT NULL,
  `schema_version` SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  `fecha` DATE NOT NULL,
  `hora` TIME NULL,
  `estado` ENUM('correcto','incidencia','no_aplica') NOT NULL DEFAULT 'correcto',
  `observaciones` TEXT NULL,
  `accion_correctora` TEXT NULL,
  `accion_fecha` DATE NULL,
  `firmado_por_id` INT UNSIGNED NULL,
  `firmado_por_nombre` VARCHAR(150) NOT NULL,
  `firmado_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `validado` TINYINT(1) NOT NULL DEFAULT 0,
  `validado_por_id` INT UNSIGNED NULL,
  `validado_por_nombre` VARCHAR(150) NULL,
  `validado_at` DATETIME NULL,
  `mes_anio` CHAR(7) NOT NULL,
  `mes_cerrado` TINYINT(1) NOT NULL DEFAULT 0,
  `legacy_registro_id` INT UNSIGNED NULL,
  `legacy_unparsed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appcc_v2_uuid` (`uuid`),
  UNIQUE KEY `uq_appcc_v2_legacy` (`legacy_registro_id`),
  KEY `idx_appcc_v2_tenant_date` (`client_id`,`restaurant_id`,`fecha`),
  KEY `idx_appcc_v2_month_type` (`client_id`,`restaurant_id`,`mes_anio`,`tipo_registro`),
  KEY `idx_appcc_v2_equipo_date` (`equipo_id`,`fecha`),
  KEY `idx_appcc_v2_status` (`client_id`,`estado`,`accion_fecha`),
  CONSTRAINT `fk_appcc_v2_tipo` FOREIGN KEY (`tipo_registro`) REFERENCES `appcc_v2_tipos` (`codigo`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_appcc_v2_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_appcc_v2_restaurant` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_appcc_v2_equipo` FOREIGN KEY (`equipo_id`) REFERENCES `appcc_equipos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_appcc_v2_signer` FOREIGN KEY (`firmado_por_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_appcc_v2_validator` FOREIGN KEY (`validado_por_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_temperaturas` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `temperatura_c` DECIMAL(6,2) NOT NULL,
  `limite_min_c` DECIMAL(6,2) NULL,
  `limite_max_c` DECIMAL(6,2) NULL,
  `turno` ENUM('manana','tarde','noche','otro') NULL,
  `producto` VARCHAR(255) NULL,
  `punto_control` VARCHAR(150) NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_temp_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_abatimientos` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `producto` VARCHAR(255) NOT NULL,
  `tipo_abatimiento` ENUM('positivo','negativo') NOT NULL,
  `hora_entrada` TIME NOT NULL,
  `hora_salida` TIME NOT NULL,
  `temperatura_entrada_c` DECIMAL(6,2) NOT NULL,
  `temperatura_salida_c` DECIMAL(6,2) NOT NULL,
  `duracion_minutos` SMALLINT UNSIGNED NOT NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_abat_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_aceites` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `metodo_medicion` ENUM('medidor','visual') NOT NULL,
  `compuestos_polares_pct` DECIMAL(5,2) NULL,
  `temperatura_c` DECIMAL(6,2) NULL,
  `color_visual` ENUM('claro','oscuro','negro') NULL,
  `turbidez_visual` ENUM('limpio','turbio','espuma') NULL,
  `olor_visual` ENUM('normal','rancio','quemado') NULL,
  `aceite_cambiado` TINYINT(1) NOT NULL DEFAULT 0,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_aceite_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_agua` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `punto_medicion` VARCHAR(150) NOT NULL,
  `cloro_residual_mg_l` DECIMAL(5,2) NOT NULL,
  `ph` DECIMAL(4,2) NULL,
  `temperatura_c` DECIMAL(6,2) NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_agua_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_limpiezas` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `zona_elemento` VARCHAR(200) NOT NULL,
  `producto_limpieza` VARCHAR(200) NOT NULL,
  `metodo_aplicacion` VARCHAR(120) NOT NULL,
  `concentracion` VARCHAR(80) NULL,
  `tiempo_contacto_min` SMALLINT UNSIGNED NULL,
  `resultado_visual` ENUM('correcto','incorrecto','no_aplica') NOT NULL,
  `verificado_por` VARCHAR(150) NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_limp_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_lavavajillas` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `temperatura_lavado_c` DECIMAL(6,2) NOT NULL,
  `temperatura_aclarado_c` DECIMAL(6,2) NOT NULL,
  `detergente` VARCHAR(200) NULL,
  `dosis` VARCHAR(80) NULL,
  `abrillantador` VARCHAR(200) NULL,
  `filtros_limpios` TINYINT(1) NOT NULL DEFAULT 0,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_lav_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_plagas` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `zona` VARCHAR(150) NULL,
  `trampas_revisadas` TINYINT(1) NOT NULL,
  `evidencias_ausentes` TINYINT(1) NOT NULL,
  `tipo_evidencia` VARCHAR(200) NULL,
  `empresa_control` VARCHAR(200) NULL,
  `aviso_empresa` TINYINT(1) NOT NULL DEFAULT 0,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_plaga_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_formacion` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `formador_nombre` VARCHAR(150) NOT NULL,
  `formador_empresa` VARCHAR(200) NULL,
  `formador_cif` VARCHAR(30) NULL,
  `formador_direccion` VARCHAR(255) NULL,
  `lugar` VARCHAR(200) NULL,
  `contenido` TEXT NOT NULL,
  `duracion_minutos` SMALLINT UNSIGNED NULL,
  `certificado_url` VARCHAR(500) NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_form_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_formacion_asistentes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `dni` VARCHAR(20) NULL,
  `apto` TINYINT(1) NULL,
  `firma_url` VARCHAR(500) NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_appcc_v2_asistente_reg` (`registro_id`,`sort_order`),
  CONSTRAINT `fk_appcc_v2_asistente_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_trazabilidad` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `producto` VARCHAR(255) NOT NULL,
  `proveedor` VARCHAR(200) NOT NULL,
  `lote` VARCHAR(100) NOT NULL,
  `albaran` VARCHAR(100) NULL,
  `fecha_caducidad` DATE NULL,
  `temperatura_recepcion_c` DECIMAL(6,2) NULL,
  `cantidad` DECIMAL(12,3) NULL,
  `unidad` VARCHAR(30) NULL,
  `etiqueta_url` VARCHAR(500) NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  KEY `idx_appcc_v2_traza_lote` (`lote`),
  CONSTRAINT `fk_appcc_v2_traza_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_recepcion` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `producto` VARCHAR(255) NOT NULL,
  `proveedor` VARCHAR(200) NOT NULL,
  `lote` VARCHAR(100) NULL,
  `tipo_producto` ENUM('ambiente','refrigerado','congelado') NOT NULL,
  `temperatura_c` DECIMAL(6,2) NULL,
  `envase_estado` ENUM('correcto','defectuoso','reservas') NOT NULL,
  `etiquetado_estado` ENUM('correcto','incompleto','caducado') NOT NULL,
  `aceptado` TINYINT(1) NOT NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_recep_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_anisakis` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `especie` VARCHAR(200) NOT NULL,
  `proveedor` VARCHAR(200) NULL,
  `lote_albaran` VARCHAR(100) NOT NULL,
  `consumo_crudo` TINYINT(1) NOT NULL,
  `metodo_tratamiento` ENUM('origen_certificado','congelacion_20_24','congelacion_35_15','cocinado_60') NOT NULL,
  `temperatura_c` DECIMAL(6,2) NULL,
  `duracion_horas` DECIMAL(7,2) NULL,
  `parasitos_visibles` TINYINT(1) NOT NULL DEFAULT 0,
  `certificado_url` VARCHAR(500) NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_anisakis_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_verduras` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `producto_variedad` VARCHAR(255) NOT NULL,
  `lote` VARCHAR(100) NULL,
  `lavado_previo` TINYINT(1) NOT NULL,
  `desinfectante` VARCHAR(200) NOT NULL,
  `concentracion_ppm` DECIMAL(7,2) NOT NULL,
  `tiempo_inmersion_min` SMALLINT UNSIGNED NOT NULL,
  `aclarado_posterior` TINYINT(1) NOT NULL,
  `conforme` TINYINT(1) NOT NULL,
  PRIMARY KEY (`registro_id`),
  CONSTRAINT `fk_appcc_v2_verdura_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_produccion` (
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `producto_final` VARCHAR(255) NOT NULL,
  `lote_final` VARCHAR(100) NOT NULL,
  `cantidad_fabricada` DECIMAL(12,3) NULL,
  `unidad` VARCHAR(30) NULL,
  `fecha_caducidad` DATE NULL,
  `responsable_produccion` VARCHAR(150) NULL,
  `liberado` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`registro_id`),
  KEY `idx_appcc_v2_prod_lote` (`lote_final`),
  CONSTRAINT `fk_appcc_v2_prod_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_produccion_materias` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `materia` VARCHAR(255) NOT NULL,
  `proveedor` VARCHAR(200) NULL,
  `lote` VARCHAR(100) NOT NULL,
  `cantidad` DECIMAL(12,3) NULL,
  `unidad` VARCHAR(30) NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_appcc_v2_mat_reg` (`registro_id`,`sort_order`),
  KEY `idx_appcc_v2_mat_lote` (`lote`),
  CONSTRAINT `fk_appcc_v2_mat_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appcc_v2_produccion_pcc` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `registro_id` BIGINT UNSIGNED NOT NULL,
  `hora` TIME NULL,
  `etapa` VARCHAR(200) NOT NULL,
  `parametro` VARCHAR(150) NOT NULL,
  `limite_critico` VARCHAR(150) NOT NULL,
  `valor_obtenido` VARCHAR(150) NOT NULL,
  `conforme` TINYINT(1) NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_appcc_v2_pcc_reg` (`registro_id`,`sort_order`),
  CONSTRAINT `fk_appcc_v2_pcc_reg` FOREIGN KEY (`registro_id`) REFERENCES `appcc_registros_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

