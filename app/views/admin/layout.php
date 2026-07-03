<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($titulo) ? h($titulo) . ' — ' : '' ?>Ubisse Bolos Admin</title>
    <link rel="icon" href="<?= APP_URL ?>/favicon.ico">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/img/apple-touch-icon.png">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
</head>
<body class="admin-body">

<?php
// Toda consulta ao banco fica fora da view: os contadores usados nos
// badges do menu (pedidos aguardando pagamento, estoque baixo) vêm do
// DashboardService, com cache curto, para não pesar em cada página do admin.
$badgesSidebar = (new DashboardService())->badges();
?>
<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <img src="<?= APP_URL ?>/img/logo-admin.png" alt="Ubisse Bolos" style="height:38px;object-fit:contain;max-width:200px;">
    </div>

    <nav class="sidebar-nav">
        <a href="<?= APP_URL ?>/admin/dashboard" class="nav-item nav-top-link <?= str_contains($_SERVER['REQUEST_URI'],'dashboard') ? 'active' : '' ?>">
            <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/dashboard.png" class="icon" alt=""></span><span>Dashboard</span>
        </a>

        <div class="nav-category" data-category="vendas">
            <button type="button" class="nav-category-toggle">
                <span class="nav-category-label">Vendas</span>
                <span class="nav-category-arrow">▾</span>
            </button>
            <div class="nav-category-body">
                <a href="<?= APP_URL ?>/admin/pedidos" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'pedidos') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/orders.png" class="icon" alt=""></span><span>Pedidos</span>
                    <?php if ($badgesSidebar['pedidosAguardando'] > 0): ?>
                    <span class="badge-count"><?= $badgesSidebar['pedidosAguardando'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= APP_URL ?>/admin/clientes" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'clientes') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/customers.png" class="icon" alt=""></span><span>Clientes</span>
                </a>
                <a href="<?= APP_URL ?>/admin/cupons" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'cupons') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/cake.png" class="icon" alt=""></span><span>Cupons</span>
                </a>
                <a href="<?= APP_URL ?>/admin/reembolsos" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'reembolsos') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/reports.png" class="icon" alt=""></span><span>Reembolsos</span>
                </a>
            </div>
        </div>

        <div class="nav-category" data-category="catalogo">
            <button type="button" class="nav-category-toggle">
                <span class="nav-category-label">Catálogo</span>
                <span class="nav-category-arrow">▾</span>
            </button>
            <div class="nav-category-body">
                <a href="<?= APP_URL ?>/admin/produtos" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'produtos') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/cake.png" class="icon" alt=""></span><span>Produtos</span>
                </a>
                <a href="<?= APP_URL ?>/admin/categorias" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'categorias') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/categories.png" class="icon" alt=""></span><span>Categorias</span>
                </a>
            </div>
        </div>

        <div class="nav-category" data-category="operacoes">
            <button type="button" class="nav-category-toggle">
                <span class="nav-category-label">Operações</span>
                <span class="nav-category-arrow">▾</span>
            </button>
            <div class="nav-category-body">
                <a href="<?= APP_URL ?>/admin/agenda" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'agenda') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/schedule.png" class="icon" alt=""></span><span>Agenda</span>
                </a>
                <a href="<?= APP_URL ?>/admin/estoque" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'estoque') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/stock.png" class="icon" alt=""></span><span>Estoque</span>
                    <?php if ($badgesSidebar['estoqueBaixo'] > 0): ?>
                    <span class="badge-count badge-warn"><?= $badgesSidebar['estoqueBaixo'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= APP_URL ?>/admin/capacidade" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'capacidade') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/schedule.png" class="icon" alt=""></span><span>Capacidade Produtiva</span>
                </a>
            </div>
        </div>

        <div class="nav-category" data-category="financeiro">
            <button type="button" class="nav-category-toggle">
                <span class="nav-category-label">Financeiro</span>
                <span class="nav-category-arrow">▾</span>
            </button>
            <div class="nav-category-body">
                <a href="<?= APP_URL ?>/admin/relatorios" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'relatorios') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/reports.png" class="icon" alt=""></span><span>Relatórios</span>
                </a>
            </div>
        </div>

        <div class="nav-category" data-category="sistema">
            <button type="button" class="nav-category-toggle">
                <span class="nav-category-label">Sistema</span>
                <span class="nav-category-arrow">▾</span>
            </button>
            <div class="nav-category-body">
                <a href="<?= APP_URL ?>/admin/configuracoes" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'configuracoes') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/settings.png" class="icon" alt=""></span><span>Configurações</span>
                </a>
                <a href="<?= APP_URL ?>/admin/logs" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/admin/logs') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/reports.png" class="icon" alt=""></span><span>Auditoria</span>
                </a>
                <a href="<?= APP_URL ?>/admin/backups" class="nav-item <?= str_contains($_SERVER['REQUEST_URI'],'/admin/backups') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/settings.png" class="icon" alt=""></span><span>Backups</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>/" target="_blank" class="nav-item">
            <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/arrow-right.png" class="icon" alt=""></span><span>Ver Site</span>
        </a>
        <a href="<?= APP_URL ?>/admin/logout" class="nav-item nav-logout">
            <span class="nav-icon"><img src="<?= APP_URL ?>/img/icons/logout.png" class="icon" alt=""></span><span>Sair</span>
        </a>
    </div>
</aside>

<!-- Main -->
<div class="admin-main" id="adminMain">
    <!-- Topbar -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle" id="sidebarToggle"><img src="<?= APP_URL ?>/img/icons/menu.png" style="width:20px;height:20px;vertical-align:middle" alt=""></button>
            <nav class="breadcrumb">
                <a href="<?= APP_URL ?>/admin/dashboard">Início</a>
                <?php if (isset($breadcrumb)): foreach ($breadcrumb as $b): ?>
                    <span>/</span><a href="<?= $b['url'] ?>"><?= h($b['nome']) ?></a>
                <?php endforeach; endif; ?>
                <?php if (isset($titulo)): ?><span>/</span><span><?= h($titulo) ?></span><?php endif; ?>
            </nav>
        </div>
        <div class="topbar-right">
            <div class="topbar-user">
                <div class="user-avatar"><?= strtoupper(substr(usuario_atual()['nome'], 0, 1)) ?></div>
                <div class="user-info">
                    <span class="user-name"><?= h(usuario_atual()['nome']) ?></span>
                    <span class="user-role"><?= ucfirst(usuario_atual()['perfil']) ?></span>
                </div>
            </div>
        </div>
    </header>

    <!-- Flash messages -->
    <div class="flash-container">
        <?php foreach (get_flash() as $f): ?>
        <div class="flash flash-<?= $f['tipo'] ?>" onclick="this.remove()">
            <?= h($f['mensagem']) ?>
            <button class="flash-close">×</button>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Content -->
    <main class="admin-content">
        <?= $conteudo ?>
    </main>
</div>

<script src="<?= APP_URL ?>/js/admin.js"></script>
</body>
</html>
