<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\View;
use App\Services\LicenseService;

final class LicenseMiddleware
{
    private const ALLOWED = [
        '/licenca-expirada',
        '/licenciamento',
        '/logout',
        '/dashboard',
        '/clientes',
        '/emprestimos',
        '/parcelas',
        '/pagamentos',
        '/relatorios',
        '/perfil',
    ];

    public function handle(Request $request, callable $next): void
    {
        $status = LicenseService::validate();
        $_SESSION['_licenca'] = $status;
        if ($status['valida']) {
            $next($request);
            return;
        }

        $path = $request->path();
        $allowed = $request->method() === 'GET'
            && (in_array($path, self::ALLOWED, true) || str_starts_with($path, '/relatorios/exportar') || str_starts_with($path, '/licenciamento/'));
        $licenseAction = str_starts_with($path, '/licenciamento') || $path === '/logout';

        if ($allowed || $licenseAction) {
            $next($request);
            return;
        }

        http_response_code(403);
        View::render('errors/licenca', ['titulo' => 'Licença expirada', 'licenca' => $status], 'admin');
    }
}
