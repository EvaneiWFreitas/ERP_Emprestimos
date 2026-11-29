<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Auth;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['usuario'], $_SESSION['_permissoes'], $_SESSION['_admin']);
    }

    public function testAdministradorPorNivelAcessaQualquerModulo(): void
    {
        $_SESSION['usuario'] = ['id' => 1, 'nome' => 'Admin', 'email' => 'admin@erp.local', 'perfil_id' => 1];
        unset($_SESSION['_permissoes'], $_SESSION['_admin']);

        self::assertTrue(Auth::can('financeiro', 'criar'));
        self::assertTrue(Auth::can('qualquer_modulo', 'qualquer_acao'));
    }

    public function testPerfilDeConsultaSoPossuiAcoesDeLeitura(): void
    {
        $_SESSION['usuario'] = ['id' => 999, 'nome' => 'Consulta', 'email' => 'consulta@erp.local', 'perfil_id' => 7];
        unset($_SESSION['_permissoes'], $_SESSION['_admin']);

        self::assertTrue(Auth::can('clientes', 'ver'));
        self::assertFalse(Auth::can('financeiro', 'criar'));
    }
}
