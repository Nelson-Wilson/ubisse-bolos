-- ============================================================
-- UBISSE BOLOS - Sistema de Gestão de Confeitaria
-- Banco de Dados MySQL - Schema Completo
-- Versão: 1.0.0 | Arquitecto: Sénior
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
SET TIME_ZONE = '+02:00'; -- Moçambique (CAT)

CREATE DATABASE IF NOT EXISTS ubisse_bolos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ubisse_bolos;

-- ============================================================
-- TABELA: usuarios (Administradores/Funcionários)
-- ============================================================
CREATE TABLE usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome          VARCHAR(100)        NOT NULL,
    email         VARCHAR(150)        NOT NULL UNIQUE,
    senha         VARCHAR(255)        NOT NULL,
    perfil        ENUM('superadmin','admin','producao','atendimento') NOT NULL DEFAULT 'atendimento',
    avatar        VARCHAR(255)        NULL,
    telefone      VARCHAR(20)         NULL,
    ativo         TINYINT(1)          NOT NULL DEFAULT 1,
    ultimo_login  DATETIME            NULL,
    token_reset   VARCHAR(100)        NULL,
    token_expira  DATETIME            NULL,
    criado_em     TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_perfil (perfil),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB COMMENT='Usuários administradores do sistema';

-- ============================================================
-- TABELA: clientes
-- ============================================================
CREATE TABLE clientes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(100)        NOT NULL,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    senha           VARCHAR(255)        NOT NULL,
    telefone        VARCHAR(20)         NULL,
    nuit            VARCHAR(20)         NULL COMMENT 'Número Único de Identificação Tributária',
    data_nascimento DATE                NULL,
    genero          ENUM('M','F','outro') NULL,
    avatar          VARCHAR(255)        NULL,
    ativo           TINYINT(1)          NOT NULL DEFAULT 1,
    verificado      TINYINT(1)          NOT NULL DEFAULT 0,
    token_verif     VARCHAR(100)        NULL,
    token_reset     VARCHAR(100)        NULL,
    token_expira    DATETIME            NULL,
    ultimo_login    DATETIME            NULL,
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_ativo (ativo),
    INDEX idx_nome (nome)
) ENGINE=InnoDB COMMENT='Clientes do sistema';

-- ============================================================
-- TABELA: enderecos_clientes
-- ============================================================
CREATE TABLE enderecos_clientes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id  INT UNSIGNED        NOT NULL,
    apelido     VARCHAR(50)         NOT NULL DEFAULT 'Principal',
    endereco    VARCHAR(255)        NOT NULL,
    bairro      VARCHAR(100)        NULL,
    cidade      VARCHAR(100)        NOT NULL DEFAULT 'Maputo',
    provincia   VARCHAR(100)        NOT NULL DEFAULT 'Maputo',
    referencia  TEXT                NULL,
    principal   TINYINT(1)          NOT NULL DEFAULT 0,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    INDEX idx_cliente (cliente_id)
) ENGINE=InnoDB COMMENT='Endereços de entrega dos clientes';

-- ============================================================
-- TABELA: categorias
-- ============================================================
CREATE TABLE categorias (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100)        NOT NULL,
    slug        VARCHAR(120)        NOT NULL UNIQUE,
    descricao   TEXT                NULL,
    imagem      VARCHAR(255)        NULL,
    ordem       INT                 NOT NULL DEFAULT 0,
    ativo       TINYINT(1)          NOT NULL DEFAULT 1,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_ativo (ativo),
    INDEX idx_ordem (ordem)
) ENGINE=InnoDB COMMENT='Categorias de produtos';

-- ============================================================
-- TABELA: produtos
-- ============================================================
CREATE TABLE produtos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoria_id    INT UNSIGNED        NOT NULL,
    nome            VARCHAR(150)        NOT NULL,
    slug            VARCHAR(180)        NOT NULL UNIQUE,
    descricao       TEXT                NULL,
    descricao_curta VARCHAR(300)        NULL,
    preco           DECIMAL(10,2)       NOT NULL,
    preco_promo     DECIMAL(10,2)       NULL,
    custo           DECIMAL(10,2)       NULL COMMENT 'Custo de produção interno',
    imagem_principal VARCHAR(255)       NULL,
    peso_gramas     INT                 NULL COMMENT 'Peso em gramas',
    porcoes         INT                 NULL COMMENT 'Número de porções',
    tempo_preparo   INT                 NULL COMMENT 'Minutos de preparo',
    personalizavel  TINYINT(1)          NOT NULL DEFAULT 0,
    destaque        TINYINT(1)          NOT NULL DEFAULT 0,
    estoque         INT                 NOT NULL DEFAULT 0,
    estoque_minimo  INT                 NOT NULL DEFAULT 0,
    ativo           TINYINT(1)          NOT NULL DEFAULT 1,
    visualizacoes   INT UNSIGNED        NOT NULL DEFAULT 0,
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT,
    INDEX idx_categoria (categoria_id),
    INDEX idx_slug (slug),
    INDEX idx_ativo_destaque (ativo, destaque),
    INDEX idx_preco (preco),
    FULLTEXT idx_busca (nome, descricao, descricao_curta)
) ENGINE=InnoDB COMMENT='Produtos da confeitaria';

-- ============================================================
-- TABELA: produto_imagens
-- ============================================================
CREATE TABLE produto_imagens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produto_id  INT UNSIGNED        NOT NULL,
    caminho     VARCHAR(255)        NOT NULL,
    ordem       INT                 NOT NULL DEFAULT 0,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    INDEX idx_produto (produto_id)
) ENGINE=InnoDB COMMENT='Galeria de imagens dos produtos';

-- ============================================================
-- TABELA: opcoes_personalizacao (tipos de opção: sabor, cobertura...)
-- ============================================================
CREATE TABLE opcoes_personalizacao (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100)        NOT NULL,
    tipo        ENUM('selecao','texto','numero','checkbox') NOT NULL DEFAULT 'selecao',
    obrigatorio TINYINT(1)          NOT NULL DEFAULT 0,
    ordem       INT                 NOT NULL DEFAULT 0,
    ativo       TINYINT(1)          NOT NULL DEFAULT 1,
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB COMMENT='Tipos de opção de personalização';

-- ============================================================
-- TABELA: produto_opcoes (quais opções cada produto aceita)
-- ============================================================
CREATE TABLE produto_opcoes (
    produto_id  INT UNSIGNED        NOT NULL,
    opcao_id    INT UNSIGNED        NOT NULL,
    PRIMARY KEY (produto_id, opcao_id),
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    FOREIGN KEY (opcao_id)  REFERENCES opcoes_personalizacao(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABELA: valores_opcao (ex: Baunilha, Chocolate, Morango...)
-- ============================================================
CREATE TABLE valores_opcao (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    opcao_id    INT UNSIGNED        NOT NULL,
    valor       VARCHAR(100)        NOT NULL,
    preco_extra DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    ativo       TINYINT(1)          NOT NULL DEFAULT 1,
    FOREIGN KEY (opcao_id) REFERENCES opcoes_personalizacao(id) ON DELETE CASCADE,
    INDEX idx_opcao (opcao_id)
) ENGINE=InnoDB COMMENT='Valores disponíveis para cada opção';

-- ============================================================
-- TABELA: ingredientes
-- ============================================================
CREATE TABLE ingredientes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(150)        NOT NULL,
    unidade         ENUM('g','kg','ml','l','unidade','colher','xicara') NOT NULL DEFAULT 'g',
    estoque_atual   DECIMAL(10,3)       NOT NULL DEFAULT 0.000,
    estoque_minimo  DECIMAL(10,3)       NOT NULL DEFAULT 0.000,
    custo_unidade   DECIMAL(10,4)       NOT NULL DEFAULT 0.0000,
    fornecedor      VARCHAR(150)        NULL,
    ativo           TINYINT(1)          NOT NULL DEFAULT 1,
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nome (nome),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB COMMENT='Ingredientes do estoque';

-- ============================================================
-- TABELA: receitas
-- ============================================================
CREATE TABLE receitas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produto_id  INT UNSIGNED        NOT NULL UNIQUE,
    rendimento  INT                 NOT NULL DEFAULT 1 COMMENT 'Quantidade que a receita produz',
    instrucoes  TEXT                NULL,
    tempo_forno INT                 NULL COMMENT 'Minutos no forno',
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    INDEX idx_produto (produto_id)
) ENGINE=InnoDB COMMENT='Receitas vinculadas a produtos';

-- ============================================================
-- TABELA: receita_ingredientes
-- ============================================================
CREATE TABLE receita_ingredientes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receita_id      INT UNSIGNED        NOT NULL,
    ingrediente_id  INT UNSIGNED        NOT NULL,
    quantidade      DECIMAL(10,3)       NOT NULL,
    FOREIGN KEY (receita_id)     REFERENCES receitas(id) ON DELETE CASCADE,
    FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_receita_ingr (receita_id, ingrediente_id),
    INDEX idx_receita (receita_id)
) ENGINE=InnoDB COMMENT='Ingredientes de cada receita';

-- ============================================================
-- TABELA: movimentacoes_estoque
-- ============================================================
CREATE TABLE movimentacoes_estoque (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ingrediente_id  INT UNSIGNED        NOT NULL,
    tipo            ENUM('entrada','saida','ajuste') NOT NULL,
    quantidade      DECIMAL(10,3)       NOT NULL,
    motivo          VARCHAR(255)        NULL,
    pedido_id       INT UNSIGNED        NULL,
    usuario_id      INT UNSIGNED        NULL,
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id) ON DELETE RESTRICT,
    INDEX idx_ingrediente (ingrediente_id),
    INDEX idx_tipo (tipo),
    INDEX idx_data (criado_em)
) ENGINE=InnoDB COMMENT='Histórico de movimentações do estoque';

-- ============================================================
-- TABELA: pedidos
-- ============================================================
CREATE TABLE pedidos (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero              VARCHAR(20)         NOT NULL UNIQUE COMMENT 'UBB-2024-000001',
    cliente_id          INT UNSIGNED        NOT NULL,
    endereco_id         INT UNSIGNED        NULL,
    status              ENUM('aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue','cancelado') NOT NULL DEFAULT 'aguardando_pagamento',
    tipo_entrega        ENUM('retirada','entrega') NOT NULL DEFAULT 'retirada',
    subtotal            DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    desconto            DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    taxa_entrega        DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    total               DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    metodo_pagamento    ENUM('mpesa','emola','transferencia','dinheiro','cartao') NULL,
    data_entrega        DATE                NULL COMMENT 'Data desejada de entrega',
    hora_entrega        TIME                NULL,
    observacoes         TEXT                NULL,
    observacoes_admin   TEXT                NULL,
    coupon_id           INT UNSIGNED        NULL,
    usuario_id          INT UNSIGNED        NULL COMMENT 'Admin que atendeu',
    criado_em           TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id)  REFERENCES clientes(id) ON DELETE RESTRICT,
    FOREIGN KEY (endereco_id) REFERENCES enderecos_clientes(id) ON DELETE SET NULL,
    INDEX idx_numero (numero),
    INDEX idx_cliente (cliente_id),
    INDEX idx_status (status),
    INDEX idx_data_entrega (data_entrega),
    INDEX idx_criado_em (criado_em)
) ENGINE=InnoDB COMMENT='Pedidos dos clientes';

-- ============================================================
-- TABELA: pedido_itens
-- ============================================================
CREATE TABLE pedido_itens (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT UNSIGNED        NOT NULL,
    produto_id      INT UNSIGNED        NOT NULL,
    quantidade      INT                 NOT NULL DEFAULT 1,
    preco_unitario  DECIMAL(10,2)       NOT NULL,
    preco_total     DECIMAL(10,2)       NOT NULL,
    personalizacoes JSON                NULL COMMENT 'JSON com as personalizações escolhidas',
    observacao      TEXT                NULL,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE RESTRICT,
    INDEX idx_pedido (pedido_id),
    INDEX idx_produto (produto_id)
) ENGINE=InnoDB COMMENT='Itens de cada pedido';

-- ============================================================
-- TABELA: comprovativos_pagamento
-- ============================================================
CREATE TABLE comprovativos_pagamento (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT UNSIGNED        NOT NULL,
    arquivo         VARCHAR(255)        NOT NULL,
    tipo_arquivo    VARCHAR(50)         NULL,
    tamanho_bytes   INT                 NULL,
    status          ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'pendente',
    observacao      TEXT                NULL,
    verificado_por  INT UNSIGNED        NULL,
    verificado_em   DATETIME            NULL,
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id)      REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (verificado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_pedido (pedido_id),
    INDEX idx_status (status)
) ENGINE=InnoDB COMMENT='Comprovativos de pagamento enviados pelos clientes';

-- ============================================================
-- TABELA: historico_status_pedidos
-- ============================================================
CREATE TABLE historico_status_pedidos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id   INT UNSIGNED        NOT NULL,
    status_de   VARCHAR(50)         NULL,
    status_para VARCHAR(50)         NOT NULL,
    observacao  TEXT                NULL,
    usuario_id  INT UNSIGNED        NULL,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_pedido (pedido_id)
) ENGINE=InnoDB COMMENT='Histórico de mudanças de status dos pedidos';

-- ============================================================
-- TABELA: agenda_producao
-- ============================================================
CREATE TABLE agenda_producao (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT UNSIGNED        NULL,
    pedido_item_id  INT UNSIGNED        NULL,
    titulo          VARCHAR(200)        NOT NULL,
    descricao       TEXT                NULL,
    data_inicio     DATETIME            NOT NULL,
    data_fim        DATETIME            NOT NULL,
    status          ENUM('agendado','em_andamento','concluido','cancelado') NOT NULL DEFAULT 'agendado',
    responsavel_id  INT UNSIGNED        NULL,
    prioridade      ENUM('baixa','media','alta','urgente') NOT NULL DEFAULT 'media',
    cor             VARCHAR(7)          NOT NULL DEFAULT '#E91E8C',
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id)      REFERENCES pedidos(id) ON DELETE SET NULL,
    FOREIGN KEY (pedido_item_id) REFERENCES pedido_itens(id) ON DELETE SET NULL,
    FOREIGN KEY (responsavel_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_data (data_inicio, data_fim),
    INDEX idx_status (status),
    INDEX idx_responsavel (responsavel_id)
) ENGINE=InnoDB COMMENT='Agenda de produção da confeitaria';

-- ============================================================
-- TABELA: coupons
-- ============================================================
CREATE TABLE coupons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo          VARCHAR(50)         NOT NULL UNIQUE,
    tipo            ENUM('percentual','fixo') NOT NULL DEFAULT 'percentual',
    valor           DECIMAL(10,2)       NOT NULL,
    minimo_pedido   DECIMAL(10,2)       NOT NULL DEFAULT 0.00,
    limite_uso      INT                 NULL,
    usos            INT                 NOT NULL DEFAULT 0,
    valido_de       DATE                NULL,
    valido_ate      DATE                NULL,
    ativo           TINYINT(1)          NOT NULL DEFAULT 1,
    criado_em       TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_codigo (codigo),
    INDEX idx_ativo (ativo)
) ENGINE=InnoDB COMMENT='Cupons de desconto';

-- ============================================================
-- TABELA: avaliacoes
-- ============================================================
CREATE TABLE avaliacoes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produto_id  INT UNSIGNED        NOT NULL,
    cliente_id  INT UNSIGNED        NOT NULL,
    pedido_id   INT UNSIGNED        NULL,
    nota        TINYINT             NOT NULL CHECK (nota BETWEEN 1 AND 5),
    comentario  TEXT                NULL,
    aprovado    TINYINT(1)          NOT NULL DEFAULT 0,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE SET NULL,
    UNIQUE KEY uq_avaliacao (produto_id, cliente_id, pedido_id),
    INDEX idx_produto (produto_id),
    INDEX idx_aprovado (aprovado)
) ENGINE=InnoDB COMMENT='Avaliações de produtos pelos clientes';

-- ============================================================
-- TABELA: configuracoes
-- ============================================================
CREATE TABLE configuracoes (
    chave       VARCHAR(100)        NOT NULL PRIMARY KEY,
    valor       TEXT                NULL,
    descricao   VARCHAR(255)        NULL,
    tipo        ENUM('texto','numero','boolean','json') NOT NULL DEFAULT 'texto',
    atualizado_em TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB COMMENT='Configurações gerais do sistema';

-- ============================================================
-- TABELA: notificacoes
-- ============================================================
CREATE TABLE notificacoes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo        VARCHAR(50)         NOT NULL,
    titulo      VARCHAR(200)        NOT NULL,
    mensagem    TEXT                NOT NULL,
    referencia_tipo VARCHAR(50)     NULL,
    referencia_id   INT UNSIGNED    NULL,
    lida        TINYINT(1)          NOT NULL DEFAULT 0,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lida (lida),
    INDEX idx_criado (criado_em)
) ENGINE=InnoDB COMMENT='Notificações internas do sistema';

-- ============================================================
-- TABELA: logs_sistema
-- ============================================================
CREATE TABLE logs_sistema (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nivel       ENUM('info','warning','error','critical') NOT NULL DEFAULT 'info',
    canal       VARCHAR(50)         NOT NULL DEFAULT 'app',
    mensagem    TEXT                NOT NULL,
    contexto    JSON                NULL,
    ip          VARCHAR(45)         NULL,
    usuario_id  INT UNSIGNED        NULL,
    criado_em   TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nivel (nivel),
    INDEX idx_canal (canal),
    INDEX idx_data (criado_em)
) ENGINE=InnoDB COMMENT='Logs do sistema';

-- ============================================================
-- FOREIGN KEYS EXTRAS
-- ============================================================
ALTER TABLE movimentacoes_estoque
    ADD CONSTRAINT fk_mov_pedido  FOREIGN KEY (pedido_id)  REFERENCES pedidos(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL;

ALTER TABLE pedidos
    ADD CONSTRAINT fk_ped_coupon  FOREIGN KEY (coupon_id)  REFERENCES coupons(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_ped_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
