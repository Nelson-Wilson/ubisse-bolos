<?php /* views/admin/clientes/index.php */ $titulo = 'Clientes'; ?>
<div class="page-header">
    <div><h1 class="page-title">Clientes</h1><p class="page-sub">Total: <?= $clientes['total'] ?> clientes</p></div>
</div>

<div class="card filter-card">
    <form method="GET" class="filter-form">
        <input type="text" name="busca" value="<?= h($busca ?? '') ?>" placeholder="Nome, e-mail ou telefone..." class="form-input filter-input" style="max-width:320px">
        <button type="submit" class="btn btn-primary">Buscar</button>
        <?php if ($busca): ?><a href="<?= APP_URL ?>/admin/clientes" class="btn btn-outline">Limpar</a><?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Avatar</th><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Pedidos</th><th>Status</th><th>Desde</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($clientes['data'])): ?>
            <tr><td colspan="8" class="empty-row">Nenhum cliente encontrado.</td></tr>
            <?php else: foreach ($clientes['data'] as $c): ?>
            <tr>
                <td>
                    <div class="user-avatar" style="margin:0"><?= strtoupper(substr($c['nome'],0,1)) ?></div>
                </td>
                <td><strong><?= h($c['nome']) ?></strong></td>
                <td><a href="mailto:<?= h($c['email']) ?>"><?= h($c['email']) ?></a></td>
                <td><?= h($c['telefone'] ?? '—') ?></td>
                <td><?= $c['total_pedidos'] ?></td>
                <td>
                    <span class="badge badge-<?= $c['ativo'] ? 'success' : 'danger' ?>"><?= $c['ativo'] ? 'Ativo' : 'Inativo' ?></span>
                    <?php if ($c['verificado']): ?><span class="badge badge-info"><img src="<?= APP_URL ?>/img/icons/check.png" style="width:12px;height:12px;vertical-align:middle" alt=""> Verificado</span><?php endif; ?>
                </td>
                <td><?= data_br($c['criado_em']) ?></td>
                <td><a href="<?= APP_URL ?>/admin/clientes/<?= $c['id'] ?>" class="btn btn-xs">Ver</a></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-info">Mostrando <?= $clientes['from'] ?>–<?= $clientes['to'] ?> de <?= $clientes['total'] ?></span>
        <?= paginacao_links($clientes, APP_URL.'/admin/clientes') ?>
    </div>
</div>
