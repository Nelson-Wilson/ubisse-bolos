<?php
// ============================================================
// UBISSE BOLOS - DashboardService
// ============================================================
// Fonte única de verdade para todos os números do Dashboard.
//
// Antes desta classe, cada cartão/gráfico do dashboard corria a sua
// própria consulta SQL (por vezes ligeiramente diferente de outro
// cartão que mostrava "a mesma" informação), o que podia levar a
// números divergentes entre cartões e gráficos.
//
// Agora existe um único ponto de cálculo — calcularIndicadores() —
// que os controllers chamam e cuja saída é usada, sem qualquer
// consulta adicional, tanto pelos 6 cartões principais como pelos
// gráficos e listas do dashboard.
// ============================================================
class DashboardService {

    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Calcula todos os indicadores do Dashboard Administrativo numa
     * única passagem. O resultado fica em cache por um curto período
     * (evita recalcular tudo a cada pedido de página, mantendo o
     * dashboard rápido mesmo com muitos acessos simultâneos) mas
     * suficientemente curto para refletir novos pedidos quase em
     * tempo real através do polling feito pelo dashboard.php.
     */
    public function calcularIndicadores(): array {
        return cache_lembrar('dashboard_indicadores', 30, function () {
            $hoje = date('Y-m-d');

            return [
                'kpis'           => $this->calcularKpis($hoje),
                'faturamento7'   => $this->faturamentoUltimosDias(7),
                'statusCounts'   => $this->pedidosPorStatus(),
                'ultimosPedidos' => $this->ultimosPedidos(8),
                'produtosTop'    => $this->produtosMaisVendidos(5),
                'estoqueBaixo'   => $this->ingredientesEstoqueBaixo(),
                'producaoHoje'   => $this->itensEmProducaoHoje($hoje),
                'aguardandoPagamento' => $this->contarAguardandoPagamento(),
                'geradoEm'       => date('Y-m-d H:i:s'),
            ];
        });
    }

    /**
     * Contadores leves usados apenas para os badges do menu lateral.
     * Cache próprio e curto, pois corre em TODAS as páginas do admin.
     */
    public function badges(): array {
        return cache_lembrar('dashboard_badges', 30, function () {
            return [
                'pedidosAguardando' => $this->contarAguardandoPagamento(),
                'estoqueBaixo'      => (int) $this->query(
                    "SELECT COUNT(*) FROM ingredientes WHERE estoque_atual <= estoque_minimo AND ativo = 1"
                )->fetchColumn(),
            ];
        });
    }

    // ---- Os 6 KPIs principais do dashboard ----
    private function calcularKpis(string $hoje): array {
        $receitaHoje = (float) $this->query(
            "SELECT COALESCE(SUM(total),0) FROM pedidos WHERE DATE(criado_em) = ? AND status != 'cancelado'",
            [$hoje]
        )->fetchColumn();

        $pedidosHoje = (int) $this->query(
            "SELECT COUNT(*) FROM pedidos WHERE DATE(criado_em) = ?",
            [$hoje]
        )->fetchColumn();

        $emProducao = (int) $this->query(
            "SELECT COUNT(*) FROM pedidos WHERE status = 'em_producao'"
        )->fetchColumn();

        $entregasPendentes = (int) $this->query(
            "SELECT COUNT(*) FROM pedidos WHERE status IN ('pronto','saiu_entrega')"
        )->fetchColumn();

        $clientesAtivos = (int) $this->query(
            "SELECT COUNT(*) FROM clientes WHERE ativo = 1"
        )->fetchColumn();

        $estoqueBaixo = (int) $this->query(
            "SELECT COUNT(*) FROM ingredientes WHERE estoque_atual <= estoque_minimo AND ativo = 1"
        )->fetchColumn();

        return compact(
            'receitaHoje', 'pedidosHoje', 'emProducao',
            'entregasPendentes', 'clientesAtivos', 'estoqueBaixo'
        );
    }

    private function faturamentoUltimosDias(int $dias): array {
        $inicio = date('Y-m-d', strtotime('-' . ($dias - 1) . ' days'));
        $fim    = date('Y-m-d');

        $stmt = $this->query(
            "SELECT DATE(criado_em) AS data, COALESCE(SUM(total),0) AS faturamento
             FROM pedidos WHERE DATE(criado_em) BETWEEN ? AND ? AND status != 'cancelado'
             GROUP BY DATE(criado_em) ORDER BY data",
            [$inicio, $fim]
        );
        $porDia = [];
        foreach ($stmt->fetchAll() as $row) {
            $porDia[$row['data']] = (float) $row['faturamento'];
        }

        // Preenche os dias sem pedidos com 0, para o gráfico nunca ter buracos
        $resultado = [];
        for ($i = 0; $i < $dias; $i++) {
            $data = date('Y-m-d', strtotime($inicio . " +{$i} days"));
            $resultado[] = ['data' => $data, 'faturamento' => $porDia[$data] ?? 0.0];
        }
        return $resultado;
    }

    private function pedidosPorStatus(): array {
        $stmt = $this->query(
            "SELECT status, COUNT(*) AS total FROM pedidos GROUP BY status ORDER BY total DESC"
        );
        return $stmt->fetchAll();
    }

    private function ultimosPedidos(int $limite): array {
        $stmt = $this->query(
            "SELECT p.id, p.numero, p.total, p.status, p.criado_em, cl.nome AS cliente_nome
             FROM pedidos p JOIN clientes cl ON cl.id = p.cliente_id
             ORDER BY p.criado_em DESC LIMIT ?",
            [$limite]
        );
        return $stmt->fetchAll();
    }

    private function produtosMaisVendidos(int $limite): array {
        $stmt = $this->query(
            "SELECT pr.id, pr.nome, pr.imagem_principal, SUM(pi.quantidade) AS total_vendido
             FROM pedido_itens pi
             JOIN produtos pr ON pr.id = pi.produto_id
             JOIN pedidos p ON p.id = pi.pedido_id AND p.status != 'cancelado'
             WHERE pr.ativo = 1
             GROUP BY pr.id ORDER BY total_vendido DESC LIMIT ?",
            [$limite]
        );
        return $stmt->fetchAll();
    }

    private function ingredientesEstoqueBaixo(): array {
        $stmt = $this->query(
            "SELECT nome, estoque_atual, estoque_minimo, unidade
             FROM ingredientes WHERE estoque_atual <= estoque_minimo AND ativo = 1
             ORDER BY (estoque_atual - estoque_minimo) ASC LIMIT 6"
        );
        return $stmt->fetchAll();
    }

    private function itensEmProducaoHoje(string $hoje): array {
        $stmt = $this->query(
            "SELECT pr.nome AS produto, SUM(pi.quantidade) AS quantidade, COUNT(DISTINCT p.id) AS pedidos
             FROM pedido_itens pi
             JOIN pedidos p ON p.id = pi.pedido_id
             JOIN produtos pr ON pr.id = pi.produto_id
             WHERE p.data_entrega = ? AND p.status NOT IN ('cancelado','entregue')
             GROUP BY pr.id ORDER BY quantidade DESC LIMIT 8",
            [$hoje]
        );
        return $stmt->fetchAll();
    }

    private function contarAguardandoPagamento(): int {
        return (int) $this->query(
            "SELECT COUNT(*) FROM pedidos WHERE status = 'aguardando_pagamento'"
        )->fetchColumn();
    }

    private function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
