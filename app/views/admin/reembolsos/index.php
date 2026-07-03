<?php /* views/admin/reembolsos/index.php */ $titulo = 'Reembolsos'; ?>
<div class="page-header">
    <div>
        <h1 class="page-title">Reembolsos Pendentes</h1>
        <p class="text-muted">Pedidos cancelados que já tinham pagamento confirmado geram automaticamente uma solicitação de reembolso.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Pedido</th><th>Cliente</th><th>Valor</th><th>Motivo</th><th>Solicitado em</th><th>Ações</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pendentes as $r): ?>
            <tr>
                <td><strong>#<?= h($r['pedido_numero']) ?></strong></td>
                <td><?= h($r['cliente_nome']) ?></td>
                <td><?= moeda((float)$r['valor']) ?></td>
                <td><?= h($r['motivo']) ?></td>
                <td><?= data_hora_br($r['criado_em']) ?></td>
                <td class="td-actions">
                    <button class="btn btn-xs btn-primary" onclick="processarReembolso(<?= $r['id'] ?>, 'aprovado')">Aprovar</button>
                    <button class="btn btn-xs btn-outline" onclick="processarReembolso(<?= $r['id'] ?>, 'rejeitado')">Rejeitar</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($pendentes)): ?>
            <tr><td colspan="6" class="text-center text-muted">Nenhum reembolso pendente.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<form id="formReembolso" action="<?= APP_URL ?>/admin/reembolsos/processar" method="POST" class="hidden">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="reembId">
    <input type="hidden" name="status" id="reembStatus">
    <input type="hidden" name="referencia" id="reembReferencia">
</form>

<script>
function processarReembolso(id, status){
    let referencia = '';
    if (status === 'aprovado') {
        referencia = prompt('Referência da transferência/reembolso (opcional):') || '';
    }
    document.getElementById('reembId').value = id;
    document.getElementById('reembStatus').value = status;
    document.getElementById('reembReferencia').value = referencia;
    document.getElementById('formReembolso').submit();
}
</script>
