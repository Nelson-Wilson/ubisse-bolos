<?php /* views/admin/logs/index.php */ $titulo = 'Relatório de Auditoria'; ?>
<div class="page-header">
    <div>
        <h1 class="page-title">Relatório de Auditoria</h1>
        <p class="text-muted">Histórico de ações realizadas no sistema: logins, alterações, exclusões, aprovações e cancelamentos.</p>
    </div>
</div>

<div class="card mb-2">
    <div class="card-body">
        <form action="<?= APP_URL ?>/admin/logs" method="GET" class="form-row" style="align-items:flex-end;flex-wrap:wrap">
            <div class="form-group">
                <label class="form-label">Módulo</label>
                <select name="modulo" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach ($modulos as $m): ?>
                        <option value="<?= h($m) ?>" <?= $filtros['modulo'] === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Ação</label>
                <select name="acao" class="form-select">
                    <option value="">Todas</option>
                    <?php foreach ($acoes as $a): ?>
                        <option value="<?= h($a) ?>" <?= $filtros['acao'] === $a ? 'selected' : '' ?>><?= h($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">De</label>
                <input type="date" name="data_inicio" class="form-input" value="<?= h((string)$filtros['data_inicio']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Até</label>
                <input type="date" name="data_fim" class="form-input" value="<?= h((string)$filtros['data_fim']) ?>">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-outline">Filtrar</button>
                <a href="<?= APP_URL ?>/admin/logs" class="btn btn-xs">Limpar</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Data/Hora</th><th>Usuário</th><th>Ação</th><th>Módulo</th><th>Descrição</th><th>IP</th></tr>
            </thead>
            <tbody>
            <?php foreach ($logs['data'] as $log): ?>
            <tr>
                <td><?= data_hora_br($log['criado_em']) ?></td>
                <td><?= h($log['usuario_nome'] ?? 'Sistema/Cliente') ?></td>
                <td><span class="badge badge-secondary"><?= h($log['acao'] ?? '—') ?></span></td>
                <td><?= h($log['modulo'] ?? '—') ?></td>
                <td><?= h($log['descricao'] ?? $log['mensagem']) ?></td>
                <td><?= h($log['ip'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($logs['data'])): ?>
            <tr><td colspan="6" class="text-center text-muted">Nenhum registo de auditoria encontrado.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= paginacao_links($logs, APP_URL . '/admin/logs') ?>
</div>
