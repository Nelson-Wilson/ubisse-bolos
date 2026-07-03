<?php
$editando = isset($produto);
$titulo   = $editando ? 'Editar Produto' : 'Novo Produto';
$action   = $editando
    ? APP_URL . '/admin/produtos/' . $produto['id'] . '/update'
    : APP_URL . '/admin/produtos/salvar';
?>
<div class="page-header">
    <div><h1 class="page-title"><?= $titulo ?></h1></div>
    <div class="page-actions">
        <a href="<?= APP_URL ?>/admin/produtos" class="btn btn-outline">← Voltar</a>
        <?php if ($editando): ?>
        <a href="<?= APP_URL ?>/produto/<?= h($produto['slug']) ?>" target="_blank" class="btn btn-outline"><img src="<?= APP_URL ?>/img/icons/eye.png" class="icon" alt=""> Ver no Site</a>
        <?php endif; ?>
    </div>
</div>

<form action="<?= $action ?>" method="POST" enctype="multipart/form-data" id="produtoForm">
    <?= csrf_field() ?>
    <div class="form-grid-main">
        <!-- Coluna Principal -->
        <div class="form-main">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Informações Básicas</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label required">Nome do Produto</label>
                        <input type="text" name="nome" class="form-input" required maxlength="150"
                               value="<?= h($produto['nome'] ?? '') ?>" placeholder="Ex: Bolo de Aniversário Clássico">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Descrição Curta</label>
                        <input type="text" name="descricao_curta" class="form-input" maxlength="300"
                               value="<?= h($produto['descricao_curta'] ?? '') ?>" placeholder="Breve descrição para listagem">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Descrição Completa</label>
                        <textarea name="descricao" class="form-input form-textarea" rows="6"
                                  placeholder="Descrição detalhada do produto..."><?= h($produto['descricao'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Preços</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Preço (MZN)</label>
                            <input type="number" name="preco" class="form-input" step="0.01" min="0" required
                                   value="<?= $produto['preco'] ?? '' ?>" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Preço Promocional (MZN)</label>
                            <input type="number" name="preco_promo" class="form-input" step="0.01" min="0"
                                   value="<?= $produto['preco_promo'] ?? '' ?>" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Custo de Produção (MZN)</label>
                            <input type="number" name="custo" class="form-input" step="0.01" min="0"
                                   value="<?= $produto['custo'] ?? '' ?>" placeholder="0.00">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Detalhes Técnicos</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Peso (gramas)</label>
                            <input type="number" name="peso_gramas" class="form-input" min="0"
                                   value="<?= $produto['peso_gramas'] ?? '' ?>" placeholder="1500">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Porções</label>
                            <input type="number" name="porcoes" class="form-input" min="1"
                                   value="<?= $produto['porcoes'] ?? '' ?>" placeholder="15">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tempo de Preparo (min)</label>
                            <input type="number" name="tempo_preparo" class="form-input" min="0"
                                   value="<?= $produto['tempo_preparo'] ?? '' ?>" placeholder="180">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Coluna Lateral -->
        <div class="form-side">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Imagem Principal</h3></div>
                <div class="card-body">
                    <div class="img-upload-area" id="imgArea">
                        <?php if (!empty($produto['imagem_principal'])): ?>
                        <img src="<?= imagem_url($produto['imagem_principal']) ?>" id="imgPreview" class="img-preview">
                        <?php else: ?>
                        <img src="" id="imgPreview" class="img-preview hidden">
                        <?php endif; ?>
                        <div id="imgPlaceholder" class="<?= !empty($produto['imagem_principal']) ? 'hidden' : '' ?>">
                            <div class="img-icon"><img src="<?= APP_URL ?>/img/icons/upload.png" style="width:36px;height:36px;opacity:.5" alt=""></div>
                            <p>Clique ou arraste a imagem</p>
                            <small>JPG, PNG, WEBP • Máx 5MB</small>
                        </div>
                        <input type="file" name="imagem" id="imgInput" accept="image/*" class="img-file-input">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Galeria de Imagens (ilimitada)</h3></div>
                <div class="card-body">
                    <?php if (!empty($editando)): ?>
                        <div class="form-group">
                            <label class="form-label">Adicionar imagens à galeria</label>
                            <input type="file" name="galeria[]" class="form-input" accept="image/jpeg,image/png,image/webp" multiple>
                            <small class="text-muted">Pode selecionar várias imagens de uma vez (ex.: 20). JPG, PNG, WEBP • Máx 5MB cada.</small>
                        </div>
                        <div id="galeriaGrid" class="galeria-grid">
                            <?php foreach ($galeria ?? [] as $img): ?>
                            <div class="galeria-item <?= $img['principal'] ? 'galeria-item-principal' : '' ?>" draggable="true" data-id="<?= $img['id'] ?>">
                                <img src="<?= imagem_url($img['caminho']) ?>" alt="" loading="lazy">
                                <?php if ($img['principal']): ?><span class="galeria-badge">Principal</span><?php endif; ?>
                                <div class="galeria-actions">
                                    <?php if (!$img['principal']): ?>
                                    <button type="button" title="Definir como principal" onclick="galeriaDefinirPrincipal(<?= $img['id'] ?>)">★</button>
                                    <?php endif; ?>
                                    <button type="button" title="Remover" onclick="galeriaRemover(<?= $img['id'] ?>, this)">×</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($galeria)): ?>
                            <p class="text-muted" style="grid-column:1/-1">Nenhuma imagem na galeria ainda.</p>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted">Arraste as miniaturas para reordenar a galeria.</small>
                    <?php else: ?>
                        <p class="text-muted">Salve o produto primeiro para poder adicionar uma galeria de imagens.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Categorização</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label required">Categoria</label>
                        <select name="categoria_id" class="form-select" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($produto['categoria_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= h($cat['nome']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Estoque Atual</label>
                            <input type="number" name="estoque" class="form-input" min="0"
                                   value="<?= $produto['estoque'] ?? 0 ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estoque Mínimo</label>
                            <input type="number" name="estoque_minimo" class="form-input" min="0"
                                   value="<?= $produto['estoque_minimo'] ?? 0 ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title">Opções</h3></div>
                <div class="card-body">
                    <div class="form-check">
                        <input type="checkbox" name="ativo" id="ativo" value="1"
                               <?= ($produto['ativo'] ?? 1) ? 'checked' : '' ?>>
                        <label for="ativo">Produto Ativo</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="destaque" id="destaque" value="1"
                               <?= ($produto['destaque'] ?? 0) ? 'checked' : '' ?>>
                        <label for="destaque">Em Destaque</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="personalizavel" id="personalizavel" value="1"
                               <?= ($produto['personalizavel'] ?? 0) ? 'checked' : '' ?>>
                        <label for="personalizavel">Permitir Personalização</label>
                    </div>
                </div>
            </div>

            <div class="form-actions-sticky">
                <button type="submit" class="btn btn-primary btn-full btn-lg">
                    <?= $editando ? '<img src="<?= APP_URL ?>/img/icons/check.png" class="icon" alt=""> Salvar Alterações' : '<img src="<?= APP_URL ?>/img/icons/check-circle.png" class="icon" alt=""> Criar Produto' ?>
                </button>
                <?php if ($editando): ?>
                <form action="<?= APP_URL ?>/admin/produtos/<?= $produto['id'] ?>/delete" method="POST" class="mt-1"
                      onsubmit="return confirm('Desativar este produto?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-outline btn-full"><img src="<?= APP_URL ?>/img/icons/trash.png" class="icon" alt=""> Desativar</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<script>
// Preview de imagem
const imgInput = document.getElementById('imgInput');
const imgPreview = document.getElementById('imgPreview');
const imgPlaceholder = document.getElementById('imgPlaceholder');
const imgArea = document.getElementById('imgArea');

imgArea.addEventListener('click', () => imgInput.click());
imgArea.addEventListener('dragover', e => { e.preventDefault(); imgArea.classList.add('drag-over'); });
imgArea.addEventListener('dragleave', () => imgArea.classList.remove('drag-over'));
imgArea.addEventListener('drop', e => {
    e.preventDefault();
    imgArea.classList.remove('drag-over');
    if (e.dataTransfer.files[0]) previewImg(e.dataTransfer.files[0]);
});
imgInput.addEventListener('change', e => { if (e.target.files[0]) previewImg(e.target.files[0]); });

function previewImg(file) {
    if (!file.type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = e => {
        imgPreview.src = e.target.result;
        imgPreview.classList.remove('hidden');
        imgPlaceholder.classList.add('hidden');
    };
    reader.readAsDataURL(file);
}

// ---- Galeria de imagens (ilimitada): definir principal, remover, reordenar via drag-and-drop ----
const PRODUTO_ID = <?= $editando ? (int)$produto['id'] : 'null' ?>;
const CSRF_TOKEN  = '<?= csrf_token() ?>';

async function galeriaDefinirPrincipal(imagemId) {
    await fetch(`<?= APP_URL ?>/admin/produtos/${PRODUTO_ID}/galeria/principal`, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `imagem_id=${imagemId}&csrf_token=${CSRF_TOKEN}`
    });
    location.reload();
}

async function galeriaRemover(imagemId, btn) {
    if (!confirm('Remover esta imagem da galeria?')) return;
    await fetch(`<?= APP_URL ?>/admin/produtos/${PRODUTO_ID}/galeria/remover`, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `imagem_id=${imagemId}&csrf_token=${CSRF_TOKEN}`
    });
    btn.closest('.galeria-item').remove();
}

const galeriaGrid = document.getElementById('galeriaGrid');
if (galeriaGrid) {
    let arrastando = null;
    galeriaGrid.querySelectorAll('.galeria-item').forEach(item => {
        item.addEventListener('dragstart', () => { arrastando = item; item.classList.add('arrastando'); });
        item.addEventListener('dragend', () => { item.classList.remove('arrastando'); salvarOrdemGaleria(); });
        item.addEventListener('dragover', e => e.preventDefault());
        item.addEventListener('drop', e => {
            e.preventDefault();
            if (arrastando && arrastando !== item) {
                item.parentNode.insertBefore(arrastando, item.nextSibling);
            }
        });
    });
}

async function salvarOrdemGaleria() {
    const ids = [...galeriaGrid.querySelectorAll('.galeria-item')].map(el => el.dataset.id);
    const params = new URLSearchParams();
    ids.forEach(id => params.append('ids[]', id));
    params.append('csrf_token', CSRF_TOKEN);
    await fetch(`<?= APP_URL ?>/admin/produtos/${PRODUTO_ID}/galeria/reordenar`, { method: 'POST', body: params });
}
</script>
