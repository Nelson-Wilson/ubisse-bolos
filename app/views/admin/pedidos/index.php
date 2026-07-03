<?php /* views/admin/pedidos/index.php */ $titulo = 'Pedidos'; ?>
<div class="page-header">
    <div><h1 class="page-title">Pedidos</h1></div>
    <div class="page-actions">
        <a href="<?= APP_URL ?>/admin/relatorios" class="btn btn-outline"><img src="<?= APP_URL ?>/img/icons/reports.png" class="icon" alt=""> Relatório</a>
    </div>
</div>

<!-- Filtros -->
<div class="card filter-card">
    <form method="GET" class="filter-form">
        <input type="text" name="busca" value="<?= h($filtros['busca'] ?? '') ?>" placeholder="Número ou cliente..." class="form-input filter-input">
        <select name="status" class="form-select filter-select">
            <option value="">Todos os status</option>
            <?php $statuses = ['aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue','cancelado'];
            foreach ($statuses as $s): ?>
            <option value="<?= $s ?>" <?= ($filtros['status']??'')===$s?'selected':'' ?>><?= status_label($s) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="data" value="<?= h($filtros['data'] ?? '') ?>" class="form-input filter-input">
        <button type="submit" class="btn btn-primary">Filtrar</button>
        <a href="<?= APP_URL ?>/admin/pedidos" class="btn btn-outline">Limpar</a>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Número</th><th>Cliente</th><th>Itens</th><th>Total</th><th>Pagamento</th><th>Status</th><th>Entrega</th><th>Data</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (empty($pedidos['data'])): ?>
            <tr><td colspan="9" class="empty-row">Nenhum pedido encontrado.</td></tr>
            <?php else: ?>
            <?php foreach ($pedidos['data'] as $p): ?>
            <tr>
                <td><strong><?= h($p['numero']) ?></strong></td>
                <td><?= h($p['cliente_nome']) ?></td>
                <td><?= $p['total_itens'] ?></td>
                <td><strong><?= moeda($p['total']) ?></strong></td>
                <td><span class="badge-pay badge-<?= $p['metodo_pagamento'] ?>"><?= strtoupper($p['metodo_pagamento'] ?? '—') ?></span></td>
                <td><span class="badge badge-<?= status_cor($p['status']) ?>"><?= status_icone($p['status']) ?> <?= status_label($p['status']) ?></span></td>
                <td><?= $p['data_entrega'] ? data_br($p['data_entrega']) : '—' ?></td>
                <td><?= data_hora_br($p['criado_em']) ?></td>
                <td><a href="<?= APP_URL ?>/admin/pedidos/<?= $p['id'] ?>" class="btn btn-xs btn-primary">Ver</a></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-info">Mostrando <?= $pedidos['from'] ?>–<?= $pedidos['to'] ?> de <?= $pedidos['total'] ?></span>
        <?= paginacao_links($pedidos, APP_URL.'/admin/pedidos') ?>
    </div>
</div>
