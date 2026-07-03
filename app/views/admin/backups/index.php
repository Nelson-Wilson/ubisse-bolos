<?php /* views/admin/backups/index.php */ $titulo = 'Backups do Sistema'; ?>
<div class="page-header">
    <div>
        <h1 class="page-title">Sistema &raquo; Backups</h1>
        <p class="text-muted">Backups manuais e automáticos (diário/semanal) do banco de dados. Os mais antigos são removidos automaticamente conforme a política de retenção configurada.</p>
    </div>
    <div class="page-actions">
        <form action="<?= APP_URL ?>/admin/backups/gerar" method="POST" onsubmit="return confirm('Gerar um backup manual agora? Isto pode demorar alguns segundos.')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">+ Gerar Backup Agora</button>
        </form>
    </div>
</div>

<?php foreach (get_flash() as $f): ?>
<div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
<?php endforeach; ?>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Data/Hora</th><th>Tipo</th><th>Tamanho</th><th>Status</th><th>Ações</th></tr>
            </thead>
            <tbody>
            <?php foreach ($backups['data'] as $b): ?>
            <tr>
                <td><?= data_hora_br($b['created_at']) ?></td>
                <td>
                    <?= match($b['tipo']) {
                        'manual' => '<span class="badge badge-secondary">Manual</span>',
                        'automatico_diario' => '<span class="badge badge-info">Automático Diário</span>',
                        'automatico_semanal' => '<span class="badge badge-info">Automático Semanal</span>',
                        default => h($b['tipo']),
                    } ?>
                </td>
                <td><?= $b['tamanho'] ? round($b['tamanho']/1024/1024, 2).' MB' : '—' ?></td>
                <td>
                    <?php if ($b['status'] === 'concluido'): ?>
                        <span class="badge badge-success">Concluído</span>
                    <?php elseif ($b['status'] === 'em_andamento'): ?>
                        <span class="badge badge-warning">Em andamento</span>
                    <?php else: ?>
                        <span class="badge badge-danger" title="<?= h($b['erro'] ?? '') ?>">Falhou</span>
                    <?php endif; ?>
                </td>
                <td class="td-actions">
                    <?php if ($b['status'] === 'concluido'): ?>
                    <a href="<?= APP_URL ?>/admin/backups/<?= $b['id'] ?>/download" class="btn btn-xs btn-primary">Download</a>
                    <?php endif; ?>
                    <form action="<?= APP_URL ?>/admin/backups/<?= $b['id'] ?>/excluir" method="POST" style="display:inline" onsubmit="return confirm('Excluir este backup permanentemente?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-xs btn-outline">Excluir</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($backups['data'])): ?>
            <tr><td colspan="5" class="text-center text-muted">Nenhum backup gerado ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= paginacao_links($backups, APP_URL . '/admin/backups') ?>
</div>

<div class="card mt-2">
    <div class="card-body">
        <h3 class="card-title">Backups automáticos via cron</h3>
        <p class="text-muted">Para agendar backups automáticos diários/semanais, adicione ao crontab do servidor:</p>
        <pre style="background:var(--gray-50);padding:10px;border-radius:8px;overflow:auto">0 3 * * *   php <?= ROOT_PATH ?>/scripts/backup_cron.php diario
0 4 * * 0   php <?= ROOT_PATH ?>/scripts/backup_cron.php semanal</pre>
        <p class="text-muted"><small>As configurações de pasta de destino, compressão ZIP e quantidade máxima de backups armazenados ficam em <a href="<?= APP_URL ?>/admin/configuracoes">Admin &raquo; Configurações</a>.</small></p>
    </div>
</div>
