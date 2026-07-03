<?php /* views/client/checkout.php */ $titulo = 'Finalizar Pedido'; ?>

<div class="container checkout-wrap">
    <h1 class="page-title-site">Finalizar Pedido</h1>

    <form action="<?= APP_URL ?>/checkout/finalizar" method="POST" id="checkoutForm">
        <?= csrf_field() ?>
        <div class="checkout-grid">
            <!-- Coluna esquerda -->
            <div class="checkout-main">
                <!-- Entrega -->
                <div class="checkout-card">
                    <h3 class="checkout-section-title">1. Tipo de Entrega</h3>
                    <div class="entrega-opcoes">
                        <label class="entrega-opt">
                            <input type="radio" name="tipo_entrega" value="retirada" checked onchange="toggleEntrega(this.value)">
                            <div class="entrega-opt-body">
                                <span class="entrega-icon"><img src="<?= APP_URL ?>/img/icons/location.png" style="width:24px;height:24px;vertical-align:middle" alt=""></span>
                                <div><strong>Retirar na Loja</strong><small>Grátis</small></div>
                            </div>
                        </label>
                        <label class="entrega-opt">
                            <input type="radio" name="tipo_entrega" value="entrega" onchange="toggleEntrega(this.value)">
                            <div class="entrega-opt-body">
                                <span class="entrega-icon"><img src="<?= APP_URL ?>/img/icons/box.png" style="width:24px;height:24px;vertical-align:middle" alt=""></span>
                                <div><strong>Entrega em Casa</strong><small>MT <?= number_format((float)($config['taxa_entrega_padrao']??50),2,',','.') ?></small></div>
                            </div>
                        </label>
                    </div>

                    <!-- Endereços (mostrado quando entrega) -->
                    <div id="enderecos-section" class="hidden mt-2">
                        <?php if (!empty($cliente_full['enderecos'])): ?>
                        <div class="enderecos-list">
                            <?php foreach ($cliente_full['enderecos'] as $end): ?>
                            <label class="endereco-opt">
                                <input type="radio" name="endereco_id" value="<?= $end['id'] ?>" <?= $end['principal'] ? 'checked' : '' ?>>
                                <div class="endereco-body">
                                    <strong><?= h($end['apelido']) ?></strong>
                                    <span><?= h($end['endereco']) ?>, <?= h($end['bairro'] ?? '') ?>, <?= h($end['cidade']) ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">Nenhum endereço cadastrado. <a href="<?= APP_URL ?>/cliente/minha-conta">Adicionar endereço</a></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Data/hora -->
                <div class="checkout-card">
                    <h3 class="checkout-section-title">2. Data e Hora de Entrega/Retirada</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Data</label>
                            <input type="date" name="data_entrega" id="dataEntregaInput" class="form-input" required
                                   min="<?= date('Y-m-d', strtotime('+2 days')) ?>" onchange="verificarCapacidade()">
                            <div id="capacidadeMsg" class="text-muted" style="font-size:12px;margin-top:4px"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hora</label>
                            <select name="hora_entrega" class="form-select">
                                <?php for ($h=8; $h<=18; $h++): ?>
                                <option value="<?= sprintf('%02d:00',  $h) ?>"><?= sprintf('%02d:00', $h) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <script>
                async function verificarCapacidade(){
                    const data = document.getElementById('dataEntregaInput').value;
                    const msg  = document.getElementById('capacidadeMsg');
                    if (!data) { msg.textContent = ''; return; }
                    msg.textContent = 'Verificando disponibilidade...';
                    try {
                        const r = await fetch('<?= APP_URL ?>/checkout/capacidade?data=' + encodeURIComponent(data));
                        const d = await r.json();
                        if (d.disponivel === undefined) { msg.textContent = ''; return; }
                        if (d.disponivel <= 0) {
                            msg.innerHTML = '<span style="color:var(--red)">Capacidade esgotada para esta data. Escolha outra data.</span>';
                        } else if (d.disponivel <= 5) {
                            msg.innerHTML = '<span style="color:var(--orange,#f59e0b)">Restam apenas ' + d.disponivel + ' vagas de produção para esta data!</span>';
                        } else {
                            msg.innerHTML = '<span style="color:var(--green)">' + d.disponivel + ' vagas de produção disponíveis para esta data.</span>';
                        }
                    } catch (e) { msg.textContent = ''; }
                }
                </script>

                <!-- Pagamento -->
                <div class="checkout-card">
                    <h3 class="checkout-section-title">3. Método de Pagamento</h3>
                    <div class="pagamento-opcoes">
                        <?php
                        $metodos = ['mpesa'=>['M','M-Pesa',$config['mpesa_numero']??''],'emola'=>['E','e-Mola',$config['emola_numero']??''],'transferencia'=>['B','Transferência Bancária',$config['banco_nome']??''],'dinheiro'=>['$','Dinheiro','Na entrega/retirada']];
                        foreach ($metodos as $val => [$ico,$nome,$info]): ?>
                        <label class="pagto-opt">
                            <input type="radio" name="metodo_pagamento" value="<?= $val ?>" required>
                            <div class="pagto-body">
                                <span class="pagto-icon"><?= $ico ?></span>
                                <div><strong><?= $nome ?></strong><small><?= h($info) ?></small></div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Observações -->
                <div class="checkout-card">
                    <h3 class="checkout-section-title">4. Observações</h3>
                    <textarea name="observacoes" class="form-input" rows="3" placeholder="Informações adicionais sobre o seu pedido..."></textarea>
                </div>
            </div>

            <!-- Resumo direita -->
            <div class="checkout-side">
                <div class="summary-card sticky">
                    <h3>Resumo</h3>
                    <?php foreach ($carrinho['itens'] as $item): ?>
                    <div class="summary-item">
                        <span><?= h($item['nome']) ?> ×<?= $item['quantidade'] ?></span>
                        <span><?= moeda($item['preco_total']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="summary-row"><span>Subtotal</span><span><?= moeda($carrinho['subtotal']) ?></span></div>
                    <div class="summary-row" id="rowEntrega"><span>Entrega</span><span>Grátis</span></div>
                    <div class="summary-row discount-row hidden" id="rowDesconto"><span>Desconto</span><span id="descontoVal">—</span></div>
                    <div class="summary-total"><span>Total</span><span id="totalFinal"><?= moeda($carrinho['subtotal']) ?></span></div>

                    <!-- Cupom -->
                    <div class="coupon-box">
                        <input type="text" id="couponInput" placeholder="Código de cupom" class="form-input">
                        <button type="button" onclick="aplicarCoupon()" class="btn btn-outline btn-sm">Aplicar</button>
                        <input type="hidden" name="coupon" id="couponValido">
                        <div id="couponMsg" class="coupon-msg"></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full btn-lg" id="btnFinalizar">
                        <img src="<?= APP_URL ?>/img/icons/check-circle.png" style="width:18px;height:18px;vertical-align:middle" alt=""> Confirmar Pedido
                    </button>
                    <p class="checkout-info">Após confirmar, envie o comprovativo de pagamento na área do cliente.</p>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const subtotal     = <?= $carrinho['subtotal'] ?>;
const taxaEntrega  = <?= (float)($config['taxa_entrega_padrao'] ?? 50) ?>;
let   descontoAtual = 0;

function toggleEntrega(tipo) {
    const sec = document.getElementById('enderecos-section');
    const row = document.getElementById('rowEntrega');
    if (tipo === 'entrega') {
        sec.classList.remove('hidden');
        row.querySelector('span:last-child').textContent = 'MT ' + taxaEntrega.toLocaleString('pt-MZ',{minimumFractionDigits:2});
    } else {
        sec.classList.add('hidden');
        row.querySelector('span:last-child').textContent = 'Grátis';
    }
    recalcTotal();
}

function recalcTotal() {
    const entrega = document.querySelector('[name=tipo_entrega]:checked')?.value === 'entrega' ? taxaEntrega : 0;
    const total   = subtotal + entrega - descontoAtual;
    document.getElementById('totalFinal').textContent = 'MT ' + total.toLocaleString('pt-MZ',{minimumFractionDigits:2});
}

async function aplicarCoupon() {
    const code = document.getElementById('couponInput').value.trim();
    if (!code) return;
    const fd = new FormData(); fd.append('codigo', code); fd.append('subtotal', subtotal);
    const r = await fetch('<?= APP_URL ?>/checkout/coupon', {method:'POST',body:fd});
    const d = await r.json();
    const msg = document.getElementById('couponMsg');
    if (d.valido) {
        descontoAtual = d.desconto;
        document.getElementById('couponValido').value = code;
        document.getElementById('rowDesconto').classList.remove('hidden');
        document.getElementById('descontoVal').textContent = '− ' + d.desconto_fmt;
        msg.className = 'coupon-msg coupon-ok'; msg.textContent = 'Cupom aplicado! Desconto de ' + d.desconto_fmt;
        recalcTotal();
    } else {
        descontoAtual = 0;
        document.getElementById('couponValido').value = '';
        document.getElementById('rowDesconto').classList.add('hidden');
        msg.className = 'coupon-msg coupon-err'; msg.textContent = d.mensagem;
        recalcTotal();
    }
}

document.getElementById('checkoutForm').addEventListener('submit', function() {
    const btn = document.getElementById('btnFinalizar');
    btn.disabled = true; btn.textContent = 'A processar...';
});
</script>
