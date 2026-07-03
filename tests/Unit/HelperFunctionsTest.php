<?php

use PHPUnit\Framework\TestCase;

/**
 * Testes unitários das funções auxiliares puras (sem dependência de banco de dados).
 * Cobrem formatação monetária, sanitização contra XSS, validação de formulários e
 * mapeamento de status de pedidos — pontos críticos para a integridade do sistema.
 */
final class HelperFunctionsTest extends TestCase
{
    public function testMoedaFormataValorComSimboloECasasDecimaisCorretas(): void
    {
        $this->assertSame('MT 1.234,50', moeda(1234.5));
        $this->assertSame('MT 0,00', moeda(0));
        $this->assertSame('MT 10,00', moeda(10));
    }

    public function testDataBrConverteFormatoIsoParaFormatoMocambicano(): void
    {
        $this->assertSame('15/03/2026', data_br('2026-03-15'));
    }

    public function testHEscapaTagsHtmlParaPrevenirXss(): void
    {
        $malicioso = '<script>alert("xss")</script>';
        $escapado  = h($malicioso);
        $this->assertStringNotContainsString('<script>', $escapado);
        $this->assertStringContainsString('&lt;script&gt;', $escapado);
    }

    public function testSanitizeRemoveTagsHtmlDeStringSimples(): void
    {
        $this->assertSame('alert(xss)', sanitize('<b>alert(xss)</b>'));
    }

    public function testSanitizeAplicaRecursivamenteEmArrays(): void
    {
        $entrada  = ['nome' => '<i>João</i>', 'obs' => '<script>x</script>'];
        $esperado = ['nome' => 'João', 'obs' => 'x'];
        $this->assertSame($esperado, sanitize($entrada));
    }

    public function testValidarRetornaErroQuandoCampoObrigatorioVazio(): void
    {
        $erros = validar(['nome' => ''], ['nome' => 'required']);
        $this->assertNotEmpty($erros);
    }

    public function testValidarRetornaVazioQuandoTudoValido(): void
    {
        $erros = validar(
            ['nome' => 'Maria José', 'email' => 'maria@exemplo.com'],
            ['nome' => 'required|min:3', 'email' => 'required|email']
        );
        $this->assertEmpty($erros);
    }

    public function testValidarRejeitaEmailInvalido(): void
    {
        $erros = validar(['email' => 'nao-e-email'], ['email' => 'email']);
        $this->assertNotEmpty($erros);
    }

    public function testStatusLabelCobreTodosOsStatusDoFluxoDePedido(): void
    {
        foreach (['aguardando_pagamento','pagamento_confirmado','em_producao','pronto','saiu_entrega','entregue','cancelado'] as $status) {
            $this->assertNotSame('', status_label($status), "status_label() não deve retornar vazio para '{$status}'");
        }
    }

    public function testGerarSlugRemoveAcentosEEspacos(): void
    {
        $this->assertSame('bolo-de-chocolate-com-coco', gerar_slug('Bolo de Chocolate com Côco'));
    }
}
