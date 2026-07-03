<?php $titulo = 'Catálogo'; ?>

<div class="container catalogo-wrap">
    <!-- Sidebar de filtros -->
    <aside class="filtros-aside">
        <div class="filtros-card">
            <h3 class="filtros-title">Filtrar</h3>
            <form method="GET" id="filtrosForm">
                <input type="hidden" name="page" value="1">

                <div class="filtro-group">
                    <label class="filtro-label">Categorias</label>
                    <a href="<?= APP_URL ?>/catalogo" class="filtro-cat <?= empty($filtros['categoria'])?'active':'' ?>">Todos</a>
                    <?php foreach ($categorias as $cat): ?>
                    <a href="<?= APP_URL ?>/catalogo?categoria=<?= h($cat['slug']) ?>"
                       class="filtro-cat <?= ($filtros['categoria']??'')===$cat['slug']?'active':'' ?>">
                        <?= h($cat['nome']) ?>
                    </a>
                    <?php endforeach; ?>
                </div>

                <div class="filtro-group">
                    <label class="filtro-label">Faixa de Preço (MZN)</label>
                    <div class="price-range">
                        <input type="number" name="preco_min" placeholder="Mín" class="form-input"
                               value="<?= h($filtros['preco_min'] ?? '') ?>" min="0">
                        <span>—</span>
                        <input type="number" name="preco_max" placeholder="Máx" class="form-input"
                               value="<?= h($filtros['preco_max'] ?? '') ?>" min="0">
                    </div>
                </div>

                <div class="filtro-group">
                    <label class="filtro-label">Ordenar por</label>
                    <select name="ordem" class="form-select" onchange="this.form.submit()">
                        <option value="" <?= empty($filtros['ordem'])?'selected':'' ?>>Mais Relevantes</option>
                        <option value="preco_asc" <?= ($filtros['ordem']??'')==='preco_asc'?'selected':'' ?>>Menor Preço</option>
                        <option value="preco_desc" <?= ($filtros['ordem']??'')==='preco_desc'?'selected':'' ?>>Maior Preço</option>
                        <option value="mais_vendidos" <?= ($filtros['ordem']??'')==='mais_vendidos'?'selected':'' ?>>Mais Vendidos</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Aplicar Filtros</button>
                <a href="<?= APP_URL ?>/catalogo" class="btn btn-outline btn-full mt-1">Limpar</a>
            </form>
        </div>
    </aside>

    <!-- Produtos -->
    <div class="catalogo-main">
        <!-- Barra de busca + resultado -->
        <div class="cat-topbar">
            <form method="GET" class="cat-search">
                <?php foreach ($filtros as $k=>$v): if ($k !== 'busca' && $v): ?>
                <input type="hidden" name="<?= $k ?>" value="<?= h($v) ?>">
                <?php endif; endforeach; ?>
                <input type="text" name="busca" value="<?= h($filtros['busca'] ?? '') ?>" placeholder="Buscar produto..." class="form-input cat-search-input">
                <button type="submit" class="btn btn-primary"><img src="<?= APP_URL ?>/img/icons/search.png" style="width:18px;height:18px;vertical-align:middle" alt=""></button>
            </form>
            <span class="cat-total"><?= $produtos['total'] ?> produto(s) encontrado(s)</span>
        </div>

        <?php if (!empty($filtros['busca'])): ?>
        <div class="busca-resultado">Resultados para: "<strong><?= h($filtros['busca']) ?></strong>"</div>
        <?php endif; ?>

        <?php if (empty($produtos['data'])): ?>
        <div class="empty-state">
            <div class="empty-icon"><img src="<?= APP_URL ?>/img/icons/cake.png" style="width:56px;height:56px;vertical-align:middle" alt=""></div>
            <h3>Nenhum produto encontrado</h3>
            <p>Tente ajustar os filtros ou buscar por outro termo.</p>
            <a href="<?= APP_URL ?>/catalogo" class="btn btn-primary">Ver Todos</a>
        </div>
        <?php else: ?>
        <div class="produtos-grid">
            <?php foreach ($produtos['data'] as $prod): ?>
            <?php include __DIR__ . '/partials/card_produto.php'; ?>
            <?php endforeach; ?>
        </div>
        <?= paginacao_links($produtos, APP_URL.'/catalogo?' . http_build_query(array_filter($filtros))) ?>
        <?php endif; ?>
    </div>
</div>
