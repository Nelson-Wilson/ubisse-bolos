<?php
// ============================================================
// UBISSE BOLOS - API REST para Aplicativo Android
// ============================================================

class ApiController {
    private function autenticarToken(): ?array {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        $token  = str_replace('Bearer ', '', $header);
        if (!$token) return null;

        $db   = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM clientes WHERE token_verif=? AND ativo=1");
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    private function requireAuth(): array {
        $cliente = $this->autenticarToken();
        if (!$cliente) { json_erro('Não autenticado.', 401); }
        return $cliente;
    }

    // POST /api/v1/auth/login
    public function login(): void {
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];
        $email   = sanitize($body['email'] ?? '');
        $senha   = $body['senha'] ?? '';
        $model   = new ClienteModel();
        $cliente = $model->autenticar($email, $senha);
        if (!$cliente) { json_erro('Credenciais inválidas.', 401); }

        // Gerar token único
        $token = bin2hex(random_bytes(32));
        Database::getInstance()->prepare("UPDATE clientes SET token_verif=? WHERE id=?")->execute([$token, $cliente['id']]);

        json_resposta(['token' => $token, 'cliente' => $cliente]);
    }

    // POST /api/v1/auth/registro
    public function registro(): void {
        $body  = json_decode(file_get_contents('php://input'), true) ?? [];
        $dados = ['nome'=>sanitize($body['nome']??''),'email'=>sanitize($body['email']??''),'senha'=>$body['senha']??'','telefone'=>sanitize($body['telefone']??'')];
        $erros = validar($dados, ['nome'=>'required|min:3','email'=>'required|email','senha'=>'required|min:8']);
        if ($erros) { json_erro('Dados inválidos.', 422); }
        $model = new ClienteModel();
        if ($model->findBy('email', $dados['email'])) { json_erro('E-mail já cadastrado.', 409); }
        $id = $model->registrar($dados);
        json_resposta(['cliente_id' => $id], 201);
    }

    // GET /api/v1/produtos
    public function produtos(): void {
        $model   = new ProdutoModel();
        $filtros = ['categoria'=>$_GET['categoria']??'','busca'=>$_GET['busca']??''];
        $page    = (int)($_GET['page']??1);
        $dados   = $model->catalogo($filtros, $page);
        json_resposta($dados);
    }

    // GET /api/v1/produtos/{slug}
    public function produto(string $slug): void {
        $model   = new ProdutoModel();
        $produto = $model->findBy('slug', $slug);
        if (!$produto) { json_erro('Produto não encontrado.', 404); }
        json_resposta($model->getCompleto($produto['id']));
    }

    // GET /api/v1/categorias
    public function categorias(): void {
        $model = new CategoriaModel();
        json_resposta($model->comContagem());
    }

    // GET /api/v1/pedidos
    public function pedidos(): void {
        $cliente = $this->requireAuth();
        $page    = (int)($_GET['page']??1);
        $model   = new PedidoModel();
        json_resposta($model->doCliente($cliente['id'], $page));
    }

    // POST /api/v1/pedidos
    public function criarPedido(): void {
        $cliente = $this->requireAuth();
        $body    = json_decode(file_get_contents('php://input'), true) ?? [];

        if (empty($body['itens'])) { json_erro('Itens obrigatórios.'); }

        $prodModel = new ProdutoModel();
        $itens     = [];
        $subtotal  = 0;

        foreach ($body['itens'] as $item) {
            $prod = $prodModel->find((int)($item['produto_id']??0));
            if (!$prod || !$prod['ativo']) { json_erro("Produto inválido: {$item['produto_id']}"); }
            $preco   = (float)($prod['preco_promo'] ?: $prod['preco']);
            $qtd     = max(1,(int)($item['quantidade']??1));
            $total   = $preco * $qtd;
            $subtotal += $total;
            $itens[] = ['produto_id'=>$prod['id'],'quantidade'=>$qtd,'preco_unitario'=>$preco,'preco_total'=>$total,'personalizacoes'=>$item['personalizacoes']??[],'observacao'=>sanitize($item['observacao']??'')];
        }

        $dados = [
            'cliente_id'       => $cliente['id'],
            'status'           => 'aguardando_pagamento',
            'tipo_entrega'     => sanitize($body['tipo_entrega']??'retirada'),
            'subtotal'         => $subtotal,
            'desconto'         => 0,
            'taxa_entrega'     => (($body['tipo_entrega']??'')!=='retirada') ? 50.00 : 0.00,
            'total'            => $subtotal + ((($body['tipo_entrega']??'')!=='retirada') ? 50.00 : 0),
            'metodo_pagamento' => sanitize($body['metodo_pagamento']??''),
            'data_entrega'     => $body['data_entrega']??null,
            'observacoes'      => sanitize($body['observacoes']??''),
        ];

        $model    = new PedidoModel();
        $pedidoId = $model->criar($dados, $itens);
        $pedido   = $model->getCompleto($pedidoId);
        json_resposta($pedido, 201);
    }

    // POST /api/v1/pedidos/{id}/comprovativo
    public function uploadComprovativo(int $id): void {
        $cliente = $this->requireAuth();
        $db      = Database::getInstance();
        $stmt    = $db->prepare("SELECT id FROM pedidos WHERE id=? AND cliente_id=?");
        $stmt->execute([$id, $cliente['id']]);
        if (!$stmt->fetch()) { json_erro('Pedido não encontrado.', 404); }

        if (empty($_FILES['comprovativo'])) { json_erro('Arquivo obrigatório.'); }
        $upload = upload_arquivo($_FILES['comprovativo'], 'comprovativos', UPLOAD_ALLOWED_DOCS);
        if (!$upload['ok']) { json_erro($upload['erro']); }

        $db->prepare("INSERT INTO comprovativos_pagamento (pedido_id,arquivo,tipo_arquivo,tamanho_bytes) VALUES (?,?,?,?)")
           ->execute([$id, $upload['arquivo'], $upload['mime'], $upload['tamanho']]);

        json_resposta(['arquivo' => imagem_url($upload['arquivo'])], 201);
    }

    // GET /api/v1/perfil
    public function perfil(): void {
        $cliente = $this->requireAuth();
        unset($cliente['senha'], $cliente['token_verif'], $cliente['token_reset']);
        json_resposta($cliente);
    }
}
