<?php /* views/admin/categorias/index.php */ $titulo = 'Categorias'; ?>
<div class="page-header">
    <div><h1 class="page-title">Categorias</h1></div>
    <div class="page-actions">
        <button onclick="abrirModal('modalCat')" class="btn btn-primary">+ Nova Categoria</button>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Imagem</th><th>Nome</th><th>Slug</th><th>Produtos</th><th>Ordem</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
            <?php foreach ($categorias as $cat): ?>
            <tr>
                <td><img src="<?= imagem_url($cat['imagem'], '/uploads/sem-foto.png') ?>" class="table-thumb" alt=""></td>
                <td><strong><?= h($cat['nome']) ?></strong><?php if ($cat['descricao']): ?><br><small class="text-muted"><?= h(mb_strimwidth($cat['descricao'],0,60,'…')) ?></small><?php endif; ?></td>
                <td><code><?= h($cat['slug']) ?></code></td>
                <td><?= $cat['total_produtos'] ?></td>
                <td><?= $cat['ordem'] ?></td>
                <td><span class="badge badge-<?= $cat['ativo'] ? 'success' : 'danger' ?>"><?= $cat['ativo'] ? 'Ativa' : 'Inativa' ?></span></td>
                <td><button onclick="editarCat(<?= htmlspecialchars(json_encode($cat)) ?>)" class="btn btn-xs"><img src="<?= APP_URL ?>/img/icons/edit.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Editar</button></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Categoria -->
<div class="modal-overlay hidden" id="modalCat">
    <div class="modal">
        <div class="modal-header">
            <h3 id="catModalTitulo">Nova Categoria</h3>
            <button onclick="fecharModal('modalCat')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/admin/categorias/salvar" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="catId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label required">Nome</label>
                    <input type="text" name="nome" id="catNome" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" id="catDesc" class="form-input" rows="3"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Ordem</label>
                        <input type="number" name="ordem" id="catOrdem" class="form-input" value="0" min="0">
                    </div>
                    <div class="form-group" style="padding-top:28px">
                        <div class="form-check">
                            <input type="checkbox" name="ativo" id="catAtivo" value="1" checked>
                            <label for="catAtivo">Ativa</label>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Imagem</label>
                    <input type="file" name="imagem" class="form-input" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalCat')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
function editarCat(cat) {
    document.getElementById('catModalTitulo').textContent = 'Editar Categoria';
    document.getElementById('catId').value    = cat.id;
    document.getElementById('catNome').value  = cat.nome;
    document.getElementById('catDesc').value  = cat.descricao || '';
    document.getElementById('catOrdem').value = cat.ordem;
    document.getElementById('catAtivo').checked = cat.ativo == 1;
    abrirModal('modalCat');
}
</script>
