<?php /* views/client/conta/index.php */ $titulo = 'Minha Conta'; ?>

<div class="container conta-wrap">
    <div class="conta-header">
        <div class="conta-avatar"><?= strtoupper(substr($cliente['nome'], 0, 1)) ?></div>
        <div>
            <h1 class="conta-nome"><?= h($cliente['nome']) ?></h1>
            <p class="conta-email"><?= h($cliente['email']) ?></p>
        </div>
    </div>

    <div class="conta-grid">
        <!-- Stats -->
        <div class="conta-stats">
            <div class="conta-stat">
                <span class="stat-val"><?= count($pedidos) ?></span>
                <span class="stat-label">Pedidos</span>
            </div>
            <div class="conta-stat">
                <span class="stat-val"><?= moeda(array_sum(array_column($pedidos, 'total'))) ?></span>
                <span class="stat-label">Total Gasto</span>
            </div>
        </div>

        <!-- Últimos pedidos -->
        <div class="card conta-pedidos">
            <div class="card-header">
                <h3 class="card-title">Pedidos Recentes</h3>
                <a href="<?= APP_URL ?>/cliente/pedidos" class="card-link">Ver todos →</a>
            </div>
            <?php if (empty($pedidos)): ?>
            <div class="card-body"><p class="text-muted">Nenhum pedido ainda. <a href="<?= APP_URL ?>/catalogo">Ver catálogo</a></p></div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Número</th><th>Data</th><th>Total</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($pedidos, 0, 5) as $ped): ?>
                    <tr>
                        <td><strong><?= h($ped['numero']) ?></strong></td>
                        <td><?= data_br($ped['criado_em']) ?></td>
                        <td><?= moeda($ped['total']) ?></td>
                        <td><span class="badge badge-<?= status_cor($ped['status']) ?>"><?= status_icone($ped['status']) ?> <?= status_label($ped['status']) ?></span></td>
                        <td><a href="<?= APP_URL ?>/cliente/pedido/<?= h($ped['numero']) ?>" class="btn btn-xs">Ver</a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Links rápidos -->
        <div class="conta-links">
            <a href="<?= APP_URL ?>/cliente/pedidos" class="conta-link-card">
                <span><img src="<?= APP_URL ?>/img/icons/orders.png" style="width:28px;height:28px" alt=""></span><div><strong>Meus Pedidos</strong><small>Histórico completo</small></div>
            </a>
            <a href="<?= APP_URL ?>/cliente/perfil" class="conta-link-card">
                <span><img src="<?= APP_URL ?>/img/icons/user.png" style="width:28px;height:28px" alt=""></span><div><strong>Meu Perfil</strong><small>Dados pessoais e senha</small></div>
            </a>
            <a href="<?= APP_URL ?>/cliente/enderecos" class="conta-link-card">
                <span><img src="<?= APP_URL ?>/img/icons/location.png" style="width:28px;height:28px" alt=""></span><div><strong>Endereços</strong><small>Locais de entrega</small></div>
            </a>
            <a href="<?= APP_URL ?>/cliente/favoritos" class="conta-link-card">
                <span><img src="<?= APP_URL ?>/img/icons/heart.png" style="width:28px;height:28px" alt=""></span><div><strong>Favoritos</strong><small>Produtos que você ama</small></div>
            </a>
            <a href="<?= APP_URL ?>/cliente/notificacoes" class="conta-link-card">
                <span><img src="<?= APP_URL ?>/img/icons/orders.png" style="width:28px;height:28px" alt=""></span><div><strong>Notificações</strong><small>Avisos e atualizações</small></div>
            </a>
            <a href="<?= APP_URL ?>/catalogo" class="conta-link-card">
                <span><img src="<?= APP_URL ?>/img/icons/cake.png" style="width:28px;height:28px" alt=""></span><div><strong>Catálogo</strong><small>Fazer novo pedido</small></div>
            </a>
            <a href="<?= APP_URL ?>/cliente/logout" class="conta-link-card conta-link-danger">
                <span><img src="<?= APP_URL ?>/img/icons/logout.png" style="width:28px;height:28px" alt=""></span><div><strong>Sair</strong><small>Encerrar sessão</small></div>
            </a>
        </div>
    </div>
</div>
