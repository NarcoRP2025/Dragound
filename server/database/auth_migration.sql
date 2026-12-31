-- Migration de autenticacion web independiente para db_clone.
-- No elimina ni modifica el progreso de los usuarios existentes.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS email VARCHAR(190) NULL,
    ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS account_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT(10) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_user_id (user_id),
    KEY idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
