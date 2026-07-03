<?php
// ============================================================
// UBISSE BOLOS - Controllers Administrativos
// ============================================================

// ---- Controller Base ----
abstract class BaseController {
    protected function view(string $template, array $dados = [], bool $isAdmin = false): void {
        extract($dados);
        $base = $isAdmin ? 'admin' : 'client';
        $path = APP_PATH . "/views/{$base}/{$template}.php";

        if (!file_exists($path)) {
            http_response_code(404);
            die("View não encontrada: {$template}");
        }

        ob_start();
        require $path;
        $conteudo = ob_get_clean();

        // Se a view já é uma página HTML completa (ex: telas de login),
        // não envolver no layout do painel.
        if (stripos(ltrim($conteudo), '<!DOCTYPE html') === 0) {
            echo $conteudo;
            return;
        }

        $layout = APP_PATH . "/views/{$base}/layout.php";
        if (file_exists($layout)) {
            require $layout;
        } else {
            echo $conteudo;
        }
    }

    protected function json(mixed $data, int $code = 200): void {
        json_resposta($data, $code);
    }

    protected function erro(string $msg, int $code = 400): void {
        json_erro($msg, $code);
    }

    protected function redirect(string $url): void {
        redirecionar($url);
    }

    protected function post(string $key, mixed $default = null): mixed {
        return sanitize($_POST[$key] ?? $default);
    }

    protected function get(string $key, mixed $default = null): mixed {
        return sanitize($_GET[$key] ?? $default);
    }
}

// ============================================================
// ADMIN: Autenticação
// ============================================================
class AdminAuthController extends BaseController {
    private UsuarioModel $model;

    public function __construct() {
        $this->model = new UsuarioModel();
    }

    public function loginForm(): void {
        AuthMiddleware::guestOnly('admin');
        $this->view('login', [], true);
    }

    public function login(): void {
        AuthMiddleware::guestOnly('admin');

        if (!RateLimit::check('admin_login') || !rate_limit_persistente('admin_login_' . ($this->post('email') ?: ''), 5, 300)) {
            flash('erro', 'Muitas tentativas. Aguarde 5 minutos.');
            $this->redirect(APP_URL . '/admin/login');
        }

        verificar_csrf();
        $email = $this->post('email');
        $senha = $_POST['senha'] ?? '';

        if (!$email || !$senha) {
            flash('erro', 'Preencha e-mail e senha.');
            $this->redirect(APP_URL . '/admin/login');
        }

        $usuario = $this->model->autenticar($email, $senha);
        if (!$usuario) {
            $existente = $this->model->findBy('email', $email);
            if ($existente && !empty($existente['bloqueado_ate']) && strtotime($existente['bloqueado_ate']) > time()) {
                $minutos = ceil((strtotime($existente['bloqueado_ate']) - time()) / 60);
                flash('erro', "Conta temporariamente bloqueada por excesso de tentativas. Tente novamente em {$minutos} minuto(s).");
            } else {
                registrar_log('login_falhou', 'autenticacao', "Tentativa de login falhada para e-mail: {$email}");
                flash('erro', 'Credenciais inválidas.');
            }
            $this->redirect(APP_URL . '/admin/login');
        }

        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario']    = $usuario;
        session_regenerate_id(true);

        registrar_log('login', 'autenticacao', "Login efectuado por {$usuario['nome']}", $usuario['id']);

        flash('sucesso', 'Bem-vindo, ' . $usuario['nome'] . '!');
        $this->redirect(APP_URL . '/admin/dashboard');
    }

    public function logout(): void {
        $usuario = usuario_atual();
        if ($usuario) registrar_log('logout', 'autenticacao', "Logout efectuado por {$usuario['nome']}", $usuario['id']);
        session_destroy();
        redirecionar(APP_URL . '/admin/login');
    }

    public function esqueciSenhaForm(): void {
        AuthMiddleware::guestOnly('admin');
        $this->view('esqueci_senha', [], true);
    }

    public function esqueciSenha(): void {
        AuthMiddleware::guestOnly('admin');
        verificar_csrf();
        if (!rate_limit_persistente('admin_esqueci_senha', 5, 600)) {
            flash('erro', 'Muitas tentativas. Tente novamente mais tarde.');
            $this->redirect(APP_URL . '/admin/esqueci-senha');
        }
        $email = $this->post('email');
        $token = $this->model->gerarTokenReset($email);
        // Mensagem genérica propositadamente — não revela se o e-mail existe ou não
        if ($token) {
            $link = APP_URL . '/admin/resetar-senha/' . $token;
            enviar_email($email, 'Recuperação de senha — ' . APP_NAME,
                "<p>Foi solicitada a redefinição da sua senha de administrador.</p>
                 <p><a href=\"{$link}\">Clique aqui para definir uma nova senha</a> (válido por 1 hora).</p>
                 <p>Se não foi você quem solicitou, ignore este e-mail.</p>");
            registrar_log('solicitou_reset_senha', 'autenticacao', "Reset de senha solicitado para {$email}");
        }
        flash('sucesso', 'Se o e-mail existir na nossa base, enviámos as instruções de recuperação.');
        $this->redirect(APP_URL . '/admin/login');
    }

    public function resetarSenhaForm(string $token): void {
        AuthMiddleware::guestOnly('admin');
        if (!$this->model->validarTokenReset($token)) {
            flash('erro', 'Link de recuperação inválido ou expirado.');
            $this->redirect(APP_URL . '/admin/esqueci-senha');
        }
        $this->view('resetar_senha', compact('token'), true);
    }

    public function resetarSenha(): void {
        AuthMiddleware::guestOnly('admin');
        verificar_csrf();
        $token = $this->post('token');
        $senha = $_POST['senha'] ?? '';
        $confirmacao = $_POST['confirmacao'] ?? '';

        if (strlen($senha) < 8) {
            flash('erro', 'A senha deve ter pelo menos 8 caracteres.');
            $this->redirect(APP_URL . '/admin/resetar-senha/' . $token);
        }
        if ($senha !== $confirmacao) {
            flash('erro', 'As senhas não coincidem.');
            $this->redirect(APP_URL . '/admin/resetar-senha/' . $token);
        }
        if (!$this->model->redefinirSenhaComToken($token, $senha)) {
            flash('erro', 'Link de recuperação inválido ou expirado.');
            $this->redirect(APP_URL . '/admin/esqueci-senha');
        }
        registrar_log('redefiniu_senha', 'autenticacao', 'Senha de administrador redefinida via token de recuperação');
        flash('sucesso', 'Senha redefinida com sucesso! Faça login.');
        $this->redirect(APP_URL . '/admin/login');
    }
}

// ============================================================
// ADMIN: Dashboard
// ============================================================
class AdminDashboardController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireAdmin();

        // Todos os números do dashboard (cartões, gráficos e listas) vêm
        // de uma única fonte, o DashboardService, garantindo que nunca
        // haja divergência entre o que é mostrado em cada bloco.
        $indicadores = (new DashboardService())->calcularIndicadores();

        $this->view('dashboard', compact('indicadores'), true);
    }

    /** Endpoint JSON usado pelo dashboard para se atualizar automaticamente sem recarregar a página */
    public function dados(): void {
        AuthMiddleware::requireAdmin();
        json_resposta((new DashboardService())->calcularIndicadores());
    }
}

// ============================================================
// ADMIN: Pedidos
// ============================================================
class AdminPedidoController extends BaseController {
    private PedidoModel $model;

    public function __construct() {
        $this->model = new PedidoModel();
    }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $page    = (int)($this->get('page') ?: 1);
        $filtros = [
            'status' => $this->get('status'),
            'busca'  => $this->get('busca'),
            'data'   => $this->get('data'),
        ];
        $pedidos = $this->model->listarAdmin($page, $filtros);
        $this->view('pedidos/index', compact('pedidos','filtros'), true);
    }

    public function ver(int $id): void {
        AuthMiddleware::requireAdmin();
        $pedido = $this->model->getCompleto($id);
        if (!$pedido) { flash('erro','Pedido não encontrado.'); $this->redirect(APP_URL.'/admin/pedidos'); }
        $this->view('pedidos/ver', compact('pedido'), true);
    }

    public function alterarStatus(): void {
        AuthMiddleware::requireAdmin();
        verificar_csrf();

        $id     = (int)$this->post('pedido_id');
        $status = $this->post('status');
        $obs    = $this->post('observacao');
        $usuId  = usuario_atual()['id'];

        $statusValidos = ['aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue','cancelado','reembolsado'];
        if (!in_array($status, $statusValidos)) {
            flash('erro','Status inválido.'); $this->redirect(APP_URL.'/admin/pedidos/'.$id);
        }

        $pedidoAntes = $this->model->getCompleto($id);
        if (!$pedidoAntes) { flash('erro','Pedido não encontrado.'); $this->redirect(APP_URL.'/admin/pedidos'); }

        // Verificação e baixa de estoque ao iniciar a produção — feito de forma
        // ATÓMICA (verificarEBaixarEstoque) para impedir que dois pedidos movidos
        // para produção em simultâneo ultrapassem o estoque real disponível.
        if ($status === 'em_producao') {
            $receitaModel = new ReceitaModel();
            $faltandoGeral = [];
            $itensProcessados = [];

            foreach ($pedidoAntes['itens'] as $item) {
                $resultado = $receitaModel->verificarEBaixarEstoque(
                    (int)$item['produto_id'], (int)$item['quantidade'], $id, $usuId
                );
                if (!$resultado['ok']) {
                    $faltandoGeral = array_merge($faltandoGeral, $resultado['faltando']);
                    break; // para no primeiro item sem estoque; os já processados são revertidos abaixo
                }
                $itensProcessados[] = $item;
            }

            if ($faltandoGeral) {
                // Reverte (devolve ao estoque) os itens que já tinham sido baixados
                // antes de encontrarmos o item sem estoque suficiente, mantendo a
                // operação como um todo atómica do ponto de vista do pedido inteiro.
                foreach ($itensProcessados as $item) {
                    $receitaInfo = $receitaModel->doProduto((int)$item['produto_id']);
                    if ($receitaInfo) {
                        $fator = (int)$item['quantidade'] / max(1, (int)$receitaInfo['rendimento']);
                        $ingModel = new IngredienteModel();
                        foreach ($receitaInfo['ingredientes'] as $ing) {
                            $ingModel->movimentar(
                                (int)$ing['ingrediente_id'], 'entrada', round($ing['quantidade'] * $fator, 3),
                                "Estorno - falha ao iniciar produção do pedido #{$id}", $usuId, $id
                            );
                        }
                    }
                }

                $lista = implode('; ', array_map(fn($f) => "{$f['ingrediente']} (necessário {$f['necessario']}{$f['unidade']}, disponível {$f['disponivel']}{$f['unidade']})", $faltandoGeral));
                flash('erro', "Estoque insuficiente para iniciar a produção: {$lista}");
                $this->redirect(APP_URL.'/admin/pedidos/'.$id);
            }
        }

        // Libera capacidade produtiva reservada se o pedido for cancelado
        if ($status === 'cancelado' && $pedidoAntes['status'] !== 'cancelado' && $pedidoAntes['data_entrega']) {
            $totalItens = array_sum(array_column($pedidoAntes['itens'], 'quantidade'));
            (new CapacidadeProducaoModel())->liberar($pedidoAntes['data_entrega'], $totalItens);
        }

        // Reembolso automático: se o pedido já tinha pagamento confirmado e foi cancelado, cria solicitação de reembolso
        if ($status === 'cancelado' && in_array($pedidoAntes['status'], ['pagamento_confirmado','em_producao','pronto'])) {
            (new ReembolsoModel())->solicitar($id, (float)$pedidoAntes['total'], 'Cancelamento de pedido com pagamento já confirmado');
            registrar_log('solicitou_reembolso', 'pedidos', "Reembolso automático solicitado para pedido #{$pedidoAntes['numero']}", $usuId);
        }

        $this->model->alterarStatus($id, $status, $usuId, $obs);

        // Pontos de fidelidade ao entregar com sucesso
        if ($status === 'entregue') {
            (new FidelidadeModel())->creditarPorPedido((int)$pedidoAntes['cliente_id'], $id, (float)$pedidoAntes['total']);
        }

        // E-mails automáticos de acompanhamento
        if (in_array($status, ['pronto','saiu_entrega','entregue','cancelado']) && !empty($pedidoAntes['cliente_email'])) {
            $assuntos = [
                'pronto'       => 'O seu pedido está pronto!',
                'saiu_entrega' => 'O seu pedido saiu para entrega',
                'entregue'     => 'Pedido entregue — obrigado pela preferência!',
                'cancelado'    => 'O seu pedido foi cancelado',
            ];
            enviar_email($pedidoAntes['cliente_email'], $assuntos[$status] . ' — Pedido #' . $pedidoAntes['numero'],
                "<h2>" . $assuntos[$status] . "</h2>
                 <p>O pedido <strong>#{$pedidoAntes['numero']}</strong> mudou de status para: <strong>" . status_label($status) . "</strong>.</p>
                 <p><a href=\"" . APP_URL . "/cliente/pedido/{$pedidoAntes['numero']}\">Ver detalhes do pedido</a></p>");
        }

        // Agendar produção automaticamente
        if ($status === 'pagamento_confirmado') {
            $pedido = $this->model->getCompleto($id);
            foreach ($pedido['itens'] as $item) {
                $db = Database::getInstance();
                $db->prepare(
                    "INSERT INTO agenda_producao (pedido_id,pedido_item_id,titulo,data_inicio,data_fim,responsavel_id,prioridade)
                     VALUES (?,?,?,NOW(),?,?,?)"
                )->execute([
                    $id, $item['id'],
                    'Produzir: ' . $item['produto_nome'] . ' (#' . $pedido['numero'] . ')',
                    date('Y-m-d H:i:s', strtotime('+2 days')),
                    null, 'media'
                ]);
            }
        }

        // Notificação de timeline para o cliente
        (new NotificacaoModel())->criar(
            'pedido_status',
            'Atualização do pedido #' . $pedidoAntes['numero'],
            'O seu pedido mudou de status para: ' . status_label($status),
            'pedido', $id
        );

        registrar_log(
            'alterou_status', 'pedidos',
            "Pedido #{$pedidoAntes['numero']} alterado de '{$pedidoAntes['status']}' para '{$status}'",
            $usuId, ['pedido_id' => $id, 'de' => $pedidoAntes['status'], 'para' => $status]
        );

        flash('sucesso','Status atualizado com sucesso!');
        $this->redirect(APP_URL.'/admin/pedidos/'.$id);
    }

    public function verificarComprovativo(): void {
        AuthMiddleware::requireAdmin();
        verificar_csrf();

        $id     = (int)$this->post('comprovativo_id');
        $status = $this->post('status'); // aprovado | rejeitado
        $obs    = $this->post('observacao');
        $usuId  = usuario_atual()['id'];

        $db = Database::getInstance();
        $db->prepare(
            "UPDATE comprovativos_pagamento SET status=?,observacao=?,verificado_por=?,verificado_em=NOW() WHERE id=?"
        )->execute([$status, $obs, $usuId, $id]);

        if ($status === 'aprovado') {
            $stmt = $db->prepare("SELECT pedido_id FROM comprovativos_pagamento WHERE id=?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $this->model->alterarStatus($row['pedido_id'], 'pagamento_confirmado', $usuId, 'Comprovativo aprovado');
                (new NotificacaoModel())->criar('pagamento', 'Pagamento confirmado', 'O comprovativo de pagamento foi aprovado.', 'pedido', $row['pedido_id']);
                $pedidoPago = $this->model->getCompleto($row['pedido_id']);
                if ($pedidoPago) {
                    enviar_email($pedidoPago['cliente_email'], 'Pagamento confirmado — Pedido #' . $pedidoPago['numero'],
                        "<h2>Pagamento aprovado!</h2>
                         <p>O pagamento do seu pedido <strong>#{$pedidoPago['numero']}</strong> foi confirmado. Vamos iniciar a produção em breve.</p>
                         <p><a href=\"" . APP_URL . "/cliente/pedido/{$pedidoPago['numero']}\">Acompanhar o meu pedido</a></p>");
                }
            }
        }

        registrar_log(
            $status === 'aprovado' ? 'aprovou_comprovativo' : 'rejeitou_comprovativo',
            'pedidos', "Comprovativo #{$id} marcado como {$status}", $usuId, ['comprovativo_id' => $id]
        );

        flash('sucesso','Comprovativo ' . ($status === 'aprovado' ? 'aprovado' : 'rejeitado') . ' com sucesso!');
        $this->redirect($_SERVER['HTTP_REFERER'] ?? APP_URL.'/admin/pedidos');
    }
}

// ============================================================
// ADMIN: Produtos
// ============================================================
class AdminProdutoController extends BaseController {
    private ProdutoModel $model;
    private CategoriaModel $catModel;

    public function __construct() {
        $this->model    = new ProdutoModel();
        $this->catModel = new CategoriaModel();
    }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $page    = (int)($this->get('page') ?: 1);
        $busca   = $this->get('busca');
        $produtos = $this->model->listarAdmin($page, $busca);
        $this->view('produtos/index', compact('produtos','busca'), true);
    }

    public function criar(): void {
        AuthMiddleware::requireAdmin('admin');
        $categorias = $this->catModel->ativas();
        $this->view('produtos/form', compact('categorias'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();

        $dados = [
            'categoria_id'   => (int)$this->post('categoria_id'),
            'nome'           => $this->post('nome'),
            'descricao'      => sanitize($_POST['descricao'] ?? ''),
            'descricao_curta'=> $this->post('descricao_curta'),
            'preco'          => (float)$this->post('preco'),
            'preco_promo'    => $this->post('preco_promo') ? (float)$this->post('preco_promo') : null,
            'custo'          => $this->post('custo') ? (float)$this->post('custo') : null,
            'peso_gramas'    => (int)$this->post('peso_gramas') ?: null,
            'porcoes'        => (int)$this->post('porcoes') ?: null,
            'tempo_preparo'  => (int)$this->post('tempo_preparo') ?: null,
            'personalizavel' => isset($_POST['personalizavel']) ? 1 : 0,
            'destaque'       => isset($_POST['destaque']) ? 1 : 0,
            'estoque'        => (int)$this->post('estoque'),
            'estoque_minimo' => (int)$this->post('estoque_minimo'),
            'ativo'          => isset($_POST['ativo']) ? 1 : 0,
            'slug'           => gerar_slug($this->post('nome')),
        ];

        $erros = validar($dados, ['nome'=>'required|min:3','preco'=>'required|numeric','categoria_id'=>'required']);
        if ($erros) {
            flash('erro', implode(' ', $erros));
            $this->redirect(APP_URL.'/admin/produtos/criar');
        }

        // Upload de imagem principal (legado/fallback) — preservado para compatibilidade
        if (!empty($_FILES['imagem']['name'])) {
            $upload = upload_arquivo($_FILES['imagem'], 'produtos', UPLOAD_ALLOWED_IMAGES);
            if (!$upload['ok']) { flash('erro', $upload['erro']); $this->redirect(APP_URL.'/admin/produtos/criar'); }
            $dados['imagem_principal'] = $upload['arquivo'];
        }

        $id = $this->model->create($dados);

        // Galeria de imagens ilimitada — input multiple name="galeria[]"
        if (!empty($_FILES['galeria']['name'][0])) {
            $this->processarGaleria($id, usuario_atual()['id']);
        }

        registrar_log('criou_produto', 'produtos', "Produto criado: {$dados['nome']}", usuario_atual()['id'], ['produto_id' => $id]);
        cache_limpar('home_'); cache_limpar('categorias_');
        flash('sucesso','Produto criado com sucesso!');
        $this->redirect(APP_URL.'/admin/produtos/'.$id.'/editar');
    }

    /** Processa o upload múltiplo da galeria (input `galeria[]`), ilimitado, via UploadSecurityService */
    private function processarGaleria(int $produtoId, ?int $usuarioId): void {
        $service = new UploadSecurityService();
        $resultados = $service->processarMultiplos($_FILES['galeria'], 'produtos', UPLOAD_ALLOWED_IMAGES, [
            'usuario_tipo' => 'admin', 'usuario_id' => $usuarioId,
        ]);
        $imagemModel = new ProdutoImagemModel();
        $falhas = 0;
        foreach ($resultados as $r) {
            if ($r['ok']) {
                $imagemModel->adicionar($produtoId, $r['arquivo']);
            } else {
                $falhas++;
            }
        }
        if ($falhas > 0) {
            flash('aviso', "{$falhas} imagem(ns) da galeria não puderam ser enviadas (verifique formato/tamanho).");
        }
    }

    public function editar(int $id): void {
        AuthMiddleware::requireAdmin('admin');
        $produto    = $this->model->find($id);
        if (!$produto) { flash('erro','Produto não encontrado.'); $this->redirect(APP_URL.'/admin/produtos'); }
        $categorias = $this->catModel->ativas();
        $galeria    = (new ProdutoImagemModel())->doProduto($id);
        $this->view('produtos/form', compact('produto','categorias','galeria'), true);
    }

    public function atualizar(int $id): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();

        $dados = [
            'categoria_id'   => (int)$this->post('categoria_id'),
            'nome'           => $this->post('nome'),
            'descricao'      => sanitize($_POST['descricao'] ?? ''),
            'descricao_curta'=> $this->post('descricao_curta'),
            'preco'          => (float)$this->post('preco'),
            'preco_promo'    => $this->post('preco_promo') ? (float)$this->post('preco_promo') : null,
            'custo'          => $this->post('custo') ? (float)$this->post('custo') : null,
            'personalizavel' => isset($_POST['personalizavel']) ? 1 : 0,
            'destaque'       => isset($_POST['destaque']) ? 1 : 0,
            'estoque'        => (int)$this->post('estoque'),
            'estoque_minimo' => (int)$this->post('estoque_minimo'),
            'ativo'          => isset($_POST['ativo']) ? 1 : 0,
        ];

        if (!empty($_FILES['imagem']['name'])) {
            $upload = upload_arquivo($_FILES['imagem'], 'produtos', UPLOAD_ALLOWED_IMAGES);
            if ($upload['ok']) $dados['imagem_principal'] = $upload['arquivo'];
        }

        $this->model->update($id, $dados);

        if (!empty($_FILES['galeria']['name'][0])) {
            $this->processarGaleria($id, usuario_atual()['id']);
        }

        registrar_log('atualizou_produto', 'produtos', "Produto #{$id} atualizado: {$dados['nome']}", usuario_atual()['id'], ['produto_id' => $id]);
        cache_limpar('home_'); cache_limpar('categorias_');
        flash('sucesso','Produto atualizado com sucesso!');
        $this->redirect(APP_URL.'/admin/produtos/'.$id.'/editar');
    }

    /** Define qual imagem da galeria é a principal do produto (AJAX) */
    public function galeriaPrincipal(int $produtoId): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();
        $imagemId = (int)$this->post('imagem_id');
        (new ProdutoImagemModel())->definirPrincipal($imagemId, $produtoId);
        $this->json(['ok' => true]);
    }

    /** Remove uma imagem individual da galeria (AJAX) */
    public function galeriaRemover(int $produtoId): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();
        $imagemId = (int)$this->post('imagem_id');
        $ok = (new ProdutoImagemModel())->removerDoProduto($imagemId, $produtoId);
        $this->json(['ok' => $ok]);
    }

    /** Reordena a galeria via drag-and-drop — recebe lista ordenada de IDs (AJAX) */
    public function galeriaReordenar(int $produtoId): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();
        $ids = $_POST['ids'] ?? [];
        (new ProdutoImagemModel())->reordenar($produtoId, array_map('intval', $ids));
        $this->json(['ok' => true]);
    }

    public function excluir(int $id): void {
        AuthMiddleware::requireAdmin('superadmin');
        verificar_csrf();
        $this->model->update($id, ['ativo' => 0]);
        registrar_log('excluiu_produto', 'produtos', "Produto #{$id} desativado/excluído", usuario_atual()['id'], ['produto_id' => $id]);
        cache_limpar('home_'); cache_limpar('categorias_');
        flash('sucesso','Produto desativado.');
        $this->redirect(APP_URL.'/admin/produtos');
    }
}

// ============================================================
// ADMIN: Categorias
// ============================================================
class AdminCategoriaController extends BaseController {
    private CategoriaModel $model;

    public function __construct() {
        $this->model = new CategoriaModel();
    }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $categorias = $this->model->comContagem();
        $this->view('categorias/index', compact('categorias'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();

        $id   = (int)$this->post('id');
        $nome = $this->post('nome');
        $dados = [
            'nome'      => $nome,
            'slug'      => $this->model->gerarSlug($nome),
            'descricao' => $this->post('descricao'),
            'ordem'     => (int)$this->post('ordem'),
            'ativo'     => isset($_POST['ativo']) ? 1 : 0,
        ];

        if (!empty($_FILES['imagem']['name'])) {
            $upload = upload_arquivo($_FILES['imagem'], 'categorias', UPLOAD_ALLOWED_IMAGES);
            if ($upload['ok']) $dados['imagem'] = $upload['arquivo'];
        }

        if ($id) {
            $this->model->update($id, $dados);
            flash('sucesso','Categoria atualizada!');
        } else {
            $this->model->create($dados);
            flash('sucesso','Categoria criada!');
        }
        $this->redirect(APP_URL.'/admin/categorias');
    }
}

// ============================================================
// ADMIN: Clientes
// ============================================================
class AdminClienteController extends BaseController {
    private ClienteModel $model;

    public function __construct() {
        $this->model = new ClienteModel();
    }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $page    = (int)($this->get('page') ?: 1);
        $busca   = $this->get('busca');
        $clientes = $this->model->listarPaginado($page, $busca);
        $this->view('clientes/index', compact('clientes','busca'), true);
    }

    public function ver(int $id): void {
        AuthMiddleware::requireAdmin();
        $cliente = $this->model->getComEnderecos($id);
        if (!$cliente) { flash('erro','Cliente não encontrado.'); $this->redirect(APP_URL.'/admin/clientes'); }
        $pedidoModel = new PedidoModel();
        $pedidos = $pedidoModel->doCliente($id);
        $this->view('clientes/ver', compact('cliente','pedidos'), true);
    }
}

// ============================================================
// ADMIN: Estoque
// ============================================================
class AdminEstoqueController extends BaseController {
    private IngredienteModel $model;

    public function __construct() {
        $this->model = new IngredienteModel();
    }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $ingredientes = $this->model->findAll([], 'nome ASC');
        $baixos       = $this->model->abaixoMinimo();
        $this->view('estoque/index', compact('ingredientes','baixos'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();

        $id = (int)$this->post('id');
        $dados = [
            'nome'           => $this->post('nome'),
            'unidade'        => $this->post('unidade'),
            'estoque_minimo' => (float)$this->post('estoque_minimo'),
            'custo_unidade'  => (float)$this->post('custo_unidade'),
            'fornecedor'     => $this->post('fornecedor'),
            'ativo'          => 1,
        ];

        if ($id) {
            $this->model->update($id, $dados);
            flash('sucesso','Ingrediente atualizado!');
        } else {
            $dados['estoque_atual'] = (float)$this->post('estoque_atual');
            $this->model->create($dados);
            flash('sucesso','Ingrediente criado!');
        }
        $this->redirect(APP_URL.'/admin/estoque');
    }

    public function movimentar(): void {
        AuthMiddleware::requireAdmin();
        verificar_csrf();

        $id         = (int)$this->post('ingrediente_id');
        $tipo       = $this->post('tipo');
        $quantidade = (float)$this->post('quantidade');
        $motivo     = $this->post('motivo');
        $usuarioId  = usuario_atual()['id'];

        $this->model->movimentar($id, $tipo, $quantidade, $motivo, $usuarioId);
        flash('sucesso','Movimentação registrada!');
        $this->redirect(APP_URL.'/admin/estoque');
    }
}

// ============================================================
// ADMIN: Agenda
// ============================================================
class AdminAgendaController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireAdmin();
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT a.*, u.nome AS responsavel_nome, p.numero AS pedido_numero
             FROM agenda_producao a LEFT JOIN usuarios u ON u.id=a.responsavel_id
             LEFT JOIN pedidos p ON p.id=a.pedido_id ORDER BY a.data_inicio"
        );
        $stmt->execute();
        $eventos = $stmt->fetchAll();

        $usuarios_model = new UsuarioModel();
        $usuarios = $usuarios_model->findAll(['ativo'=>1]);
        $this->view('agenda/index', compact('eventos','usuarios'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin();
        verificar_csrf();

        $db = Database::getInstance();
        $id = (int)$this->post('id');
        $dados = [
            'titulo'        => $this->post('titulo'),
            'descricao'     => $this->post('descricao'),
            'data_inicio'   => $this->post('data_inicio'),
            'data_fim'      => $this->post('data_fim'),
            'status'        => $this->post('status') ?: 'agendado',
            'responsavel_id'=> (int)$this->post('responsavel_id') ?: null,
            'prioridade'    => $this->post('prioridade') ?: 'media',
            'cor'           => $this->post('cor') ?: '#E91E8C',
        ];

        if ($id) {
            $sets = implode(',', array_map(fn($k)=>"`{$k}`=?", array_keys($dados)));
            $stmt = $db->prepare("UPDATE agenda_producao SET {$sets} WHERE id=?");
            $stmt->execute([...array_values($dados), $id]);
            flash('sucesso','Agendamento atualizado!');
        } else {
            $cols = implode(',', array_map(fn($k)=>"`{$k}`", array_keys($dados)));
            $phs  = implode(',', array_fill(0, count($dados), '?'));
            $stmt = $db->prepare("INSERT INTO agenda_producao ({$cols}) VALUES ({$phs})");
            $stmt->execute(array_values($dados));
            flash('sucesso','Agendamento criado!');
        }
        $this->redirect(APP_URL.'/admin/agenda');
    }
}

// ============================================================
// ADMIN: Relatórios
// ============================================================
class AdminRelatorioController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireAdmin();
        $model = new RelatorioModel();

        $inicio = $this->get('inicio') ?: date('Y-m-01');
        $fim    = $this->get('fim')    ?: date('Y-m-d');

        $faturamento = $model->faturamentoPorPeriodo($inicio, $fim);
        $top_produtos = $model->produtosMaisVendidos($inicio, $fim);
        $resumo      = $model->resumoFinanceiro(date('Y-m', strtotime($inicio)));
        $por_status  = $model->pedidosPorStatus();

        $this->view('relatorios/index', compact('faturamento','top_produtos','resumo','por_status','inicio','fim'), true);
    }

    public function exportarCsv(): void {
        AuthMiddleware::requireAdmin();
        $model  = new RelatorioModel();
        $inicio = $this->get('inicio') ?: date('Y-m-01');
        $fim    = $this->get('fim')    ?: date('Y-m-d');
        $dados  = $model->faturamentoPorPeriodo($inicio, $fim);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="relatorio_' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Data', 'Total Pedidos', 'Faturamento (MZN)', 'Descontos (MZN)']);
        foreach ($dados as $row) {
            fputcsv($out, [data_br($row['data']), $row['total_pedidos'], $row['faturamento'], $row['descontos']]);
        }
        fclose($out);
        exit;
    }
}

// ============================================================
// ADMIN: Configurações
// ============================================================
class AdminConfigController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireAdmin('superadmin');
        $db   = Database::getInstance();
        $stmt = $db->query("SELECT * FROM configuracoes ORDER BY chave");
        $configs = [];
        foreach ($stmt->fetchAll() as $c) $configs[$c['chave']] = $c;
        $this->view('configuracoes/index', compact('configs'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin('superadmin');
        verificar_csrf();

        $db = Database::getInstance();
        foreach ($_POST as $chave => $valor) {
            if ($chave === 'csrf_token') continue;
            $db->prepare("UPDATE configuracoes SET valor=? WHERE chave=?")->execute([sanitize($valor), sanitize($chave)]);
        }
        registrar_log('atualizou_configuracoes', 'configuracoes', 'Configurações gerais do sistema atualizadas', usuario_atual()['id']);
        flash('sucesso','Configurações salvas com sucesso!');
        $this->redirect(APP_URL.'/admin/configuracoes');
    }
}

// ============================================================
// ADMIN: Capacidade Produtiva
// ============================================================
class AdminCapacidadeController extends BaseController {
    private CapacidadeProducaoModel $model;

    public function __construct() { $this->model = new CapacidadeProducaoModel(); }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $inicio = $this->get('inicio') ?: date('Y-m-d');
        $fim    = $this->get('fim') ?: date('Y-m-d', strtotime('+13 days'));
        $registos = $this->model->listarPeriodo($inicio, $fim);

        // Preenche os dias sem registo específico com o valor padrão (apenas para exibição)
        $porData = [];
        foreach ($registos as $r) $porData[$r['data']] = $r;
        $dias = [];
        $cursor = strtotime($inicio);
        while ($cursor <= strtotime($fim)) {
            $data = date('Y-m-d', $cursor);
            $dias[] = $porData[$data] ?? $this->model->doDia($data);
            $cursor = strtotime('+1 day', $cursor);
        }

        $this->view('capacidade/index', compact('dias', 'inicio', 'fim'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();

        $data   = $this->post('data');
        $maxima = max(0, (int)$this->post('quantidade_maxima'));
        $ativo  = isset($_POST['ativo']) ? 1 : 0;

        if (!$data) { flash('erro', 'Data é obrigatória.'); $this->redirect(APP_URL.'/admin/capacidade'); }

        $existente = $this->model->findBy('data', $data);
        if ($existente) {
            $this->model->update($existente['id'], ['quantidade_maxima' => $maxima, 'ativo' => $ativo]);
        } else {
            $this->model->create(['data' => $data, 'quantidade_maxima' => $maxima, 'quantidade_reservada' => 0, 'ativo' => $ativo]);
        }

        registrar_log('configurou_capacidade', 'capacidade_produtiva', "Capacidade do dia {$data} definida para {$maxima} unidades", usuario_atual()['id']);
        flash('sucesso', 'Capacidade produtiva atualizada!');
        $this->redirect(APP_URL.'/admin/capacidade');
    }

    /** Endpoint AJAX usado pelo checkout para mostrar disponibilidade em tempo real */
    public function disponibilidade(): void {
        $data = $this->get('data');
        if (!$data || !strtotime($data)) { $this->json(['erro' => 'Data inválida'], 422); return; }
        $this->json([
            'data' => $data,
            'disponivel' => $this->model->disponibilidade($data),
        ]);
    }
}

// ============================================================
// ADMIN: Cupons de Desconto
// ============================================================
class AdminCupomController extends BaseController {
    private CupomModel $model;

    public function __construct() { $this->model = new CupomModel(); }

    public function index(): void {
        AuthMiddleware::requireAdmin();
        $cupons = $this->model->listar();
        $this->view('cupons/index', compact('cupons'), true);
    }

    public function salvar(): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();

        $id = (int)$this->post('id');
        $codigo = mb_strtoupper(trim($this->post('codigo')));
        if (!$codigo) $codigo = $this->model->gerarCodigoUnico();

        $dados = [
            'codigo'        => $codigo,
            'tipo'          => in_array($this->post('tipo'), ['percentual','fixo']) ? $this->post('tipo') : 'percentual',
            'valor'         => (float)$this->post('valor'),
            'minimo_pedido' => (float)$this->post('minimo_pedido') ?: 0,
            'limite_uso'    => $this->post('limite_uso') !== '' ? (int)$this->post('limite_uso') : null,
            'valido_de'     => $this->post('valido_de') ?: null,
            'valido_ate'    => $this->post('valido_ate') ?: null,
            'ativo'         => isset($_POST['ativo']) ? 1 : 0,
        ];

        $erros = validar($dados, ['codigo'=>'required|min:3','valor'=>'required|numeric']);
        if ($erros) { flash('erro', implode(' ', $erros)); $this->redirect(APP_URL.'/admin/cupons'); }

        $existente = $this->model->porCodigo($codigo);
        if ($existente && (!$id || $existente['id'] != $id)) {
            flash('erro', 'Já existe um cupom com este código.'); $this->redirect(APP_URL.'/admin/cupons');
        }

        if ($id) {
            $this->model->update($id, $dados);
            registrar_log('atualizou_cupom', 'cupons', "Cupom '{$codigo}' atualizado", usuario_atual()['id']);
            flash('sucesso', 'Cupom atualizado com sucesso!');
        } else {
            $novoId = $this->model->create($dados);
            registrar_log('criou_cupom', 'cupons', "Cupom '{$codigo}' criado", usuario_atual()['id'], ['cupom_id' => $novoId]);
            flash('sucesso', 'Cupom criado com sucesso!');
        }
        $this->redirect(APP_URL.'/admin/cupons');
    }

    public function desativar(int $id): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();
        $this->model->desativar($id);
        registrar_log('desativou_cupom', 'cupons', "Cupom #{$id} desativado", usuario_atual()['id']);
        flash('sucesso', 'Cupom desativado.');
        $this->redirect(APP_URL.'/admin/cupons');
    }

    public function ativar(int $id): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();
        $this->model->ativar($id);
        registrar_log('ativou_cupom', 'cupons', "Cupom #{$id} reativado", usuario_atual()['id']);
        flash('sucesso', 'Cupom ativado.');
        $this->redirect(APP_URL.'/admin/cupons');
    }
}

// ============================================================
// ADMIN: Reembolsos
// ============================================================
class AdminReembolsoController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireAdmin('admin');
        $model = new ReembolsoModel();
        $pendentes = $model->listarPendentes();
        $this->view('reembolsos/index', compact('pendentes'), true);
    }

    public function processar(): void {
        AuthMiddleware::requireAdmin('admin');
        verificar_csrf();
        $id        = (int)$this->post('id');
        $status    = $this->post('status'); // aprovado | rejeitado | processado
        $referencia= $this->post('referencia');

        if (!in_array($status, ['aprovado','rejeitado','processado'])) {
            flash('erro','Status inválido.'); $this->redirect(APP_URL.'/admin/reembolsos');
        }

        $reembolsoModel = new ReembolsoModel();
        $reembolsoModel->processar($id, $status, usuario_atual()['id'], $referencia);

        if ($status === 'processado') {
            $reembolso = $reembolsoModel->find($id);
            if ($reembolso) {
                (new PedidoModel())->alterarStatus((int)$reembolso['pedido_id'], 'reembolsado', usuario_atual()['id'], 'Reembolso processado e confirmado');
            }
        }

        registrar_log('processou_reembolso', 'reembolsos', "Reembolso #{$id} marcado como {$status}", usuario_atual()['id']);
        flash('sucesso','Reembolso atualizado com sucesso!');
        $this->redirect(APP_URL.'/admin/reembolsos');
    }
}
class AdminLogController extends BaseController {
    public function index(): void {
        AuthMiddleware::requireAdmin('admin');
        $model  = new LogModel();
        $page   = (int)($this->get('page') ?: 1);
        $filtros = [
            'modulo'      => $this->get('modulo'),
            'acao'        => $this->get('acao'),
            'data_inicio' => $this->get('data_inicio'),
            'data_fim'    => $this->get('data_fim'),
        ];
        $logs = $model->listarPaginado($page, $filtros);

        $db = Database::getInstance();
        $modulos = $db->query("SELECT DISTINCT modulo FROM logs_sistema WHERE modulo IS NOT NULL ORDER BY modulo")->fetchAll(PDO::FETCH_COLUMN);
        $acoes   = $db->query("SELECT DISTINCT acao FROM logs_sistema WHERE acao IS NOT NULL ORDER BY acao")->fetchAll(PDO::FETCH_COLUMN);

        $this->view('logs/index', compact('logs','filtros','modulos','acoes'), true);
    }
}

// ============================================================
// ADMIN: Sistema > Backups
// ============================================================
class AdminBackupController extends BaseController {
    private BackupModel $model;

    public function __construct() { $this->model = new BackupModel(); }

    public function index(): void {
        AuthMiddleware::requireAdmin('superadmin');
        $page    = (int)($this->get('page') ?: 1);
        $backups = $this->model->listar($page);
        $this->view('backups/index', compact('backups'), true);
    }

    /** Dispara um backup manual imediatamente, a partir do painel admin */
    public function gerar(): void {
        AuthMiddleware::requireAdmin('superadmin');
        verificar_csrf();
        try {
            (new BackupService())->gerar('manual', usuario_atual()['id']);
            flash('sucesso', 'Backup gerado com sucesso!');
        } catch (Throwable $e) {
            flash('erro', 'Falha ao gerar backup: ' . $e->getMessage());
        }
        $this->redirect(APP_URL.'/admin/backups');
    }

    public function download(int $id): void {
        AuthMiddleware::requireAdmin('superadmin');
        $backup = $this->model->find($id);
        if (!$backup || $backup['status'] !== 'concluido' || !is_file($backup['arquivo'])) {
            flash('erro', 'Backup não encontrado ou indisponível.');
            $this->redirect(APP_URL.'/admin/backups');
        }
        registrar_log('baixou_backup', 'backups', "Backup #{$id} baixado", usuario_atual()['id']);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($backup['arquivo']) . '"');
        header('Content-Length: ' . filesize($backup['arquivo']));
        readfile($backup['arquivo']);
        exit;
    }

    public function excluir(int $id): void {
        AuthMiddleware::requireAdmin('superadmin');
        verificar_csrf();
        $backup = $this->model->find($id);
        if ($backup) {
            if (is_file($backup['arquivo'])) @unlink($backup['arquivo']);
            $this->model->delete($id);
            registrar_log('excluiu_backup', 'backups', "Backup #{$id} excluído manualmente", usuario_atual()['id']);
        }
        flash('sucesso', 'Backup removido.');
        $this->redirect(APP_URL.'/admin/backups');
    }
}   