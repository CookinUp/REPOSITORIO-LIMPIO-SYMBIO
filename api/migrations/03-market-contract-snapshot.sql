-- Aplicar manualmente una sola vez en DEV, después de comprobar el esquema real.
-- No rellena ni modifica documentos históricos ni copias firmadas.
ALTER TABLE symbio_contratos ADD COLUMN market_snapshot JSON NULL;
