<?php

declare(strict_types=1);

namespace Tests;

use App\Services\LegalComplianceService;
use PHPUnit\Framework\TestCase;

final class LegalComplianceServiceTest extends TestCase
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

    public function testProdutoValidoNaoRetornaErros(): void
    {
        self::assertSame([], LegalComplianceService::validateProduct($this->produto()));
        self::assertTrue(LegalComplianceService::canOperate($this->produto()));
    }

    public function testTaxaAnualInconsistenteÉRejeitada(): void
    {
        $erros = LegalComplianceService::validateProduct($this->produto(['taxa_anual' => 10]));

        self::assertNotEmpty($erros);
        self::assertStringContainsString('taxa anual', implode(' ', $erros));
    }

    public function testJurosDeMoraAcimaDoTetoSaoRejeitados(): void
    {
        $erros = LegalComplianceService::validateProduct($this->produto(['juros_mora_mensal' => 5]));

        self::assertNotEmpty($erros);
        self::assertStringContainsString('teto parametrizado', implode(' ', $erros));
    }
}
