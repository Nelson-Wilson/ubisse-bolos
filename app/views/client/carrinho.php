<?php /* views/client/carrinho.php */ $titulo = 'Carrinho'; ?>

<div class="container carrinho-wrap">
    <h1 class="page-title-site"><img src="<?= APP_URL ?>/img/icons/cart.png" style="width:22px;height:22px;vertical-align:middle" alt=""> Meu Carrinho</h1>

    <?php if (empty($carrinho['itens'])): ?>
    <div class="empty-state">
        <div class="empty-icon"><img src="<?= APP_URL ?>/img/icons/cart.png" style="width:56px;height:56px;vertical-align:middle" alt=""></div>
        <h3>Carrinho vazio</h3>
        <p>Adicione produtos ao seu carrinho para continuar.</p>
        <a href="<?= APP_URL ?>/catalogo" class="btn btn-primary">Ver Catálogo</a>
    </div>
    <?php else: ?>
    <div class="cart-grid">
        <div class="cart-items">
            <?php foreach ($carrinho['itens'] as $i => $item): ?>
            <div class="cart-item" id="cartItem<?= $i ?>">
                <img src="<?= imagem_url($item['imagem'], '/uploads/sem-foto.png') ?>" alt="" class="cart-item-img">
                <div class="cart-item-body">
                    <h4 class="cart-item-nome"><?= h($item['nome']) ?></h4>
                    <?php if (!empty($item['personalizacoes'])): ?>
                    <div class="cart-perso">
                        <?php foreach ($item['personalizacoes'] as $k => $v): ?>
                        <span class="perso-tag"><?= h(ucfirst(str_replace('_',' ',$k))) ?>: <?= h($v) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="cart-item-actions">
                        <div class="qty-control qty-sm">
                            <button onclick="atualizarCarrinho(<?= $i ?>, -1)" class="qty-btn">−</button>
                            <span class="qty-val" id="qty<?= $i ?>"><?= $item['quantidade'] ?></span>
                            <button onclick="atualizarCarrinho(<?= $i ?>, 1)" class="qty-btn">+</button>
                        </div>
                        <span class="cart-item-preco" id="itemPreco<?= $i ?>"><?= moeda($item['preco_total']) ?></span>
                        <button onclick="removerItem(<?= $i ?>)" class="btn-remove"><img src="<?= APP_URL ?>/img/icons/trash.png" style="width:16px;height:16px;vertical-align:middle" alt=""></button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-summary">
            <div class="summary-card">
                <h3>Resumo do Pedido</h3>
                <div class="summary-row"><span>Subtotal</span><span id="subtotalDisplay"><?= moeda($carrinho['subtotal']) ?></span></div>
                <div class="summary-row"><span>Taxa de entrega</span><span>A calcular</span></div>
                <div class="summary-total"><span>Total estimado</span><span id="totalDisplay"><?= moeda($carrinho['subtotal']) ?></span></div>
                <a href="<?= APP_URL ?>/checkout" class="btn btn-primary btn-full btn-lg">Finalizar Pedido →</a>
                <a href="<?= APP_URL ?>/catalogo" class="btn btn-outline btn-full mt-1">← Continuar Comprando</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
const CSRF_TOKEN = '<?= csrf_token() ?>';

async function atualizarCarrinho(index, delta) {
    const qtyEl = document.getElementById('qty' + index);
    const novaQtd = Math.max(1, parseInt(qtyEl.textContent) + delta);
    const fd = new FormData();
    fd.append('index', index); fd.append('quantidade', novaQtd); fd.append('csrf_token', CSRF_TOKEN);
    const r = await fetch('<?= APP_URL ?>/carrinho/atualizar', {method:'POST',body:fd});
    const d = await r.json();
    if (d.sucesso) { qtyEl.textContent = novaQtd; document.getElementById('subtotalDisplay').textContent = d.subtotal; document.getElementById('totalDisplay').textContent = d.subtotal; document.getElementById('cartCount').textContent = <?= $carrinho['quantidade'] ?>; }
}
async function removerItem(index) {
    if (!confirm('Remover este item?')) return;
    const fd = new FormData(); fd.append('index', index); fd.append('csrf_token', CSRF_TOKEN);
    const r = await fetch('<?= APP_URL ?>/carrinho/remover', {method:'POST',body:fd});
    const d = await r.json();
    if (d.sucesso) { document.getElementById('cartItem'+index).remove(); document.getElementById('subtotalDisplay').textContent=d.subtotal; document.getElementById('totalDisplay').textContent=d.subtotal; document.getElementById('cartCount').textContent=d.quantidade; if(d.quantidade===0) location.reload(); }
}
</script>
