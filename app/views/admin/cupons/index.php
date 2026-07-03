<?php /* views/admin/cupons/index.php */ $titulo = 'Cupons de Desconto'; ?>
<div class="page-header">
    <div><h1 class="page-title">Cupons de Desconto</h1></div>
    <div class="page-actions">
        <button onclick="novoCupom()" class="btn btn-primary">+ Novo Cupom</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Código</th><th>Tipo</th><th>Valor</th><th>Pedido Mínimo</th>
                <th>Validade</th><th>Uso</th><th>Status</th><th>Ações</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($cupons as $c):
                $expirado = $c['valido_ate'] && strtotime($c['valido_ate']) < strtotime(date('Y-m-d'));
                $esgotado = $c['limite_uso'] !== null && (int)$c['usos'] >= (int)$c['limite_uso'];
            ?>
            <tr>
                <td><strong><?= h($c['codigo']) ?></strong></td>
                <td><?= $c['tipo'] === 'percentual' ? 'Percentual' : 'Valor Fixo' ?></td>
                <td><?= $c['tipo'] === 'percentual' ? (float)$c['valor'].'%' : moeda((float)$c['valor']) ?></td>
                <td><?= moeda((float)$c['minimo_pedido']) ?></td>
                <td>
                    <?= $c['valido_de'] ? data_br($c['valido_de']) : '—' ?> a
                    <?= $c['valido_ate'] ? data_br($c['valido_ate']) : 'sem limite' ?>
                </td>
                <td><?= (int)$c['usos'] ?> / <?= $c['limite_uso'] !== null ? (int)$c['limite_uso'] : '∞' ?></td>
                <td>
                    <?php if (!$c['ativo']): ?>
                        <span class="badge badge-secondary">Inativo</span>
                    <?php elseif ($expirado): ?>
                        <span class="badge badge-danger">Expirado</span>
                    <?php elseif ($esgotado): ?>
                        <span class="badge badge-danger">Esgotado</span>
                    <?php else: ?>
                        <span class="badge badge-success">Ativo</span>
                    <?php endif; ?>
                </td>
                <td class="td-actions">
                    <button class="btn btn-xs" onclick='editarCupom(<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)'>
                        <img src="<?= APP_URL ?>/img/icons/edit.png" class="icon" alt=""> Editar
                    </button>
                    <?php if ($c['ativo']): ?>
                    <form action="<?= APP_URL ?>/admin/cupons/<?= $c['id'] ?>/desativar" method="POST" style="display:inline" onsubmit="return confirm('Desativar este cupom?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-xs btn-outline">Desativar</button>
                    </form>
                    <?php else: ?>
                    <form action="<?= APP_URL ?>/admin/cupons/<?= $c['id'] ?>/ativar" method="POST" style="display:inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-xs btn-outline">Reativar</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($cupons)): ?>
            <tr><td colspan="8" class="text-center text-muted">Nenhum cupom cadastrado ainda.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Cupom -->
<div class="modal-overlay hidden" id="modalCupom">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalCupomTitulo">Novo Cupom</h3>
            <button onclick="fecharModal('modalCupom')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/admin/cupons/salvar" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="cupId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Código (deixe vazio para gerar automaticamente)</label>
                    <input type="text" name="codigo" id="cupCodigo" class="form-input" placeholder="ex: BEMVINDO10" style="text-transform:uppercase">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Tipo de Desconto</label>
                        <select name="tipo" id="cupTipo" class="form-select">
                            <option value="percentual">Percentual (%)</option>
                            <option value="fixo">Valor Fixo (MZN)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Valor</label>
                        <input type="number" name="valor" id="cupValor" class="form-input" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Pedido Mínimo (MZN)</label>
                        <input type="number" name="minimo_pedido" id="cupMinimo" class="form-input" step="0.01" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Limite de Utilizações (vazio = ilimitado)</label>
                        <input type="number" name="limite_uso" id="cupLimite" class="form-input" min="1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Válido de</label>
                        <input type="date" name="valido_de" id="cupDe" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Válido até</label>
                        <input type="date" name="valido_ate" id="cupAte" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" name="ativo" id="cupAtivo" value="1" checked>
                        Cupom ativo
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalCupom')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar Cupom</button>
            </div>
        </form>
    </div>
</div>

<script>
function novoCupom(){
    document.getElementById('modalCupomTitulo').textContent = 'Novo Cupom';
    document.getElementById('cupId').value = '';
    document.getElementById('cupCodigo').value = '';
    document.getElementById('cupTipo').value = 'percentual';
    document.getElementById('cupValor').value = '';
    document.getElementById('cupMinimo').value = 0;
    document.getElementById('cupLimite').value = '';
    document.getElementById('cupDe').value = '';
    document.getElementById('cupAte').value = '';
    document.getElementById('cupAtivo').checked = true;
    abrirModal('modalCupom');
}
function editarCupom(c){
    document.getElementById('modalCupomTitulo').textContent = 'Editar Cupom';
    document.getElementById('cupId').value = c.id;
    document.getElementById('cupCodigo').value = c.codigo;
    document.getElementById('cupTipo').value = c.tipo;
    document.getElementById('cupValor').value = c.valor;
    document.getElementById('cupMinimo').value = c.minimo_pedido;
    document.getElementById('cupLimite').value = c.limite_uso ?? '';
    document.getElementById('cupDe').value = c.valido_de ?? '';
    document.getElementById('cupAte').value = c.valido_ate ?? '';
    document.getElementById('cupAtivo').checked = !!parseInt(c.ativo);
    abrirModal('modalCupom');
}
</script>
