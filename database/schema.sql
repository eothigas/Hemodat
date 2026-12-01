-- =============================================================
-- Hemodat - Schema completo (instalação nova)
--   mysql -u root -p < database/schema.sql
-- Bancos existentes: aplique os arquivos de database/migrations/ em ordem.
-- =============================================================

CREATE DATABASE IF NOT EXISTS efegduik_gphemodat
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE efegduik_gphemodat;

-- ─── Usuários ────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS usuarios (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    nome       VARCHAR(50)     NOT NULL,
    email      VARCHAR(255)    NOT NULL,
    senha      VARCHAR(255)    NOT NULL,
    criado_em  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    role       ENUM('admin','operador') NOT NULL DEFAULT 'operador',
    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Estoque de bolsas (FIFO por data de validade) ───────────────────────────
CREATE TABLE IF NOT EXISTS bolsas_sangue (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    tipo_sanguineo  VARCHAR(5)      NOT NULL,
    quantidade      DECIMAL(10,2)   NOT NULL,
    data_coleta     DATE            NOT NULL,
    data_validade   DATE            NOT NULL,
    criado_em       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tipo (tipo_sanguineo),
    KEY idx_validade (data_validade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Log de entradas ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS entradas_log (
    id              INT             NOT NULL AUTO_INCREMENT,
    email           VARCHAR(255)    NULL,
    tipo_sanguineo  VARCHAR(5)      NOT NULL,
    quantidade      DECIMAL(10,2)   NOT NULL,
    data_coleta     DATE            NOT NULL,
    data_validade   DATE            NOT NULL,
    criado_em       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_entradas_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Saídas (uso ou descarte de vencidas) ────────────────────────────────────
CREATE TABLE IF NOT EXISTS saida_bolsas_sangue (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    email           VARCHAR(255)    NOT NULL,
    tipo_sanguineo  VARCHAR(5)      NOT NULL,
    quantidade      DECIMAL(10,2)   NOT NULL,
    data_saida      DATE            NOT NULL,
    motivo          ENUM('uso','descarte') NOT NULL DEFAULT 'uso',
    criado_em       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email (email),
    KEY idx_tipo (tipo_sanguineo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Estoque mínimo por tipo (alerta no dashboard) ───────────────────────────
CREATE TABLE IF NOT EXISTS estoque_minimo (
    tipo_sanguineo  VARCHAR(5)      NOT NULL,
    minimo_litros   DECIMAL(10,2)   NOT NULL DEFAULT 2.00,
    PRIMARY KEY (tipo_sanguineo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO estoque_minimo (tipo_sanguineo, minimo_litros) VALUES
    ('A+', 2.00), ('A-', 2.00), ('B+', 2.00), ('B-', 2.00),
    ('AB+', 2.00), ('AB-', 2.00), ('O+', 2.00), ('O-', 2.00);

-- ─── Recuperação de senha (TTL definido em config.php) ───────────────────────
CREATE TABLE IF NOT EXISTS recuperar_senha (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    usuario    VARCHAR(50)     NOT NULL,
    email      VARCHAR(255)    NOT NULL,
    codigo     VARCHAR(8)      NOT NULL,
    criado_em  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Primeiro admin ──────────────────────────────────────────────────────────
-- Gere o hash com: php -r "echo password_hash('SuaSenhaForte!', PASSWORD_DEFAULT);"
-- INSERT INTO usuarios (nome, email, senha, role) VALUES ('Admin', 'admin@exemplo.com', '<hash>', 'admin');
