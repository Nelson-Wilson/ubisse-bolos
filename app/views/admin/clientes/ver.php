<?php /* views/admin/clientes/ver.php */ $titulo = 'Cliente: ' . $cliente['nome']; ?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= h($cliente['nome']) ?></h1>
        <p class="page-sub">Cliente desde <?= data_br($cliente['criado_em']) ?></p>
    </div>
    <a href="<?= APP_URL ?>/admin/clientes" class="btn btn-outline">Voltar</a>
</div>

<div class="conta-grid">
    <!-- Dados do cliente -->
    <div class="card">
        <div class="card-header"><h3 class="card-title">Dados do Cliente</h3></div>
        <div class="card-body">
            <div class="user-avatar" style="width:64px;height:64px;font-size:24px;margin-bottom:12px;">
                <?= strtoupper(substr($cliente['nome'], 0, 1)) ?>
            </div>
            <p><strong>Nome:</strong> <?= h($cliente['nome']) ?></p>
            <p><strong>E-mail:</strong> <a href="mailto:<?= h($cliente['email']) ?>"><?= h($cliente['email']) ?></a></p>
            <p><strong>Telefone:</strong> <?= h($cliente['telefone'] ?? '—') ?></p>
            <p>
                <strong>Status:</strong>
                <span class="badge badge-<?= $cliente['ativo'] ? 'success' : 'danger' ?>">
                    <?= $cliente['ativo'] ? 'Ativo' : 'Inativo' ?>
                </span>
                <?php if ($cliente['verificado']): ?>
                    <span class="badge badge-info">
                        <img src="<?= APP_URL ?>/img/icons/check.png" class="icon" alt=""> Verificado
                    </span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Endereços -->
    <div class="card">
        <div class="card-header"><h3 class="card-title">Endereços</h3></div>
        <div class="card-body">
            <?php if (empty($cliente['enderecos'])): ?>
                <p class="text-muted">Nenhum endereço cadastrado.</p>
            <?php else: ?>
                <ul>
                <?php foreach ($cliente['enderecos'] as $end): ?>
                    <li>
                        <img src="<?= APP_URL ?>/img/icons/location.png" class="icon" alt="">
                        <?= h($end['endereco']) ?>, <?= h($end['bairro']) ?>, <?= h($end['cidade']) ?>
                        <?php if (!empty($end['principal'])): ?>
                            <span class="badge badge-info">Principal</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pedidos do cliente -->
    <div class="card conta-pedidos">
        <div class="card-header"><h3 class="card-title">Pedidos (<?= $pedidos['total'] ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Número</th><th>Data</th><th>Itens</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php if (empty($pedidos['data'])): ?>
                    <tr><td colspan="6" class="empty-row">Nenhum pedido encontrado.</td></tr>
                <?php else: foreach ($pedidos['data'] as $p): ?>
                    <tr>
                        <td><strong><?= h($p['numero']) ?></strong></td>
                        <td><?= data_br($p['criado_em']) ?></td>
                        <td><?= (int)$p['total_itens'] ?></td>
                        <td><?= moeda($p['total']) ?></td>
                        <td>
                            <span class="badge badge-<?= status_cor($p['status']) ?>">
                                <?= status_label($p['status']) ?>
                            </span>
                        </td>
                        <td><a href="<?= APP_URL ?>/admin/pedidos/<?= $p['id'] ?>" class="btn btn-xs">Ver</a></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (!empty($pedidos['total']) && $pedidos['total'] > 0): ?>
        <div class="table-footer">
            <span class="table-info">Mostrando <?= $pedidos['from'] ?>–<?= $pedidos['to'] ?> de <?= $pedidos['total'] ?></span>
            <?= paginacao_links($pedidos, APP_URL.'/admin/clientes/'.$cliente['id']) ?>
        </div>
        <?php endif; ?>
    </div>
</div>
