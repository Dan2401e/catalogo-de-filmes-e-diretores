ALTER TABLE usuarios
  ADD COLUMN email VARCHAR(254) DEFAULT NULL AFTER usuario,
  ADD UNIQUE INDEX uq_usuarios_email (email);

DELETE FROM usuarios
WHERE usuario = 'admin'
  AND senha = '$2y$12$i/JB3JCFD3xrYSGb62jTouTiwlLKNe6Y0FoEO7NpkStnSmpdWGBSS';

CREATE TABLE IF NOT EXISTS auth_login_attempts (
  identity_hash CHAR(64) NOT NULL PRIMARY KEY,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME DEFAULT NULL,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_remember_tokens (
  selector CHAR(32) NOT NULL PRIMARY KEY,
  validator_hash CHAR(64) NOT NULL,
  user_id INT NOT NULL,
  expires_at DATETIME NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_remember_usuario
    FOREIGN KEY (user_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_remember_usuario (user_id),
  INDEX idx_remember_expira (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_password_resets (
  selector CHAR(32) NOT NULL PRIMARY KEY,
  token_hash CHAR(64) NOT NULL,
  user_id INT NOT NULL,
  expires_at DATETIME NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_password_reset_usuario
    FOREIGN KEY (user_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_password_reset_usuario (user_id),
  INDEX idx_password_reset_expira (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
