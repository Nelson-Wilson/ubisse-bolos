<?php /* views/admin/configuracoes/index.php */ $titulo = 'Configurações'; ?>
<div class="page-header">
    <div><h1 class="page-title">Configurações do Sistema</h1></div>
</div>

<form action="<?= APP_URL ?>/admin/configuracoes/salvar" method="POST">
    <?= csrf_field() ?>

    <?php
    $grupos = [
        'Empresa' => ['nome_empresa','slogan','email_contato','telefone_principal','whatsapp','endereco'],
        'Pagamentos' => ['mpesa_numero','emola_numero','banco_nome','banco_conta','banco_nib'],
        'Pedidos' => ['taxa_entrega_padrao','taxa_entrega_premium','prazo_minimo_pedido','moeda','iva'],
        'Sistema' => ['max_upload_mb','tipos_arquivo_comprovativo','notif_email_pedido'],
    ];
    ?>

    <?php foreach ($grupos as $grupo => $chaves): ?>
    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><h3 class="card-title"><?= $grupo ?></h3></div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px">
            <?php foreach ($chaves as $chave): if (!isset($configs[$chave])) continue; $c = $configs[$chave]; ?>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label" title="<?= h($c['descricao'] ?? '') ?>"><?= h(ucwords(str_replace('_',' ',$chave))) ?></label>
                <?php if ($c['tipo'] === 'boolean'): ?>
                <select name="<?= h($chave) ?>" class="form-select">
                    <option value="1" <?= $c['valor']=='1'?'selected':'' ?>>Sim</option>
                    <option value="0" <?= $c['valor']=='0'?'selected':'' ?>>Não</option>
                </select>
                <?php elseif ($c['tipo'] === 'json'): ?>
                <textarea name="<?= h($chave) ?>" class="form-input" rows="3"><?= h($c['valor'] ?? '') ?></textarea>
                <?php else: ?>
                <input type="text" name="<?= h($chave) ?>" class="form-input" value="<?= h($c['valor'] ?? '') ?>">
                <?php endif; ?>
                <?php if ($c['descricao']): ?><small class="text-muted"><?= h($c['descricao']) ?></small><?php endif; ?>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="form-actions-sticky" style="display:flex;justify-content:flex-end;gap:10px;padding:16px 0">
        <a href="<?= APP_URL ?>/admin/dashboard" class="btn btn-outline">Cancelar</a>
        <button type="submit" class="btn btn-primary btn-lg"><img src="<?= APP_URL ?>/img/icons/check.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Salvar Configurações</button>
    </div>
</form>
