-- ============================================================
-- UBISSE BOLOS - Dados de Exemplo para Testes
-- ============================================================

USE ubisse_bolos;

-- ============================================================
-- USUÁRIOS ADMINISTRADORES (senha: Admin@123)
-- ============================================================
INSERT INTO usuarios (nome, email, senha, perfil, telefone) VALUES
('Super Admin', 'admin@ubissebolos.co.mz', '$2y$12$LKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', 'superadmin', '+258 84 000 0001'),
('Maria Ubisse', 'maria@ubissebolos.co.mz', '$2y$12$LKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', 'admin', '+258 84 000 0002'),
('João Produção', 'producao@ubissebolos.co.mz', '$2y$12$LKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', 'producao', '+258 84 000 0003'),
('Ana Atendimento', 'atendimento@ubissebolos.co.mz', '$2y$12$LKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', 'atendimento', '+258 84 000 0004');

-- ============================================================
-- CLIENTES (senha: Cliente@123)
-- ============================================================
INSERT INTO clientes (nome, email, senha, telefone, verificado) VALUES
('Fátima Machava', 'fatima@email.co.mz', '$2y$12$FKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', '+258 82 111 2222', 1),
('Carlos Mondlane', 'carlos@email.co.mz', '$2y$12$FKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', '+258 84 333 4444', 1),
('Sofia Nhantumbo', 'sofia@email.co.mz', '$2y$12$FKprCFsO9aRbXJjUfLa4xOeD5sXJkNY6VL.J9R7hXcE2y8zWm8PgK', '+258 85 555 6666', 1);

INSERT INTO enderecos_clientes (cliente_id, apelido, endereco, bairro, cidade, principal) VALUES
(1, 'Casa', 'Av. Eduardo Mondlane, 123', 'Sommerchield', 'Maputo', 1),
(2, 'Trabalho', 'Av. 25 de Setembro, 456', 'Central', 'Maputo', 1),
(3, 'Casa', 'Rua da Resistência, 789', 'Polana', 'Maputo', 1);

-- ============================================================
-- CATEGORIAS
-- ============================================================
INSERT INTO categorias (nome, slug, descricao, ordem, ativo) VALUES
('Bolos de Aniversário', 'bolos-aniversario', 'Bolos decorados para celebrações especiais', 1, 1),
('Bolos de Casamento', 'bolos-casamento', 'Bolos elegantes para o dia mais especial', 2, 1),
('Cupcakes', 'cupcakes', 'Minibolos irresistíveis para qualquer ocasião', 3, 1),
('Tortas e Doces', 'tortas-doces', 'Tortas deliciosas e docinhos sortidos', 4, 1),
('Pão de Mel', 'pao-de-mel', 'Tradicionais pães de mel com cobertura de chocolate', 5, 1),
('Kits Festa', 'kits-festa', 'Kits completos para sua festa', 6, 1);

-- ============================================================
-- OPÇÕES DE PERSONALIZAÇÃO
-- ============================================================
INSERT INTO opcoes_personalizacao (nome, tipo, obrigatorio, ordem) VALUES
('Sabor da Massa', 'selecao', 1, 1),
('Sabor do Recheio', 'selecao', 1, 2),
('Tipo de Cobertura', 'selecao', 1, 3),
('Cor da Cobertura', 'selecao', 0, 4),
('Mensagem no Bolo', 'texto', 0, 5),
('Decoração Especial', 'selecao', 0, 6),
('Número de Andares', 'numero', 0, 7);

INSERT INTO valores_opcao (opcao_id, valor, preco_extra) VALUES
-- Sabor da Massa
(1, 'Baunilha', 0.00),
(1, 'Chocolate', 0.00),
(1, 'Red Velvet', 150.00),
(1, 'Limão', 0.00),
(1, 'Laranja', 0.00),
-- Sabor do Recheio
(2, 'Brigadeiro', 0.00),
(2, 'Morango com Chantilly', 100.00),
(2, 'Doce de Leite', 50.00),
(2, 'Ninho com Nutella', 200.00),
(2, 'Maracujá', 0.00),
-- Tipo de Cobertura
(3, 'Chantilly', 0.00),
(3, 'Pasta Americana', 200.00),
(3, 'Ganache de Chocolate', 150.00),
(3, 'Buttercream', 100.00),
-- Decoração Especial
(6, 'Flores em Açúcar', 300.00),
(6, 'Personagem Temático', 500.00),
(6, 'Fotografias Comestíveis', 400.00),
(6, 'Sprinkles Coloridos', 50.00);

-- ============================================================
-- PRODUTOS
-- ============================================================
INSERT INTO produtos (categoria_id, nome, slug, descricao, descricao_curta, preco, custo, peso_gramas, porcoes, tempo_preparo, personalizavel, destaque, estoque, estoque_minimo, ativo) VALUES
(1, 'Bolo de Aniversário Clássico', 'bolo-aniversario-classico', 'uploads/produtos/bolo-aniversario-classico.jpg',
 'Nosso bolo clássico de aniversário feito com os melhores ingredientes. Massa fofinha, recheio cremoso e cobertura perfeita para celebrar momentos únicos.',
 'Bolo fofinho com recheio e cobertura à sua escolha', 850.00, 280.00, 1500, 15, 180, 1, 1, 10, 2, 1),

(1, 'Bolo Temático Infantil', 'bolo-tematico-infantil',
 'Bolo temático personalizado para festas infantis. Escolha o personagem favorito do seu filho e nós criamos uma obra de arte comestível!',
 'Personalizado com o tema favorito do seu filho', 1200.00, 400.00, 2000, 20, 240, 1, 1, 5, 1, 1),

(2, 'Bolo de Casamento 2 Andares', 'bolo-casamento-2-andares',
 'Elegante bolo de casamento de 2 andares, coberto com pasta americana premium. Uma peça central deslumbrante para o seu grande dia.',
 'Elegante e sofisticado para o dia mais especial', 3500.00, 1200.00, 4000, 50, 360, 1, 1, 2, 0, 1),

(3, 'Cupcake Gourmet - Caixa 12', 'cupcake-gourmet-caixa-12',
 'Box com 12 cupcakes gourmet selecionados, com coberturas variadas e decorações irresistíveis. Perfeito para presentear!',
 'Caixa com 12 cupcakes decorados artesanalmente', 450.00, 140.00, 800, 12, 90, 1, 1, 20, 5, 1),

(4, 'Torta de Morango Premium', 'torta-morango-premium',
 'Torta de morango com massa crocante, creme pâtissier e morangos frescos selecionados. Uma sobremesa clássica e deliciosa.',
 'Massa crocante com morangos frescos', 620.00, 200.00, 1200, 12, 120, 0, 0, 8, 2, 1),

(5, 'Pão de Mel Artesanal - 12 unid.', 'pao-mel-artesanal-12',
 'Tradicionais pães de mel artesanais cobertos com chocolate belga. A combinação perfeita de especiarias e chocolate.',
 '12 unidades cobertas com chocolate belga', 280.00, 80.00, 600, 12, 60, 0, 1, 30, 5, 1),

(6, 'Kit Festa Completo', 'kit-festa-completo',
 'Kit completo para sua festa: 1 bolo de aniversário + 24 cupcakes + 50 docinhos. Tudo combinado e decorado de forma harmoniosa.',
 'Bolo + cupcakes + docinhos combinados', 1800.00, 600.00, 5000, 50, 300, 1, 1, 3, 0, 1);

-- Vincular opções aos produtos personalizáveis
INSERT INTO produto_opcoes (produto_id, opcao_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),
(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),
(3,1),(3,2),(3,3),(3,4),(3,5),(3,6),(3,7),
(4,1),(4,2),(4,3),(4,5),
(7,1),(7,2),(7,3),(7,5),(7,6);

-- ============================================================
-- INGREDIENTES
-- ============================================================
INSERT INTO ingredientes (nome, unidade, estoque_atual, estoque_minimo, custo_unidade, fornecedor) VALUES
('Farinha de Trigo', 'kg', 50.000, 10.000, 45.00, 'Distribuidora Maputo'),
('Açúcar Refinado', 'kg', 30.000, 8.000, 55.00, 'Distribuidora Maputo'),
('Ovos', 'unidade', 200.000, 50.000, 5.00, 'Granja Central'),
('Manteiga', 'kg', 15.000, 3.000, 250.00, 'Lactimoç'),
('Leite Integral', 'l', 20.000, 5.000, 60.00, 'Lactimoç'),
('Chocolate em Pó', 'kg', 10.000, 2.000, 180.00, 'Importado'),
('Essência de Baunilha', 'ml', 500.000, 100.000, 0.50, 'Aromáticas Lda'),
('Fermento em Pó', 'kg', 5.000, 1.000, 120.00, 'Distribuidora Maputo'),
('Creme de Leite', 'l', 10.000, 2.000, 85.00, 'Lactimoç'),
('Morango Fresco', 'kg', 5.000, 1.000, 350.00, 'Mercado Janet'),
('Chocolate Belga', 'kg', 8.000, 2.000, 850.00, 'Importado Premium'),
('Doce de Leite', 'kg', 10.000, 2.000, 180.00, 'Distribuidora Maputo'),
('Pasta Americana', 'kg', 12.000, 3.000, 320.00, 'Decorarte Lda'),
('Corante Alimentar', 'unidade', 50.000, 10.000, 25.00, 'Decorarte Lda'),
('Mel de Abelha', 'kg', 5.000, 1.000, 280.00, 'Apiários Nampula');

-- ============================================================
-- RECEITAS
-- ============================================================
INSERT INTO receitas (produto_id, rendimento, instrucoes, tempo_forno) VALUES
(1, 1, 'Pré-aqueça o forno a 180°C. Bata a manteiga com o açúcar até obter creme. Adicione os ovos um a um. Misture a farinha peneirada com o fermento alternando com o leite. Asse por 35-40 minutos.', 40),
(2, 1, 'Siga a receita base e adicione os colorantes e decorações temáticas após o resfriamento.', 40),
(3, 2, 'Prepare dois andares separados seguindo a receita clássica. Monte com suportes internos para estabilidade.', 45),
(4, 12, 'Prepare a massa base para cupcake. Divida em forminhas e asse por 20-25 minutos. Decore após esfriar.', 25),
(6, 12, 'Misture mel, especiarias, farinha e ovos. Modele e asse por 15 minutos. Cubra com chocolate belga derretido.', 15);

INSERT INTO receita_ingredientes (receita_id, ingrediente_id, quantidade) VALUES
-- Bolo Clássico
(1,1,0.500),(1,2,0.300),(1,3,4.000),(1,4,0.150),(1,5,0.200),(1,7,5.000),(1,8,0.010),
-- Bolo Temático
(2,1,0.500),(2,2,0.300),(2,3,4.000),(2,4,0.150),(2,5,0.200),(2,14,2.000),
-- Cupcakes
(4,1,0.250),(4,2,0.200),(4,3,3.000),(4,4,0.100),(4,5,0.150),(4,8,0.008),
-- Pão de Mel
(5,1,0.300),(5,2,0.200),(5,3,2.000),(5,11,0.200),(5,15,0.100);

-- ============================================================
-- PEDIDOS DE EXEMPLO
-- ============================================================
INSERT INTO pedidos (numero, cliente_id, endereco_id, status, tipo_entrega, subtotal, total, metodo_pagamento, data_entrega, criado_em) VALUES
('UBB-2024-000001', 1, 1, 'entregue', 'entrega', 850.00, 900.00, 'mpesa', '2024-06-15', '2024-06-13 09:30:00'),
('UBB-2024-000002', 2, 2, 'pagamento_confirmado', 'retirada', 1200.00, 1200.00, 'transferencia', '2024-06-20', '2024-06-17 14:00:00'),
('UBB-2024-000003', 3, 3, 'em_producao', 'entrega', 3500.00, 3600.00, 'emola', '2024-06-22', '2024-06-18 10:15:00'),
('UBB-2024-000004', 1, 1, 'aguardando_pagamento', 'entrega', 450.00, 500.00, 'mpesa', '2024-06-25', '2024-06-20 16:45:00');

UPDATE pedidos SET taxa_entrega = 50.00 WHERE numero IN ('UBB-2024-000001','UBB-2024-000004');
UPDATE pedidos SET taxa_entrega = 100.00 WHERE numero = 'UBB-2024-000003';

INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario, preco_total, personalizacoes) VALUES
(1, 1, 1, 850.00, 850.00, '{"sabor_massa":"Chocolate","sabor_recheio":"Brigadeiro","cobertura":"Chantilly","mensagem":"Feliz Aniversário Maria!"}'),
(2, 2, 1, 1200.00, 1200.00, '{"sabor_massa":"Baunilha","sabor_recheio":"Ninho com Nutella","cobertura":"Pasta Americana","mensagem":"Parabéns Carlos!","decoracao":"Personagem Temático"}'),
(3, 3, 1, 3500.00, 3500.00, '{"sabor_massa":"Baunilha","sabor_recheio":"Doce de Leite","cobertura":"Pasta Americana","andares":2}'),
(4, 4, 1, 450.00, 450.00, '{"sabor_massa":"Chocolate","mensagem":"Com amor!"}');

-- Comprovativos
INSERT INTO comprovativos_pagamento (pedido_id, arquivo, tipo_arquivo, tamanho_bytes, status) VALUES
(1, 'uploads/comprovativos/cpv_001_mpesa.jpg', 'image/jpeg', 245000, 'aprovado'),
(2, 'uploads/comprovativos/cpv_002_transf.pdf', 'application/pdf', 180000, 'aprovado'),
(3, 'uploads/comprovativos/cpv_003_emola.jpg', 'image/jpeg', 312000, 'pendente');

-- Histórico de status
INSERT INTO historico_status_pedidos (pedido_id, status_de, status_para, usuario_id) VALUES
(1, NULL, 'aguardando_pagamento', NULL),
(1, 'aguardando_pagamento', 'pagamento_confirmado', 1),
(1, 'pagamento_confirmado', 'em_producao', 1),
(1, 'em_producao', 'pronto', 3),
(1, 'pronto', 'saiu_entrega', 1),
(1, 'saiu_entrega', 'entregue', 1),
(2, NULL, 'aguardando_pagamento', NULL),
(2, 'aguardando_pagamento', 'pagamento_confirmado', 2),
(3, NULL, 'aguardando_pagamento', NULL),
(3, 'aguardando_pagamento', 'pagamento_confirmado', 2),
(3, 'pagamento_confirmado', 'em_producao', 3);

-- Agenda de produção
INSERT INTO agenda_producao (pedido_id, pedido_item_id, titulo, descricao, data_inicio, data_fim, status, responsavel_id, prioridade, cor) VALUES
(2, 2, 'Bolo Temático - Carlos Mondlane', 'Preparar bolo temático para o Carlos', '2024-06-19 08:00:00', '2024-06-20 10:00:00', 'agendado', 3, 'alta', '#E91E8C'),
(3, 3, 'Bolo de Casamento Sofia', 'Bolo 2 andares pasta americana', '2024-06-21 07:00:00', '2024-06-22 08:00:00', 'em_andamento', 3, 'urgente', '#9C27B0');

-- Avaliações
INSERT INTO avaliacoes (produto_id, cliente_id, pedido_id, nota, comentario, aprovado) VALUES
(1, 1, 1, 5, 'Bolo maravilhoso! Todos amaram. Com certeza vou pedir novamente!', 1),
(2, 2, 2, 5, 'Perfeito! A decoração ficou exatamente como pedi. Muito profissional!', 1);

-- Cupons
INSERT INTO coupons (codigo, tipo, valor, minimo_pedido, limite_uso, valido_de, valido_ate) VALUES
('UBISSE10', 'percentual', 10.00, 500.00, 100, '2024-01-01', '2024-12-31'),
('PRIMEIRA50', 'fixo', 50.00, 300.00, NULL, '2024-01-01', '2024-12-31'),
('CASAMENTO', 'percentual', 15.00, 3000.00, 50, '2024-01-01', '2024-12-31');

-- Configurações do sistema
INSERT INTO configuracoes (chave, valor, descricao, tipo) VALUES
('nome_empresa', 'Ubisse Bolos', 'Nome da empresa', 'texto'),
('slogan', 'Cada bolo, uma história doce', 'Slogan da empresa', 'texto'),
('email_contato', 'contato@ubissebolos.co.mz', 'E-mail de contacto', 'texto'),
('telefone_principal', '+258 84 000 0000', 'Telefone principal', 'texto'),
('whatsapp', '+258 84 000 0000', 'WhatsApp para pedidos', 'texto'),
('endereco', 'Av. Eduardo Mondlane, 1234, Maputo', 'Endereço da confeitaria', 'texto'),
('taxa_entrega_padrao', '50.00', 'Taxa de entrega padrão (MZN)', 'numero'),
('taxa_entrega_premium', '100.00', 'Taxa de entrega zona premium (MZN)', 'numero'),
('horario_funcionamento', '{"seg_sex":"08:00-18:00","sab":"08:00-16:00","dom":"Fechado"}', 'Horário de funcionamento', 'json'),
('prazo_minimo_pedido', '48', 'Prazo mínimo em horas para pedidos', 'numero'),
('moeda', 'MZN', 'Moeda do sistema', 'texto'),
('iva', '17', 'Percentual de IVA Moçambique', 'numero'),
('max_upload_mb', '5', 'Tamanho máximo upload em MB', 'numero'),
('tipos_arquivo_comprovativo', 'jpg,jpeg,png,pdf', 'Tipos aceitos de comprovativo', 'texto'),
('notif_email_pedido', '1', 'Enviar e-mail ao receber pedido', 'boolean'),
('mpesa_numero', '84 000 0000', 'Número M-Pesa para pagamentos', 'texto'),
('emola_numero', '85 000 0000', 'Número e-Mola para pagamentos', 'texto'),
('banco_nome', 'BCI', 'Banco para transferências', 'texto'),
('banco_conta', '0000 0000 0000 00', 'Número da conta bancária', 'texto'),
('banco_nib', '000000000000000000', 'NIB da conta bancária', 'texto');

-- Movimentações de estoque
INSERT INTO movimentacoes_estoque (ingrediente_id, tipo, quantidade, motivo, usuario_id) VALUES
(1, 'entrada', 50.000, 'Compra inicial de estoque', 1),
(2, 'entrada', 30.000, 'Compra inicial de estoque', 1),
(3, 'entrada', 200.000, 'Compra inicial de estoque', 1),
(4, 'entrada', 15.000, 'Compra inicial de estoque', 1),
(5, 'entrada', 20.000, 'Compra inicial de estoque', 1),
(1, 'saida', 0.500, 'Produção pedido UBB-2024-000001', 1),
(2, 'saida', 0.300, 'Produção pedido UBB-2024-000001', 1),
(3, 'saida', 4.000, 'Produção pedido UBB-2024-000001', 1);

-- Notificações
INSERT INTO notificacoes (tipo, titulo, mensagem, referencia_tipo, referencia_id) VALUES
('novo_pedido', 'Novo Pedido Recebido', 'O pedido UBB-2024-000004 foi recebido e aguarda confirmação de pagamento.', 'pedido', 4),
('comprovativo', 'Comprovativo Pendente', 'O pedido UBB-2024-000003 tem um comprovativo aguardando verificação.', 'comprovativo', 3),
('estoque_baixo', 'Estoque Baixo', 'O ingrediente Morango Fresco está abaixo do nível mínimo.', 'ingrediente', 10);
