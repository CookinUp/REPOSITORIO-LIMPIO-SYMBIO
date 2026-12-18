CREATE TABLE IF NOT EXISTS ai_interpretations (
 client_id INT UNSIGNED NOT NULL, request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 user_id INT UNSIGNED NOT NULL, source_type ENUM('word','single') NOT NULL,
 state ENUM('reserved','completed','failed','rejected') NOT NULL,
 reserved_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 PRIMARY KEY(client_id,request_id), KEY ai_interp_quota(client_id,reserved_at,state),
 CONSTRAINT fk_ai_interp_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS ai_interpretation_steps (
 client_id INT UNSIGNED NOT NULL, request_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 payload_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 state ENUM('running','completed','failed') NOT NULL, attempts TINYINT UNSIGNED NOT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY(client_id,request_id,payload_hash), KEY ai_steps_running(client_id,state,updated_at),
 CONSTRAINT fk_ai_steps_request FOREIGN KEY(client_id,request_id) REFERENCES ai_interpretations(client_id,request_id) ON DELETE CASCADE
) ENGINE=InnoDB;
