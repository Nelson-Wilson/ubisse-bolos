<?php /* views/client/checkout_confirmacao.php */ $titulo = 'Pedido Confirmado'; ?>

<div class="container confirmacao-wrap">
    <div class="confirmacao-card">
        <div class="confirmacao-icon"><img src="<?= APP_URL ?>/img/icons/celebration.png" style="width:64px;height:64px" alt=""></div>
        <h1 class="confirmacao-title">Pedido Recebido!</h1>
        <p class="confirmacao-num">Número do pedido: <strong><?= h($pedido['numero']) ?></strong></p>
        <p class="confirmacao-msg">Obrigado pela sua encomenda! Agora envie o comprovativo de pagamento.</p>

        <div class="pagto-info-box">
            <h3>Como Pagar</h3>
            <?php
            $db = Database::getInstance();
            $cfg = $db->query("SELECT chave,valor FROM configuracoes WHERE chave IN ('mpesa_numero','emola_numero','banco_nome','banco_conta')")->fetchAll(PDO::FETCH_KEY_PAIR);
            $metodo = $pedido['metodo_pagamento'];
            ?>
            <?php if ($metodo === 'mpesa'): ?>
            <div class="pagto-instrucao"><img src="<?= APP_URL ?>/img/icons/phone.png" style="width:16px;height:16px;vertical-align:middle" alt=""> <strong>M-Pesa:</strong> Enviar <?= moeda($pedido['total']) ?> para o número <strong><?= h($cfg['mpesa_numero']??'') ?></strong></div>
            <?php elseif ($metodo === 'emola'): ?>
            <div class="pagto-instrucao"><img src="<?= APP_URL ?>/img/icons/phone.png" style="width:16px;height:16px;vertical-align:middle" alt=""> <strong>e-Mola:</strong> Enviar <?= moeda($pedido['total']) ?> para o número <strong><?= h($cfg['emola_numero']??'') ?></strong></div>
            <?php elseif ($metodo === 'transferencia'): ?>
            <div class="pagto-instrucao"><img src="<?= APP_URL ?>/img/icons/card.png" style="width:16px;height:16px;vertical-align:middle" alt=""> <strong>Transferência Bancária:</strong> Banco <?= h($cfg['banco_nome']??'') ?> — Conta: <?= h($cfg['banco_conta']??'') ?></div>
            <?php else: ?>
            <div class="pagto-instrucao"><img src="<?= APP_URL ?>/img/icons/card.png" class="icon" alt=""> Pague na retirada/entrega.</div>
            <?php endif; ?>
            <p class="pagto-valor">Valor a pagar: <strong class="text-pink"><?= moeda($pedido['total']) ?></strong></p>
        </div>

        <!-- Upload de comprovativo -->
        <?php if (in_array($metodo, ['mpesa','emola','transferencia'])): ?>
        <div class="upload-comprovativo">
            <h3>Enviar Comprovativo</h3>
            <form action="<?= APP_URL ?>/cliente/upload-comprovativo" method="POST" enctype="multipart/form-data" id="cpvForm">
                <?= csrf_field() ?>
                <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                <input type="hidden" name="numero" value="<?= h($pedido['numero']) ?>">
                <div class="upload-area" id="uploadArea">
                    <input type="file" name="comprovativo" id="cpvInput" accept=".jpg,.jpeg,.png,.pdf" required>
                    <div class="upload-placeholder" id="uploadPlaceholder">
                        <div class="upload-icon"><img src="<?= APP_URL ?>/img/icons/upload.png" style="width:36px;height:36px" alt=""></div>
                        <p>Clique ou arraste o comprovativo</p>
                        <small>JPG, PNG ou PDF • Máx 5MB</small>
                    </div>
                    <div id="uploadPreview" class="hidden">
                        <span id="uploadFileName"></span>
                        <button type="button" onclick="limparUpload()" class="btn-remove">×</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full mt-2" id="btnUpload"><img src="<?= APP_URL ?>/img/icons/upload.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Enviar Comprovativo</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="confirmacao-actions">
            <a href="<?= APP_URL ?>/cliente/pedido/<?= h($pedido['numero']) ?>" class="btn btn-outline">Ver Pedido</a>
            <a href="<?= APP_URL ?>/catalogo" class="btn btn-primary">Continuar Comprando</a>
        </div>
    </div>
</div>

<script>
const input = document.getElementById('cpvInput');
const area  = document.getElementById('uploadArea');
if (input) {
    area.addEventListener('click', () => input.click());
    area.addEventListener('dragover', e => { e.preventDefault(); area.classList.add('drag-over'); });
    area.addEventListener('dragleave', () => area.classList.remove('drag-over'));
    area.addEventListener('drop', e => { e.preventDefault(); area.classList.remove('drag-over'); if(e.dataTransfer.files[0]) setFile(e.dataTransfer.files[0]); });
    input.addEventListener('change', e => { if(e.target.files[0]) setFile(e.target.files[0]); });
    function setFile(file) {
        document.getElementById('uploadPlaceholder').classList.add('hidden');
        document.getElementById('uploadPreview').classList.remove('hidden');
        document.getElementById('uploadFileName').textContent = file.name;
    }
    function limparUpload() {
        input.value = '';
        document.getElementById('uploadPlaceholder').classList.remove('hidden');
        document.getElementById('uploadPreview').classList.add('hidden');
    }
    document.getElementById('cpvForm').addEventListener('submit', () => {
        const btn = document.getElementById('btnUpload');
        btn.disabled = true; btn.textContent = 'A enviar...';
    });
}
</script>
