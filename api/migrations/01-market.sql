CREATE TABLE market_access (
 client_id BIGINT UNSIGNED PRIMARY KEY, community_enabled TINYINT NOT NULL DEFAULT 0,
 editorial TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE market_publications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, client_id BIGINT UNSIGNED NULL,
 kind VARCHAR(16) NOT NULL, title VARCHAR(255) NOT NULL, author_label VARCHAR(255) NOT NULL,
 audience ENUM('official','community','restricted') NOT NULL, status ENUM('published','withdrawn') NOT NULL,
 current_version INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX market_catalog (status,audience,kind,id), INDEX market_owner (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE market_versions (
 publication_id BIGINT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL, payload JSON NOT NULL,
 PRIMARY KEY(publication_id,version), CONSTRAINT market_version_pub FOREIGN KEY(publication_id) REFERENCES market_publications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE market_recipients (
 publication_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(publication_id,client_id), INDEX market_recipient (client_id),
 CONSTRAINT market_recipient_pub FOREIGN KEY(publication_id) REFERENCES market_publications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE market_imports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, client_id BIGINT UNSIGNED NOT NULL,
 publication_id BIGINT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL, author_label VARCHAR(255) NOT NULL,
 request_key CHAR(36) NOT NULL, status ENUM('draft','imported') NOT NULL, resolution JSON NOT NULL, result JSON NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY market_request(client_id,request_key), INDEX market_import_owner(client_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE market_audit (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, client_id BIGINT UNSIGNED NULL,
 actor_id BIGINT UNSIGNED NOT NULL, publication_id BIGINT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL,
 action VARCHAR(24) NOT NULL, occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX market_audit_owner(client_id), INDEX market_audit_pub(publication_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
