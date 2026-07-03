<?php /* views/admin/agenda/index.php */ $titulo = 'Agenda de Produção'; ?>
<div class="page-header">
    <div><h1 class="page-title">Agenda de Produção</h1></div>
    <div class="page-actions">
        <button onclick="abrirModal('modalAgenda')" class="btn btn-primary">+ Agendar</button>
    </div>
</div>

<div class="agenda-layout">
    <!-- Calendário visual -->
    <div class="card agenda-cal">
        <div class="card-header">
            <h3 class="card-title">Calendário</h3>
            <div class="cal-nav">
                <button id="calPrev" class="btn btn-xs btn-outline">‹</button>
                <span id="calTitle" class="cal-title"></span>
                <button id="calNext" class="btn btn-xs btn-outline">›</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div id="calendario" class="calendario"></div>
        </div>
    </div>

    <!-- Lista de eventos -->
    <div class="agenda-list">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Próximos Eventos</h3></div>
            <div class="card-body p-0">
            <?php if (empty($eventos)): ?>
                <p class="text-muted p-2">Nenhum evento agendado.</p>
            <?php else: ?>
            <ul class="agenda-items">
            <?php foreach ($eventos as $ev): ?>
            <li class="agenda-item" style="border-left-color: <?= h($ev['cor']) ?>">
                <div class="agenda-item-header">
                    <span class="agenda-prioridade agenda-prioridade-<?= $ev['prioridade'] ?>"><?= ucfirst($ev['prioridade']) ?></span>
                    <span class="badge badge-<?= $ev['status']==='concluido'?'success':($ev['status']==='em_andamento'?'primary':($ev['status']==='cancelado'?'danger':'secondary')) ?>"><?= ucfirst(str_replace('_',' ',$ev['status'])) ?></span>
                </div>
                <div class="agenda-item-titulo"><?= h($ev['titulo']) ?></div>
                <?php if ($ev['pedido_numero']): ?>
                <small class="text-muted"><img src="<?= APP_URL ?>/img/icons/box.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Pedido <?= h($ev['pedido_numero']) ?></small>
                <?php endif; ?>
                <div class="agenda-item-meta">
                    <span><img src="<?= APP_URL ?>/img/icons/schedule.png" style="width:14px;height:14px;vertical-align:middle" alt=""> <?= data_hora_br($ev['data_inicio']) ?></span>
                    <?php if ($ev['responsavel_nome']): ?><span><img src="<?= APP_URL ?>/img/icons/user.png" style="width:14px;height:14px;vertical-align:middle" alt=""> <?= h($ev['responsavel_nome']) ?></span><?php endif; ?>
                </div>
                <button onclick="editarEvento(<?= htmlspecialchars(json_encode($ev)) ?>)" class="btn btn-xs mt-1"><img src="<?= APP_URL ?>/img/icons/edit.png" style="width:14px;height:14px;vertical-align:middle" alt=""> Editar</button>
            </li>
            <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Agenda -->
<div class="modal-overlay hidden" id="modalAgenda">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 id="agendaTitulo">Novo Agendamento</h3>
            <button onclick="fecharModal('modalAgenda')" class="modal-close">×</button>
        </div>
        <form action="<?= APP_URL ?>/admin/agenda/salvar" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="evId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label required">Título</label>
                    <input type="text" name="titulo" id="evTitulo" class="form-input" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Início</label>
                        <input type="datetime-local" name="data_inicio" id="evInicio" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Fim</label>
                        <input type="datetime-local" name="data_fim" id="evFim" class="form-input" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Responsável</label>
                        <select name="responsavel_id" id="evResp" class="form-select">
                            <option value="">Sem responsável</option>
                            <?php foreach ($usuarios as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= h($u['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prioridade</label>
                        <select name="prioridade" id="evPrioridade" class="form-select">
                            <?php foreach (['baixa','media','alta','urgente'] as $p): ?>
                            <option value="<?= $p ?>"><?= ucfirst($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="evStatus" class="form-select">
                            <?php foreach (['agendado','em_andamento','concluido','cancelado'] as $s): ?>
                            <option value="<?= $s ?>"><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Cor</label>
                        <input type="color" name="cor" id="evCor" class="form-input form-color" value="#E91E8C">
                    </div>
                    <div class="form-group flex-grow">
                        <label class="form-label">Descrição</label>
                        <input type="text" name="descricao" id="evDesc" class="form-input">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="fecharModal('modalAgenda')" class="btn btn-outline">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>
<script>
function editarEvento(ev) {
    document.getElementById('agendaTitulo').textContent='Editar Agendamento';
    document.getElementById('evId').value=ev.id;
    document.getElementById('evTitulo').value=ev.titulo;
    document.getElementById('evInicio').value=ev.data_inicio.replace(' ','T').substring(0,16);
    document.getElementById('evFim').value=ev.data_fim.replace(' ','T').substring(0,16);
    document.getElementById('evResp').value=ev.responsavel_id||'';
    document.getElementById('evPrioridade').value=ev.prioridade;
    document.getElementById('evStatus').value=ev.status;
    document.getElementById('evCor').value=ev.cor;
    document.getElementById('evDesc').value=ev.descricao||'';
    abrirModal('modalAgenda');
}
// Mini calendário
const eventos = <?= json_encode($eventos) ?>;
initCalendario(eventos);
</script>
