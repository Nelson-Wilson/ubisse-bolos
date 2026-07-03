<?php
// ============================================================
// UBISSE BOLOS - Controllers do Site do Cliente
// ============================================================

// ============================================================
// Cliente: Autenticação
// ============================================================
class ClienteAuthController extends BaseController {
    private ClienteModel $model;

    public function __construct() { $this->model = new ClienteModel(); }

    public function loginForm(): void {
        AuthMiddleware::guestOnly('cliente');
        $this->view('auth/login');
    }

    public function login(): void {
        AuthMiddleware::guestOnly('cliente');
        if (!RateLimit::check('cliente_login') || !rate_limit_persistente('cliente_login_' . ($this->post('email') ?: ''), 5, 300)) {
            flash('erro','Muitas tentativas. Aguarde 5 minutos.');
            $this->redirect(APP_URL.'/cliente/login');
        }
        verificar_csrf();
        $email = $this->post('email');
        $senha = $_POST['senha'] ?? '';
        $cliente = $this->model->autenticar($email, $senha);
        if (!$cliente) {
            $existente = $this->model->findBy('email', $email);
            if ($existente && !empty($existente['bloqueado_ate']) && strtotime($existente['bloqueado_ate']) > time()) {
                $minutos = ceil((strtotime($existente['bloqueado_ate']) - time()) / 60);
                flash('erro', "Conta temporariamente bloqueada por excesso de tentativas. Tente novamente em {$minutos} minuto(s).");
            } else {
                registrar_log('login_falhou', 'autenticacao_cliente', "Tentativa de login falhada para e-mail: {$email}");
                flash('erro','E-mail ou senha incorretos.');
            }
            $this->redirect(APP_URL.'/cliente/login');
        }
        $_SESSION['cliente_id'] = $cliente['id'];
        $_SESSION['cliente']    = $cliente;
        session_regenerate_id(true);
        registrar_log('login', 'autenticacao_cliente', "Login efectuado por {$cliente['nome']}");
        $redir = $_SESSION['redirect_after_login'] ?? APP_URL.'/cliente/minha-conta';
        unset($_SESSION['redirect_after_login']);
        $this->redirect($redir);
    }

    public function registroForm(): void {
        AuthMiddleware::guestOnly('cliente');
        $this->view('auth/registro');
    }

    public function registro(): void {
        AuthMiddleware::guestOnly('cliente');
        verificar_csrf();
        $dados = [
            'nome'      => $this->post('nome'),
            'email'     => $this->post('email'),
            'telefone'  => $this->post('telefone'),
            'senha'     => $_POST['senha'] ?? '',
        ];
        $erros = validar($dados, ['nome'=>'required|min:3','email'=>'required|email','senha'=>'required|min:8']);
        if ($erros) { flash('erro', implode(' ', $erros)); $this->redirect(APP_URL.'/cliente/registro'); }
        if ($this->model->findBy('email', $dados['email'])) {
            flash('erro','Este e-mail já está cadastrado.'); $this->redirect(APP_URL.'/cliente/registro');
        }
        $id = $this->model->registrar($dados);
        $cliente = $this->model->find($id);
        $_SESSION['cliente_id'] = $id;
        $_SESSION['cliente']    = $cliente;
        session_regenerate_id(true);
        registrar_log('registro', 'autenticacao_cliente', "Novo cliente registado: {$dados['nome']}");

        enviar_email($dados['email'], 'Bem-vindo à ' . APP_NAME . '!',
            "<h2>Olá, {$dados['nome']}!</h2>
             <p>A sua conta foi criada com sucesso. Estamos felizes em ter você como cliente.</p>
             <p>Explore o nosso catálogo e faça já a sua primeira encomenda.</p>
             <p><a href=\"" . APP_URL . "/catalogo\">Ver catálogo</a></p>");

        flash('sucesso','Bem-vindo à Ubisse Bolos!');
        $this->redirect(APP_URL.'/cliente/minha-conta');
    }

    public function logout(): void {
        $cliente = cliente_atual();
        if ($cliente) registrar_log('logout', 'autenticacao_cliente', "Logout efectuado por {$cliente['nome']}");
        unset($_SESSION['cliente_id'], $_SESSION['cliente'], $_SESSION['carrinho']);
        flash('info','Sessão encerrada.');
        $this->redirect(APP_URL.'/cliente/login');
    }

    public function esqueciSenhaForm(): void {
        AuthMiddleware::guestOnly('cliente');
        $this->view('auth/esqueci_senha');
    }

    public function esqueciSenha(): void {
        AuthMiddleware::guestOnly('cliente');
        verificar_csrf();
        if (!rate_limit_persistente('cliente_esqueci_senha', 5, 600)) {
            flash('erro', 'Muitas tentativas. Tente novamente mais tarde.');
            $this->redirect(APP_URL.'/cliente/esqueci-senha');
        }
        $email = $this->post('email');
        $token = $this->model->gerarTokenReset($email);
        if ($token) {
            $link = APP_URL . '/cliente/resetar-senha/' . $token;
            enviar_email($email, 'Recuperação de senha — ' . APP_NAME,
                "<p>Foi solicitada a redefinição da sua senha.</p>
                 <p><a href=\"{$link}\">Clique aqui para definir uma nova senha</a> (válido por 1 hora).</p>
                 <p>Se não foi você quem solicitou, ignore este e-mail.</p>");
            registrar_log('solicitou_reset_senha', 'autenticacao_cliente', "Reset de senha solicitado para {$email}");
        }
        // Mensagem genérica propositadamente, para não revelar se o e-mail existe
        flash('sucesso','Se o e-mail existir na nossa base, enviámos as instruções de recuperação.');
        $this->redirect(APP_URL.'/cliente/login');
    }

    public function resetarSenhaForm(string $token): void {
        AuthMiddleware::guestOnly('cliente');
        if (!$this->model->validarTokenReset($token)) {
            flash('erro','Link de recuperação inválido ou expirado.');
            $this->redirect(APP_URL.'/cliente/esqueci-senha');
        }
        $this->view('auth/resetar_senha', compact('token'));
    }

    public function resetarSenha(): void {
        AuthMiddleware::guestOnly('cliente');
        verificar_csrf();
        $token = $this->post('token');
        $senha = $_POST['senha'] ?? '';
        $confirmacao = $_POST['confirmacao'] ?? '';

        if (strlen($senha) < 8) {
            flash('erro','A senha deve ter pelo menos 8 caracteres.');
            $this->redirect(APP_URL.'/cliente/resetar-senha/'.$token);
        }
        if ($senha !== $confirmacao) {
            flash('erro','As senhas não coincidem.');
            $this->redirect(APP_URL.'/cliente/resetar-senha/'.$token);
        }
        if (!$this->model->redefinirSenhaComToken($token, $senha)) {
            flash('erro','Link de recuperação inválido ou expirado.');
            $this->redirect(APP_URL.'/cliente/esqueci-senha');
        }
        registrar_log('redefiniu_senha', 'autenticacao_cliente', 'Senha de cliente redefinida via token de recuperação');
        flash('sucesso','Senha redefinida com sucesso! Faça login.');
        $this->redirect(APP_URL.'/cliente/login');
    }
}

// ============================================================
// Cliente: Conta
// ============================================================
class ClienteContaController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireCliente();
        $cliente  = cliente_atual();
        $model    = new PedidoModel();
        $pedidos  = $model->doCliente($cliente['id'], 1)['data'];
        $this->view('conta/index', compact('cliente','pedidos'));
    }

    public function pedidos(): void {
        AuthMiddleware::requireCliente();
        $cliente = cliente_atual();
        $page    = (int)($this->get('page') ?: 1);
        $model   = new PedidoModel();
        $resultado = $model->doCliente($cliente['id'], $page);
        $pedidos = $resultado['data'];
        $this->view('conta/index', compact('cliente','pedidos'));
    }

    public function pedidoDetalhe(string $numero): void {
        AuthMiddleware::requireCliente();
        $cliente = cliente_atual();
        $db      = Database::getInstance();
        $stmt    = $db->prepare("SELECT id FROM pedidos WHERE numero=? AND cliente_id=?");
        $stmt->execute([$numero, $cliente['id']]);
        $row = $stmt->fetch();
        if (!$row) { flash('erro','Pedido não encontrado.'); $this->redirect(APP_URL.'/cliente/pedidos'); }
        $model  = new PedidoModel();
        $pedido = $model->getCompleto($row['id']);
        $this->view('conta/pedido_detalhe', compact('pedido'));
    }

    public function perfilForm(): void {
        AuthMiddleware::requireCliente();
        $cliente = cliente_atual();
        $this->view('conta/perfil', compact('cliente'));
    }

    public function perfilSalvar(): void {
        AuthMiddleware::requireCliente();
        verificar_csrf();
        $cliente = cliente_atual();
        $model   = new ClienteModel();

        $dados = [
            'nome'            => $this->post('nome'),
            'telefone'        => $this->post('telefone'),
            'nuit'            => $this->post('nuit') ?: null,
            'data_nascimento' => $this->post('data_nascimento') ?: null,
            'genero'          => $this->post('genero') ?: null,
        ];
        $erros = validar($dados, ['nome' => 'required|min:3']);
        if ($erros) { flash('erro', implode(' ', $erros)); $this->redirect(APP_URL.'/cliente/perfil'); }

        if (!empty($_FILES['avatar']['name'])) {
            $upload = upload_arquivo($_FILES['avatar'], 'avatars', UPLOAD_ALLOWED_IMAGES);
            if ($upload['ok']) $dados['avatar'] = $upload['arquivo'];
        }

        $novaSenha = $_POST['nova_senha'] ?? '';
        if ($novaSenha !== '') {
            $atual = $model->find($cliente['id']); // find() retorna todos os campos, incluindo senha (hideFields só se aplica em autenticar/findBy)
            if (!password_verify($_POST['senha_atual'] ?? '', $atual['senha'])) {
                flash('erro', 'Senha atual incorreta.'); $this->redirect(APP_URL.'/cliente/perfil');
            }
            if (strlen($novaSenha) < 8) { flash('erro', 'A nova senha deve ter pelo menos 8 caracteres.'); $this->redirect(APP_URL.'/cliente/perfil'); }
            $dados['senha'] = password_hash($novaSenha, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $model->update($cliente['id'], $dados);
        $_SESSION['cliente'] = $model->find($cliente['id']);
        registrar_log('atualizou_perfil', 'clientes', "Cliente {$cliente['nome']} atualizou o perfil");
        flash('sucesso', 'Perfil atualizado com sucesso!');
        $this->redirect(APP_URL.'/cliente/perfil');
    }

    public function enderecos(): void {
        AuthMiddleware::requireCliente();
        $cliente   = cliente_atual();
        $enderecos = (new EnderecoModel())->doCliente($cliente['id']);
        $this->view('conta/enderecos', compact('enderecos'));
    }

    public function enderecoSalvar(): void {
        AuthMiddleware::requireCliente();
        verificar_csrf();
        $cliente = cliente_atual();
        $model   = new EnderecoModel();
        $id      = (int)$this->post('id');

        $dados = [
            'cliente_id' => $cliente['id'],
            'apelido'    => $this->post('apelido') ?: 'Principal',
            'endereco'   => $this->post('endereco'),
            'bairro'     => $this->post('bairro'),
            'cidade'     => $this->post('cidade') ?: 'Maputo',
            'provincia'  => $this->post('provincia') ?: 'Maputo',
            'referencia' => $this->post('referencia'),
            'principal'  => isset($_POST['principal']) ? 1 : 0,
        ];
        $erros = validar($dados, ['endereco' => 'required|min:5']);
        if ($erros) { flash('erro', implode(' ', $erros)); $this->redirect(APP_URL.'/cliente/enderecos'); }

        if ($id && $model->pertenceAoCliente($id, $cliente['id'])) {
            $model->atualizar($id, $dados);
            flash('sucesso', 'Endereço atualizado!');
        } else {
            $model->criar($dados);
            flash('sucesso', 'Endereço adicionado!');
        }
        $this->redirect(APP_URL.'/cliente/enderecos');
    }

    public function enderecoExcluir(int $id): void {
        AuthMiddleware::requireCliente();
        verificar_csrf();
        $cliente = cliente_atual();
        $model   = new EnderecoModel();
        if ($model->pertenceAoCliente($id, $cliente['id'])) {
            $model->delete($id);
            flash('sucesso', 'Endereço removido.');
        }
        $this->redirect(APP_URL.'/cliente/enderecos');
    }

    public function favoritos(): void {
        AuthMiddleware::requireCliente();
        $cliente   = cliente_atual();
        $favoritos = (new FavoritoModel())->doCliente($cliente['id']);
        $this->view('conta/favoritos', compact('favoritos'));
    }

    /** Endpoint AJAX para favoritar/desfavoritar um produto a partir de qualquer página */
    public function favoritoToggle(): void {
        AuthMiddleware::requireCliente();
        verificar_csrf();
        $cliente   = cliente_atual();
        $produtoId = (int)$this->post('produto_id');
        $favoritado = (new FavoritoModel())->alternar($cliente['id'], $produtoId);
        $this->json(['favoritado' => $favoritado]);
    }

    /** Repete um pedido anterior: adiciona todos os itens novamente ao carrinho */
    public function repetirPedido(string $numero): void {
        AuthMiddleware::requireCliente();
        $cliente = cliente_atual();
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM pedidos WHERE numero=? AND cliente_id=?");
        $stmt->execute([$numero, $cliente['id']]);
        $row = $stmt->fetch();
        if (!$row) { flash('erro','Pedido não encontrado.'); $this->redirect(APP_URL.'/cliente/pedidos'); }

        $pedido = (new PedidoModel())->getCompleto($row['id']);
        $adicionados = 0;
        foreach ($pedido['itens'] as $item) {
            $stmtP = $db->prepare("SELECT * FROM produtos WHERE id=? AND ativo=1");
            $stmtP->execute([$item['produto_id']]);
            $produto = $stmtP->fetch();
            if (!$produto) continue; // produto pode ter sido descontinuado
            $quantidade = (int)$item['quantidade'];
            carrinho_adicionar([
                'produto_id'      => $produto['id'],
                'nome'            => $produto['nome'],
                'imagem'          => $produto['imagem_principal'],
                'preco_unitario'  => (float)$item['preco_unitario'],
                'preco_total'     => (float)$item['preco_unitario'] * $quantidade,
                'quantidade'      => $quantidade,
                'personalizacoes' => json_decode($item['personalizacoes'] ?? '[]', true) ?: [],
                'observacao'      => $item['observacao'],
            ]);
            $adicionados++;
        }

        if ($adicionados === 0) {
            flash('erro','Os produtos deste pedido já não estão disponíveis.');
        } else {
            flash('sucesso', "{$adicionados} item(ns) adicionado(s) ao carrinho a partir do pedido anterior!");
        }
        $this->redirect(APP_URL.'/carrinho');
    }

    /** Lista as notificações do cliente (timeline de pedidos, pagamentos, etc.) — apenas as relativas aos SEUS pedidos */
    public function notificacoes(): void {
        AuthMiddleware::requireCliente();
        $cliente = cliente_atual();
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT n.* FROM notificacoes n
             JOIN pedidos p ON p.id = n.referencia_id AND n.referencia_tipo = 'pedido'
             WHERE p.cliente_id = ?
             ORDER BY n.criado_em DESC LIMIT 50"
        );
        $stmt->execute([$cliente['id']]);
        $notificacoes = $stmt->fetchAll();
        $this->view('conta/notificacoes', compact('notificacoes'));
    }

    public function uploadComprovativo(): void {
        AuthMiddleware::requireCliente();
        verificar_csrf();
        $pedidoId = (int)$this->post('pedido_id');
        $cliente  = cliente_atual();
        $db       = Database::getInstance();

        // Verificar se pedido é do cliente
        $stmt = $db->prepare("SELECT id,status FROM pedidos WHERE id=? AND cliente_id=?");
        $stmt->execute([$pedidoId, $cliente['id']]);
        $pedido = $stmt->fetch();
        if (!$pedido || $pedido['status'] !== 'aguardando_pagamento') {
            flash('erro','Não é possível enviar comprovativo para este pedido.');
            $this->redirect(APP_URL.'/cliente/pedidos');
        }

        if (empty($_FILES['comprovativo']['name'])) {
            flash('erro','Selecione um arquivo.'); $this->redirect(APP_URL.'/cliente/pedido/'.$this->post('numero'));
        }

        $upload = upload_arquivo($_FILES['comprovativo'], 'comprovativos', UPLOAD_ALLOWED_DOCS);
        if (!$upload['ok']) { flash('erro', $upload['erro']); $this->redirect(APP_URL.'/cliente/pedidos'); }

        // CORREÇÃO DE AUDITORIA: o tipo do arquivo gravado no banco agora usa
        // $upload['mime'] — o tipo MIME real, detectado no servidor a partir
        // do conteúdo do próprio arquivo (via finfo em UploadSecurityService).
        // Anteriormente era usado $_FILES[...]['type'], que vem de um cabeçalho
        // HTTP enviado pelo navegador do cliente e pode ser livremente
        // falsificado, deixando o admin com uma informação não confiável ao
        // decidir como abrir/exibir o comprovativo depois.
        $db->prepare(
            "INSERT INTO comprovativos_pagamento (pedido_id,arquivo,tipo_arquivo,tamanho_bytes) VALUES (?,?,?,?)"
        )->execute([
            $pedidoId, $upload['arquivo'],
            $upload['mime'],
            $upload['tamanho'],
        ]);

        flash('sucesso','Comprovativo enviado! Aguarde a verificação.');
        $this->redirect(APP_URL.'/cliente/pedido/'.$this->post('numero'));
    }
}

// ============================================================
// Site: Página Inicial e Catálogo
// ============================================================
class SiteController extends BaseController {
    public function home(): void {
        $prodModel  = new ProdutoModel();
        $catModel   = new CategoriaModel();
        // Cache de 5 minutos: a página inicial é a mais visitada do site e não exige dados em tempo real
        $destaques     = cache_lembrar('home_destaques', 300, fn() => $prodModel->catalogo(['destaque'=>true], 1)['data']);
        $mais_vendidos = cache_lembrar('home_mais_vendidos', 300, fn() => $prodModel->maisVendidos(3));
        $categorias    = cache_lembrar('categorias_ativas', 300, fn() => $catModel->ativas());
        $this->view('home', compact('destaques','mais_vendidos','categorias'));
    }

    public function catalogo(): void {
        $prodModel  = new ProdutoModel();
        $catModel   = new CategoriaModel();
        $categorias = $catModel->ativas();
        $page       = (int)($this->get('page') ?: 1);
        $filtros    = [
            'categoria' => $this->get('categoria'),
            'busca'     => $this->get('busca'),
            'preco_min' => $this->get('preco_min'),
            'preco_max' => $this->get('preco_max'),
            'ordem'     => $this->get('ordem'),
        ];
        $produtos = $prodModel->catalogo($filtros, $page);
        $this->view('catalogo', compact('produtos','categorias','filtros'));
    }

    public function produto(string $slug): void {
        $prodModel = new ProdutoModel();
        $produto   = $prodModel->findBy('slug', $slug);
        if (!$produto || !$produto['ativo']) { http_response_code(404); $this->view('404'); return; }
        $produto   = $prodModel->getCompleto($produto['id']);
        $relacionados = $prodModel->relacionados($produto['id'], $produto['categoria_id']);
        $avaliacoes   = Database::getInstance()->prepare(
            "SELECT a.*, cl.nome AS cliente_nome FROM avaliacoes a JOIN clientes cl ON cl.id=a.cliente_id
             WHERE a.produto_id=? AND a.aprovado=1 ORDER BY a.criado_em DESC LIMIT 10"
        );
        $avaliacoes->execute([$produto['id']]);
        $avaliacoes = $avaliacoes->fetchAll();
        $this->view('produto', compact('produto','relacionados','avaliacoes'));
    }
}

// ============================================================
// Site: Carrinho
// ============================================================
class CarrinhoController extends BaseController {
    public function index(): void {
        $carrinho = carrinho_total();
        $this->view('carrinho', compact('carrinho'));
    }

    public function adicionar(): void {
        verificar_csrf();

        $prodModel = new ProdutoModel();
        $produto   = $prodModel->find((int)$this->post('produto_id'));
        if (!$produto || !$produto['ativo']) {
            $this->json(['erro' => 'Produto não disponível.'], 404); return;
        }

        // Recebe as personalizações em bruto do formulário (texto livre/seleções)
        $personalizacoesEnviadas = [];
        if (!empty($_POST['personalizacoes']) && is_array($_POST['personalizacoes'])) {
            foreach ($_POST['personalizacoes'] as $k => $v) {
                $personalizacoesEnviadas[sanitize($k)] = sanitize($v);
            }
        }

        // SEGURANÇA: o preço dos extras NUNCA é confiado a partir do POST do cliente.
        // É sempre recalculado no servidor a partir das opções reais cadastradas
        // para este produto em `valores_opcao`. Qualquer valor de "extras" enviado
        // pelo cliente é ignorado por completo.
        $resultado       = $prodModel->calcularExtrasReais($produto['id'], $personalizacoesEnviadas);
        $extrasReais     = $resultado['extras'];
        $personalizacoes = $resultado['personalizacoes_validas'];

        // Preço base: sempre lido diretamente do banco, nunca do POST
        $precoBase  = (float)$produto['preco_promo'] ?: (float)$produto['preco'];
        $precoFinal = $precoBase + $extrasReais;

        $quantidade = max(1, (int)$this->post('quantidade'));
        carrinho_adicionar([
            'produto_id'      => $produto['id'],
            'nome'            => $produto['nome'],
            'imagem'          => $produto['imagem_principal'],
            'preco_unitario'  => $precoFinal,
            'preco_total'     => $precoFinal * $quantidade,
            'quantidade'      => $quantidade,
            'personalizacoes' => $personalizacoes,
            'observacao'      => $this->post('observacao'),
        ]);

        $carrinho = carrinho_total();
        $this->json(['sucesso'=>true, 'quantidade'=>$carrinho['quantidade'], 'subtotal'=>moeda($carrinho['subtotal'])]);
    }

    public function remover(): void {
        verificar_csrf();
        $index = (int)$this->post('index');
        carrinho_remover($index);
        $carrinho = carrinho_total();
        $this->json(['sucesso'=>true, 'quantidade'=>$carrinho['quantidade'], 'subtotal'=>moeda($carrinho['subtotal'])]);
    }

    public function atualizar(): void {
        verificar_csrf();
        $index = (int)$this->post('index');
        $qtd   = max(1, (int)$this->post('quantidade'));

        if (isset($_SESSION['carrinho'][$index])) {
            // O preço unitário já foi validado no momento de adicionar() e está
            // guardado de forma confiável na sessão (nunca é re-lido do POST aqui).
            // Apenas a quantidade é recalculada, preservando o preço já validado.
            $_SESSION['carrinho'][$index]['quantidade']  = $qtd;
            $_SESSION['carrinho'][$index]['preco_total'] = $_SESSION['carrinho'][$index]['preco_unitario'] * $qtd;
        }
        $carrinho = carrinho_total();
        $this->json(['sucesso'=>true, 'subtotal'=>moeda($carrinho['subtotal'])]);
    }
}

// ============================================================
// Site: Checkout
// ============================================================
class CheckoutController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireCliente();
        $carrinho = carrinho_total();
        if (empty($carrinho['itens'])) {
            flash('info','Carrinho vazio.'); $this->redirect(APP_URL.'/catalogo');
        }
        $cliente  = cliente_atual();
        $clienteModel = new ClienteModel();
        $cliente_full = $clienteModel->getComEnderecos($cliente['id']);
        $db    = Database::getInstance();
        $config = [];
        $stmt  = $db->query("SELECT chave,valor FROM configuracoes");
        foreach ($stmt->fetchAll() as $c) $config[$c['chave']] = $c['valor'];
        $this->view('checkout', compact('carrinho','cliente_full','config'));
    }

    public function finalizar(): void {
        AuthMiddleware::requireCliente();
        verificar_csrf();

        if (!rate_limit_persistente('checkout_finalizar_' . (cliente_atual()['id'] ?? ''), 10, 300)) {
            flash('erro','Muitas tentativas de finalização. Aguarde um momento.');
            $this->redirect(APP_URL.'/checkout');
        }

        $carrinho = carrinho_total();
        if (empty($carrinho['itens'])) { flash('erro','Carrinho vazio.'); $this->redirect(APP_URL.'/carrinho'); }

        $cliente    = cliente_atual();
        $enderecoId = (int)$this->post('endereco_id') ?: null;
        $tipoEntrega= $this->post('tipo_entrega') ?: 'retirada';
        $metodo     = $this->post('metodo_pagamento');
        $dataEntrega= $this->post('data_entrega');
        $horaEntrega= $this->post('hora_entrega');
        $obs        = $this->post('observacoes');

        // Prazo mínimo
        $db     = Database::getInstance();
        $stmt   = $db->query("SELECT valor FROM configuracoes WHERE chave='prazo_minimo_pedido'");
        $prazo  = (int)($stmt->fetchColumn() ?: 48);
        if ($dataEntrega && strtotime($dataEntrega) < strtotime("+{$prazo} hours")) {
            flash('erro',"A data de entrega deve ser com pelo menos {$prazo}h de antecedência.");
            $this->redirect(APP_URL.'/checkout');
        }

        // ---- Controlo de capacidade produtiva ----
        // Garante que a confeitaria não aceita mais pedidos do que consegue produzir no dia escolhido.
        $totalItensPedido = array_sum(array_column($carrinho['itens'], 'quantidade'));
        $capacidadeModel  = new CapacidadeProducaoModel();
        if ($dataEntrega) {
            if (!$capacidadeModel->podeReservar($dataEntrega, $totalItensPedido)) {
                $disponivel = $capacidadeModel->disponibilidade($dataEntrega);
                flash('erro', "Capacidade de produção esgotada para o dia escolhido. Vagas disponíveis: {$disponivel}. Por favor, escolha outra data.");
                $this->redirect(APP_URL.'/checkout');
            }
        }

        // ---- Verificação de disponibilidade de ingredientes ----
        $receitaModel = new ReceitaModel();
        $faltando = [];
        foreach ($carrinho['itens'] as $item) {
            $faltando = array_merge($faltando, $receitaModel->verificarDisponibilidade((int)$item['produto_id'], (int)$item['quantidade']));
        }
        if ($faltando) {
            $lista = implode('; ', array_map(fn($f) => "{$f['ingrediente']}", $faltando));
            flash('erro', "Não foi possível concluir o pedido: estoque insuficiente para produzir os itens ({$lista}). Tente novamente mais tarde.");
            $this->redirect(APP_URL.'/checkout');
        }

        $stmt     = $db->query("SELECT valor FROM configuracoes WHERE chave='taxa_entrega_padrao'");
        $taxaEntrega = $tipoEntrega === 'entrega' ? (float)($stmt->fetchColumn() ?: 50) : 0;

        $subtotal  = $carrinho['subtotal'];
        $desconto  = 0;

        // Cupom (validação centralizada via CupomModel)
        $couponId = null;
        $cupomModel = new CupomModel();
        if (!empty($_POST['coupon'])) {
            $resultado = $cupomModel->validar($this->post('coupon'), $subtotal);
            if ($resultado['ok']) {
                $desconto = $resultado['desconto'];
                $couponId = $resultado['cupom']['id'];
            }
        }

        $total = $subtotal - $desconto + $taxaEntrega;

        // Reserva a capacidade produtiva antes de criar o pedido (operação atómica)
        if ($dataEntrega && !$capacidadeModel->reservar($dataEntrega, $totalItensPedido)) {
            flash('erro','A capacidade de produção para esta data foi esgotada enquanto finalizava o pedido. Por favor escolha outra data.');
            $this->redirect(APP_URL.'/checkout');
        }

        $pedidoModel = new PedidoModel();
        $dados = [
            'cliente_id'       => $cliente['id'],
            'endereco_id'      => $enderecoId,
            'status'           => 'aguardando_pagamento',
            'tipo_entrega'     => $tipoEntrega,
            'subtotal'         => $subtotal,
            'desconto'         => $desconto,
            'taxa_entrega'     => $taxaEntrega,
            'total'            => $total,
            'metodo_pagamento' => $metodo,
            'data_entrega'     => $dataEntrega ?: null,
            'hora_entrega'     => $horaEntrega ?: null,
            'observacoes'      => $obs,
            'coupon_id'        => $couponId,
        ];

        $itens = array_map(fn($item) => [
            'produto_id'     => $item['produto_id'],
            'quantidade'     => $item['quantidade'],
            'preco_unitario' => $item['preco_unitario'],
            'preco_total'    => $item['preco_total'],
            'personalizacoes'=> $item['personalizacoes'],
            'observacao'     => $item['observacao'],
        ], $carrinho['itens']);

        try {
            $pedidoId = $pedidoModel->criar($dados, $itens);
        } catch (Exception $e) {
            // Reverte a reserva de capacidade em caso de falha na criação do pedido
            if ($dataEntrega) $capacidadeModel->liberar($dataEntrega, $totalItensPedido);
            flash('erro','Não foi possível concluir o seu pedido. Tente novamente.');
            $this->redirect(APP_URL.'/checkout');
        }

        if ($couponId) $cupomModel->registrarUso($couponId);

        $pedido = $pedidoModel->getCompleto($pedidoId);

        registrar_log('criou_pedido', 'pedidos', "Pedido #{$pedido['numero']} criado pelo cliente {$cliente['nome']}", null, ['pedido_id' => $pedidoId, 'cliente_id' => $cliente['id']]);
        (new NotificacaoModel())->criar('novo_pedido', 'Novo pedido recebido', "Pedido #{$pedido['numero']} foi recebido e aguarda pagamento.", 'pedido', $pedidoId);

        enviar_email($cliente['email'], 'Pedido #' . $pedido['numero'] . ' recebido — ' . APP_NAME,
            "<h2>Obrigado pelo seu pedido, {$cliente['nome']}!</h2>
             <p>Recebemos o seu pedido <strong>#{$pedido['numero']}</strong> no valor de " . moeda($pedido['total']) . ".</p>
             <p>Estamos a aguardar a confirmação do pagamento para iniciar a produção.</p>
             <p><a href=\"" . APP_URL . "/cliente/pedido/{$pedido['numero']}\">Acompanhar o meu pedido</a></p>");

        carrinho_limpar();
        $this->redirect(APP_URL.'/checkout/confirmacao/' . $pedido['numero']);
    }

    public function confirmacao(string $numero): void {
        AuthMiddleware::requireCliente();
        $cliente = cliente_atual();
        $db      = Database::getInstance();
        $stmt    = $db->prepare("SELECT id FROM pedidos WHERE numero=? AND cliente_id=?");
        $stmt->execute([$numero, $cliente['id']]);
        $row = $stmt->fetch();
        if (!$row) { $this->redirect(APP_URL.'/cliente/pedidos'); }
        $model  = new PedidoModel();
        $pedido = $model->getCompleto($row['id']);
        $this->view('checkout_confirmacao', compact('pedido'));
    }

    public function verificarCoupon(): void {
        $codigo   = sanitize($_POST['codigo'] ?? '');
        $subtotal = (float)($_POST['subtotal'] ?? 0);
        $resultado = (new CupomModel())->validar($codigo, $subtotal);
        if (!$resultado['ok']) {
            $this->json(['valido' => false, 'mensagem' => $resultado['mensagem']]);
        }
        $this->json([
            'valido' => true,
            'desconto' => $resultado['desconto'],
            'desconto_fmt' => moeda($resultado['desconto']),
            'codigo' => $codigo,
        ]);
    }

    /** Endpoint AJAX: consulta disponibilidade de capacidade produtiva para uma data, usado no checkout */
    public function capacidadeDisponivel(): void {
        $data = sanitize($_GET['data'] ?? '');
        if (!$data || !strtotime($data)) { $this->json(['erro' => 'Data inválida.'], 422); return; }
        $disponivel = (new CapacidadeProducaoModel())->disponibilidade($data);
        $this->json(['data' => $data, 'disponivel' => $disponivel]);
    }
}