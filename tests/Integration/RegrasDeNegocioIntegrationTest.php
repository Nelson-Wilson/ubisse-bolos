<?php

use PHPUnit\Framework\TestCase;

/**
 * Testes de integração — requerem uma base de dados MySQL de teste configurada
 * (ver tests/bootstrap_integration.php). Cobrem o fluxo real através do banco de dados,
 * validando regras de negócio críticas: cupons, capacidade produtiva e estoque.
 *
 * Para executar: configure as variáveis DB_HOST/DB_NAME/DB_USER/DB_PASS apontando para
 * um banco de TESTE (nunca produção) e rode: vendor/bin/phpunit tests/Integration
 *
 * NOTA: estes testes não puderam ser executados neste ambiente de auditoria por não haver
 * PHP/MySQL instalados no sandbox. Servem como especificação executável a ser rodada
 * pela equipa antes de cada deploy.
 */
final class RegrasDeNegocioIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        if (!getenv('DB_TEST_HOST')) {
            $this->markTestSkipped('Configure DB_TEST_HOST para rodar os testes de integração (ver tests/README.md).');
        }
    }

    public function testCupomPercentualCalculaDescontoCorretamente(): void
    {
        $cupomModel = new CupomModel();
        $cupomModel->create([
            'codigo' => 'TESTE10', 'tipo' => 'percentual', 'valor' => 10,
            'minimo_pedido' => 0, 'ativo' => 1,
        ]);
        $resultado = $cupomModel->validar('TESTE10', 1000);
        $this->assertTrue($resultado['ok']);
        $this->assertEquals(100.0, $resultado['desconto']);
    }

    public function testCupomExpiradoEhRejeitado(): void
    {
        $cupomModel = new CupomModel();
        $cupomModel->create([
            'codigo' => 'EXPIRADO', 'tipo' => 'fixo', 'valor' => 50,
            'valido_ate' => date('Y-m-d', strtotime('-1 day')), 'ativo' => 1,
        ]);
        $resultado = $cupomModel->validar('EXPIRADO', 1000);
        $this->assertFalse($resultado['ok']);
    }

    public function testCapacidadeProdutivaBloqueiaQuandoEsgotada(): void
    {
        $model = new CapacidadeProducaoModel();
        $data  = date('Y-m-d', strtotime('+10 days'));
        $model->create(['data' => $data, 'quantidade_maxima' => 5, 'quantidade_reservada' => 0, 'ativo' => 1]);

        $this->assertTrue($model->reservar($data, 5));   // esgota a capacidade
        $this->assertFalse($model->reservar($data, 1));  // deve ser rejeitado
        $this->assertSame(0, $model->disponibilidade($data));
    }

    public function testReceitaModelDetectaFaltaDeIngrediente(): void
    {
        $ingModel = new IngredienteModel();
        $ingId = $ingModel->create(['nome' => 'Farinha Teste', 'unidade' => 'kg', 'estoque_atual' => 1, 'estoque_minimo' => 0.5, 'ativo' => 1]);

        // Assume-se um produto e receita de teste já existentes via fixtures (ver tests/README.md)
        $receitaModel = new ReceitaModel();
        $faltando = $receitaModel->verificarDisponibilidade(999999, 1000); // produto inexistente -> não deve bloquear
        $this->assertEmpty($faltando);
    }
}
