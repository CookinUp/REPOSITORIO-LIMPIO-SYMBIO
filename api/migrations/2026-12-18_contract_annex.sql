-- Aplicar después de cookinup_ai_snapshot. Sin cambios en documentos existentes.
ALTER TABLE symbio_contratos ADD COLUMN parent_contract_id INT UNSIGNED NULL,
 ADD INDEX idx_contract_annex (client_id,parent_contract_id,firmado,fecha_inicio);
