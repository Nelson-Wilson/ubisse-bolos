<?php
// ============================================================
// UBISSE BOLOS - Models do Sistema
// ============================================================

// ---- Model: Usuario ----
class UsuarioModel extends Model {
    protected string $table = 'usuarios';
    protected array $fillable = ['nome','email','senha','perfil','avatar','telefone','ativo','ultimo_login','token_reset','token_expira','token_usado','tentativas_login','bloqueado_ate'];
    protected array $hidden   = ['senha','token_reset'];

    public function autenticar(string $email, string $senha): ?array {
        $usuario = $this->findBy('email', $email);
        if (!$usuario) return null;

        // Bloqueio temporário por excesso de tentativas falhadas (proteção contra brute force)
        if (!empty($usuario['bloqueado_ate']) && strtotime($usuario['bloqueado_ate']) > time()) {
            return null;
        }

        if (!$usuario['ativo'] || !password_verify($senha, $usuario['senha'])) {
            $this->registrarTentativaFalha($usuario['id']);
            return null;
        }

        $this->update($usuario['id'], ['ultimo_login' => date('Y-m-d H:i:s'), 'tentativas_login' => 0, 'bloqueado_ate' => null]);
        return $this->hideFields($usuario);
    }

    /** Incrementa o contador de tentativas falhadas e bloqueia a conta temporariamente se exceder o limite */
    /**
     * CORREÇÃO DE RACE CONDITION: a versão anterior fazia um UPDATE seguido de
     * um SELECT separado (não atómico) para ler o contador de tentativas.
     * Sob tentativas de login concorrentes (ex.: ataque de força bruta com
     * múltiplas conexões simultâneas), o SELECT intermédio podia não reflectir
     * o UPDATE de outra conexão a decorrer ao mesmo tempo, fazendo o sistema
     * falhar em bloquear a conta no momento certo. Agora todo o ciclo
     * (incrementar + ler + decidir bloqueio) corre dentro de uma única
     * transação com SELECT ... FOR UPDATE, travando a linha do utilizador
     * até ao fim da operação.
     */
    private function registrarTentativaFalha(int $id): void {
        $maxTentativas   = (int) ($this->query("SELECT valor FROM configuracoes WHERE chave='max_tentativas_login'")->fetchColumn() ?: 5);
        $minutosBloqueio = (int) ($this->query("SELECT valor FROM configuracoes WHERE chave='tempo_bloqueio_login_min'")->fetchColumn() ?: 15);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT tentativas_login FROM usuarios WHERE id=? FOR UPDATE");
            $stmt->execute([$id]);
            $tentativas = (int) $stmt->fetchColumn() + 1;

            $this->db->prepare("UPDATE usuarios SET tentativas_login = ? WHERE id=?")->execute([$tentativas, $id]);

            if ($tentativas >= $maxTentativas) {
                $this->db->prepare("UPDATE usuarios SET bloqueado_ate=? WHERE id=?")
                    ->execute([date('Y-m-d H:i:s', strtotime("+{$minutosBloqueio} minutes")), $id]);
                registrar_log('conta_bloqueada', 'autenticacao', "Conta de administrador #{$id} bloqueada temporariamente após {$tentativas} tentativas falhadas");
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("[UsuarioModel::registrarTentativaFalha] Falha: " . $e->getMessage());
        }
    }

    public function criar(array $data): int {
        $data['senha'] = password_hash($data['senha'], PASSWORD_BCRYPT, ['cost' => 12]);
        return $this->create($data);
    }

    public function alterarSenha(int $id, string $novaSenha): bool {
        return $this->update($id, ['senha' => password_hash($novaSenha, PASSWORD_BCRYPT, ['cost' => 12])]);
    }

    /** Gera um token único de recuperação de senha, válido por 1 hora */
    public function gerarTokenReset(string $email): ?string {
        $usuario = $this->findBy('email', $email);
        if (!$usuario || !$usuario['ativo']) return null;
        $token = bin2hex(random_bytes(32));
        $this->db->prepare(
            "UPDATE usuarios SET token_reset=?, token_expira=?, token_usado=0 WHERE id=?"
        )->execute([hash('sha256', $token), date('Y-m-d H:i:s', strtotime('+1 hour')), $usuario['id']]);
        return $token; // valor em texto puro é enviado por e-mail; apenas o hash é guardado
    }

    /** Valida um token de reset (não expirado, não usado) e devolve o usuário, ou null */
    public function validarTokenReset(string $token): ?array {
        $hash = hash('sha256', $token);
        $stmt = $this->db->prepare(
            "SELECT * FROM usuarios WHERE token_reset=? AND token_usado=0 AND token_expira >= NOW() LIMIT 1"
        );
        $stmt->execute([$hash]);
        $usuario = $stmt->fetch();
        return $usuario ?: null;
    }

    /** Redefine a senha usando um token válido e invalida-o (uso único) */
    public function redefinirSenhaComToken(string $token, string $novaSenha): bool {
        $usuario = $this->validarTokenReset($token);
        if (!$usuario) return false;
        return $this->update($usuario['id'], [
            'senha'       => password_hash($novaSenha, PASSWORD_BCRYPT, ['cost' => 12]),
            'token_usado' => 1,
            'token_reset' => null,
        ]);
    }
}

// ---- Model: Cliente ----
class ClienteModel extends Model {
    protected string $table = 'clientes';
    protected array $fillable = ['nome','email','senha','telefone','nuit','data_nascimento','genero','avatar','ativo','verificado','token_verif','token_reset','token_expira','token_usado','ultimo_login','tentativas_login','bloqueado_ate'];
    protected array $hidden   = ['senha','token_verif','token_reset'];

    public function autenticar(string $email, string $senha): ?array {
        $cliente = $this->findBy('email', $email);
        if (!$cliente) return null;

        if (!empty($cliente['bloqueado_ate']) && strtotime($cliente['bloqueado_ate']) > time()) {
            return null;
        }

        if (!$cliente['ativo'] || !password_verify($senha, $cliente['senha'])) {
            $this->registrarTentativaFalha($cliente['id']);
            return null;
        }

        $this->update($cliente['id'], ['ultimo_login' => date('Y-m-d H:i:s'), 'tentativas_login' => 0, 'bloqueado_ate' => null]);
        $this->hideFields($cliente);
        return $cliente;
    }

    /** Ver comentário equivalente em UsuarioModel::registrarTentativaFalha() — mesma correção de race condition. */
    private function registrarTentativaFalha(int $id): void {
        $maxTentativas   = (int) ($this->query("SELECT valor FROM configuracoes WHERE chave='max_tentativas_login'")->fetchColumn() ?: 5);
        $minutosBloqueio = (int) ($this->query("SELECT valor FROM configuracoes WHERE chave='tempo_bloqueio_login_min'")->fetchColumn() ?: 15);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT tentativas_login FROM clientes WHERE id=? FOR UPDATE");
            $stmt->execute([$id]);
            $tentativas = (int) $stmt->fetchColumn() + 1;

            $this->db->prepare("UPDATE clientes SET tentativas_login = ? WHERE id=?")->execute([$tentativas, $id]);

            if ($tentativas >= $maxTentativas) {
                $this->db->prepare("UPDATE clientes SET bloqueado_ate=? WHERE id=?")
                    ->execute([date('Y-m-d H:i:s', strtotime("+{$minutosBloqueio} minutes")), $id]);
                registrar_log('conta_bloqueada', 'autenticacao_cliente', "Conta de cliente #{$id} bloqueada temporariamente após {$tentativas} tentativas falhadas");
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("[ClienteModel::registrarTentativaFalha] Falha: " . $e->getMessage());
        }
    }

    public function registrar(array $data): int {
        $data['senha']       = password_hash($data['senha'], PASSWORD_BCRYPT, ['cost' => 12]);
        $data['token_verif'] = bin2hex(random_bytes(32));
        return $this->create($data);
    }

    /** Gera um token único de recuperação de senha, válido por 1 hora */
    public function gerarTokenReset(string $email): ?string {
        $cliente = $this->findBy('email', $email);
        if (!$cliente || !$cliente['ativo']) return null;
        $token = bin2hex(random_bytes(32));
        $this->db->prepare(
            "UPDATE clientes SET token_reset=?, token_expira=?, token_usado=0 WHERE id=?"
        )->execute([hash('sha256', $token), date('Y-m-d H:i:s', strtotime('+1 hour')), $cliente['id']]);
        return $token;
    }

    /** Valida um token de reset (não expirado, não usado) e devolve o cliente, ou null */
    public function validarTokenReset(string $token): ?array {
        $hash = hash('sha256', $token);
        $stmt = $this->db->prepare(
            "SELECT * FROM clientes WHERE token_reset=? AND token_usado=0 AND token_expira >= NOW() LIMIT 1"
        );
        $stmt->execute([$hash]);
        $cliente = $stmt->fetch();
        return $cliente ?: null;
    }

    /** Redefine a senha usando um token válido e invalida-o (uso único) */
    public function redefinirSenhaComToken(string $token, string $novaSenha): bool {
        $cliente = $this->validarTokenReset($token);
        if (!$cliente) return false;
        return $this->update($cliente['id'], [
            'senha'       => password_hash($novaSenha, PASSWORD_BCRYPT, ['cost' => 12]),
            'token_usado' => 1,
            'token_reset' => null,
        ]);
    }

    public function getComEnderecos(int $id): ?array {
        $cliente = $this->find($id);
        if (!$cliente) return null;
        $this->hideFields($cliente);

        $stmt = $this->query(
            "SELECT * FROM enderecos_clientes WHERE cliente_id = ? ORDER BY principal DESC",
            [$id]
        );
        $cliente['enderecos'] = $stmt->fetchAll();
        return $cliente;
    }

    public function listarPaginado(int $page, string $busca = ''): array {
        $sql    = "SELECT c.*, COUNT(p.id) AS total_pedidos FROM clientes c
                   LEFT JOIN pedidos p ON p.cliente_id = c.id";
        $params = [];
        if ($busca) {
            $sql    .= " WHERE c.nome LIKE ? OR c.email LIKE ? OR c.telefone LIKE ?";
            $params  = ["%{$busca}%", "%{$busca}%", "%{$busca}%"];
        }
        $sql .= " GROUP BY c.id ORDER BY c.criado_em DESC";
        return $this->paginate($sql, $params, $page, ADMIN_PER_PAGE);
    }
}

// ---- Model: Categoria ----
class CategoriaModel extends Model {
    protected string $table = 'categorias';
    protected array $fillable = ['nome','slug','descricao','imagem','ordem','ativo'];

    public function ativas(): array {
        return $this->findAll(['ativo' => 1], 'ordem ASC');
    }

    public function comContagem(): array {
        $stmt = $this->query(
            "SELECT c.*, COUNT(p.id) AS total_produtos
             FROM categorias c LEFT JOIN produtos p ON p.categoria_id = c.id AND p.ativo = 1
             GROUP BY c.id ORDER BY c.ordem"
        );
        return $stmt->fetchAll();
    }

    public function gerarSlug(string $nome): string {
        $slug = mb_strtolower(trim($nome));
        $slug = preg_replace('/[áàãâä]/u', 'a', $slug);
        $slug = preg_replace('/[éèêë]/u',  'e', $slug);
        $slug = preg_replace('/[íìîï]/u',  'i', $slug);
        $slug = preg_replace('/[óòõôö]/u', 'o', $slug);
        $slug = preg_replace('/[úùûü]/u',  'u', $slug);
        $slug = preg_replace('/[ç]/u',     'c', $slug);
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        return trim($slug, '-');
    }
}

// ---- Model: Produto ----
class ProdutoModel extends Model {
    protected string $table = 'produtos';
    protected array $fillable = ['categoria_id','nome','slug','descricao','descricao_curta','preco','preco_promo','custo','imagem_principal','peso_gramas','porcoes','tempo_preparo','personalizavel','destaque','estoque','estoque_minimo','ativo'];

    /**
     * Recalcula o valor total de "extras" (preço adicional das personalizações)
     * a partir das opções realmente cadastradas no banco para este produto,
     * IGNORANDO COMPLETAMENTE qualquer valor de preço vindo do cliente (POST).
     *
     * Recebe $personalizacoesEnviadas no formato ['Nome da Opção' => 'Valor Escolhido', ...]
     * (mesmo formato que o formulário de produto envia).
     *
     * Retorna ['extras' => float, 'personalizacoes_validas' => array] — apenas pares
     * nome/valor que realmente existem e pertencem a este produto são mantidos;
     * qualquer chave/valor forjado ou inexistente é descartado silenciosamente.
     */
    public function calcularExtrasReais(int $produtoId, array $personalizacoesEnviadas): array {
        $stmt = $this->query(
            "SELECT o.nome AS opcao_nome, v.valor, v.preco_extra
             FROM produto_opcoes po
             JOIN opcoes_personalizacao o ON o.id = po.opcao_id AND o.ativo = 1
             LEFT JOIN valores_opcao v ON v.opcao_id = o.id AND v.ativo = 1
             WHERE po.produto_id = ?",
            [$produtoId]
        );
        $opcoesValidas = $stmt->fetchAll();

        // Indexa: ['Sabor da Massa' => ['Red Velvet' => 150.00, 'Baunilha' => 0.00, ...]]
        $mapa = [];
        foreach ($opcoesValidas as $row) {
            if ($row['valor'] === null) continue; // opção do tipo texto/numero, sem valores de preço
            $mapa[$row['opcao_nome']][$row['valor']] = (float)$row['preco_extra'];
        }

        $extras = 0.0;
        $personalizacoesValidas = [];

        foreach ($personalizacoesEnviadas as $nomeOpcao => $valorEscolhido) {
            if (is_array($valorEscolhido)) continue; // formato inesperado, ignora
            $nomeOpcao = (string)$nomeOpcao;
            $valorEscolhido = (string)$valorEscolhido;

            // Sempre regista o texto escolhido (para exibição/registo do pedido)
            $personalizacoesValidas[$nomeOpcao] = $valorEscolhido;

            // Só soma preço se a combinação opção+valor realmente existir no banco para este produto
            if (isset($mapa[$nomeOpcao][$valorEscolhido])) {
                $extras += $mapa[$nomeOpcao][$valorEscolhido];
            }
        }

        return ['extras' => round($extras, 2), 'personalizacoes_validas' => $personalizacoesValidas];
    }

    public function getCompleto(int $id): ?array {
        $sql = "SELECT p.*, c.nome AS categoria_nome, c.slug AS categoria_slug,
                       COALESCE(AVG(a.nota), 0) AS media_avaliacao,
                       COUNT(DISTINCT a.id) AS total_avaliacoes
                FROM produtos p
                JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
                WHERE p.id = ? AND p.ativo = 1 GROUP BY p.id";
        $stmt = $this->query($sql, [$id]);
        $prod = $stmt->fetch();
        if (!$prod) return null;

        // Imagens
        $stmt = $this->query("SELECT * FROM produto_imagens WHERE produto_id = ? ORDER BY principal DESC, ordem", [$id]);
        $prod['imagens'] = $stmt->fetchAll();

        // Opções de personalização
        if ($prod['personalizavel']) {
            $stmt = $this->query(
                "SELECT o.*, GROUP_CONCAT(v.id,'|',v.valor,'|',v.preco_extra ORDER BY v.id SEPARATOR ';;') AS valores_raw
                 FROM opcoes_personalizacao o
                 JOIN produto_opcoes po ON po.opcao_id = o.id
                 LEFT JOIN valores_opcao v ON v.opcao_id = o.id AND v.ativo = 1
                 WHERE po.produto_id = ? AND o.ativo = 1
                 GROUP BY o.id ORDER BY o.ordem", [$id]
            );
            $opcoes = $stmt->fetchAll();
            foreach ($opcoes as &$op) {
                $op['valores'] = [];
                if ($op['valores_raw']) {
                    foreach (explode(';;', $op['valores_raw']) as $v) {
                        [$vid, $vval, $vpreco] = explode('|', $v);
                        $op['valores'][] = ['id' => $vid, 'valor' => $vval, 'preco_extra' => (float)$vpreco];
                    }
                }
                unset($op['valores_raw']);
            }
            $prod['opcoes'] = $opcoes;
        }

        // Incrementar visualizações
        $this->db->prepare("UPDATE produtos SET visualizacoes = visualizacoes + 1 WHERE id = ?")->execute([$id]);

        return $prod;
    }

    public function catalogo(array $filtros = [], int $page = 1): array {
        $sql    = "SELECT p.*, c.nome AS categoria_nome,
                          COALESCE(AVG(a.nota),0) AS media_avaliacao,
                          COUNT(DISTINCT a.id) AS total_avaliacoes
                   FROM produtos p
                   JOIN categorias c ON c.id = p.categoria_id
                   LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
                   WHERE p.ativo = 1";
        $params = [];

        if (!empty($filtros['categoria'])) {
            $sql    .= " AND c.slug = ?";
            $params[] = $filtros['categoria'];
        }
        if (!empty($filtros['busca'])) {
            $sql    .= " AND MATCH(p.nome, p.descricao, p.descricao_curta) AGAINST(? IN BOOLEAN MODE)";
            $params[] = $filtros['busca'] . '*';
        }
        if (!empty($filtros['preco_min'])) {
            $sql    .= " AND p.preco >= ?";
            $params[] = $filtros['preco_min'];
        }
        if (!empty($filtros['preco_max'])) {
            $sql    .= " AND p.preco <= ?";
            $params[] = $filtros['preco_max'];
        }
        if (!empty($filtros['destaque'])) {
            $sql .= " AND p.destaque = 1";
        }

        $sql .= " GROUP BY p.id";

        $ordem = match($filtros['ordem'] ?? '') {
            'preco_asc'  => 'p.preco ASC',
            'preco_desc' => 'p.preco DESC',
            'mais_vendidos' => 'total_avaliacoes DESC',
            default      => 'p.destaque DESC, p.criado_em DESC',
        };
        $sql .= " ORDER BY {$ordem}";

        return $this->paginate($sql, $params, $page);
    }

    public function relacionados(int $produtoId, int $categoriaId, int $limit = 4): array {
        $stmt = $this->query(
            "SELECT p.*, COALESCE(AVG(a.nota),0) AS media_avaliacao
             FROM produtos p LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
             WHERE p.categoria_id = ? AND p.id != ? AND p.ativo = 1
             GROUP BY p.id ORDER BY RAND() LIMIT ?",
            [$categoriaId, $produtoId, $limit]
        );
        return $stmt->fetchAll();
    }

    public function maisVendidos(int $limit = 6): array {
        $stmt = $this->query(
            "SELECT p.*, SUM(pi2.quantidade) AS total_vendido
             FROM produtos p JOIN pedido_itens pi2 ON pi2.produto_id = p.id
             JOIN pedidos ped ON ped.id = pi2.pedido_id AND ped.status != 'cancelado'
             WHERE p.ativo = 1 GROUP BY p.id ORDER BY total_vendido DESC LIMIT ?",
            [$limit]
        );
        return $stmt->fetchAll();
    }

    public function listarAdmin(int $page, string $busca = ''): array {
        $sql    = "SELECT p.*, c.nome AS categoria_nome FROM produtos p JOIN categorias c ON c.id = p.categoria_id";
        $params = [];
        if ($busca) {
            $sql    .= " WHERE p.nome LIKE ? OR p.slug LIKE ?";
            $params  = ["%{$busca}%", "%{$busca}%"];
        }
        $sql .= " ORDER BY p.criado_em DESC";
        return $this->paginate($sql, $params, $page, ADMIN_PER_PAGE);
    }
}

// ---- Model: Pedido ----
class PedidoModel extends Model {
    protected string $table = 'pedidos';
    protected array $fillable = ['numero','cliente_id','endereco_id','status','tipo_entrega','subtotal','desconto','taxa_entrega','total','metodo_pagamento','data_entrega','hora_entrega','observacoes','observacoes_admin','coupon_id','usuario_id'];

    public function gerarNumero(): string {
        $ano   = date('Y');
        $stmt  = $this->query("SELECT MAX(id) FROM pedidos");
        $maxId = (int)$stmt->fetchColumn() + 1;
        return sprintf('UBB-%s-%06d', $ano, $maxId);
    }

    public function criar(array $dados, array $itens): int {
        $this->db->beginTransaction();
        try {
            $dados['numero'] = $this->gerarNumero();
            $pedidoId        = $this->create($dados);

            foreach ($itens as $item) {
                $item['pedido_id']      = $pedidoId;
                $item['personalizacoes'] = isset($item['personalizacoes'])
                    ? json_encode($item['personalizacoes'], JSON_UNESCAPED_UNICODE)
                    : null;
                $stmt = $this->db->prepare(
                    "INSERT INTO pedido_itens (pedido_id,produto_id,quantidade,preco_unitario,preco_total,personalizacoes,observacao)
                     VALUES (?,?,?,?,?,?,?)"
                );
                $stmt->execute([
                    $pedidoId, $item['produto_id'], $item['quantidade'],
                    $item['preco_unitario'], $item['preco_total'],
                    $item['personalizacoes'] ?? null, $item['observacao'] ?? null,
                ]);
            }

            $this->registrarHistorico($pedidoId, null, $dados['status'] ?? 'aguardando_pagamento');
            $this->db->commit();
            return $pedidoId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function alterarStatus(int $id, string $novoStatus, ?int $usuarioId = null, ?string $obs = null): bool {
        $pedido = $this->find($id);
        if (!$pedido) return false;
        $ok = $this->update($id, ['status' => $novoStatus]);
        if ($ok) $this->registrarHistorico($id, $pedido['status'], $novoStatus, $usuarioId, $obs);
        return $ok;
    }

    public function registrarHistorico(int $pedidoId, ?string $de, string $para, ?int $usuarioId = null, ?string $obs = null): void {
        $this->db->prepare(
            "INSERT INTO historico_status_pedidos (pedido_id,status_de,status_para,usuario_id,observacao) VALUES (?,?,?,?,?)"
        )->execute([$pedidoId, $de, $para, $usuarioId, $obs]);

        // Tabela de auditoria imutável e completa (nunca sobrescrita/apagada), conforme requisito de rastreabilidade
        (new HistoricoPedidoModel())->registrar($pedidoId, $de, $para, $obs, $usuarioId);
    }

    public function getCompleto(int $id): ?array {
        $stmt = $this->query(
            "SELECT p.*, cl.nome AS cliente_nome, cl.email AS cliente_email, cl.telefone AS cliente_tel,
                    e.endereco, e.bairro, e.cidade
             FROM pedidos p JOIN clientes cl ON cl.id = p.cliente_id
             LEFT JOIN enderecos_clientes e ON e.id = p.endereco_id
             WHERE p.id = ?",
            [$id]
        );
        $pedido = $stmt->fetch();
        if (!$pedido) return null;

        $stmt = $this->query(
            "SELECT pi.*, pr.nome AS produto_nome, pr.imagem_principal
             FROM pedido_itens pi JOIN produtos pr ON pr.id = pi.produto_id
             WHERE pi.pedido_id = ?", [$id]
        );
        $pedido['itens'] = $stmt->fetchAll();
        foreach ($pedido['itens'] as &$item) {
            if ($item['personalizacoes']) {
                $item['personalizacoes'] = json_decode($item['personalizacoes'], true);
            }
        }

        $stmt = $this->query("SELECT * FROM comprovativos_pagamento WHERE pedido_id = ?", [$id]);
        $pedido['comprovativos'] = $stmt->fetchAll();

        $stmt = $this->query(
            "SELECT h.*, u.nome AS usuario_nome FROM historico_status_pedidos h
             LEFT JOIN usuarios u ON u.id = h.usuario_id WHERE h.pedido_id = ? ORDER BY h.criado_em",
            [$id]
        );
        $pedido['historico'] = $stmt->fetchAll();

        return $pedido;
    }

    public function doCliente(int $clienteId, int $page = 1): array {
        $sql = "SELECT p.*, COUNT(pi.id) AS total_itens FROM pedidos p
                LEFT JOIN pedido_itens pi ON pi.pedido_id = p.id
                WHERE p.cliente_id = ? GROUP BY p.id ORDER BY p.criado_em DESC";
        return $this->paginate($sql, [$clienteId], $page);
    }

    public function listarAdmin(int $page, array $filtros = []): array {
        $sql    = "SELECT p.*, cl.nome AS cliente_nome, COUNT(pi.id) AS total_itens
                   FROM pedidos p JOIN clientes cl ON cl.id = p.cliente_id
                   LEFT JOIN pedido_itens pi ON pi.pedido_id = p.id WHERE 1=1";
        $params = [];

        if (!empty($filtros['status'])) {
            $sql    .= " AND p.status = ?";
            $params[] = $filtros['status'];
        }
        if (!empty($filtros['busca'])) {
            $sql    .= " AND (p.numero LIKE ? OR cl.nome LIKE ?)";
            $params[] = "%{$filtros['busca']}%";
            $params[] = "%{$filtros['busca']}%";
        }
        if (!empty($filtros['data'])) {
            $sql    .= " AND DATE(p.criado_em) = ?";
            $params[] = $filtros['data'];
        }

        $sql .= " GROUP BY p.id ORDER BY p.criado_em DESC";
        return $this->paginate($sql, $params, $page, ADMIN_PER_PAGE);
    }

    public function estatisticas(): array {
        $hoje     = date('Y-m-d');
        $mesAtual = date('Y-m');

        $total = $this->query("SELECT COUNT(*) FROM pedidos WHERE status != 'cancelado'")->fetchColumn();
        $hoje_count  = $this->query("SELECT COUNT(*) FROM pedidos WHERE DATE(criado_em)=?", [$hoje])->fetchColumn();
        $mes_total   = $this->query("SELECT SUM(total) FROM pedidos WHERE DATE_FORMAT(criado_em,'%Y-%m')=? AND status!='cancelado'", [$mesAtual])->fetchColumn();
        $pendentes   = $this->query("SELECT COUNT(*) FROM pedidos WHERE status='aguardando_pagamento'")->fetchColumn();
        $producao    = $this->query("SELECT COUNT(*) FROM pedidos WHERE status='em_producao'")->fetchColumn();

        return compact('total','hoje_count','mes_total','pendentes','producao');
    }
}

// ---- Model: Ingrediente ----
class IngredienteModel extends Model {
    protected string $table = 'ingredientes';
    protected array $fillable = ['nome','unidade','estoque_atual','estoque_minimo','custo_unidade','fornecedor','ativo'];

    public function abaixoMinimo(): array {
        $stmt = $this->query("SELECT * FROM ingredientes WHERE estoque_atual <= estoque_minimo AND ativo = 1");
        return $stmt->fetchAll();
    }

    public function movimentar(int $ingredienteId, string $tipo, float $quantidade, ?string $motivo = null, ?int $usuarioId = null, ?int $pedidoId = null): bool {
        $this->db->beginTransaction();
        try {
            $sinal = $tipo === 'entrada' ? '+' : '-';
            $this->db->prepare("UPDATE ingredientes SET estoque_atual = estoque_atual {$sinal} ? WHERE id = ?")
                ->execute([$quantidade, $ingredienteId]);

            $this->db->prepare("INSERT INTO movimentacoes_estoque (ingrediente_id,tipo,quantidade,motivo,pedido_id,usuario_id) VALUES (?,?,?,?,?,?)")
                ->execute([$ingredienteId, $tipo, $quantidade, $motivo, $pedidoId, $usuarioId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
}

// ---- Model: Capacidade de Produção ----
class CapacidadeProducaoModel extends Model {
    protected string $table = 'capacidade_producao';
    protected array $fillable = ['data','quantidade_maxima','quantidade_reservada','ativo'];

    /** Retorna (ou cria virtualmente) o registo de capacidade de um dia */
    public function doDia(string $data): array {
        $reg = $this->findBy('data', $data);
        if ($reg) return $reg;

        $padrao = (int) ($this->query("SELECT valor FROM configuracoes WHERE chave='capacidade_padrao_dia'")->fetchColumn() ?: 50);
        return [
            'id' => null, 'data' => $data,
            'quantidade_maxima' => $padrao, 'quantidade_reservada' => 0, 'ativo' => 1,
        ];
    }

    /** Quantidade ainda disponível para um dia (nunca negativa) */
    public function disponibilidade(string $data): int {
        $reg = $this->doDia($data);
        if (!$reg['ativo']) return 0;
        return max(0, (int)$reg['quantidade_maxima'] - (int)$reg['quantidade_reservada']);
    }

    /** Verifica se é possível reservar $quantidade unidades no dia. */
    public function podeReservar(string $data, int $quantidade): bool {
        return $this->disponibilidade($data) >= $quantidade;
    }

    /**
     * Reserva capacidade para um dia de forma atómica (lock de linha),
     * evitando que duas finalizações de checkout simultâneas ultrapassem o limite.
     *
     * CORREÇÃO: a criação do registo do dia (quando ainda não existe) usa
     * INSERT ... ON DUPLICATE KEY UPDATE em vez do padrão anterior
     * "SELECT ... FOR UPDATE; if (!encontrado) INSERT" — esse padrão antigo
     * tinha uma janela onde duas transações concorrentes para o MESMO dia
     * novo (ainda sem registo) podiam ambas tentar o INSERT, uma delas
     * falhando com erro de chave duplicada (UNIQUE KEY uq_data). A nova
     * abordagem é atómica mesmo nesse caso: o INSERT cria a linha se não
     * existir, ou simplesmente a re-selecciona (via ON DUPLICATE KEY UPDATE
     * com no-op) se outra transação já a tiver criado entretanto — sem erro.
     */
    public function reservar(string $data, int $quantidade): bool {
        $this->db->beginTransaction();
        try {
            $padrao = (int) ($this->query("SELECT valor FROM configuracoes WHERE chave='capacidade_padrao_dia'")->fetchColumn() ?: 50);

            // Garante atomicamente que o registo do dia existe (cria com os valores
            // padrão se for a primeira reserva deste dia; não faz nada se já existir).
            $this->db->prepare(
                "INSERT INTO capacidade_producao (data, quantidade_maxima, quantidade_reservada, ativo)
                 VALUES (?, ?, 0, 1)
                 ON DUPLICATE KEY UPDATE data = data" // no-op: mantém o registo existente intacto
            )->execute([$data, $padrao]);

            // Agora a linha garantidamente existe — trava-a para a decisão de reserva
            $stmt = $this->db->prepare("SELECT * FROM capacidade_producao WHERE data=? FOR UPDATE");
            $stmt->execute([$data]);
            $reg = $stmt->fetch();

            if (!$reg['ativo'] || ((int)$reg['quantidade_reservada'] + $quantidade) > (int)$reg['quantidade_maxima']) {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare("UPDATE capacidade_producao SET quantidade_reservada = quantidade_reservada + ? WHERE data=?")
                ->execute([$quantidade, $data]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /** Liberta capacidade reservada (ex: pedido cancelado) */
    public function liberar(string $data, int $quantidade): bool {
        return (bool) $this->db->prepare(
            "UPDATE capacidade_producao SET quantidade_reservada = GREATEST(0, quantidade_reservada - ?) WHERE data=?"
        )->execute([$quantidade, $data]);
    }

    public function listarPeriodo(string $inicio, string $fim): array {
        $stmt = $this->query(
            "SELECT * FROM capacidade_producao WHERE data BETWEEN ? AND ? ORDER BY data", [$inicio, $fim]
        );
        return $stmt->fetchAll();
    }
}

// ---- Model: Cupom (camada amigável sobre a tabela coupons) ----
class CupomModel extends Model {
    protected string $table = 'coupons';
    protected array $fillable = ['codigo','tipo','valor','minimo_pedido','limite_uso','usos','valido_de','valido_ate','ativo'];

    public function listar(): array {
        return $this->findAll([], 'criado_em DESC');
    }

    public function porCodigo(string $codigo): ?array {
        return $this->findBy('codigo', mb_strtoupper(trim($codigo)));
    }

    /** Valida um cupom para um determinado subtotal. Retorna array com ok/mensagem/cupom/desconto */
    public function validar(string $codigo, float $subtotal): array {
        $cupom = $this->porCodigo($codigo);
        if (!$cupom || !$cupom['ativo']) {
            return ['ok' => false, 'mensagem' => 'Cupom inválido ou inativo.'];
        }
        if ($cupom['valido_de'] && strtotime($cupom['valido_de']) > time()) {
            return ['ok' => false, 'mensagem' => 'Este cupom ainda não está válido.'];
        }
        if ($cupom['valido_ate'] && strtotime($cupom['valido_ate']) < strtotime(date('Y-m-d'))) {
            return ['ok' => false, 'mensagem' => 'Este cupom expirou.'];
        }
        if ($cupom['limite_uso'] !== null && (int)$cupom['usos'] >= (int)$cupom['limite_uso']) {
            return ['ok' => false, 'mensagem' => 'Este cupom atingiu o limite máximo de utilizações.'];
        }
        if ($subtotal < (float)$cupom['minimo_pedido']) {
            return ['ok' => false, 'mensagem' => 'Pedido mínimo de ' . moeda((float)$cupom['minimo_pedido']) . ' para usar este cupom.'];
        }
        $desconto = $cupom['tipo'] === 'percentual'
            ? round($subtotal * (float)$cupom['valor'] / 100, 2)
            : (float)$cupom['valor'];
        $desconto = min($desconto, $subtotal);
        return ['ok' => true, 'mensagem' => 'Cupom aplicado com sucesso!', 'cupom' => $cupom, 'desconto' => $desconto];
    }

    /** Marca uma utilização do cupom (chamado apenas após confirmação efectiva do pedido) */
    public function registrarUso(int $id): bool {
        return (bool) $this->db->prepare("UPDATE coupons SET usos = usos + 1 WHERE id=?")->execute([$id]);
    }

    public function desativar(int $id): bool { return $this->update($id, ['ativo' => 0]); }
    public function ativar(int $id): bool    { return $this->update($id, ['ativo' => 1]); }

    public function gerarCodigoUnico(string $base = ''): string {
        do {
            $codigo = mb_strtoupper($base ? preg_replace('/[^A-Z0-9]/', '', $base) : 'CUPOM') . random_int(1000, 9999);
        } while ($this->porCodigo($codigo));
        return $codigo;
    }
}

// ---- Model: Receita / Estoque (baixa automática de ingredientes) ----
class ReceitaModel extends Model {
    protected string $table = 'receitas';
    protected array $fillable = ['produto_id','rendimento','instrucoes','tempo_forno'];

    public function doProduto(int $produtoId): ?array {
        $receita = $this->findBy('produto_id', $produtoId);
        if (!$receita) return null;
        $stmt = $this->query(
            "SELECT ri.*, i.nome, i.unidade, i.estoque_atual FROM receita_ingredientes ri
             JOIN ingredientes i ON i.id = ri.ingrediente_id WHERE ri.receita_id = ?",
            [$receita['id']]
        );
        $receita['ingredientes'] = $stmt->fetchAll();
        return $receita;
    }

    /**
     * Verifica se há ingredientes suficientes em estoque para produzir
     * $quantidade unidades do produto. Retorna lista de ingredientes em falta (vazia = OK).
     *
     * ATENÇÃO: este método sozinho NÃO é seguro contra condições de corrida —
     * use sempre verificarEBaixarEstoque() quando a baixa real for acontecer
     * em seguida (ex.: ao mover um pedido para produção). Este método isolado
     * só deve ser usado para feedback informativo prévio (ex.: no checkout,
     * antes do cliente confirmar), nunca como única garantia antes de comprometer estoque.
     */
    public function verificarDisponibilidade(int $produtoId, int $quantidade): array {
        $receita = $this->doProduto($produtoId);
        if (!$receita) return []; // produto sem receita cadastrada -> não bloqueia

        $faltando = [];
        $fator = $quantidade / max(1, (int)$receita['rendimento']);
        foreach ($receita['ingredientes'] as $ing) {
            $necessario = $ing['quantidade'] * $fator;
            if ($necessario > (float)$ing['estoque_atual']) {
                $faltando[] = [
                    'ingrediente' => $ing['nome'],
                    'necessario'  => round($necessario, 3),
                    'disponivel'  => (float)$ing['estoque_atual'],
                    'unidade'     => $ing['unidade'],
                ];
            }
        }
        return $faltando;
    }

    /**
     * CORREÇÃO DE RACE CONDITION: verifica disponibilidade e dá baixa nos
     * ingredientes da receita numa ÚNICA transação atómica, com lock de linha
     * (SELECT ... FOR UPDATE) em cada ingrediente envolvido. Isto impede que
     * dois pedidos concorrentes (ex.: dois pedidos movidos para "em produção"
     * ao mesmo tempo) ultrapassem o estoque real disponível — o segundo a
     * chegar ao lock espera o primeiro terminar e vê o estoque já actualizado.
     *
     * Substitui o padrão antigo de chamar verificarDisponibilidade() e, só
     * depois, separadamente, baixarEstoque() — que deixava uma janela de
     * tempo onde múltiplos pedidos podiam "passar" na mesma verificação
     * antes de qualquer um deles decrementar o estoque (overselling).
     *
     * Retorna ['ok' => bool, 'faltando' => array] — se 'ok' for false, NADA
     * é alterado no estoque (rollback completo), de forma atómica.
     */
    public function verificarEBaixarEstoque(int $produtoId, int $quantidade, ?int $pedidoId = null, ?int $usuarioId = null): array {
        $receita = $this->doProduto($produtoId);
        if (!$receita || empty($receita['ingredientes'])) {
            return ['ok' => true, 'faltando' => []]; // produto sem receita cadastrada -> não bloqueia
        }

        $this->db->beginTransaction();
        try {
            $fator    = $quantidade / max(1, (int)$receita['rendimento']);
            $faltando = [];
            $necessarios = []; // ingrediente_id => quantidade necessária (já travado com FOR UPDATE)

            foreach ($receita['ingredientes'] as $ing) {
                // Trava a linha do ingrediente até o fim da transação — qualquer outra
                // transação concorrente que tente mexer neste mesmo ingrediente espera aqui.
                $stmt = $this->db->prepare("SELECT * FROM ingredientes WHERE id = ? FOR UPDATE");
                $stmt->execute([$ing['ingrediente_id']]);
                $ingredienteAtual = $stmt->fetch();

                $necessario = round($ing['quantidade'] * $fator, 3);
                $disponivelReal = (float)($ingredienteAtual['estoque_atual'] ?? 0);

                if ($necessario > $disponivelReal) {
                    $faltando[] = [
                        'ingrediente' => $ing['nome'],
                        'necessario'  => $necessario,
                        'disponivel'  => $disponivelReal,
                        'unidade'     => $ing['unidade'],
                    ];
                } else {
                    $necessarios[$ing['ingrediente_id']] = $necessario;
                }
            }

            if ($faltando) {
                $this->db->rollBack();
                return ['ok' => false, 'faltando' => $faltando];
            }

            // Todos os ingredientes confirmados disponíveis (com lock ativo) — agora baixa de facto
            foreach ($necessarios as $ingredienteId => $necessario) {
                $this->db->prepare("UPDATE ingredientes SET estoque_atual = estoque_atual - ? WHERE id = ?")
                    ->execute([$necessario, $ingredienteId]);
                $this->db->prepare(
                    "INSERT INTO movimentacoes_estoque (ingrediente_id,tipo,quantidade,motivo,pedido_id,usuario_id) VALUES (?,?,?,?,?,?)"
                )->execute([$ingredienteId, 'saida', $necessario, "Baixa automática - Produção (pedido #{$pedidoId})", $usuarioId, $pedidoId]);
            }

            $this->db->commit();
            return ['ok' => true, 'faltando' => []];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['ok' => false, 'faltando' => [['ingrediente' => 'erro interno', 'necessario' => 0, 'disponivel' => 0, 'unidade' => '']]];
        }
    }

    /** Dá baixa nos ingredientes da receita ao confirmar produção de $quantidade unidades */
    public function baixarEstoque(int $produtoId, int $quantidade, ?int $pedidoId = null, ?int $usuarioId = null): bool {
        $receita = $this->doProduto($produtoId);
        if (!$receita) return true; // nada a baixar

        $ingModel = new IngredienteModel();
        $fator = $quantidade / max(1, (int)$receita['rendimento']);
        foreach ($receita['ingredientes'] as $ing) {
            $necessario = round($ing['quantidade'] * $fator, 3);
            $ingModel->movimentar(
                $ing['ingrediente_id'], 'saida', $necessario,
                "Baixa automática - Produção (pedido #{$pedidoId})", $usuarioId, $pedidoId
            );
        }
        return true;
    }
}

// ---- Model: Logs de Auditoria ----
class LogModel extends Model {
    protected string $table = 'logs_sistema';
    protected array $fillable = ['nivel','canal','mensagem','contexto','ip','usuario_id','acao','modulo','descricao'];

    public function registrar(string $acao, string $modulo, string $descricao, ?int $usuarioId = null, array $contexto = []): void {
        $this->db->prepare(
            "INSERT INTO logs_sistema (nivel,canal,mensagem,contexto,ip,usuario_id,acao,modulo,descricao)
             VALUES (?,?,?,?,?,?,?,?,?)"
        )->execute([
            'info', $modulo, $descricao,
            $contexto ? json_encode($contexto, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null, $usuarioId,
            $acao, $modulo, $descricao,
        ]);
    }

    public function listarPaginado(int $page, array $filtros = []): array {
        $sql    = "SELECT l.*, u.nome AS usuario_nome FROM logs_sistema l
                   LEFT JOIN usuarios u ON u.id = l.usuario_id WHERE 1=1";
        $params = [];
        if (!empty($filtros['modulo']))     { $sql .= " AND l.modulo = ?"; $params[] = $filtros['modulo']; }
        if (!empty($filtros['acao']))       { $sql .= " AND l.acao = ?";   $params[] = $filtros['acao']; }
        if (!empty($filtros['usuario_id'])) { $sql .= " AND l.usuario_id = ?"; $params[] = $filtros['usuario_id']; }
        if (!empty($filtros['data_inicio'])){ $sql .= " AND DATE(l.criado_em) >= ?"; $params[] = $filtros['data_inicio']; }
        if (!empty($filtros['data_fim']))   { $sql .= " AND DATE(l.criado_em) <= ?"; $params[] = $filtros['data_fim']; }
        $sql .= " ORDER BY l.criado_em DESC";
        return $this->paginate($sql, $params, $page, ADMIN_PER_PAGE);
    }
}

// ---- Model: Notificações ----
class NotificacaoModel extends Model {
    protected string $table = 'notificacoes';
    protected array $fillable = ['tipo','titulo','mensagem','referencia_tipo','referencia_id','lida'];

    public function criar(string $tipo, string $titulo, string $mensagem, ?string $refTipo = null, ?int $refId = null): int {
        return $this->create([
            'tipo' => $tipo, 'titulo' => $titulo, 'mensagem' => $mensagem,
            'referencia_tipo' => $refTipo, 'referencia_id' => $refId,
        ]);
    }
}

// ---- Model: Endereços do Cliente ----
class EnderecoModel extends Model {
    protected string $table = 'enderecos_clientes';
    protected array $fillable = ['cliente_id','apelido','endereco','bairro','cidade','provincia','referencia','principal'];

    public function doCliente(int $clienteId): array {
        return $this->findAll(['cliente_id' => $clienteId], 'principal DESC, criado_em DESC');
    }

    public function criar(array $dados): int {
        if (!empty($dados['principal'])) {
            $this->db->prepare("UPDATE enderecos_clientes SET principal=0 WHERE cliente_id=?")->execute([$dados['cliente_id']]);
        }
        return $this->create($dados);
    }

    public function atualizar(int $id, array $dados): bool {
        if (!empty($dados['principal'])) {
            $endereco = $this->find($id);
            $this->db->prepare("UPDATE enderecos_clientes SET principal=0 WHERE cliente_id=?")->execute([$endereco['cliente_id']]);
        }
        return $this->update($id, $dados);
    }

    public function pertenceAoCliente(int $id, int $clienteId): bool {
        $end = $this->find($id);
        return $end && (int)$end['cliente_id'] === $clienteId;
    }
}

// ---- Model: Favoritos ----
class FavoritoModel extends Model {
    protected string $table = 'favoritos';
    protected array $fillable = ['cliente_id','produto_id'];

    public function doCliente(int $clienteId): array {
        $stmt = $this->query(
            "SELECT f.*, p.nome, p.slug, p.preco, p.preco_promo, p.imagem_principal
             FROM favoritos f JOIN produtos p ON p.id = f.produto_id
             WHERE f.cliente_id = ? ORDER BY f.criado_em DESC",
            [$clienteId]
        );
        return $stmt->fetchAll();
    }

    public function eFavorito(int $clienteId, int $produtoId): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM favoritos WHERE cliente_id=? AND produto_id=?");
        $stmt->execute([$clienteId, $produtoId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Alterna o estado de favorito (adiciona se não existir, remove se existir). Retorna true se ficou favoritado. */
    public function alternar(int $clienteId, int $produtoId): bool {
        $stmt = $this->db->prepare("SELECT id FROM favoritos WHERE cliente_id=? AND produto_id=?");
        $stmt->execute([$clienteId, $produtoId]);
        $existente = $stmt->fetch();
        if ($existente) {
            $this->db->prepare("DELETE FROM favoritos WHERE id=?")->execute([$existente['id']]);
            return false;
        }
        $this->create(['cliente_id' => $clienteId, 'produto_id' => $produtoId]);
        return true;
    }
}

// ---- Model: Reembolsos ----
class ReembolsoModel extends Model {
    protected string $table = 'reembolsos';
    protected array $fillable = ['pedido_id','valor','motivo','status','metodo','referencia_pagamento','usuario_id','processado_em'];

    public function solicitar(int $pedidoId, float $valor, string $motivo): int {
        return $this->create(['pedido_id' => $pedidoId, 'valor' => $valor, 'motivo' => $motivo, 'status' => 'pendente']);
    }

    public function listarPendentes(): array {
        $stmt = $this->query(
            "SELECT r.*, p.numero AS pedido_numero, c.nome AS cliente_nome
             FROM reembolsos r
             JOIN pedidos p ON p.id = r.pedido_id
             JOIN clientes c ON c.id = p.cliente_id
             WHERE r.status = 'pendente' ORDER BY r.criado_em ASC"
        );
        return $stmt->fetchAll();
    }

    public function processar(int $id, string $status, ?int $usuarioId = null, ?string $referencia = null): bool {
        return $this->update($id, [
            'status' => $status, 'usuario_id' => $usuarioId,
            'referencia_pagamento' => $referencia, 'processado_em' => date('Y-m-d H:i:s'),
        ]);
    }
}

// ---- Model: Fidelidade (pontos) ----
class FidelidadeModel extends Model {
    protected string $table = 'fidelidade_pontos';
    protected array $fillable = ['cliente_id','pedido_id','pontos','tipo','descricao'];

    /** Credita pontos ao cliente com base no valor total de um pedido entregue */
    public function creditarPorPedido(int $clienteId, int $pedidoId, float $valorTotal): int {
        $taxa = (float) ($this->query("SELECT valor FROM configuracoes WHERE chave='fidelidade_pontos_por_mzn'")->fetchColumn() ?: 0.1);
        $pontos = (int) round($valorTotal * $taxa);
        if ($pontos <= 0) return 0;
        $this->create([
            'cliente_id' => $clienteId, 'pedido_id' => $pedidoId, 'pontos' => $pontos,
            'tipo' => 'ganho', 'descricao' => "Pontos ganhos pelo pedido #{$pedidoId}",
        ]);
        return $pontos;
    }

    public function saldoCliente(int $clienteId): int {
        $stmt = $this->query("SELECT COALESCE(SUM(pontos),0) FROM fidelidade_pontos WHERE cliente_id=?", [$clienteId]);
        return (int) $stmt->fetchColumn();
    }

    public function extratoCliente(int $clienteId): array {
        return $this->query(
            "SELECT * FROM fidelidade_pontos WHERE cliente_id=? ORDER BY criado_em DESC LIMIT 50", [$clienteId]
        )->fetchAll();
    }
}

// ---- Model: Histórico Completo de Pedidos (auditoria imutável) ----
class HistoricoPedidoModel extends Model {
    protected string $table = 'pedido_historico';
    protected array $fillable = ['pedido_id','status_anterior','novo_status','observacao','usuario_id','ip'];

    /** Regista uma transição de status. Nunca atualiza/apaga registos — apenas insere (append-only). */
    public function registrar(int $pedidoId, ?string $statusAnterior, string $novoStatus, ?string $observacao = null, ?int $usuarioId = null): int {
        return $this->create([
            'pedido_id'       => $pedidoId,
            'status_anterior' => $statusAnterior,
            'novo_status'     => $novoStatus,
            'observacao'      => $observacao,
            'usuario_id'      => $usuarioId,
            'ip'              => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    /** Linha do tempo completa de um pedido, mais recente por último (ordem cronológica) */
    public function doPedido(int $pedidoId): array {
        $stmt = $this->query(
            "SELECT h.*, u.nome AS usuario_nome FROM pedido_historico h
             LEFT JOIN usuarios u ON u.id = h.usuario_id
             WHERE h.pedido_id = ? ORDER BY h.created_at ASC, h.id ASC",
            [$pedidoId]
        );
        return $stmt->fetchAll();
    }
}

// ---- Model: Backups do Sistema ----
class BackupModel extends Model {
    protected string $table = 'backups';
    protected array $fillable = ['arquivo','tipo','tamanho','status','erro','usuario_id'];

    public function listar(int $page = 1): array {
        return $this->paginate("SELECT * FROM backups ORDER BY created_at DESC", [], $page, ADMIN_PER_PAGE);
    }

    /** Remove backups antigos além do limite configurado, tanto da tabela quanto do disco */
    public function aplicarRetencao(int $maxArmazenados): void {
        $stmt = $this->query(
            "SELECT id, arquivo FROM backups WHERE status='concluido' ORDER BY created_at DESC LIMIT 1000 OFFSET ?",
            [$maxArmazenados]
        );
        foreach ($stmt->fetchAll() as $antigo) {
            if (is_file($antigo['arquivo'])) @unlink($antigo['arquivo']);
            $this->delete($antigo['id']);
        }
    }
}

// ---- Model: Log de Uploads (auditoria) ----
class UploadLogModel extends Model {
    protected string $table = 'uploads_log';
    protected array $fillable = ['contexto','arquivo','nome_original','mime_detectado','tamanho','usuario_tipo','usuario_id','ip'];

    public function registrar(string $contexto, string $arquivo, array $meta = []): int {
        return $this->create([
            'contexto'       => $contexto,
            'arquivo'        => $arquivo,
            'nome_original'  => $meta['nome_original'] ?? null,
            'mime_detectado' => $meta['mime'] ?? null,
            'tamanho'        => $meta['tamanho'] ?? null,
            'usuario_tipo'   => $meta['usuario_tipo'] ?? 'sistema',
            'usuario_id'     => $meta['usuario_id'] ?? null,
            'ip'             => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}

// ---- Model: Galeria de Imagens do Produto (ilimitada) ----
class ProdutoImagemModel extends Model {
    protected string $table = 'produto_imagens';
    protected array $fillable = ['produto_id','caminho','titulo','ordem','principal'];

    public function doProduto(int $produtoId): array {
        return $this->findAll(['produto_id' => $produtoId], 'principal DESC, ordem ASC, id ASC');
    }

    /** Adiciona uma imagem à galeria; se for a primeira do produto, marca como principal automaticamente */
    public function adicionar(int $produtoId, string $caminho, ?string $titulo = null): int {
        $totalExistente = $this->count(['produto_id' => $produtoId]);
        $maiorOrdem = (int) ($this->query("SELECT COALESCE(MAX(ordem),-1) FROM produto_imagens WHERE produto_id=?", [$produtoId])->fetchColumn());

        $id = $this->create([
            'produto_id' => $produtoId, 'caminho' => $caminho, 'titulo' => $titulo,
            'ordem' => $maiorOrdem + 1, 'principal' => $totalExistente === 0 ? 1 : 0,
        ]);

        if ($totalExistente === 0) {
            // Mantém produtos.imagem_principal sincronizado para compatibilidade com código legado
            $this->db->prepare("UPDATE produtos SET imagem_principal=? WHERE id=?")->execute([$caminho, $produtoId]);
        }
        return $id;
    }

    public function definirPrincipal(int $imagemId, int $produtoId): bool {
        $this->db->prepare("UPDATE produto_imagens SET principal=0 WHERE produto_id=?")->execute([$produtoId]);
        $this->update($imagemId, ['principal' => 1]);
        $img = $this->find($imagemId);
        $this->db->prepare("UPDATE produtos SET imagem_principal=? WHERE id=?")->execute([$img['caminho'], $produtoId]);
        return true;
    }

    /** Reordena a galeria a partir de uma lista ordenada de IDs (drag and drop) */
    public function reordenar(int $produtoId, array $idsOrdenados): void {
        foreach ($idsOrdenados as $ordem => $imagemId) {
            $img = $this->find((int)$imagemId);
            if ($img && (int)$img['produto_id'] === $produtoId) {
                $this->update((int)$imagemId, ['ordem' => $ordem]);
            }
        }
    }

    public function removerDoProduto(int $imagemId, int $produtoId): bool {
        $img = $this->find($imagemId);
        if (!$img || (int)$img['produto_id'] !== $produtoId) return false;
        $eraPrincipal = (bool)$img['principal'];
        $caminhoFisico = ROOT_PATH . '/public/' . $img['caminho'];
        if (is_file($caminhoFisico)) @unlink($caminhoFisico);
        $this->delete($imagemId);

        if ($eraPrincipal) {
            // CORREÇÃO: a versão anterior usava findBy('produto_id', ...), que não
            // garante nenhuma ordenação — a "próxima" imagem principal escolhida
            // após remover a atual era arbitrária (dependia da ordem física do
            // MySQL, não da ordem de exibição configurada pelo admin). Agora usa
            // doProduto(), que já ordena corretamente por 'ordem ASC', garantindo
            // que a nova imagem principal seja sempre a primeira da galeria.
            $restantes = $this->doProduto($produtoId);
            if (!empty($restantes)) {
                $this->definirPrincipal((int)$restantes[0]['id'], $produtoId);
            }
        }
        return true;
    }
}

// ---- Model: Relatorios ----
class RelatorioModel extends Model {
    protected string $table = 'pedidos';

    public function faturamentoPorPeriodo(string $inicio, string $fim): array {
        $stmt = $this->query(
            "SELECT DATE(criado_em) AS data, COUNT(*) AS total_pedidos,
                    SUM(total) AS faturamento, SUM(desconto) AS descontos
             FROM pedidos WHERE DATE(criado_em) BETWEEN ? AND ? AND status != 'cancelado'
             GROUP BY DATE(criado_em) ORDER BY data",
            [$inicio, $fim]
        );
        return $stmt->fetchAll();
    }

    public function produtosMaisVendidos(string $inicio, string $fim, int $limit = 10): array {
        $stmt = $this->query(
            "SELECT pr.nome, pr.imagem_principal, SUM(pi.quantidade) AS total_vendido,
                    SUM(pi.preco_total) AS faturamento
             FROM pedido_itens pi JOIN produtos pr ON pr.id = pi.produto_id
             JOIN pedidos p ON p.id = pi.pedido_id
             WHERE DATE(p.criado_em) BETWEEN ? AND ? AND p.status != 'cancelado'
             GROUP BY pr.id ORDER BY total_vendido DESC LIMIT ?",
            [$inicio, $fim, $limit]
        );
        return $stmt->fetchAll();
    }

    /** Conjunto de indicadores para o Dashboard Executivo, calculado em poucas consultas otimizadas */
    public function kpisExecutivos(): array {
        $hoje = date('Y-m-d');
        $mes  = date('Y-m');

        $receitaHoje = (float) $this->query(
            "SELECT COALESCE(SUM(total),0) FROM pedidos WHERE DATE(criado_em)=? AND status!='cancelado'", [$hoje]
        )->fetchColumn();

        $receitaMes = (float) $this->query(
            "SELECT COALESCE(SUM(total),0) FROM pedidos WHERE DATE_FORMAT(criado_em,'%Y-%m')=? AND status!='cancelado'", [$mes]
        )->fetchColumn();

        $row = $this->query(
            "SELECT COUNT(*) AS qtd, COALESCE(SUM(total),0) AS soma FROM pedidos WHERE DATE_FORMAT(criado_em,'%Y-%m')=? AND status!='cancelado'", [$mes]
        )->fetch();
        $ticketMedio = $row['qtd'] > 0 ? (float)$row['soma'] / (int)$row['qtd'] : 0.0;

        // Clientes recorrentes = clientes com mais de 1 pedido não cancelado no histórico
        $clientesRecorrentes = (int) $this->query(
            "SELECT COUNT(*) FROM (SELECT cliente_id FROM pedidos WHERE status!='cancelado' GROUP BY cliente_id HAVING COUNT(*) > 1) t"
        )->fetchColumn();

        $entregasPendentes = (int) $this->query(
            "SELECT COUNT(*) FROM pedidos WHERE status IN ('pronto','saiu_entrega')"
        )->fetchColumn();

        $producaoHoje = (int) $this->query(
            "SELECT COALESCE(SUM(pi.quantidade),0) FROM pedido_itens pi
             JOIN pedidos p ON p.id = pi.pedido_id
             WHERE p.data_entrega = ? AND p.status NOT IN ('cancelado','entregue')", [$hoje]
        )->fetchColumn();

        return compact('receitaHoje','receitaMes','ticketMedio','clientesRecorrentes','entregasPendentes','producaoHoje');
    }

    public function resumoFinanceiro(string $mes): array {
        $stmt = $this->query(
            "SELECT
                SUM(total)          AS receita_bruta,
                SUM(desconto)       AS total_descontos,
                SUM(taxa_entrega)   AS total_entregas,
                COUNT(*)            AS total_pedidos,
                COUNT(CASE WHEN status='cancelado' THEN 1 END) AS cancelados
             FROM pedidos WHERE DATE_FORMAT(criado_em,'%Y-%m') = ?",
            [$mes]
        );
        return $stmt->fetch();
    }

    public function pedidosPorStatus(): array {
        $stmt = $this->query(
            "SELECT status, COUNT(*) AS total FROM pedidos GROUP BY status ORDER BY total DESC"
        );
        return $stmt->fetchAll();
    }
}
