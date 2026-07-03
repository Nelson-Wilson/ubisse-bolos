<?php $titulo = 'Pedido ' . h($pedido['numero']); ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Pedido <?= h($pedido['numero']) ?></h1>
        <p class="page-sub"><?= data_hora_br($pedido['criado_em']) ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= APP_URL ?>/admin/pedidos" class="btn btn-outline"><img src="<?= APP_URL ?>/img/icons/arrow-right.png" class="icon" style="transform:rotate(180deg)" alt=""> Voltar</a>
        <button onclick="window.print()" class="btn btn-outline"><img src="<?= APP_URL ?>/img/icons/print.png" class="icon" alt=""> Imprimir</button>
    </div>
</div>

<div class="pedido-grid">
    <!-- Coluna principal -->
    <div class="pedido-main">
        <!-- Itens -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Itens do Pedido</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Produto</th><th>Qtd</th><th>Unitário</th><th>Total</th><th>Personalização</th></tr></thead>
                    <tbody>
                    <?php foreach ($pedido['itens'] as $item): ?>
                    <tr>
                        <td>
                            <div class="item-produto">
                                <?php if ($item['imagem_principal']): ?>
                                <img src="<?= imagem_url($item['imagem_principal']) ?>" class="item-thumb">
                                <?php endif; ?>
                                <strong><?= h($item['produto_nome']) ?></strong>
                            </div>
                        </td>
                        <td><?= $item['quantidade'] ?></td>
                        <td><?= moeda($item['preco_unitario']) ?></td>
                        <td><strong><?= moeda($item['preco_total']) ?></strong></td>
                        <td>
                            <?php if ($item['personalizacoes']): ?>
                            <button class="btn btn-xs" onclick="togglePerso(this)">Ver</button>
                            <div class="perso-detail hidden">
                                <?php foreach ($item['personalizacoes'] as $k => $v): ?>
                                <div class="perso-row"><strong><?= h(ucfirst(str_replace('_',' ',$k))) ?>:</strong> <?= h($v) ?></div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="totais-box">
                <div class="total-row"><span>Subtotal</span><span><?= moeda($pedido['subtotal']) ?></span></div>
                <?php if ($pedido['desconto'] > 0): ?>
                <div class="total-row total-discount"><span>Desconto</span><span>− <?= moeda($pedido['desconto']) ?></span></div>
                <?php endif; ?>
                <div class="total-row"><span>Taxa de Entrega</span><span><?= moeda($pedido['taxa_entrega']) ?></span></div>
                <div class="total-row total-final"><span>TOTAL</span><span><?= moeda($pedido['total']) ?></span></div>
            </div>
        </div>

        <!-- Comprovativos -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Comprovativos de Pagamento</h3></div>
            <div class="card-body">
            <?php if (empty($pedido['comprovativos'])): ?>
                <p class="text-muted">Nenhum comprovativo enviado.</p>
            <?php else: ?>
            <?php foreach ($pedido['comprovativos'] as $cpv): ?>
            <div class="cpv-item">
                <div class="cpv-info">
                    <?php if (str_contains($cpv['tipo_arquivo'] ?? '', 'image')): ?>
                        <a href="<?= imagem_url($cpv['arquivo']) ?>" target="_blank">
                            <img src="<?= imagem_url($cpv['arquivo']) ?>" class="cpv-thumb">
                        </a>
                    <?php else: ?>
                        <a href="<?= imagem_url($cpv['arquivo']) ?>" target="_blank" class="cpv-pdf"><img src="<?= APP_URL ?>/img/icons/eye.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Ver PDF</a>
                    <?php endif; ?>
                    <span class="badge badge-<?= $cpv['status']==='aprovado'?'success':($cpv['status']==='rejeitado'?'danger':'warning') ?>"><?= ucfirst($cpv['status']) ?></span>
                    <small><?= data_hora_br($cpv['criado_em']) ?></small>
                </div>
                <?php if ($cpv['status'] === 'pendente'): ?>
                <form action="<?= APP_URL ?>/admin/pedidos/comprovativo" method="POST" class="cpv-actions">
                    <?= csrf_field() ?>
                    <input type="hidden" name="comprovativo_id" value="<?= $cpv['id'] ?>">
                    <textarea name="observacao" class="form-input" placeholder="Observação (opcional)" rows="2"></textarea>
                    <div class="cpv-btns">
                        <button type="submit" name="status" value="aprovado" class="btn btn-success btn-sm"><img src="<?= APP_URL ?>/img/icons/check-circle.png" class="icon" alt=""> Aprovar</button>
                        <button type="submit" name="status" value="rejeitado" class="btn btn-danger btn-sm"><img src="<?= APP_URL ?>/img/icons/close.png" class="icon" alt=""> Rejeitar</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
            </div>
        </div>

        <!-- Histórico -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Histórico de Status</h3></div>
            <div class="card-body">
                <ul class="timeline">
                <?php foreach ($pedido['historico'] as $h): ?>
                <li class="timeline-item">
                    <div class="timeline-dot timeline-dot-<?= status_cor($h['status_para']) ?>"></div>
                    <div class="timeline-body">
                        <strong>
                            <?php if ($h['status_de']): ?>
                                <?= status_label($h['status_de']) ?> → <?= status_icone($h['status_para']) ?> <?= status_label($h['status_para']) ?>
                            <?php else: ?>
                                <?= status_icone($h['status_para']) ?> <?= status_label($h['status_para']) ?> (pedido criado)
                            <?php endif; ?>
                        </strong>
                        <?php if ($h['observacao']): ?><p><?= h($h['observacao']) ?></p><?php endif; ?>
                        <small>Responsável: <?= h($h['usuario_nome'] ?? 'Sistema/Cliente') ?> · <?= data_br($h['criado_em']) ?> às <?= date('H:i', strtotime($h['criado_em'])) ?></small>
                    </div>
                </li>
                <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Coluna lateral -->
    <div class="pedido-side">
        <!-- Alterar status -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Alterar Status</h3></div>
            <div class="card-body">
                <div class="status-atual">
                    <span class="badge badge-<?= status_cor($pedido['status']) ?> badge-lg"><?= status_icone($pedido['status']) ?> <?= status_label($pedido['status']) ?></span>
                </div>
                <form action="<?= APP_URL ?>/admin/pedidos/status" method="POST" class="form mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                    <div class="form-group">
                        <label class="form-label">Novo Status</label>
                        <select name="status" class="form-select" required>
                            <?php foreach (['aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue','cancelado'] as $s): ?>
                            <option value="<?= $s ?>" <?= $pedido['status']===$s?'selected':'' ?>><?= status_label($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observação</label>
                        <textarea name="observacao" class="form-input" rows="2" placeholder="Opcional..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Atualizar Status</button>
                </form>
            </div>
        </div>

        <!-- Cliente -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Cliente</h3></div>
            <div class="card-body">
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/user.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><strong><?= h($pedido['cliente_nome']) ?></strong></div>
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/chat.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><a href="mailto:<?= h($pedido['cliente_email']) ?>"><?= h($pedido['cliente_email']) ?></a></div>
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/phone.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><?= h($pedido['cliente_tel'] ?? '—') ?></div>
                <?php if ($pedido['endereco']): ?>
                <hr>
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/location.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><?= h($pedido['endereco']) ?>, <?= h($pedido['bairro'] ?? '') ?>, <?= h($pedido['cidade']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Detalhes -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Detalhes</h3></div>
            <div class="card-body">
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/card.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><?= strtoupper($pedido['metodo_pagamento'] ?? '—') ?></div>
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/box.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><?= $pedido['tipo_entrega']==='entrega'?'Entrega':'Retirada' ?></div>
                <?php if ($pedido['data_entrega']): ?>
                <div class="info-row"><span><img src="<?= APP_URL ?>/img/icons/schedule.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><?= data_br($pedido['data_entrega']) ?> <?= $pedido['hora_entrega'] ? ' às '.substr($pedido['hora_entrega'],0,5) : '' ?></div>
                <?php endif; ?>
                <?php if ($pedido['observacoes']): ?>
                <hr>
                <div class="info-row obs"><span><img src="<?= APP_URL ?>/img/icons/chat.png" style="width:16px;height:16px;vertical-align:middle" alt=""></span><?= nl2br(h($pedido['observacoes'])) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function togglePerso(btn) {
    const d = btn.nextElementSibling;
    d.classList.toggle('hidden');
    btn.textContent = d.classList.contains('hidden') ? 'Ver' : 'Ocultar';
}
</script>
