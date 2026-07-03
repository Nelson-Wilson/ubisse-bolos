<?php $titulo = 'Dashboard'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-sub">Bem-vindo, <?= h(usuario_atual()['nome']) ?>! Aqui está o resumo do negócio.</p>
    </div>
    <div class="page-actions">
        <a href="<?= APP_URL ?>/admin/pedidos" class="btn btn-primary">Ver Pedidos</a>
    </div>
</div>

<!-- Linha 1: 6 KPIs principais -->
<div class="kpi-grid" id="kpiGrid">
    <div class="kpi-card kpi-financeiro" data-kpi="receitaHoje">
        <div class="kpi-icon"><img src="<?= APP_URL ?>/img/icons/card.png" alt=""></div>
        <div class="kpi-body">
            <span class="kpi-value" data-field="receitaHoje"><?= moeda($indicadores['kpis']['receitaHoje']) ?></span>
            <span class="kpi-label">Receita Hoje</span>
        </div>
    </div>
    <div class="kpi-card kpi-informacoes" data-kpi="pedidosHoje">
        <div class="kpi-icon"><img src="<?= APP_URL ?>/img/icons/orders.png" alt=""></div>
        <div class="kpi-body">
            <span class="kpi-value" data-field="pedidosHoje"><?= (int) $indicadores['kpis']['pedidosHoje'] ?></span>
            <span class="kpi-label">Pedidos Hoje</span>
        </div>
    </div>
    <div class="kpi-card kpi-producao" data-kpi="emProducao">
        <div class="kpi-icon"><img src="<?= APP_URL ?>/img/icons/cake.png" alt=""></div>
        <div class="kpi-body">
            <span class="kpi-value" data-field="emProducao"><?= (int) $indicadores['kpis']['emProducao'] ?></span>
            <span class="kpi-label">Em Produção</span>
        </div>
    </div>
    <div class="kpi-card kpi-alertas" data-kpi="entregasPendentes">
        <div class="kpi-icon"><img src="<?= APP_URL ?>/img/icons/schedule.png" alt=""></div>
        <div class="kpi-body">
            <span class="kpi-value" data-field="entregasPendentes"><?= (int) $indicadores['kpis']['entregasPendentes'] ?></span>
            <span class="kpi-label">Entregas Pendentes</span>
        </div>
    </div>
    <div class="kpi-card kpi-informacoes" data-kpi="clientesAtivos">
        <div class="kpi-icon"><img src="<?= APP_URL ?>/img/icons/customers.png" alt=""></div>
        <div class="kpi-body">
            <span class="kpi-value" data-field="clientesAtivos"><?= (int) $indicadores['kpis']['clientesAtivos'] ?></span>
            <span class="kpi-label">Clientes Ativos</span>
        </div>
    </div>
    <div class="kpi-card kpi-alertas" data-kpi="estoqueBaixo">
        <div class="kpi-icon"><img src="<?= APP_URL ?>/img/icons/stock.png" alt=""></div>
        <div class="kpi-body">
            <span class="kpi-value" data-field="estoqueBaixo"><?= (int) $indicadores['kpis']['estoqueBaixo'] ?></span>
            <span class="kpi-label">Estoque Baixo</span>
        </div>
    </div>
</div>

<!-- Linha 2: Gráficos -->
<div class="dash-charts">
    <div class="card chart-card">
        <div class="card-header">
            <h3 class="card-title">Receita — Últimos 7 Dias</h3>
        </div>
        <div class="card-body">
            <canvas id="chartFaturamento" height="120"></canvas>
            <p class="chart-empty hidden" id="chartFaturamentoEmpty">
                Sem dados disponíveis.<br>Cadastre pedidos para visualizar os gráficos.
            </p>
        </div>
    </div>
    <div class="card chart-card chart-small">
        <div class="card-header">
            <h3 class="card-title">Pedidos por Status</h3>
        </div>
        <div class="card-body">
            <canvas id="chartStatus" height="200"></canvas>
            <p class="chart-empty hidden" id="chartStatusEmpty">
                Sem dados disponíveis.<br>Cadastre pedidos para visualizar os gráficos.
            </p>
        </div>
    </div>
</div>

<!-- Linha 3: Últimos Pedidos + Produção de Hoje -->
<div class="dash-bottom">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Últimos Pedidos</h3>
            <a href="<?= APP_URL ?>/admin/pedidos" class="card-link">Ver todos →</a>
        </div>
        <div class="table-wrap">
            <table class="table" id="tabelaUltimosPedidos">
                <thead>
                    <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Status</th><th>Data</th><th></th></tr>
                </thead>
                <tbody>
                <?php if (empty($indicadores['ultimosPedidos'])): ?>
                    <tr><td colspan="6" class="empty-row">Ainda não há pedidos registados.</td></tr>
                <?php else: foreach ($indicadores['ultimosPedidos'] as $p): ?>
                <tr>
                    <td><strong><?= h($p['numero']) ?></strong></td>
                    <td><?= h($p['cliente_nome']) ?></td>
                    <td><?= moeda((float) $p['total']) ?></td>
                    <td><span class="badge badge-<?= status_cor($p['status']) ?>"><?= status_icone($p['status']) ?> <?= status_label($p['status']) ?></span></td>
                    <td><?= data_hora_br($p['criado_em']) ?></td>
                    <td><a href="<?= APP_URL ?>/admin/pedidos/<?= $p['id'] ?>" class="btn btn-xs">Ver</a></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title"><img src="<?= APP_URL ?>/img/icons/schedule.png" class="icon" alt=""> Produção de Hoje</h3></div>
        <?php if (empty($indicadores['producaoHoje'])): ?>
            <p class="dash-empty-msg">Sem itens agendados para produção hoje.</p>
        <?php else: ?>
        <ul class="top-list" id="listaProducaoHoje">
            <?php foreach ($indicadores['producaoHoje'] as $item): ?>
            <li class="top-item">
                <span class="top-name"><?= h($item['produto']) ?></span>
                <span class="top-qty"><?= (int) $item['quantidade'] ?> und · <?= (int) $item['pedidos'] ?> ped.</span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<!-- Linha 4: Produtos Mais Vendidos + Alertas do Sistema -->
<div class="dash-bottom">
    <div class="card">
        <div class="card-header"><h3 class="card-title"><img src="<?= APP_URL ?>/img/icons/sparkles.png" class="icon" alt=""> Produtos Mais Vendidos</h3></div>
        <?php if (empty($indicadores['produtosTop'])): ?>
            <p class="dash-empty-msg">Ainda sem vendas registadas.</p>
        <?php else: ?>
        <ul class="top-list">
            <?php foreach ($indicadores['produtosTop'] as $i => $p): ?>
            <li class="top-item">
                <span class="top-rank"><?= $i + 1 ?></span>
                <span class="top-name"><?= h($p['nome']) ?></span>
                <span class="top-qty"><?= (int) ($p['total_vendido'] ?? 0) ?> und</span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <div class="card card-alert">
        <div class="card-header"><h3 class="card-title"><img src="<?= APP_URL ?>/img/icons/warning.png" class="icon" alt=""> Alertas do Sistema</h3></div>
        <?php if (empty($indicadores['estoqueBaixo']) && $indicadores['aguardandoPagamento'] === 0): ?>
            <p class="dash-empty-msg">Sem alertas no momento.</p>
        <?php else: ?>
        <ul class="alert-list">
            <?php if ($indicadores['aguardandoPagamento'] > 0): ?>
            <li>
                <span class="alert-name"><a href="<?= APP_URL ?>/admin/pedidos?status=aguardando_pagamento">Pedidos aguardando pagamento</a></span>
                <span class="alert-qty"><?= (int) $indicadores['aguardandoPagamento'] ?></span>
            </li>
            <?php endif; ?>
            <?php foreach ($indicadores['estoqueBaixo'] as $ing): ?>
            <li>
                <span class="alert-name"><?= h($ing['nome']) ?></span>
                <span class="alert-qty"><?= $ing['estoque_atual'] ?> <?= h($ing['unidade']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php if (!empty($indicadores['estoqueBaixo'])): ?>
        <a href="<?= APP_URL ?>/admin/estoque" class="btn btn-sm btn-outline dash-alert-btn">Gerir Estoque</a>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const CORES_STATUS = {
        aguardando_pagamento: '#f59e0b', pagamento_confirmado: '#3b82f6', em_producao: '#E91E8C',
        pronto: '#10b981', saiu_entrega: '#8b5cf6', entregue: '#22d3ee', cancelado: '#ef4444', reembolsado: '#6b7280'
    };
    const LABELS_STATUS = {
        aguardando_pagamento: 'Aguardando', pagamento_confirmado: 'Confirmado', em_producao: 'Produção',
        pronto: 'Pronto', saiu_entrega: 'Entrega', entregue: 'Entregue', cancelado: 'Cancelado', reembolsado: 'Reembolsado'
    };

    let chartFaturamento = null;
    let chartStatus = null;

    function renderFaturamento(dados) {
        const canvas = document.getElementById('chartFaturamento');
        const empty  = document.getElementById('chartFaturamentoEmpty');
        const temDados = dados.some(d => parseFloat(d.faturamento || 0) > 0);

        canvas.classList.toggle('hidden', !temDados);
        empty.classList.toggle('hidden', temDados);
        if (!temDados) return;

        const labels = dados.map(d => {
            const dt = new Date(d.data + 'T00:00:00');
            return dt.toLocaleDateString('pt-MZ', { weekday: 'short', day: '2-digit' });
        });
        const valores = dados.map(d => parseFloat(d.faturamento || 0));

        if (chartFaturamento) {
            chartFaturamento.data.labels = labels;
            chartFaturamento.data.datasets[0].data = valores;
            chartFaturamento.update();
            return;
        }
        chartFaturamento = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: { labels, datasets: [{ label: 'Receita (MZN)', data: valores, backgroundColor: 'rgba(233,30,140,0.7)', borderColor: '#E91E8C', borderWidth: 2, borderRadius: 6 }] },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: v => 'MT ' + v.toLocaleString('pt-MZ') } } } }
        });
    }

    function renderStatus(dados) {
        const canvas = document.getElementById('chartStatus');
        const empty  = document.getElementById('chartStatusEmpty');
        canvas.classList.toggle('hidden', dados.length === 0);
        empty.classList.toggle('hidden', dados.length > 0);
        if (dados.length === 0) return;

        const labels = dados.map(s => LABELS_STATUS[s.status] || s.status);
        const valores = dados.map(s => s.total);
        const cores = dados.map(s => CORES_STATUS[s.status] || '#9ca3af');

        if (chartStatus) {
            chartStatus.data.labels = labels;
            chartStatus.data.datasets[0].data = valores;
            chartStatus.data.datasets[0].backgroundColor = cores;
            chartStatus.update();
            return;
        }
        chartStatus = new Chart(canvas.getContext('2d'), {
            type: 'doughnut',
            data: { labels, datasets: [{ data: valores, backgroundColor: cores, borderWidth: 2 }] },
            options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
        });
    }

    function aplicarIndicadores(ind) {
        Object.entries(ind.kpis).forEach(([campo, valor]) => {
            const el = document.querySelector(`[data-field="${campo}"]`);
            if (!el) return;
            el.textContent = campo === 'receitaHoje'
                ? 'MT ' + Number(valor).toLocaleString('pt-MZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : valor;
        });
        renderFaturamento(ind.faturamento7);
        renderStatus(ind.statusCounts);
    }

    // Estado inicial já veio renderizado pelo servidor (PHP); apenas inicializa os gráficos.
    const indicadoresIniciais = <?= json_encode($indicadores) ?>;
    renderFaturamento(indicadoresIniciais.faturamento7);
    renderStatus(indicadoresIniciais.statusCounts);

    // ---- Atualização automática: verifica periodicamente se há dados novos ----
    let ultimoGeradoEm = indicadoresIniciais.geradoEm;
    async function verificarAtualizacoes() {
        try {
            const resp = await fetch('<?= APP_URL ?>/admin/dashboard/dados', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!resp.ok) return;
            const json = await resp.json();
            if (!json.success) return;
            const ind = json.data;
            if (ind.geradoEm === ultimoGeradoEm) return; // nada mudou desde a última verificação
            ultimoGeradoEm = ind.geradoEm;
            aplicarIndicadores(ind);
        } catch (e) { /* silencioso: falha de rede não deve incomodar o utilizador */ }
    }
    setInterval(verificarAtualizacoes, 20000);
})();
</script>
