-- ============================================================
-- UBISSE BOLOS - MIGRAÇÃO v3.0 (Produção Enterprise)
-- Bloqueio de contas, Favoritos, Reembolsos, Fidelização, Índices de performance
-- Idempotente: pode ser executado mais de uma vez sem erro.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
USE ubisse_bolos;

-- ============================================================
-- BLOQUEIO TEMPORÁRIO DE CONTAS (brute force)
-- ============================================================
SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='tentativas_login');
SET @s := IF(@c=0, 'ALTER TABLE usuarios ADD COLUMN tentativas_login TINYINT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='usuarios' AND COLUMN_NAME='bloqueado_ate');
SET @s := IF(@c=0, 'ALTER TABLE usuarios ADD COLUMN bloqueado_ate DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clientes' AND COLUMN_NAME='tentativas_login');
SET @s := IF(@c=0, 'ALTER TABLE clientes ADD COLUMN tentativas_login TINYINT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clientes' AND COLUMN_NAME='bloqueado_ate');
SET @s := IF(@c=0, 'ALTER TABLE clientes ADD COLUMN bloqueado_ate DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- TABELA: favoritos
-- ============================================================
CREATE TABLE IF NOT EXISTS favoritos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id  INT UNSIGNED NOT NULL,
    produto_id  INT UNSIGNED NOT NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cliente_produto (cliente_id, produto_id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    INDEX idx_cliente (cliente_id)
) ENGINE=InnoDB COMMENT='Produtos favoritos dos clientes';

-- ============================================================
-- TABELA: reembolsos
-- ============================================================
CREATE TABLE IF NOT EXISTS reembolsos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT UNSIGNED NOT NULL,
    valor           DECIMAL(10,2) NOT NULL,
    motivo          TEXT NULL,
    status          ENUM('pendente','aprovado','rejeitado','processado') NOT NULL DEFAULT 'pendente',
    metodo          ENUM('mpesa','emola','transferencia','dinheiro','cartao') NULL,
    referencia_pagamento VARCHAR(100) NULL,
    usuario_id      INT UNSIGNED NULL COMMENT 'Admin que processou',
    criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processado_em   TIMESTAMP NULL,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_pedido (pedido_id),
    INDEX idx_status (status)
) ENGINE=InnoDB COMMENT='Reembolsos de pedidos cancelados/pagos indevidamente';

-- ============================================================
-- TABELA: fidelidade_pontos (programa de fidelização simples)
-- ============================================================
CREATE TABLE IF NOT EXISTS fidelidade_pontos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id  INT UNSIGNED NOT NULL,
    pedido_id   INT UNSIGNED NULL,
    pontos      INT NOT NULL COMMENT 'Positivo=ganho, negativo=resgate',
    tipo        ENUM('ganho','resgate','ajuste') NOT NULL DEFAULT 'ganho',
    descricao   VARCHAR(255) NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE SET NULL,
    INDEX idx_cliente (cliente_id)
) ENGINE=InnoDB COMMENT='Pontos de fidelização — 1 ponto por cada 10 MZN gastos';

-- ============================================================
-- ÍNDICES ADICIONAIS DE PERFORMANCE
-- (Compostos para consultas frequentes do dashboard e listagens)
-- ============================================================
SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pedidos' AND INDEX_NAME='idx_status_data');
SET @s := IF(@c=0, 'CREATE INDEX idx_status_data ON pedidos (status, data_entrega)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pedidos' AND INDEX_NAME='idx_criado_status');
SET @s := IF(@c=0, 'CREATE INDEX idx_criado_status ON pedidos (criado_em, status)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pedido_itens' AND INDEX_NAME='idx_produto_qtd');
SET @s := IF(@c=0, 'CREATE INDEX idx_produto_qtd ON pedido_itens (produto_id, quantidade)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='movimentacoes_estoque' AND INDEX_NAME='idx_ingrediente_data');
SET @s := IF(@c=0, 'CREATE INDEX idx_ingrediente_data ON movimentacoes_estoque (ingrediente_id, criado_em)', 'SELECT 1');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Configurações novas necessárias ao programa de fidelização e e-mails automáticos
INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT * FROM (SELECT 'fidelidade_pontos_por_mzn' AS chave, '0.1' AS valor, 'Pontos de fidelidade ganhos por cada 1 MZN gasto' AS descricao, 'numero' AS tipo) t
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave='fidelidade_pontos_por_mzn');

INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT * FROM (SELECT 'max_tentativas_login' AS chave, '5' AS valor, 'Número de tentativas de login antes do bloqueio temporário da conta' AS descricao, 'numero' AS tipo) t
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave='max_tentativas_login');

INSERT INTO configuracoes (chave, valor, descricao, tipo)
SELECT * FROM (SELECT 'tempo_bloqueio_login_min' AS chave, '15' AS valor, 'Minutos de bloqueio da conta após exceder tentativas de login' AS descricao, 'numero' AS tipo) t
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave='tempo_bloqueio_login_min');

SET FOREIGN_KEY_CHECKS = 1;
