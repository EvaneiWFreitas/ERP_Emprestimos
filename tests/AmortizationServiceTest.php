<?php

declare(strict_types=1);

namespace Tests;

use App\Services\AmortizationService;
use PHPUnit\Framework\TestCase;

final class AmortizationServiceTest extends TestCase
{
    public function testPriceInstallmentAndTotals(): void
    {
        $resultado = AmortizationService::simulate(10000, 1.5, 12, 'PRICE', 'MENSAL', 0, '2026-01-10');

        self::assertEqualsWithDelta(916.80, $resultado['parcela'], 0.01);
        self::assertEqualsWithDelta(11001.61, $resultado['total'], 0.01);
        self::assertEqualsWithDelta(1001.61, $resultado['juros_total'], 0.01);
        self::assertCount(12, $resultado['tabela']);
        self::assertEqualsWithDelta($resultado['total'], array_sum(array_column($resultado['tabela'], 'valor')), 0.01);
    }

    public function testSacAndSimpleTotals(): void
    {
        $sac = AmortizationService::simulate(10000, 1.5, 12, 'SAC', 'MENSAL', 0, '2026-01-10');
        $simples = AmortizationService::simulate(10000, 1.5, 12, 'SIMPLES', 'MENSAL', 0, '2026-01-10');

        self::assertEqualsWithDelta(983.33, $sac['parcela'], 0.01);
        self::assertEqualsWithDelta(10975.00, $sac['total'], 0.01);
        self::assertEqualsWithDelta(11800.00, $simples['total'], 0.01);
        self::assertEqualsWithDelta(1800.00, $simples['juros_total'], 0.01);
    }

    public function testQuarterlyFrequencyUsesEquivalentRateAndDates(): void
    {
        $resultado = AmortizationService::simulate(1200, 1.0, 4, 'PRICE', 'TRIMESTRAL', 0, '2026-01-10');

        self::assertEqualsWithDelta(323.06, $resultado['parcela'], 0.01);
        self::assertSame(
            ['2026-01-10', '2026-04-10', '2026-07-10', '2026-10-10'],
            array_column($resultado['tabela'], 'vencimento')
        );
    }
}
