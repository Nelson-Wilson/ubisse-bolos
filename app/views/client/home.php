<?php /* views/client/home.php */ $titulo = ''; ?>

<!-- Hero -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="container hero-content">
        <div class="hero-text">
            <span class="hero-tag"><img src="<?= APP_URL ?>/img/icons/cake.png" class="icon" alt=""> Confeitaria Artesanal em Maputo</span>
            <h1 class="hero-title">Cada Bolo,<br>Uma <em>História</em> Doce</h1>
            <p class="hero-sub">Bolos personalizados feitos com amor para as suas celebrações mais especiais. Aniversários, casamentos e muito mais!</p>
            <div class="hero-actions">
                <a href="<?= APP_URL ?>/catalogo" class="btn btn-primary btn-hero">Ver Catálogo</a>
                <a href="https://wa.me/<?= preg_replace('/\D/','',($cfgs['whatsapp']??'')) ?>" target="_blank" class="btn btn-outline btn-hero">Encomendar Agora</a>
            </div>
        </div>
        <div class="hero-img">
            <img src="<?= APP_URL ?>/uploads/produtos/bolo-aniversario-classico.jpg"
                 alt="Bolo de Aniversário Ubisse Bolos"
                 class="hero-cake-img"
                 loading="eager">
            <div class="hero-badge"><img src="<?= APP_URL ?>/img/icons/check.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Entrega em Maputo</div>
            <div class="hero-float-card">
                <img src="<?= APP_URL ?>/img/icons/celebration.png" style="width:32px;height:32px" alt="">
                <div><strong>+500</strong><small>Festas celebradas</small></div>
            </div>
        </div>
    </div>
</section>

<!-- Categorias -->
<section class="section-cats">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">O Que Fazemos</h2>
            <p class="section-sub">Do simples ao sofisticado, criamos para cada ocasião</p>
        </div>
        <div class="cats-grid">
            <?php foreach ($categorias as $cat): ?>
            <a href="<?= APP_URL ?>/catalogo?categoria=<?= h($cat['slug']) ?>" class="cat-card">
                <div class="cat-img" style="background-image: url('<?= imagem_url($cat['imagem']) ?>')">
                    <div class="cat-overlay"></div>
                </div>
                <div class="cat-body">
                    <h3><?= h($cat['nome']) ?></h3>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Produtos em Destaque -->
<section class="section-featured">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Nossos Destaques</h2>
            <a href="<?= APP_URL ?>/catalogo" class="section-link">Ver todos →</a>
        </div>
        <div class="produtos-grid">
            <?php foreach ($destaques as $prod): ?>
            <?php include __DIR__ . '/partials/card_produto.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Mais Vendidos -->
<?php if (!empty($mais_vendidos)): ?>
<section class="section-mais-vendidos">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title"><img src="<?= APP_URL ?>/img/icons/sparkles.png" style="width:18px;height:18px;vertical-align:middle" alt=""> Mais Pedidos</h2>
            <a href="<?= APP_URL ?>/catalogo" class="section-link">Ver catálogo →</a>
        </div>
        <div class="produtos-grid produtos-grid-3">
            <?php foreach ($mais_vendidos as $prod): ?>
            <?php include __DIR__ . '/partials/card_produto.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Como Funciona -->
<section class="section-how">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Como Funciona</h2>
            <p class="section-sub">Simples e rápido do pedido à entrega</p>
        </div>
        <div class="how-steps">
            <div class="step"><div class="step-num">1</div><div class="step-icon"><img src="<?= APP_URL ?>/img/icons/cart.png" style="width:40px;height:40px" alt=""></div><h4>Escolha</h4><p>Selecione o produto e personalize a seu gosto</p></div>
            <div class="step-arrow">→</div>
            <div class="step"><div class="step-num">2</div><div class="step-icon"><img src="<?= APP_URL ?>/img/icons/card.png" style="width:40px;height:40px" alt=""></div><h4>Pague</h4><p>M-Pesa, e-Mola, transferência ou dinheiro</p></div>
            <div class="step-arrow">→</div>
            <div class="step"><div class="step-num">3</div><div class="step-icon"><img src="<?= APP_URL ?>/img/icons/cake.png" style="width:40px;height:40px" alt=""></div><h4>Produzimos</h4><p>Nossa equipa prepara com todo o cuidado</p></div>
            <div class="step-arrow">→</div>
            <div class="step"><div class="step-num">4</div><div class="step-icon"><img src="<?= APP_URL ?>/img/icons/celebration.png" style="width:40px;height:40px" alt=""></div><h4>Celebre!</h4><p>Retire na loja ou receba em casa</p></div>
        </div>
    </div>
</section>

<!-- Depoimentos -->
<section class="section-depo">
    <div class="container">
        <div class="section-head"><h2 class="section-title">O Que Dizem Nossos Clientes</h2></div>
        <div class="depo-grid">
            <div class="depo-card"><div class="depo-stars">★★★★★</div><p>"Bolo maravilhoso! Todos amaram. A decoração ficou melhor do que esperava!"</p><strong>Fátima M.</strong></div>
            <div class="depo-card"><div class="depo-stars">★★★★★</div><p>"O bolo de casamento foi perfeito. A equipa é super profissional!"</p><strong>Carlos & Sofia</strong></div>
            <div class="depo-card"><div class="depo-stars">★★★★★</div><p>"Os cupcakes são incríveis. Já encomendei 3 vezes e sempre perfeito!"</p><strong>Ana N.</strong></div>
        </div>
    </div>
</section>
