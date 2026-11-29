<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\PagamentoController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class PagamentoControllerTest extends TestCase
{
    /** @return array<string,mixed> */
    private function calcular(int $parcelaId, float $valor, float $desconto, string $justificativa): array
    {
        $controller = new PagamentoController();
        $metodo = new ReflectionMethod($controller, 'calcularValor');

        return (array) $metodo->invoke($controller, $parcelaId, '2026-11-29', $valor, $desconto, $justificativa);
    }

    public function testPagamentoSemParcelaNaoGeraEncargos(): void
    {
        $resultado = $this->calcular(0, 100.0, 0.0, '');

        self::assertEqualsWithDelta(100.0, $resultado['valor'], 0.01);
        self::assertEqualsWithDelta(0.0, $resultado['juros'], 0.01);
        self::assertEqualsWithDelta(0.0, $resultado['multa'], 0.01);
    }

    public function testDescontoExigeJustificativa(): void
    {
        $resultado = $this->calcular(2, 100.0, 10.0, '');

        self::assertArrayHasKey('erro', $resultado);
        self::assertStringContainsString('justificativa', $resultado['erro']);
    }

    public function testDescontoRespeitaLimiteParametrizado(): void
    {
        $resultado = $this->calcular(2, 400.0, 100.0, 'Desconto comercial autorizado');

        self::assertArrayHasKey('erro', $resultado);
        self::assertStringContainsString('limite', $resultado['erro']);
    }
}
