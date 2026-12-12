-- SYMBIO APPCC — catálogo canónico de 19 plantillas con información legal.
-- No elimina plantillas ni registros. Ejecutar primero en DEV.
-- Los límites operativos deben validarse en el plan APPCC de cada establecimiento.

SET @appcc_has_referencia_legal := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appcc_plantillas' AND COLUMN_NAME = 'referencia_legal'
);
SET @appcc_sql := IF(@appcc_has_referencia_legal = 0,
  'ALTER TABLE `appcc_plantillas` ADD COLUMN `referencia_legal` TEXT NULL AFTER `descripcion`',
  'SELECT 1'
);
PREPARE appcc_stmt FROM @appcc_sql;
EXECUTE appcc_stmt;
DEALLOCATE PREPARE appcc_stmt;

SET @appcc_has_aviso_limites := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appcc_plantillas' AND COLUMN_NAME = 'aviso_limites'
);
SET @appcc_sql := IF(@appcc_has_aviso_limites = 0,
  'ALTER TABLE `appcc_plantillas` ADD COLUMN `aviso_limites` VARCHAR(255) NULL AFTER `referencia_legal`',
  'SELECT 1'
);
PREPARE appcc_stmt FROM @appcc_sql;
EXECUTE appcc_stmt;
DEALLOCATE PREPARE appcc_stmt;

SET @appcc_has_schema_version := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appcc_plantillas' AND COLUMN_NAME = 'schema_version'
);
SET @appcc_sql := IF(@appcc_has_schema_version = 0,
  'ALTER TABLE `appcc_plantillas` ADD COLUMN `schema_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER `aviso_limites`',
  'SELECT 1'
);
PREPARE appcc_stmt FROM @appcc_sql;
EXECUTE appcc_stmt;
DEALLOCATE PREPARE appcc_stmt;

DROP TEMPORARY TABLE IF EXISTS `tmp_appcc_plantillas_v2`;
CREATE TEMPORARY TABLE `tmp_appcc_plantillas_v2` (
  `nombre` VARCHAR(150) NOT NULL, `tipo` VARCHAR(50) NOT NULL,
  `temperatura_min` DECIMAL(5,1) NULL, `temperatura_max` DECIMAL(5,1) NULL,
  `periodicidad` VARCHAR(20) NOT NULL, `descripcion` TEXT NOT NULL,
  `referencia_legal` TEXT NOT NULL, `aviso_limites` VARCHAR(255) NOT NULL,
  `es_global` TINYINT(1) NOT NULL, `schema_version` SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tmp_appcc_plantillas_v2` (`nombre`,`tipo`,`temperatura_min`,`temperatura_max`,`periodicidad`,`descripcion`,`referencia_legal`,`aviso_limites`,`es_global`,`schema_version`) VALUES
('Cámara frigorífica','camara_refrigerada',0,5,'diaria','Registrar la temperatura del equipo, turno, desviación y acción correctora.','Reglamento (CE) 852/2004, anexo II, capítulos IX y XI; Real Decreto 1021/2022.','Los límites exactos dependen del alimento y del plan APPCC validado.',1,2),
('Cámara de congelación','camara_congelacion',NULL,-18,'diaria','Registrar la temperatura de conservación, turno, desviación y acción correctora.','Reglamento (CE) 852/2004, anexo II, capítulos IX y XI; normativa específica aplicable al producto.','Confirmar el límite aplicable a cada categoría de producto.',1,2),
('Baño María','bano_maria',65,NULL,'diaria','Registrar temperatura de mantenimiento en caliente, producto y acción correctora.','Reglamento (CE) 852/2004; Real Decreto 1021/2022; informe científico AESAN sobre mantenimiento en caliente.','El límite operativo debe constar en el plan APPCC del establecimiento.',1,2),
('Horno — control de cocción','horno',65,NULL,'diaria','Registrar producto, temperatura en el centro, tiempo de cocción y resultado.','Reglamento (CE) 852/2004; informe científico AESAN sobre combinaciones tiempo-temperatura de cocinado seguro.','No existe una única temperatura universal: validar el binomio tiempo-temperatura por producto.',1,2),
('Plancha — control de cocción','plancha',65,NULL,'diaria','Registrar producto, temperatura en el centro, tiempo de cocción y resultado.','Reglamento (CE) 852/2004; informe científico AESAN sobre combinaciones tiempo-temperatura de cocinado seguro.','No existe una única temperatura universal: validar el binomio tiempo-temperatura por producto.',1,2),
('Temperatura de servicio','servicio',65,NULL,'diaria','Registrar producto, temperatura de servicio y acción correctora.','Reglamento (CE) 852/2004; Real Decreto 1021/2022; informe científico AESAN sobre mantenimiento en caliente.','Diferenciar alimentos calientes y fríos según el plan APPCC.',1,2),
('Abatimiento de temperatura','abatidor',NULL,NULL,'a_demanda','Seleccionar abatimiento positivo o negativo y registrar producto, horas, temperaturas y duración.','Reglamento (CE) 852/2004: control de temperaturas y procedimientos basados en APPCC.','Límites configurados: positivo ≤10°C/120 min; negativo ≤-18°C/240 min. Validar localmente.',1,2),
('Aceite de fritura','aceite',NULL,180,'diaria','Registrar método de medición, compuestos polares o evaluación visual y temperatura.','Orden de 26 de enero de 1989 sobre aceites y grasas calentados; Orden de 1 de febrero de 1991.','Compuestos polares: máximo 25 %. La temperatura es un límite operativo del plan.',1,2),
('Cloro del agua','agua_cloro',NULL,NULL,'diaria','Registrar punto de medición, cloro residual, pH opcional y acción correctora.','Real Decreto 3/2023 sobre calidad del agua de consumo.','Los valores objetivo pueden depender del sistema y autoridad sanitaria competente.',1,2),
('Limpieza de superficies','superficie',NULL,NULL,'diaria','Registrar zona, producto, método, concentración, tiempo de contacto y verificación.','Reglamento (CE) 852/2004, anexo II, capítulos I, II y V.','Seguir ficha técnica y ficha de seguridad del producto autorizado.',1,2),
('Limpieza de utensilios','utensilio',NULL,NULL,'diaria','Registrar utensilio, producto, método, concentración, tiempo de contacto y verificación.','Reglamento (CE) 852/2004, anexo II, capítulo V.','Seguir ficha técnica y ficha de seguridad del producto autorizado.',1,2),
('Control de lavavajillas','lavavajillas',NULL,NULL,'diaria','Registrar temperaturas de lavado/aclarado, detergente, abrillantador y filtros.','Reglamento (CE) 852/2004, anexo II, capítulo V.','Usar los límites validados por fabricante y plan APPCC.',1,2),
('Control de plagas','plaga',NULL,NULL,'mensual','Registrar revisión de trampas, evidencias, zona y aviso a empresa autorizada.','Reglamento (CE) 852/2004, anexo II, capítulos I y IX.','La periodicidad debe ajustarse al análisis de riesgo y contrato de control.',1,2),
('Formación del personal','personal',NULL,NULL,'anual','Registrar formador, contenido, duración, asistentes, aptitud y evidencias.','Reglamento (CE) 852/2004, anexo II, capítulo XII.','La formación debe ser adecuada a las funciones y al sistema APPCC.',1,2),
('Trazabilidad','trazabilidad',NULL,NULL,'a_demanda','Registrar producto, proveedor, lote, albarán, fecha, cantidad y evidencia.','Reglamento (CE) 178/2002, artículo 18.','Definir periodos de archivo según producto y requisitos aplicables.',1,2),
('Recepción de mercancías','recepcion',NULL,NULL,'a_demanda','Registrar producto, proveedor, lote, temperatura, envase, etiquetado y aceptación.','Reglamento (CE) 852/2004, anexo II, capítulo IX; Reglamento (CE) 178/2002.','Aplicar límites específicos según categoría y ficha del producto.',1,2),
('Control de Anisakis','anisakis',NULL,NULL,'a_demanda','Registrar especie, lote, consumo crudo, tratamiento, tiempo, temperatura e inspección.','Reglamento (CE) 853/2004, anexo III, sección VIII; Real Decreto 1420/2006.','Aplicar combinaciones reglamentarias y excepciones según producto/proceso.',1,2),
('Desinfección de verduras','desinfeccion_verduras',NULL,NULL,'a_demanda','Registrar producto, lote, lavado, desinfectante, concentración, tiempo y aclarado.','Reglamento (CE) 852/2004; ficha técnica del biocida apto para uso alimentario.','Concentración y contacto deben seguir la etiqueta autorizada del producto.',1,2),
('Control de producción','produccion',NULL,NULL,'a_demanda','Registrar lote final, materias primas, cantidades, caducidad y controles PCC.','Reglamento (CE) 852/2004, artículo 5; Reglamento (CE) 178/2002, artículo 18.','Los PCC y límites críticos son específicos del plan APPCC del establecimiento.',1,2);

UPDATE `appcc_plantillas` p
JOIN `tmp_appcc_plantillas_v2` t ON BINARY t.tipo=BINARY p.tipo AND p.es_global=1
SET p.nombre=t.nombre,p.temperatura_min=t.temperatura_min,p.temperatura_max=t.temperatura_max,p.periodicidad=t.periodicidad,
    p.descripcion=t.descripcion,p.referencia_legal=t.referencia_legal,p.aviso_limites=t.aviso_limites,p.schema_version=2;

INSERT INTO `appcc_plantillas` (`nombre`,`tipo`,`temperatura_min`,`temperatura_max`,`periodicidad`,`descripcion`,`referencia_legal`,`aviso_limites`,`es_global`,`schema_version`)
SELECT t.nombre,t.tipo,t.temperatura_min,t.temperatura_max,t.periodicidad,t.descripcion,t.referencia_legal,t.aviso_limites,1,2
FROM `tmp_appcc_plantillas_v2` t
WHERE NOT EXISTS (SELECT 1 FROM `appcc_plantillas` p WHERE BINARY p.tipo=BINARY t.tipo AND p.es_global=1);

DROP TEMPORARY TABLE `tmp_appcc_plantillas_v2`;
