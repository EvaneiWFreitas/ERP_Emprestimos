<?php

declare(strict_types=1);

namespace Tests;

use App\Services\LateFeeService;
use PHPUnit\Framework\TestCase;

final class LateFeeServiceTest extends TestCase
{
    /** @return array<string,mixed> */
    private function produto(array $overrides = []): array
    {
        return array_merge([
            'taxa_mensal' => 2,
            'taxa_anual' => 26.82,
            'juros_mora_mensal' => 1,
            'multa_percentual' => 2,
            'observacoes_juridicas' => 'Enquadramento validado para teste.',
            'prazo_max' => 12,
            'limite_legal_validado' => 1,
        ], $overrides);
    }

    public function testEncargosSaoProporcionaisESeparados(): void
    {
        $calculo = LateFeeService::calculate(1000, '2026-01-10', '2026-02-09', $this->produto());

        self::assertSame(30, $calculo['dias']);
        self::assertEqualsWithDelta(10.00, $calculo['juros'], 0.01);
        self::assertEqualsWithDelta(20.00, $calculo['multa'], 0.01);
        self::assertEqualsWithDelta(30.00, $calculo['total'], 0.01);
        self::assertTrue($calculo['aplicavel']);
    }

    public function testProdutoSemValidacaoJuridicaNaoGeraEncargos(): void
    {
        $calculo = LateFeeService::calculate(1000, '2026-01-10', '2026-02-09', $this->produto(['limite_legal_validado' => 0]));

        self::assertSame(30, $calculo['dias']);
        self::assertEqualsWithDelta(0.0, $calculo['total'], 0.01);
        self::assertFalse($calculo['aplicavel']);
        self::assertStringContainsString('validação jurídica', $calculo['memoria']);
    }
}
