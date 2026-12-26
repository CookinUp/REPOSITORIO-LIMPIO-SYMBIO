-- Aplicar una sola vez tras 02-preferencias-market.sql. Conserva las preferencias existentes.
ALTER TABLE market_access ADD COLUMN superadmin_blocked TINYINT NOT NULL DEFAULT 0;
