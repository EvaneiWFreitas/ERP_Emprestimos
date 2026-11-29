<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;

final class PermissionMiddleware
{
    public function __construct(private string $modulo, private string $acao)
    {
    }

    public function handle(Request $request, callable $next): void
    {
        if (!Auth::can($this->modulo, $this->acao)) {
            http_response_code(403);
            View::render('errors/403', ['titulo' => 'Acesso negado']);
            return;
        }
        $next($request);
    }
}
