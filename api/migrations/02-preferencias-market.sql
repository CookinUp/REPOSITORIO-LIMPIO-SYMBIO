-- Aplicar una sola vez en DEV después de 01-market.sql.
ALTER TABLE market_access ADD COLUMN library_enabled TINYINT NOT NULL DEFAULT 1;
