<?php /* views/client/conta/notificacoes.php */ $titulo = 'Notificações'; ?>
<div class="container conta-wrap">
    <div class="page-header"><h1 class="page-title">Notificações</h1></div>

    <div class="card">
        <ul class="timeline" style="padding:8px 16px">
            <?php foreach ($notificacoes as $n): ?>
            <li>
                <strong><?= h($n['titulo']) ?></strong>
                <div><?= h($n['mensagem']) ?></div>
                <small class="text-muted"><?= data_hora_br($n['criado_em']) ?></small>
            </li>
            <?php endforeach; ?>
            <?php if (empty($notificacoes)): ?>
            <li class="text-muted">Nenhuma notificação por enquanto.</li>
            <?php endif; ?>
        </ul>
    </div>
    <p class="mt-2"><a href="<?= APP_URL ?>/cliente/minha-conta">← Voltar à minha conta</a></p>
</div>
