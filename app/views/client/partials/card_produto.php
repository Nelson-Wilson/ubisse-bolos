<?php /* views/client/partials/card_produto.php */ ?>
<div class="prod-card">
    <?php if ($prod['preco_promo']): ?>
    <span class="prod-badge prod-badge-promo">Promoção</span>
    <?php elseif ($prod['destaque']): ?>
    <span class="prod-badge prod-badge-dest">Destaque</span>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/produto/<?= h($prod['slug']) ?>" class="prod-img-wrap">
        <img src="<?= imagem_url($prod['imagem_principal'], '/uploads/sem-foto.png') ?>"
             alt="<?= h($prod['nome']) ?>" class="prod-img" loading="lazy">
    </a>
    <div class="prod-body">
        <?php if (!empty($prod['categoria_nome'])): ?>
        <span class="prod-cat"><?= h($prod['categoria_nome']) ?></span>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/produto/<?= h($prod['slug']) ?>" class="prod-nome"><?= h($prod['nome']) ?></a>
        <?php if (!empty($prod['media_avaliacao']) && $prod['media_avaliacao'] > 0): ?>
        <div class="prod-stars">
            <?php for ($s=1;$s<=5;$s++): ?>
            <img src="<?= APP_URL ?>/img/icons/<?= $s <= round($prod['media_avaliacao']) ? 'star-filled' : 'star-empty' ?>.png" class="icon icon-star" alt="★">
            <?php endfor; ?>
     <small>(<?= $prod['total_avaliacoes'] ?? 0 ?>)</small>
        </div>
        <?php endif; ?>
        <?php if (!empty($prod['descricao_curta'])): ?>
        <p class="prod-desc"><?= h($prod['descricao_curta']) ?></p>
        <?php endif; ?>
        <div class="prod-footer">
            <div class="prod-preco">
                <?php if ($prod['preco_promo']): ?>
                <del><?= moeda($prod['preco']) ?></del>
                <strong class="preco-promo"><?= moeda($prod['preco_promo']) ?></strong>
                <?php else: ?>
                <strong><?= moeda($prod['preco']) ?></strong>
                <?php endif; ?>
            </div>
            <a href="<?= APP_URL ?>/produto/<?= h($prod['slug']) ?>" class="btn btn-primary btn-sm">Ver Mais</a>
        </div>
    </div>
</div>
