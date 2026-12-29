-- Aplicar una sola vez. No modifica precios ni presupuestos existentes.
ALTER TABLE menus_eventos ADD COLUMN pvp_deseado_iva DECIMAL(12,2) NULL DEFAULT NULL;
