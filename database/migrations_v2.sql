-- ============================================================
-- UBISSE BOLOS - MIGRAÇÃO v2.0
-- Capacidade Produtiva, Auditoria estendida, Notificações de Timeline
-- Execute DEPOIS do schema.sql + seeds.sql originais.
-- Idempotente: pode ser executado mais de uma vez sem erro.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
USE ubisse_bolos;

-- ============================================================
-- TABELA: capacidade_producao
-- Define quantos itens a confeitaria consegue produzir por dia
-- ============================================================
CREATE TABLE IF NOT EXISTS capacidade_producao (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    data                 DATE                NOT NULL,
    quantidade_maxima    INT UNSIGNED        NOT NULL DEFAULT 0,
    quantidade_reservada INT UNSIGNED        NOT NULL DEFAULT 0,
    ativo                TINYINT(1)          NOT NULL DEFAULT 1,
    criado_em            TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em        TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_data (data),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB COMMENT='Capacidade de produção diária da confeitaria';

-- Capacidade padrão de configuração (usada quando não há registo específico para o dia)
INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT 'capacidade_padrao_dia', '50', 'Quantidade máxima de itens produzíveis por dia quando não configurado especificamente', 'numero'
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave = 'capacidade_padrao_dia');

-- ============================================================
-- AJUSTE: logs_sistema -> adicionar colunas pedidas na especificação
-- (acao, modulo, descricao) mantendo compatibilidade com colunas existentes
-- ============================================================
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'logs_sistema' AND COLUMN_NAME = 'acao');
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE logs_sistema ADD COLUMN acao VARCHAR(100) NULL AFTER usuario_id',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'logs_sistema' AND COLUMN_NAME = 'modulo');
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE logs_sistema ADD COLUMN modulo VARCHAR(100) NULL AFTER acao',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'logs_sistema' AND COLUMN_NAME = 'descricao');
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE logs_sistema ADD COLUMN descricao TEXT NULL AFTER modulo',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE INDEX IF NOT EXISTS idx_log_modulo ON logs_sistema (modulo);
CREATE INDEX IF NOT EXISTS idx_log_acao   ON logs_sistema (acao);

-- ============================================================
-- AJUSTE: usuarios / clientes -> garantir reutilização segura do token
-- (já existem token_reset/token_expira; adicionamos flag de uso único)
-- ============================================================
SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'token_usado');
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE usuarios ADD COLUMN token_usado TINYINT(1) NOT NULL DEFAULT 0 AFTER token_expira',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'token_usado');
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE clientes ADD COLUMN token_usado TINYINT(1) NOT NULL DEFAULT 0 AFTER token_expira',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- TABELA: rate_limit_tentativas (rate limiting persistente, sobrevive a logout/sessão)
-- ============================================================
CREATE TABLE IF NOT EXISTS rate_limit_tentativas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chave       VARCHAR(150)        NOT NULL,
    ip          VARCHAR(45)         NOT NULL,
    tentativas  INT UNSIGNED        NOT NULL DEFAULT 1,
    reset_em    DATETIME            NOT NULL,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_chave_ip (chave, ip),
    INDEX idx_reset (reset_em)
) ENGINE=InnoDB COMMENT='Rate limiting persistente por IP/ação';

SET FOREIGN_KEY_CHECKS = 1;
