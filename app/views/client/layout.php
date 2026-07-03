<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($titulo) ? h($titulo) . ' — ' : '' ?>Ubisse Bolos</title>
    <meta name="description" content="<?= h($meta_desc ?? 'Ubisse Bolos — Confeitaria artesanal em Maputo. Bolos personalizados, cupcakes e muito mais.') ?>">
    <link rel="icon" href="<?= APP_URL ?>/favicon.ico">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/img/logo-icon.png">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/site.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- Header -->
<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a href="<?= APP_URL ?>/" class="site-logo">
            <img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" class="logo-img">
            
        </a>

        <nav class="site-nav" id="siteNav">
            <a href="<?= APP_URL ?>/" class="nav-link">Início</a>
            <a href="<?= APP_URL ?>/catalogo" class="nav-link">Catálogo</a>
            <a href="<?= APP_URL ?>/catalogo?categoria=bolos-aniversario" class="nav-link">Aniversário</a>
            <a href="<?= APP_URL ?>/catalogo?categoria=bolos-casamento" class="nav-link">Casamento</a>
            <a href="<?= APP_URL ?>/catalogo?categoria=cupcakes" class="nav-link">Cupcakes</a>
        </nav>

        <div class="header-actions">
            <!-- Busca rápida -->
            <div class="search-wrap" id="searchWrap">
                <input type="text" id="searchInput" class="search-input" placeholder="Buscar produtos...">
                <div id="searchResults" class="search-results hidden"></div>
            </div>
            <button class="icon-btn" id="searchBtn"><img src="<?= APP_URL ?>/img/icons/search.png" class="icon" alt="Buscar"></button>

            <!-- Carrinho -->
            <a href="<?= APP_URL ?>/carrinho" class="icon-btn cart-btn">
                <img src="<?= APP_URL ?>/img/icons/cart.png" class="icon" alt="Carrinho">
                <span class="cart-count" id="cartCount"><?= count($_SESSION['carrinho'] ?? []) ?></span>
            </a>

            <!-- Conta -->
            <?php if (cliente_autenticado()): ?>
            <div class="user-menu-wrap">
                <button class="icon-btn user-menu-btn">
                    <span class="user-avatar-sm"><?= strtoupper(substr(cliente_atual()['nome'], 0, 1)) ?></span>
                </button>
                <div class="user-dropdown">
                    <a href="<?= APP_URL ?>/cliente/minha-conta"><img src="<?= APP_URL ?>/img/icons/user.png" class="icon" alt=""> Minha Conta</a>
                    <a href="<?= APP_URL ?>/cliente/pedidos"><img src="<?= APP_URL ?>/img/icons/orders.png" class="icon" alt=""> Meus Pedidos</a>
                    <hr>
                    <a href="<?= APP_URL ?>/cliente/logout"><img src="<?= APP_URL ?>/img/icons/logout.png" class="icon" alt=""> Sair</a>
                </div>
            </div>
            <?php else: ?>
            <a href="<?= APP_URL ?>/cliente/login" class="btn btn-outline btn-sm">Entrar</a>
            <a href="<?= APP_URL ?>/cliente/registro" class="btn btn-primary btn-sm">Cadastrar</a>
            <?php endif; ?>

            <button class="hamburger" id="hamburger"><img src="<?= APP_URL ?>/img/icons/menu.png" class="icon" alt="Menu"></button>
        </div>
    </div>
</header>

<!-- Flash messages -->
<div class="flash-container site-flash">
    <?php foreach (get_flash() as $f): ?>
    <div class="flash flash-<?= $f['tipo'] ?>" onclick="this.remove()">
        <?= h($f['mensagem']) ?> <button class="flash-close">×</button>
    </div>
    <?php endforeach; ?>
</div>

<!-- Main content -->
<main id="main">
    <?= $conteudo ?>
</main>

<!-- Footer -->
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <div class="footer-logo"><img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:32px;object-fit:contain;filter:brightness(0)invert(1)"></div>
            <p>Cada bolo, uma história doce. Confeitaria artesanal em Maputo com amor e dedicação.</p>
            <div class="footer-social">
                <a href="#" class="social-btn"><img src="<?= APP_URL ?>/img/icons/facebook.png" class="icon" alt="Facebook"></a>
                <a href="#" class="social-btn"><img src="<?= APP_URL ?>/img/icons/instagram.png" class="icon" alt="Instagram"></a>
                <a href="#" class="social-btn"><img src="<?= APP_URL ?>/img/icons/whatsapp.png" class="icon" alt="WhatsApp"></a>
            </div>
        </div>
        <div class="footer-links">
            <h4>Produtos</h4>
            <a href="<?= APP_URL ?>/catalogo?categoria=bolos-aniversario">Bolos de Aniversário</a>
            <a href="<?= APP_URL ?>/catalogo?categoria=bolos-casamento">Bolos de Casamento</a>
            <a href="<?= APP_URL ?>/catalogo?categoria=cupcakes">Cupcakes</a>
            <a href="<?= APP_URL ?>/catalogo?categoria=tortas-doces">Tortas e Doces</a>
        </div>
        <div class="footer-links">
            <h4>Conta</h4>
            <a href="<?= APP_URL ?>/cliente/minha-conta">Minha Conta</a>
            <a href="<?= APP_URL ?>/cliente/pedidos">Meus Pedidos</a>
            <a href="<?= APP_URL ?>/cliente/registro">Cadastrar</a>
        </div>
        <div class="footer-contact">
            <h4>Contacto</h4>
            <?php
            $db = Database::getInstance();
            $cfgs = $db->query("SELECT chave,valor FROM configuracoes WHERE chave IN ('telefone_principal','whatsapp','email_contato','endereco','horario_funcionamento')")->fetchAll(PDO::FETCH_KEY_PAIR);
            ?>
            <p><img src="<?= APP_URL ?>/img/icons/phone.png" class="icon" alt=""> <?= h($cfgs['telefone_principal'] ?? '') ?></p>
            <p><img src="<?= APP_URL ?>/img/icons/whatsapp.png" class="icon" alt=""> WhatsApp: <?= h($cfgs['whatsapp'] ?? '') ?></p>
            <p><img src="<?= APP_URL ?>/img/icons/chat.png" class="icon" alt=""> <?= h($cfgs['email_contato'] ?? '') ?></p>
            <p><img src="<?= APP_URL ?>/img/icons/location.png" class="icon" alt=""> <?= h($cfgs['endereco'] ?? '') ?></p>
            <?php if (!empty($cfgs['horario_funcionamento'])): $hor = json_decode($cfgs['horario_funcionamento'],true); ?>
            <p><img src="<?= APP_URL ?>/img/icons/clock.png" class="icon" alt=""> Seg-Sex: <?= $hor['seg_sex'] ?? '' ?></p>
            <p><img src="<?= APP_URL ?>/img/icons/clock.png" class="icon" alt=""> Sáb: <?= $hor['sab'] ?? '' ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>© <?= date('Y') ?> Ubisse Bolos. Todos os direitos reservados.</span>
            <span>Desenvolvido com <img src="<?= APP_URL ?>/img/icons/heart.png" style="width:14px;height:14px;vertical-align:middle" alt=""> em Maputo</span>
        </div>
    </div>
</footer>

<!-- WhatsApp flutuante -->
<?php if (!empty($cfgs['whatsapp'])): ?>
<a href="https://wa.me/<?= preg_replace('/\D/','',$cfgs['whatsapp']) ?>" target="_blank" class="whatsapp-float" title="Fale connosco">
    <img src="<?= APP_URL ?>/img/icons/whatsapp.png" style="width:28px;height:28px" alt="WhatsApp">
</a>
<?php endif; ?>

<script src="<?= APP_URL ?>/js/site.js"></script>
</body>
</html>
