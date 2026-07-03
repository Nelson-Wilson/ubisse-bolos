<?php $titulo = 'Relatórios Financeiros'; ?>
<div class="page-header">
    <div><h1 class="page-title">Relatórios Financeiros</h1></div>
    <div class="page-actions">
        <a href="<?= APP_URL ?>/admin/relatorios/exportar?inicio=<?= $inicio ?>&fim=<?= $fim ?>" class="btn btn-outline"><img src="<?= APP_URL ?>/img/icons/download.png" class="icon" alt=""> Exportar CSV</a>
    </div>
</div>

<!-- Filtro período -->
<div class="card filter-card">
    <form method="GET" class="filter-form">
        <div class="form-group">
            <label class="form-label">De</label>
            <input type="date" name="inicio" value="<?= $inicio ?>" class="form-input">
        </div>
        <div class="form-group">
            <label class="form-label">Até</label>
            <input type="date" name="fim" value="<?= $fim ?>" class="form-input">
        </div>
        <button type="submit" class="btn btn-primary">Filtrar</button>
    </form>
</div>

<!-- Cards de resumo -->
<div class="metrics-grid metrics-4">
    <div class="metric-card metric-green">
        <div class="metric-icon"><img src="<?= APP_URL ?>/img/icons/reports.png" style="width:28px;height:28px" alt=""></div>
        <div class="metric-body">
            <span class="metric-value"><?= moeda((float)($resumo['receita_bruta'] ?? 0)) ?></span>
            <span class="metric-label">Receita Bruta</span>
        </div>
    </div>
    <div class="metric-card metric-pink">
        <div class="metric-icon"><img src="<?= APP_URL ?>/img/icons/orders.png" style="width:28px;height:28px" alt=""></div>
        <div class="metric-body">
            <span class="metric-value"><?= $resumo['total_pedidos'] ?? 0 ?></span>
            <span class="metric-label">Total de Pedidos</span>
        </div>
    </div>
    <div class="metric-card metric-orange">
        <div class="metric-icon"><img src="<?= APP_URL ?>/img/icons/sparkles.png" style="width:28px;height:28px" alt=""></div>
        <div class="metric-body">
            <span class="metric-value"><?= moeda((float)($resumo['total_descontos'] ?? 0)) ?></span>
            <span class="metric-label">Descontos Concedidos</span>
        </div>
    </div>
    <div class="metric-card metric-blue">
        <div class="metric-icon"><img src="<?= APP_URL ?>/img/icons/close.png" style="width:28px;height:28px" alt=""></div>
        <div class="metric-body">
            <span class="metric-value"><?= $resumo['cancelados'] ?? 0 ?></span>
            <span class="metric-label">Pedidos Cancelados</span>
        </div>
    </div>
</div>

<!-- Gráfico faturamento -->
<div class="card">
    <div class="card-header"><h3 class="card-title">Faturamento por Dia</h3></div>
    <div class="card-body"><canvas id="chartRel" height="100"></canvas></div>
</div>

<!-- 2 colunas: produtos + status -->
<div class="rel-grid">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><img src="<?= APP_URL ?>/img/icons/sparkles.png" style="width:18px;height:18px;vertical-align:middle" alt=""> Produtos Mais Vendidos</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Produto</th><th>Qtd Vendida</th><th>Faturamento</th></tr></thead>
                <tbody>
                <?php foreach ($top_produtos as $i => $p): ?>
                <tr>
                    <td><?= h($p['nome']) ?></td>
                    <td><?= $p['total_vendido'] ?></td>
                    <td><strong><?= moeda($p['faturamento']) ?></strong></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($top_produtos)): ?>
                <tr><td colspan="3" class="empty-row">Sem dados no período.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Pedidos por Status</h3></div>
        <div class="card-body"><canvas id="chartStatusRel" height="260"></canvas></div>
    </div>
</div>

<!-- Tabela detalhada -->
<div class="card">
    <div class="card-header"><h3 class="card-title">Detalhamento por Dia</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Data</th><th>Pedidos</th><th>Faturamento</th><th>Descontos</th><th>Líquido</th></tr></thead>
            <tbody>
            <?php foreach ($faturamento as $row): ?>
            <tr>
                <td><?= data_br($row['data']) ?></td>
                <td><?= $row['total_pedidos'] ?></td>
                <td><?= moeda($row['faturamento']) ?></td>
                <td><?= moeda($row['descontos']) ?></td>
                <td><strong><?= moeda($row['faturamento'] - $row['descontos']) ?></strong></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($faturamento)): ?>
            <tr><td colspan="5" class="empty-row">Nenhum dado no período selecionado.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const relData  = <?= json_encode($faturamento) ?>;
const statData = <?= json_encode($por_status) ?>;
const statusLabels = { aguardando_pagamento:'Aguardando', pagamento_confirmado:'Confirmado', em_producao:'Produção', pronto:'Pronto', saiu_entrega:'Entrega', entregue:'Entregue', cancelado:'Cancelado' };

const ctxR = document.getElementById('chartRel').getContext('2d');
new Chart(ctxR, {
    type: 'line',
    data: {
        labels: relData.map(d => { const dt = new Date(d.data+'T00:00:00'); return dt.toLocaleDateString('pt-MZ',{day:'2-digit',month:'short'}); }),
        datasets: [{
            label: 'Faturamento (MZN)',
            data: relData.map(d => parseFloat(d.faturamento||0)),
            borderColor: '#E91E8C', backgroundColor: 'rgba(233,30,140,0.1)',
            tension: 0.4, fill: true, pointRadius: 4
        }]
    },
    options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{callback:v=>'MT '+v.toLocaleString('pt-MZ')}}} }
});

const ctxS = document.getElementById('chartStatusRel').getContext('2d');
const colors = ['#f59e0b','#3b82f6','#E91E8C','#10b981','#8b5cf6','#22d3ee','#ef4444'];
new Chart(ctxS, {
    type: 'pie',
    data: {
        labels: statData.map(s => statusLabels[s.status]||s.status),
        datasets:[{data:statData.map(s=>s.total), backgroundColor:colors, borderWidth:2}]
    },
    options:{ responsive:true, plugins:{legend:{position:'bottom'}} }
});
</script>
