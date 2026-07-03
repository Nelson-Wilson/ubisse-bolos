<?php /* views/client/conta/favoritos.php */ $titulo = 'Meus Favoritos'; ?>
<div class="container conta-wrap">
    <div class="page-header"><h1 class="page-title">Meus Favoritos</h1></div>

    <div class="produtos-grid">
        <?php foreach ($favoritos as $f): ?>
        <div class="card produto-card">
            <a href="<?= APP_URL ?>/produto/<?= h($f['slug']) ?>">
                <img src="<?= APP_URL ?>/uploads/produtos/<?= h($f['imagem_principal'] ?? 'placeholder.png') ?>" alt="<?= h($f['nome']) ?>" class="produto-img">
            </a>
            <div class="card-body">
                <h4><?= h($f['nome']) ?></h4>
                <p class="produto-preco">
                    <?php if ($f['preco_promo']): ?>
                        <span class="preco-promo"><?= moeda($f['preco_promo']) ?></span>
                        <span class="preco-original"><?= moeda($f['preco']) ?></span>
                    <?php else: ?>
                        <?= moeda($f['preco']) ?>
                    <?php endif; ?>
                </p>
                <div class="td-actions">
                    <a href="<?= APP_URL ?>/produto/<?= h($f['slug']) ?>" class="btn btn-xs btn-primary">Ver produto</a>
                    <button class="btn btn-xs btn-outline" onclick="removerFavorito(<?= $f['produto_id'] ?>, this)">Remover</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($favoritos)): ?>
        <p class="text-muted">Você ainda não tem produtos favoritos. <a href="<?= APP_URL ?>/catalogo">Explorar catálogo</a></p>
        <?php endif; ?>
    </div>
    <p class="mt-2"><a href="<?= APP_URL ?>/cliente/minha-conta">← Voltar à minha conta</a></p>
</div>

<script>
async function removerFavorito(produtoId, btn){
    const card = btn.closest('.produto-card');
    try {
        const r = await fetch('<?= APP_URL ?>/cliente/favoritos/toggle', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'produto_id=' + produtoId + '&csrf_token=<?= csrf_token() ?>'
        });
        const d = await r.json();
        if (!d.favoritado) card.remove();
    } catch(e) {}
}
</script>
