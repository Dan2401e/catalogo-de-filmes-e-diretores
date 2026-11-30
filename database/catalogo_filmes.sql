CREATE DATABASE IF NOT EXISTS catalogo_filmes
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE catalogo_filmes;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(254) DEFAULT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS diretores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  nacionalidade VARCHAR(60) DEFAULT NULL,
  data_nascimento DATE DEFAULT NULL,
  biografia TEXT DEFAULT NULL,
  foto VARCHAR(255) DEFAULT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS filmes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  diretor_id INT NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  ano YEAR NOT NULL,
  genero VARCHAR(60) NOT NULL,
  sinopse TEXT DEFAULT NULL,
  trailer_link VARCHAR(500) DEFAULT NULL,
  capa VARCHAR(255) DEFAULT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_filmes_diretores
    FOREIGN KEY (diretor_id) REFERENCES diretores(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_filmes_titulo (titulo),
  INDEX idx_filmes_diretor (diretor_id),
  INDEX idx_filmes_genero (genero),
  INDEX idx_filmes_ano (ano),
  INDEX idx_filmes_genero_ano (genero, ano)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favoritos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  tmdb_movie_id INT NOT NULL,
  titulo VARCHAR(150) NOT NULL,
  poster_path VARCHAR(255) DEFAULT NULL,
  ano SMALLINT DEFAULT NULL,
  nota DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  generos VARCHAR(500) NOT NULL DEFAULT '',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_favoritos_usuario_filme UNIQUE (usuario_id, tmdb_movie_id),
  CONSTRAINT fk_favoritos_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_favoritos_usuario (usuario_id),
  INDEX idx_favoritos_filme (tmdb_movie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tmdb_cache (
  cache_key VARCHAR(191) PRIMARY KEY,
  conteudo MEDIUMTEXT NOT NULL,
  expira_em DATETIME NOT NULL,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tmdb_cache_expira (expira_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  provider VARCHAR(20) NOT NULL,
  provider_user_id VARCHAR(191) COLLATE utf8mb4_bin NOT NULL,
  email VARCHAR(254) DEFAULT NULL,
  display_name VARCHAR(120) DEFAULT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_oauth_provider_identity UNIQUE (provider, provider_user_id),
  CONSTRAINT fk_oauth_accounts_usuario
    FOREIGN KEY (user_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_oauth_accounts_usuario (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
