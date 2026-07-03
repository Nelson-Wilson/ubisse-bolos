<?php /* views/client/conta/enderecos.php */ $titulo = 'Meus Endereços'; ?>
<div class="container conta-wrap">
    <div class="page-header">
        <h1 class="page-title">Meus Endereços</h1>
        <button class="btn btn-primary" onclick="novoEndereco()">+ Novo Endereço</button>
    </div>

    <?php foreach (get_flash() as $f): ?>
    <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
    <?php endforeach; ?>

    <div class="conta-links" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
        <?php foreach ($enderecos as $e): ?>
        <div class="card">
            <div class="card-body">
                <strong><?= h($e['apelido']) ?></strong>
                <?php if ($e['principal']): ?><span class="badge badge-success">Principal</span><?php endif; ?>
                <p class="text-muted" style="margin:6px 0"><?= h($e['endereco']) ?><?= $e['bairro'] ? ', '.h($e['bairro']) : '' ?><br><?= h($e['cidade']) ?>, <?= h($e['provincia']) ?></p>
                <?php if ($e['referencia']): ?><p class="text-muted"><small>Ref: <?= h($e['referencia']) ?></small></p><?php endif; ?>
                <div class="td-actions">
                    <button class="btn btn-xs" onclick='editarEndereco(<?= htmlspecialchars(json_encode($e), ENT_QUOTES) ?>)'>Editar</button>
                    <form action="<?= APP_URL ?>/cliente/enderecos/<?= $e['id'] ?>/excluir" method="POST" style="display:inline" onsubmit="return confirm('Remover este endereço?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-xs btn-outline">Remover</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($enderecos)): ?>
        <p class="text-muted">Nenhum endereço cadastrado ainda.</p>
        <?php endif; ?>
    </div>
    <p class="mt-2"><a href="<?= APP_URL ?>/cliente/minha-conta">← Voltar à minha conta</a></p>
</div>

<div class="modal-overlay hidden" id="modalEndereco">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalEnderecoTitulo">Novo Endereço</h3>
            <button onclick="fecharModal('modalEndereco')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/cliente/enderecos/salvar" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="endId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Apelido</label>
                    <input type="text" name="apelido" id="endApelido" class="form-input" placeholder="Casa, Trabalho...">
                </div>
                <div class="form-group">
                    <label class="form-label required">Endereço</label>
                    <input type="text" name="endereco" id="endEndereco" class="form-input" required minlength="5">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Bairro</label>
                        <input type="text" name="bairro" id="endBairro" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cidade</label>
                        <input type="text" name="cidade" id="endCidade" class="form-input" value="Maputo">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Ponto de Referência</label>
                    <textarea name="referencia" id="endReferencia" class="form-input" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-checkbox"><input type="checkbox" name="principal" id="endPrincipal" value="1"> Definir como endereço principal</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalEndereco')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
function novoEndereco(){
    document.getElementById('modalEnderecoTitulo').textContent = 'Novo Endereço';
    document.getElementById('endId').value = '';
    document.getElementById('endApelido').value = '';
    document.getElementById('endEndereco').value = '';
    document.getElementById('endBairro').value = '';
    document.getElementById('endCidade').value = 'Maputo';
    document.getElementById('endReferencia').value = '';
    document.getElementById('endPrincipal').checked = false;
    abrirModal('modalEndereco');
}
function editarEndereco(e){
    document.getElementById('modalEnderecoTitulo').textContent = 'Editar Endereço';
    document.getElementById('endId').value = e.id;
    document.getElementById('endApelido').value = e.apelido;
    document.getElementById('endEndereco').value = e.endereco;
    document.getElementById('endBairro').value = e.bairro ?? '';
    document.getElementById('endCidade').value = e.cidade;
    document.getElementById('endReferencia').value = e.referencia ?? '';
    document.getElementById('endPrincipal').checked = !!parseInt(e.principal);
    abrirModal('modalEndereco');
}
function abrirModal(id){ document.getElementById(id).classList.remove('hidden'); }
function fecharModal(id){ document.getElementById(id).classList.add('hidden'); }
</script>
