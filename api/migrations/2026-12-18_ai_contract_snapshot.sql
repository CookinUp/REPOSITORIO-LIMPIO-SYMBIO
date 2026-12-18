-- Aplicar una sola vez después del bloque A/B. Los contratos anteriores quedan en NULL.
ALTER TABLE `symbio_contratos` ADD COLUMN `cookinup_ai_snapshot` JSON NULL;
