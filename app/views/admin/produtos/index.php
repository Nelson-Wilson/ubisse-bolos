<?php /* views/admin/produtos/index.php */ $titulo = 'Produtos'; ?>
<div class="page-header">
    <div><h1 class="page-title">Produtos</h1><p class="page-sub">Total: <?= $produtos['total'] ?> produtos</p></div>
    <div class="page-actions">
        <a href="<?= APP_URL ?>/admin/produtos/criar" class="btn btn-primary">+ Novo Produto</a>
    </div>
</div>

<div class="card filter-card">
    <form method="GET" class="filter-form">
        <input type="text" name="busca" value="<?= h($busca ?? '') ?>" placeholder="Buscar produto..." class="form-input filter-input">
        <button type="submit" class="btn btn-primary">Buscar</button>
        <?php if ($busca): ?><a href="<?= APP_URL ?>/admin/produtos" class="btn btn-outline">Limpar</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Imagem</th><th>Nome</th><th>Categoria</th><th>Preço</th><th>Estoque</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            <?php if (empty($produtos['data'])): ?>
            <tr><td colspan="7" class="empty-row">Nenhum produto encontrado.</td></tr>
            <?php else: foreach ($produtos['data'] as $p): ?>
            <tr>
                <td><img src="<?= imagem_url($p['imagem_principal'], '/uploads/sem-foto.png') ?>" class="table-thumb" alt=""></td>
                <td>
                    <strong><?= h($p['nome']) ?></strong>
                    <?php if ($p['destaque']): ?><span class="badge badge-warning badge-xs">Destaque</span><?php endif; ?>
                    <?php if ($p['personalizavel']): ?><span class="badge badge-info badge-xs">Personalizável</span><?php endif; ?>
                </td>
                <td><?= h($p['categoria_nome']) ?></td>
                <td>
                    <?php if ($p['preco_promo']): ?>
                        <del class="text-muted"><?= moeda($p['preco']) ?></del><br>
                        <strong class="text-pink"><?= moeda($p['preco_promo']) ?></strong>
                    <?php else: ?>
                        <?= moeda($p['preco']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="<?= $p['estoque'] <= $p['estoque_minimo'] ? 'text-danger' : '' ?>">
                        <?= $p['estoque'] ?>
                    </span>
                </td>
                <td><span class="badge badge-<?= $p['ativo'] ? 'success' : 'danger' ?>"><?= $p['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                <td class="td-actions">
                    <a href="<?= APP_URL ?>/admin/produtos/<?= $p['id'] ?>/editar" class="btn btn-xs"><img src="<?= APP_URL ?>/img/icons/edit.png" class="icon" alt=""> Editar</a>
                    <a href="<?= APP_URL ?>/produto/<?= h($p['slug']) ?>" target="_blank" class="btn btn-xs btn-outline"><img src="<?= APP_URL ?>/img/icons/eye.png" class="icon" alt=""> Ver</a>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-info">Mostrando <?= $produtos['from'] ?>–<?= $produtos['to'] ?> de <?= $produtos['total'] ?></span>
        <?= paginacao_links($produtos, APP_URL.'/admin/produtos') ?>
    </div>
</div>
