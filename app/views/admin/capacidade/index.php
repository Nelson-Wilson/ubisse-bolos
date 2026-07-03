<?php /* views/admin/capacidade/index.php */ $titulo = 'Capacidade Produtiva'; ?>
<div class="page-header">
    <div>
        <h1 class="page-title">Capacidade Produtiva</h1>
        <p class="text-muted">Defina quantas unidades a confeitaria consegue produzir por dia. O sistema bloqueia automaticamente novas encomendas quando o limite é atingido.</p>
    </div>
</div>

<div class="card mb-2">
    <div class="card-body">
        <form action="<?= APP_URL ?>/admin/capacidade" method="GET" class="form-row" style="align-items:flex-end">
            <div class="form-group">
                <label class="form-label">De</label>
                <input type="date" name="inicio" class="form-input" value="<?= h($inicio) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Até</label>
                <input type="date" name="fim" class="form-input" value="<?= h($fim) ?>">
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-outline">Filtrar período</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Data</th>
                <th>Capacidade Máxima</th>
                <th>Reservado</th>
                <th>Disponível</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($dias as $dia):
                $disponivel = $dia['ativo'] ? max(0, (int)$dia['quantidade_maxima'] - (int)$dia['quantidade_reservada']) : 0;
                $esgotado   = $dia['ativo'] && $disponivel <= 0;
                $percentual = $dia['quantidade_maxima'] > 0 ? min(100, round((int)$dia['quantidade_reservada'] / (int)$dia['quantidade_maxima'] * 100)) : 0;
            ?>
            <tr class="<?= $esgotado ? 'row-warning' : '' ?>">
                <td><strong><?= data_br($dia['data']) ?></strong> <span class="text-muted">(<?= date('D', strtotime($dia['data'])) ?>)</span></td>
                <td><?= (int)$dia['quantidade_maxima'] ?> unid.</td>
                <td>
                    <?= (int)$dia['quantidade_reservada'] ?> unid.
                    <div style="width:100px;height:6px;background:var(--gray-100);border-radius:4px;margin-top:4px;overflow:hidden">
                        <div style="width:<?= $percentual ?>%;height:100%;background:<?= $esgotado ? 'var(--red)' : 'var(--pink)' ?>"></div>
                    </div>
                </td>
                <td class="<?= $esgotado ? 'text-danger font-bold' : '' ?>"><?= $disponivel ?> unid.</td>
                <td>
                    <?php if (!$dia['ativo']): ?>
                        <span class="badge badge-secondary">Desativado</span>
                    <?php elseif ($esgotado): ?>
                        <span class="badge badge-danger">Esgotado</span>
                    <?php else: ?>
                        <span class="badge badge-success">Disponível</span>
                    <?php endif; ?>
                </td>
                <td class="td-actions">
                    <button class="btn btn-xs" onclick="editarCapacidade('<?= $dia['data'] ?>', <?= (int)$dia['quantidade_maxima'] ?>, <?= $dia['ativo'] ?>)">
                        <img src="<?= APP_URL ?>/img/icons/edit.png" class="icon" alt=""> Configurar
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Configurar Capacidade -->
<div class="modal-overlay hidden" id="modalCapacidade">
    <div class="modal">
        <div class="modal-header">
            <h3>Configurar Capacidade do Dia</h3>
            <button onclick="fecharModal('modalCapacidade')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/admin/capacidade/salvar" method="POST">
            <?= csrf_field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label required">Data</label>
                    <input type="date" name="data" id="capData" class="form-input" required readonly>
                </div>
                <div class="form-group">
                    <label class="form-label required">Quantidade Máxima (unidades/dia)</label>
                    <input type="number" name="quantidade_maxima" id="capMaxima" class="form-input" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" name="ativo" id="capAtivo" value="1" checked>
                        Aceitar encomendas para este dia
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalCapacidade')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
function editarCapacidade(data, maxima, ativo){
    document.getElementById('capData').value = data;
    document.getElementById('capMaxima').value = maxima;
    document.getElementById('capAtivo').checked = !!ativo;
    abrirModal('modalCapacidade');
}
</script>
