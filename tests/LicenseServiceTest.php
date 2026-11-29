<?php

declare(strict_types=1);

namespace Tests;

use App\Services\LicenseService;
use PHPUnit\Framework\TestCase;

final class LicenseServiceTest extends TestCase
{
    public function testAssinaturaDaLicencaAtualEValida(): void
    {
        $licenca = LicenseService::current();
        self::assertNotNull($licenca, 'A instalação de teste deve possuir licença inicial.');

        $payload = LicenseService::payloadFrom($licenca);
        self::assertTrue(LicenseService::verifyPayload($payload, (string) $licenca['assinatura']));

        $adulterado = $payload;
        $adulterado['chave'] = 'ERP-ADULTERADA';
        self::assertFalse(LicenseService::verifyPayload($adulterado, (string) $licenca['assinatura']));
    }

    public function testStatusNaoFazParteDoPayloadAssinado(): void
    {
        $licenca = LicenseService::current();
        self::assertNotNull($licenca);

        self::assertArrayNotHasKey('status', LicenseService::payloadFrom($licenca));
    }
}
