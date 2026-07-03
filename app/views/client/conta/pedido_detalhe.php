<?php /* views/client/conta/pedido_detalhe.php */ $titulo = 'Pedido ' . $pedido['numero']; ?>

<div class="container conta-wrap">
    <div class="conta-header">
        <div>
            <h1 class="conta-nome">Pedido <?= h($pedido['numero']) ?></h1>
            <p class="conta-email">
                <?= data_br($pedido['criado_em']) ?> ·
                <span class="badge badge-<?= status_cor($pedido['status']) ?>">
                    <?= status_icone($pedido['status']) ?> <?= status_label($pedido['status']) ?>
                </span>
            </p>
        </div>
        <a href="<?= APP_URL ?>/cliente/pedidos" class="btn btn-xs">← Voltar aos pedidos</a>
        <form action="<?= APP_URL ?>/cliente/pedido/<?= h($pedido['numero']) ?>/repetir" method="POST" style="display:inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-xs btn-primary">🔁 Repetir Pedido</button>
        </form>
    </div>

    <div class="conta-grid">
        <!-- Itens do pedido -->
        <div class="card conta-pedidos">
            <div class="card-header">
                <h3 class="card-title">Itens</h3>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Produto</th><th>Qtd</th><th>Preço Unit.</th><th>Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($pedido['itens'] as $item): ?>
                    <tr>
                        <td>
                            <strong><?= h($item['produto_nome']) ?></strong>
                            <?php if (!empty($item['personalizacoes'])): ?>
                            <div class="text-muted">
                                <?php foreach ($item['personalizacoes'] as $chave => $valor): ?>
                                    <small><?= h($chave) ?>: <?= h(is_array($valor) ? implode(', ', $valor) : $valor) ?></small><br>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$item['quantidade'] ?></td>
                        <td><?= moeda($item['preco_unitario']) ?></td>
                        <td><?= moeda($item['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-right"><strong>Total</strong></td><td><strong><?= moeda($pedido['total']) ?></strong></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Endereço de entrega -->
        <?php if (!empty($pedido['endereco'])): ?>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Endereço de Entrega</h3></div>
            <div class="card-body">
                <p><?= h($pedido['endereco']) ?></p>
                <p><?= h($pedido['bairro']) ?>, <?= h($pedido['cidade']) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Timeline visual do pedido -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Acompanhamento do Pedido</h3></div>
            <div class="card-body">
                <?php
                    $etapas = ['aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue'];
                    $historicoPorStatus = [];
                    foreach ($pedido['historico'] as $h) { $historicoPorStatus[$h['status_para']] = $h; }
                    $statusAtualIdx = array_search($pedido['status'], $etapas);
                    $cancelado = $pedido['status'] === 'cancelado';
                ?>
                <?php if ($cancelado): ?>
                    <div class="alert alert-danger">Este pedido foi cancelado em <?= data_hora_br($pedido['atualizado_em']) ?>.</div>
                <?php endif; ?>
                <ul class="pedido-timeline">
                    <?php foreach ($etapas as $i => $etapa):
                        $concluido = !$cancelado && $statusAtualIdx !== false && $i <= $statusAtualIdx;
                        $atual     = !$cancelado && $i === $statusAtualIdx;
                        $registo   = $historicoPorStatus[$etapa] ?? null;
                    ?>
                    <li class="timeline-step <?= $concluido ? 'concluido' : '' ?> <?= $atual ? 'atual' : '' ?>">
                        <span class="timeline-dot"><?= status_icone($etapa) ?></span>
                        <div class="timeline-info">
                            <strong><?= status_label($etapa) ?></strong>
                            <?php if ($registo): ?>
                                <div class="text-muted"><small><?= data_hora_br($registo['criado_em']) ?></small></div>
                            <?php elseif ($concluido): ?>
                                <div class="text-muted"><small>Concluído</small></div>
                            <?php else: ?>
                                <div class="text-muted"><small>Pendente</small></div>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($pedido['historico'])): ?>
                <details class="mt-2">
                    <summary class="text-muted">Ver histórico completo</summary>
                    <ul class="timeline">
                        <?php foreach ($pedido['historico'] as $h): ?>
                        <li>
                            <strong><?= status_label($h['status_para']) ?></strong>
                            — <?= data_hora_br($h['criado_em']) ?>
                            <?php if (!empty($h['usuario_nome'])): ?>
                                <small>(<?= h($h['usuario_nome']) ?>)</small>
                            <?php endif; ?>
                            <?php if (!empty($h['observacao'])): ?>
                                <br><small class="text-muted"><?= h($h['observacao']) ?></small>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
                <?php endif; ?>
            </div>
        </div>

        <!-- Comprovativos de pagamento -->
        <div class="card">
            <div class="card-header"><h3 class="card-title">Comprovativos de Pagamento</h3></div>
            <div class="card-body">
                <?php if (!empty($pedido['comprovativos'])): ?>
                    <ul>
                    <?php foreach ($pedido['comprovativos'] as $comp): ?>
                        <li><a href="<?= UPLOAD_URL . h($comp['arquivo']) ?>" target="_blank">Ver comprovativo enviado em <?= data_br($comp['criado_em']) ?></a></li>
                    <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">Nenhum comprovativo enviado ainda.</p>
                <?php endif; ?>

                <form action="<?= APP_URL ?>/cliente/upload-comprovativo" method="post" enctype="multipart/form-data" class="mt-2">
                    <input type="hidden" name="pedido_id" value="<?= (int)$pedido['id'] ?>">
                    <input type="file" name="comprovativo" accept="image/*,.pdf" required>
                    <button type="submit" class="btn btn-sm">Enviar Comprovativo</button>
                </form>
            </div>
        </div>
    </div>
</div>
