-- ============================================================
-- UBISSE BOLOS - MIGRAÇÃO v4.0
-- Histórico completo de pedidos, Backups, Auditoria de Uploads,
-- Galeria ilimitada de imagens de produtos
-- Idempotente: pode ser executado mais de uma vez sem erro.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
USE ubisse_bolos;

-- ============================================================
-- TABELA: pedido_historico
-- Histórico imutável e completo de status (nunca é sobrescrito/apagado).
-- Convive com a tabela legada `historico_status_pedidos` (dual-write),
-- que continua a ser usada pela timeline visual já existente.
-- ============================================================
CREATE TABLE IF NOT EXISTS pedido_historico (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT UNSIGNED NOT NULL,
    status_anterior VARCHAR(50)  NULL,
    novo_status     VARCHAR(50)  NOT NULL,
    observacao      TEXT         NULL,
    usuario_id      INT UNSIGNED NULL,
    ip              VARCHAR(45)  NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_pedido (pedido_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB COMMENT='Histórico imutável e completo de status dos pedidos (auditoria)';

-- ============================================================
-- TABELA: backups
-- ============================================================
CREATE TABLE IF NOT EXISTS backups (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    arquivo     VARCHAR(255) NOT NULL,
    tipo        ENUM('manual','automatico_diario','automatico_semanal') NOT NULL DEFAULT 'manual',
    tamanho     BIGINT UNSIGNED NULL COMMENT 'Tamanho em bytes',
    status      ENUM('em_andamento','concluido','falhou') NOT NULL DEFAULT 'em_andamento',
    erro        TEXT NULL,
    usuario_id  INT UNSIGNED NULL COMMENT 'NULL quando gerado via cron',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_tipo (tipo),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB COMMENT='Histórico de backups gerados pelo sistema';

-- ============================================================
-- TABELA: uploads_log
-- Auditoria de todos os uploads realizados (produtos, comprovativos, perfil, categorias)
-- ============================================================
CREATE TABLE IF NOT EXISTS uploads_log (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    contexto     VARCHAR(50)  NOT NULL COMMENT 'produtos | comprovativos | avatars | categorias',
    arquivo      VARCHAR(255) NOT NULL,
    nome_original VARCHAR(255) NULL,
    mime_detectado VARCHAR(100) NULL,
    tamanho      INT UNSIGNED NULL,
    usuario_tipo ENUM('admin','cliente','sistema') NOT NULL DEFAULT 'sistema',
    usuario_id   INT UNSIGNED NULL,
    ip           VARCHAR(45)  NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contexto (contexto),
    INDEX idx_usuario (usuario_tipo, usuario_id)
) ENGINE=InnoDB COMMENT='Log de auditoria de uploads de arquivos';

-- ============================================================
-- EXPANSÃO: produto_imagens — galeria ilimitada com imagem principal e título
-- ============================================================
SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produto_imagens' AND COLUMN_NAME='titulo');
SET @s := IF(@c=0, 'ALTER TABLE produto_imagens ADD COLUMN titulo VARCHAR(150) NULL AFTER caminho', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produto_imagens' AND COLUMN_NAME='principal');
SET @s := IF(@c=0, 'ALTER TABLE produto_imagens ADD COLUMN principal TINYINT(1) NOT NULL DEFAULT 0 AFTER ordem', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- EXPANSÃO: status do pedido — adicionar 'reembolsado' ao ciclo de vida
-- ============================================================
SET @enum_atual := (SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pedidos' AND COLUMN_NAME='status');
SET @precisa_alterar := (@enum_atual NOT LIKE '%reembolsado%');
SET @s := IF(@precisa_alterar,
    "ALTER TABLE pedidos MODIFY COLUMN status ENUM('aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue','cancelado','reembolsado') NOT NULL DEFAULT 'aguardando_pagamento'",
    'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- Configurações de Backup e Uploads
-- ============================================================
INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT * FROM (SELECT 'backup_max_armazenados' AS chave, '14' AS valor, 'Quantidade máxima de backups mantidos (os mais antigos são apagados automaticamente)' AS descricao, 'numero' AS tipo) t
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave='backup_max_armazenados');

INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT * FROM (SELECT 'backup_pasta_destino' AS chave, 'storage/backups' AS valor, 'Pasta (relativa à raiz do projeto) onde os backups são armazenados' AS descricao, 'texto' AS tipo) t
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave='backup_pasta_destino');

INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT * FROM (SELECT 'backup_compressao_zip' AS chave, '1' AS valor, 'Se 1, o backup .sql é comprimido em .zip' AS descricao, 'booleano' AS tipo) t
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave='backup_compressao_zip');

SET FOREIGN_KEY_CHECKS = 1;
