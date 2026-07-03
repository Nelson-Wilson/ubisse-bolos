<?php
// ============================================================
// UBISSE BOLOS - Roteador Principal
// ============================================================

require_once __DIR__ . '/../app/helpers/bootstrap.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';
require_once APP_PATH . '/controllers/admin/AdminControllers.php';
require_once APP_PATH . '/controllers/ClientControllers.php';
require_once APP_PATH . '/controllers/api/ApiController.php';

$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$uri    = '/' . ltrim(substr($uri, strlen($base)), '/');
$uri    = $uri === '' ? '/' : $uri;

// ---- Roteador ----
$routes = [];

function route(string $method, string $pattern, callable $handler): void {
    global $routes;
    $routes[] = compact('method', 'pattern', 'handler');
}

function dispatch(string $method, string $uri): void {
    global $routes;
    foreach ($routes as $r) {
        if ($r['method'] !== $method && $r['method'] !== 'ANY') continue;
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $r['pattern']) . '$#';
        if (preg_match($regex, $uri, $m)) {
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            call_user_func_array($r['handler'], $params);
            return;
        }
    }
    http_response_code(404);
    require APP_PATH . '/views/client/404.php';
}

// ============================================================
// ROTAS PÚBLICAS DO SITE
// ============================================================
route('GET', '/', fn() => (new SiteController)->home());
route('GET', '/catalogo', fn() => (new SiteController)->catalogo());
route('GET', '/produto/{slug}', fn($slug) => (new SiteController)->produto($slug));

// Carrinho
route('GET',  '/carrinho',          fn() => (new CarrinhoController)->index());
route('POST', '/carrinho/adicionar',fn() => (new CarrinhoController)->adicionar());
route('POST', '/carrinho/remover',  fn() => (new CarrinhoController)->remover());
route('POST', '/carrinho/atualizar',fn() => (new CarrinhoController)->atualizar());

// Checkout
route('GET',  '/checkout',                   fn() => (new CheckoutController)->index());
route('POST', '/checkout/finalizar',         fn() => (new CheckoutController)->finalizar());
route('GET',  '/checkout/confirmacao/{num}', fn($num) => (new CheckoutController)->confirmacao($num));
route('POST', '/checkout/coupon',            fn() => (new CheckoutController)->verificarCoupon());
route('GET',  '/checkout/capacidade',        fn() => (new CheckoutController)->capacidadeDisponivel());

// Autenticação do cliente
route('GET',  '/cliente/login',   fn() => (new ClienteAuthController)->loginForm());
route('POST', '/cliente/login',   fn() => (new ClienteAuthController)->login());
route('GET',  '/cliente/registro',fn() => (new ClienteAuthController)->registroForm());
route('POST', '/cliente/registro',fn() => (new ClienteAuthController)->registro());
route('GET',  '/cliente/logout',  fn() => (new ClienteAuthController)->logout());
route('GET',  '/cliente/esqueci-senha',          fn() => (new ClienteAuthController)->esqueciSenhaForm());
route('POST', '/cliente/esqueci-senha',          fn() => (new ClienteAuthController)->esqueciSenha());
route('GET',  '/cliente/resetar-senha/{token}',  fn($token) => (new ClienteAuthController)->resetarSenhaForm($token));
route('POST', '/cliente/resetar-senha',          fn() => (new ClienteAuthController)->resetarSenha());

// Área do cliente
route('GET',  '/cliente/minha-conta',          fn() => (new ClienteContaController)->index());
route('GET',  '/cliente/pedidos',              fn() => (new ClienteContaController)->pedidos());
route('GET',  '/cliente/pedido/{num}',         fn($num) => (new ClienteContaController)->pedidoDetalhe($num));
route('POST', '/cliente/upload-comprovativo',  fn() => (new ClienteContaController)->uploadComprovativo());
route('POST', '/cliente/pedido/{num}/repetir',  fn($num) => (new ClienteContaController)->repetirPedido($num));
route('GET',  '/cliente/perfil',               fn() => (new ClienteContaController)->perfilForm());
route('POST', '/cliente/perfil',               fn() => (new ClienteContaController)->perfilSalvar());
route('GET',  '/cliente/enderecos',            fn() => (new ClienteContaController)->enderecos());
route('POST', '/cliente/enderecos/salvar',     fn() => (new ClienteContaController)->enderecoSalvar());
route('POST', '/cliente/enderecos/{id}/excluir', fn($id) => (new ClienteContaController)->enderecoExcluir((int)$id));
route('GET',  '/cliente/favoritos',            fn() => (new ClienteContaController)->favoritos());
route('POST', '/cliente/favoritos/toggle',     fn() => (new ClienteContaController)->favoritoToggle());
route('GET',  '/cliente/notificacoes',         fn() => (new ClienteContaController)->notificacoes());

// ============================================================
// ROTAS ADMINISTRATIVAS
// ============================================================
route('GET',  '/admin',                  fn() => header('Location: ' . APP_URL . '/admin/dashboard'));
route('GET',  '/admin/login',            fn() => (new AdminAuthController)->loginForm());
route('POST', '/admin/login',            fn() => (new AdminAuthController)->login());
route('GET',  '/admin/logout',           fn() => (new AdminAuthController)->logout());
route('GET',  '/admin/esqueci-senha',           fn() => (new AdminAuthController)->esqueciSenhaForm());
route('POST', '/admin/esqueci-senha',           fn() => (new AdminAuthController)->esqueciSenha());
route('GET',  '/admin/resetar-senha/{token}',   fn($token) => (new AdminAuthController)->resetarSenhaForm($token));
route('POST', '/admin/resetar-senha',           fn() => (new AdminAuthController)->resetarSenha());
route('GET',  '/admin/dashboard',        fn() => (new AdminDashboardController)->index());
route('GET',  '/admin/dashboard/dados',  fn() => (new AdminDashboardController)->dados());

// Pedidos admin
route('GET',  '/admin/pedidos',               fn() => (new AdminPedidoController)->index());
route('GET',  '/admin/pedidos/{id}',          fn($id) => (new AdminPedidoController)->ver((int)$id));
route('POST', '/admin/pedidos/status',        fn() => (new AdminPedidoController)->alterarStatus());
route('POST', '/admin/pedidos/comprovativo',  fn() => (new AdminPedidoController)->verificarComprovativo());

// Produtos admin
route('GET',  '/admin/produtos',             fn() => (new AdminProdutoController)->index());
route('GET',  '/admin/produtos/criar',       fn() => (new AdminProdutoController)->criar());
route('POST', '/admin/produtos/salvar',      fn() => (new AdminProdutoController)->salvar());
route('GET',  '/admin/produtos/{id}/editar', fn($id) => (new AdminProdutoController)->editar((int)$id));
route('POST', '/admin/produtos/{id}/update', fn($id) => (new AdminProdutoController)->atualizar((int)$id));
route('POST', '/admin/produtos/{id}/delete', fn($id) => (new AdminProdutoController)->excluir((int)$id));
route('POST', '/admin/produtos/{id}/galeria/principal',  fn($id) => (new AdminProdutoController)->galeriaPrincipal((int)$id));
route('POST', '/admin/produtos/{id}/galeria/remover',    fn($id) => (new AdminProdutoController)->galeriaRemover((int)$id));
route('POST', '/admin/produtos/{id}/galeria/reordenar',  fn($id) => (new AdminProdutoController)->galeriaReordenar((int)$id));

// Categorias admin
route('GET',  '/admin/categorias',       fn() => (new AdminCategoriaController)->index());
route('POST', '/admin/categorias/salvar',fn() => (new AdminCategoriaController)->salvar());

// Clientes admin
route('GET', '/admin/clientes',      fn() => (new AdminClienteController)->index());
route('GET', '/admin/clientes/{id}', fn($id) => (new AdminClienteController)->ver((int)$id));

// Estoque admin
route('GET',  '/admin/estoque',           fn() => (new AdminEstoqueController)->index());
route('POST', '/admin/estoque/salvar',    fn() => (new AdminEstoqueController)->salvar());
route('POST', '/admin/estoque/movimentar',fn() => (new AdminEstoqueController)->movimentar());

// Agenda admin
route('GET',  '/admin/agenda',       fn() => (new AdminAgendaController)->index());
route('POST', '/admin/agenda/salvar',fn() => (new AdminAgendaController)->salvar());

// Capacidade Produtiva admin
route('GET',  '/admin/capacidade',              fn() => (new AdminCapacidadeController)->index());
route('POST', '/admin/capacidade/salvar',       fn() => (new AdminCapacidadeController)->salvar());
route('GET',  '/admin/capacidade/disponibilidade', fn() => (new AdminCapacidadeController)->disponibilidade());

// Cupons admin
route('GET',  '/admin/cupons',             fn() => (new AdminCupomController)->index());
route('POST', '/admin/cupons/salvar',      fn() => (new AdminCupomController)->salvar());
route('POST', '/admin/cupons/{id}/desativar', fn($id) => (new AdminCupomController)->desativar((int)$id));
route('POST', '/admin/cupons/{id}/ativar',    fn($id) => (new AdminCupomController)->ativar((int)$id));

// Auditoria / Logs admin
route('GET',  '/admin/logs', fn() => (new AdminLogController)->index());

// Backups (Admin > Sistema > Backups)
route('GET',  '/admin/backups',           fn() => (new AdminBackupController)->index());
route('POST', '/admin/backups/gerar',     fn() => (new AdminBackupController)->gerar());
route('GET',  '/admin/backups/{id}/download', fn($id) => (new AdminBackupController)->download((int)$id));
route('POST', '/admin/backups/{id}/excluir',  fn($id) => (new AdminBackupController)->excluir((int)$id));

// Reembolsos admin
route('GET',  '/admin/reembolsos',           fn() => (new AdminReembolsoController)->index());
route('POST', '/admin/reembolsos/processar', fn() => (new AdminReembolsoController)->processar());

// Relatórios admin
route('GET', '/admin/relatorios',         fn() => (new AdminRelatorioController)->index());
route('GET', '/admin/relatorios/exportar',fn() => (new AdminRelatorioController)->exportarCsv());

// Configurações admin
route('GET',  '/admin/configuracoes',       fn() => (new AdminConfigController)->index());
route('POST', '/admin/configuracoes/salvar',fn() => (new AdminConfigController)->salvar());

// ============================================================
// ROTAS DA API REST
// ============================================================
$api = new ApiController();
route('POST', '/api/v1/auth/login',    fn() => $api->login());
route('POST', '/api/v1/auth/registro', fn() => $api->registro());
route('GET',  '/api/v1/produtos',      fn() => $api->produtos());
route('GET',  '/api/v1/produtos/{slug}',fn($slug) => $api->produto($slug));
route('GET',  '/api/v1/categorias',    fn() => $api->categorias());
route('GET',  '/api/v1/pedidos',       fn() => $api->pedidos());
route('POST', '/api/v1/pedidos',       fn() => $api->criarPedido());
route('POST', '/api/v1/pedidos/{id}/comprovativo', fn($id) => $api->uploadComprovativo((int)$id));
route('GET',  '/api/v1/perfil',        fn() => $api->perfil());

// ============================================================
// Despachar
// ============================================================
dispatch($method, $uri);
