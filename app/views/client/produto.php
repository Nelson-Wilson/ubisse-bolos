<?php $titulo = h($produto['nome']); $meta_desc = h($produto['descricao_curta'] ?? ''); ?>

<div class="container produto-detalhe">
    <!-- Breadcrumb -->
    <nav class="breadcrumb-site">
        <a href="<?= APP_URL ?>/">Início</a> /
        <a href="<?= APP_URL ?>/catalogo">Catálogo</a> /
        <a href="<?= APP_URL ?>/catalogo?categoria=<?= h($produto['categoria_slug']) ?>"><?= h($produto['categoria_nome']) ?></a> /
        <span><?= h($produto['nome']) ?></span>
    </nav>

    <div class="prod-detalhe-grid">
        <!-- Galeria -->
        <?php
            // Usa exclusivamente produto_imagens (já ordenada: principal primeiro); produtos.imagem_principal
            // é mantido apenas como cache de compatibilidade com código legado, evitando duplicar a miniatura.
            $imagensGaleria = !empty($produto['imagens']) ? $produto['imagens'] : [
                ['caminho' => $produto['imagem_principal'], 'titulo' => $produto['nome'], 'principal' => 1],
            ];
        ?>
        <div class="prod-gallery">
            <div class="gallery-main" id="galleryMain" onclick="abrirLightbox(0)">
                <img src="<?= imagem_url($imagensGaleria[0]['caminho']) ?>" alt="<?= h($produto['nome']) ?>" id="mainImg">
                <span class="gallery-zoom-hint">🔍</span>
            </div>
            <?php if (count($imagensGaleria) > 1): ?>
            <div class="gallery-thumbs">
                <?php foreach ($imagensGaleria as $i => $img): ?>
                <img src="<?= imagem_url($img['caminho']) ?>" loading="lazy"
                     class="thumb <?= $i === 0 ? 'active' : '' ?>"
                     onclick="trocarImg(this, '<?= imagem_url($img['caminho']) ?>', <?= $i ?>)">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Lightbox / Modal Fullscreen -->
        <div class="lightbox-overlay hidden" id="lightboxOverlay" onclick="if(event.target===this) fecharLightbox()">
            <button class="lightbox-close" onclick="fecharLightbox()">×</button>
            <button class="lightbox-nav lightbox-prev" onclick="navegarLightbox(-1)">‹</button>
            <img src="" id="lightboxImg" class="lightbox-img">
            <button class="lightbox-nav lightbox-next" onclick="navegarLightbox(1)">›</button>
        </div>
        <script>
            const galeriaImagens = <?= json_encode(array_map(fn($i) => imagem_url($i['caminho']), $imagensGaleria)) ?>;
            let lightboxIndex = 0;

            function trocarImg(el, src, index) {
                document.getElementById('mainImg').src = src;
                document.querySelectorAll('.gallery-thumbs .thumb').forEach(t => t.classList.remove('active'));
                el.classList.add('active');
                lightboxIndex = index;
            }
            function abrirLightbox(index) {
                lightboxIndex = index ?? lightboxIndex;
                document.getElementById('lightboxImg').src = galeriaImagens[lightboxIndex];
                document.getElementById('lightboxOverlay').classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
            function fecharLightbox() {
                document.getElementById('lightboxOverlay').classList.add('hidden');
                document.body.style.overflow = '';
            }
            function navegarLightbox(delta) {
                lightboxIndex = (lightboxIndex + delta + galeriaImagens.length) % galeriaImagens.length;
                document.getElementById('lightboxImg').src = galeriaImagens[lightboxIndex];
            }
            document.addEventListener('keydown', e => {
                if (document.getElementById('lightboxOverlay').classList.contains('hidden')) return;
                if (e.key === 'Escape') fecharLightbox();
                if (e.key === 'ArrowLeft') navegarLightbox(-1);
                if (e.key === 'ArrowRight') navegarLightbox(1);
            });
        </script>

        <!-- Info -->
        <div class="prod-info">
            <span class="prod-cat-tag"><?= h($produto['categoria_nome']) ?></span>
            <h1 class="prod-titulo"><?= h($produto['nome']) ?></h1>

            <?php if ($produto['media_avaliacao'] > 0): ?>
            <div class="prod-rating">
                <?php for ($s=1;$s<=5;$s++): ?>
                <img src="<?= APP_URL ?>/img/icons/<?= $s <= round($produto['media_avaliacao']) ? 'star-filled' : 'star-empty' ?>.png" class="icon icon-star" alt="star">
                <?php endfor; ?>
                <span><?= number_format($produto['media_avaliacao'],1) ?> (<?= $produto['total_avaliacoes'] ?> avaliações)</span>
            </div>
            <?php endif; ?>

            <div class="prod-preco-area">
                <?php if ($produto['preco_promo']): ?>
                <del class="preco-original"><?= moeda($produto['preco']) ?></del>
                <span class="preco-promo-big"><?= moeda($produto['preco_promo']) ?></span>
                <span class="badge-economy">Poupa <?= moeda($produto['preco'] - $produto['preco_promo']) ?></span>
                <?php else: ?>
                <span class="preco-big"><?= moeda($produto['preco']) ?></span>
                <?php endif; ?>
            </div>

            <div class="prod-meta-tags">
                <?php if ($produto['porcoes']): ?><span class="meta-tag"> <?= $produto['porcoes'] ?> porções</span><?php endif; ?>
                <?php if ($produto['peso_gramas']): ?><span class="meta-tag"> <?= $produto['peso_gramas'] ?>g</span><?php endif; ?>
                <?php if ($produto['tempo_preparo']): ?><span class="meta-tag"><img src="<?= APP_URL ?>/img/icons/clock.png" class="icon" alt=""> <?= $produto['tempo_preparo'] ?> min</span><?php endif; ?>
            </div>

            <?php if ($produto['descricao_curta']): ?>
            <p class="prod-desc-curta"><?= h($produto['descricao_curta']) ?></p>
            <?php endif; ?>

            <!-- Formulário de personalização + compra -->
            <form id="addCarrinhoForm" class="add-cart-form">
                <?= csrf_field() ?>
                <input type="hidden" name="produto_id" value="<?= $produto['id'] ?>">
                <input type="hidden" name="extras" id="extrasTotal" value="0">
                <!-- Nota: o campo "extras" acima é apenas informativo para a UI local;
                     o servidor SEMPRE recalcula o valor real a partir do banco de dados,
                     ignorando este valor por motivos de segurança. -->

                <?php if ($produto['personalizavel'] && !empty($produto['opcoes'])): ?>
                <div class="personalizacao-section">
                    <h3 class="perso-title"><img src="<?= APP_URL ?>/img/icons/sparkles.png" class="icon" alt=""> Personalize o seu bolo</h3>
                    <?php foreach ($produto['opcoes'] as $opcao): ?>
                    <div class="perso-opcao">
                        <label class="perso-label">
                            <?= h($opcao['nome']) ?>
                            <?php if ($opcao['obrigatorio']): ?><span class="required-mark">*</span><?php endif; ?>
                        </label>
                        <?php if ($opcao['tipo'] === 'texto'): ?>
                        <input type="text" name="personalizacoes[<?= h($opcao['nome']) ?>]"
                               class="form-input" placeholder="Ex: Feliz Aniversário Maria!"
                               <?= $opcao['obrigatorio'] ? 'required' : '' ?>>
                        <?php elseif ($opcao['tipo'] === 'numero'): ?>
                        <input type="number" name="personalizacoes[<?= h($opcao['nome']) ?>]"
                               class="form-input" min="1" max="5"
                               <?= $opcao['obrigatorio'] ? 'required' : '' ?>>
                        <?php elseif ($opcao['tipo'] === 'selecao' && !empty($opcao['valores'])): ?>
                        <div class="opcao-valores">
                            <?php foreach ($opcao['valores'] as $val): ?>
                            <label class="opcao-btn <?= $val['preco_extra'] > 0 ? 'opcao-btn-paid' : '' ?>">
                                <input type="radio" name="personalizacoes[<?= h($opcao['nome']) ?>]"
                                       value="<?= h($val['valor']) ?>"
                                       data-extra="<?= $val['preco_extra'] ?>"
                                       <?= $opcao['obrigatorio'] ? 'required' : '' ?>
                                       onchange="recalcExtras()">
                                <span class="opcao-label"><?= h($val['valor']) ?></span>
                                <?php if ($val['preco_extra'] > 0): ?>
                                <span class="opcao-extra">+<?= moeda($val['preco_extra']) ?></span>
                                <?php endif; ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Observações</label>
                    <textarea name="observacao" class="form-input" rows="2" placeholder="Algum detalhe especial?"></textarea>
                </div>

                <div class="add-cart-actions">
                    <div class="qty-control">
                        <button type="button" onclick="alterarQtd(-1)" class="qty-btn">−</button>
                        <input type="number" name="quantidade" id="qtyInput" value="1" min="1" max="99" class="qty-input" readonly>
                        <button type="button" onclick="alterarQtd(1)" class="qty-btn">+</button>
                    </div>
                    <div class="preco-total-preview">
                        Total: <strong id="precoTotal"><?= moeda((float)($produto['preco_promo'] ?: $produto['preco'])) ?></strong>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-full" id="btnAdd">
                    <img src="<?= APP_URL ?>/img/icons/cart.png" class="icon" alt=""> Adicionar ao Carrinho
                </button>
            </form>

            <div class="prod-info-extra">
                <span><img src="<?= APP_URL ?>/img/icons/box.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Entrega em Maputo</span>
                <span>⏰ Pedido mínimo 48h</span>
                <span><img src="<?= APP_URL ?>/img/icons/check-circle.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Feito artesanalmente</span>
            </div>
        </div>
    </div>

    <!-- Tabs: Descrição / Avaliações -->
    <div class="prod-tabs">
        <div class="tabs-nav">
            <button class="tab-btn active" data-tab="descricao"><img src="<?= APP_URL ?>/img/icons/edit.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Descrição</button>
            <button class="tab-btn" data-tab="avaliacoes"><img src="<?= APP_URL ?>/img/icons/star-filled.png" class="icon" alt=""> Avaliações (<?= count($avaliacoes) ?>)</button>
            <button class="tab-btn" data-tab="relacionados"><img src="<?= APP_URL ?>/img/icons/cake.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Relacionados</button>
        </div>
        <div class="tab-content active" id="tab-descricao">
            <div class="descricao-text"><?= nl2br(h($produto['descricao'] ?? 'Sem descrição disponível.')) ?></div>
        </div>
        <div class="tab-content" id="tab-avaliacoes">
            <?php if (empty($avaliacoes)): ?>
            <p class="text-muted">Ainda não há avaliações. Seja o primeiro!</p>
            <?php else: ?>
            <?php foreach ($avaliacoes as $av): ?>
            <div class="avaliacao-item">
                <div class="av-header">
                    <strong><?= h($av['cliente_nome']) ?></strong>
                    <div class="av-stars"><?= str_repeat('★', $av['nota']) ?><?= str_repeat('☆', 5-$av['nota']) ?></div>
                    <small><?= data_br($av['criado_em']) ?></small>
                </div>
                <?php if ($av['comentario']): ?>
                <p><?= h($av['comentario']) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="tab-content" id="tab-relacionados">
            <div class="produtos-grid">
                <?php foreach ($relacionados as $prod): ?>
                <?php include __DIR__ . '/partials/card_produto.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
const precoBase = <?= (float)($produto['preco_promo'] ?: $produto['preco']) ?>;

function alterarQtd(delta) {
    const input = document.getElementById('qtyInput');
    input.value = Math.max(1, Math.min(99, parseInt(input.value) + delta));
    atualizarPrecoTotal();
}

function recalcExtras() {
    let extras = 0;
    document.querySelectorAll('input[data-extra]:checked').forEach(i => extras += parseFloat(i.dataset.extra));
    document.getElementById('extrasTotal').value = extras;
    atualizarPrecoTotal();
}

function atualizarPrecoTotal() {
    const qty    = parseInt(document.getElementById('qtyInput').value);
    const extras = parseFloat(document.getElementById('extrasTotal').value) || 0;
    const total  = (precoBase + extras) * qty;
    document.getElementById('precoTotal').textContent = 'MT ' + total.toLocaleString('pt-MZ', {minimumFractionDigits:2});
}

// Tabs
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn,.tab-content').forEach(el => el.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

// Add to Cart
document.getElementById('addCarrinhoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnAdd');
    btn.disabled = true; btn.textContent = 'A adicionar...';
    try {
        const resp = await fetch('<?= APP_URL ?>/carrinho/adicionar', {
            method: 'POST', body: new FormData(this),
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        });
        const data = await resp.json();
        if (data.sucesso) {
            document.getElementById('cartCount').textContent = data.quantidade;
            btn.textContent = 'Adicionado!';
            btn.classList.add('btn-success');
            setTimeout(() => { btn.disabled=false; btn.innerHTML='<img src="<?= APP_URL ?>/img/icons/cart.png" class="icon" alt=""> Adicionar ao Carrinho'; btn.classList.remove('btn-success'); }, 2000);
        } else {
            btn.disabled = false; btn.innerHTML = '<img src="<?= APP_URL ?>/img/icons/cart.png" class="icon" alt=""> Adicionar ao Carrinho';
            alert(data.erro || 'Erro ao adicionar.');
        }
    } catch(err) {
        btn.disabled = false; btn.innerHTML = '<img src="<?= APP_URL ?>/img/icons/cart.png" class="icon" alt=""> Adicionar ao Carrinho';
    }
});
</script>
