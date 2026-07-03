<?php /* views/admin/estoque/index.php */ $titulo = 'Controle de Estoque'; ?>
<div class="page-header">
    <div><h1 class="page-title">Controle de Estoque</h1></div>
    <div class="page-actions">
        <button onclick="abrirModal('modalIngrediente')" class="btn btn-primary">+ Novo Ingrediente</button>
    </div>
</div>

<?php if (!empty($baixos)): ?>
<div class="alert alert-warning">
    <img src="<?= APP_URL ?>/img/icons/warning.png" style="width:16px;height:16px;vertical-align:middle" alt=""> <strong><?= count($baixos) ?> ingrediente(s)</strong> abaixo do nível mínimo!
    <?php foreach ($baixos as $b): ?>
        <strong><?= h($b['nome']) ?></strong> (<?= $b['estoque_atual'] ?> <?= $b['unidade'] ?>)<?= $b !== end($baixos) ? ', ' : '' ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Ingrediente</th><th>Unidade</th><th>Estoque Atual</th><th>Estoque Mínimo</th><th>Custo Unit.</th><th>Fornecedor</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($ingredientes as $ing): $baixo = $ing['estoque_atual'] <= $ing['estoque_minimo']; ?>
            <tr class="<?= $baixo ? 'row-warning' : '' ?>">
                <td><strong><?= h($ing['nome']) ?></strong></td>
                <td><?= $ing['unidade'] ?></td>
                <td class="<?= $baixo ? 'text-danger font-bold' : '' ?>"><?= $ing['estoque_atual'] ?></td>
                <td><?= $ing['estoque_minimo'] ?></td>
                <td><?= moeda($ing['custo_unidade']) ?></td>
                <td><?= h($ing['fornecedor'] ?? '—') ?></td>
                <td>
                    <?php if ($baixo): ?>
                    <span class="badge badge-danger"><img src="<?= APP_URL ?>/img/icons/warning.png" style="width:12px;height:12px;vertical-align:middle" alt=""> Baixo</span>
                    <?php else: ?>
                    <span class="badge badge-success">OK</span>
                    <?php endif; ?>
                </td>
                <td class="td-actions">
                    <button onclick="editarIngrediente(<?= htmlspecialchars(json_encode($ing)) ?>)" class="btn btn-xs"><img src="<?= APP_URL ?>/img/icons/edit.png" class="icon" alt=""></button>
                    <button onclick="movimentar(<?= $ing['id'] ?>, '<?= h($ing['nome']) ?>')" class="btn btn-xs btn-outline"><img src="<?= APP_URL ?>/img/icons/box.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Mov.</button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ingrediente -->
<div class="modal-overlay hidden" id="modalIngrediente">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalIngTitulo">Novo Ingrediente</h3>
            <button onclick="fecharModal('modalIngrediente')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/admin/estoque/salvar" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ingId">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Nome</label>
                        <input type="text" name="nome" id="ingNome" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Unidade</label>
                        <select name="unidade" id="ingUnidade" class="form-select">
                            <?php foreach (['g','kg','ml','l','unidade','colher','xicara'] as $u): ?>
                            <option value="<?= $u ?>"><?= $u ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Estoque Inicial</label>
                        <input type="number" name="estoque_atual" id="ingEstoque" class="form-input" step="0.001" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estoque Mínimo</label>
                        <input type="number" name="estoque_minimo" id="ingMin" class="form-input" step="0.001" min="0" value="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Custo por Unidade (MZN)</label>
                        <input type="number" name="custo_unidade" id="ingCusto" class="form-input" step="0.0001" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fornecedor</label>
                        <input type="text" name="fornecedor" id="ingFornecedor" class="form-input">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalIngrediente')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Movimentação -->
<div class="modal-overlay hidden" id="modalMov">
    <div class="modal">
        <div class="modal-header">
            <h3>Movimentação de Estoque</h3>
            <button onclick="fecharModal('modalMov')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/admin/estoque/movimentar" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="ingrediente_id" id="movIngId">
            <div class="modal-body">
                <p class="text-muted mb-2">Ingrediente: <strong id="movIngNome"></strong></p>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Tipo</label>
                        <select name="tipo" class="form-select" required>
                            <option value="entrada"><img src="<?= APP_URL ?>/img/icons/download.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Entrada</option>
                            <option value="saida"><img src="<?= APP_URL ?>/img/icons/upload.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Saída</option>
                            <option value="ajuste"><img src="<?= APP_URL ?>/img/icons/settings.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Ajuste</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Quantidade</label>
                        <input type="number" name="quantidade" class="form-input" step="0.001" min="0.001" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Motivo</label>
                    <input type="text" name="motivo" class="form-input" placeholder="Ex: Compra mensal">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalMov')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Registrar</button>
            </div>
        </form>
    </div>
</div>

<script>
function editarIngrediente(ing) {
    document.getElementById('modalIngTitulo').textContent = 'Editar Ingrediente';
    document.getElementById('ingId').value        = ing.id;
    document.getElementById('ingNome').value      = ing.nome;
    document.getElementById('ingUnidade').value   = ing.unidade;
    document.getElementById('ingEstoque').value   = ing.estoque_atual;
    document.getElementById('ingMin').value       = ing.estoque_minimo;
    document.getElementById('ingCusto').value     = ing.custo_unidade;
    document.getElementById('ingFornecedor').value= ing.fornecedor || '';
    abrirModal('modalIngrediente');
}
function movimentar(id, nome) {
    document.getElementById('movIngId').value   = id;
    document.getElementById('movIngNome').textContent = nome;
    abrirModal('modalMov');
}
</script>
