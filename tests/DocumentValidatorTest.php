<?php

declare(strict_types=1);

namespace Tests;

use App\Services\DocumentValidator;
use PHPUnit\Framework\TestCase;

final class DocumentValidatorTest extends TestCase
{
    public function testCpfValidoEInvalido(): void
    {
        self::assertTrue(DocumentValidator::validarCpf('529.982.247-25'));
        self::assertFalse(DocumentValidator::validarCpf('11111111111'));
        self::assertFalse(DocumentValidator::validarCpf('529.982.247-26'));
    }

    public function testCnpjValidoEInvalido(): void
    {
        self::assertTrue(DocumentValidator::validarCnpj('11222333000188'));
        self::assertFalse(DocumentValidator::validarCnpj('00.000.000/0001-00'));
        self::assertFalse(DocumentValidator::validarCnpj('11222333000189'));
    }

    public function testFormatacao(): void
    {
        self::assertSame('529.982.247-25', DocumentValidator::formatar('52998224725'));
        self::assertSame('11.222.333/0001-88', DocumentValidator::formatar('11222333000188'));
    }
}
