<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;

final class GenericPermissionMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        $definitions = require ROOT_PATH . 'config/resources.php';
        $definition = $definitions[(string) $request->param('recurso', '')] ?? null;
        $acao = 'ver';
        $path = $request->path();
        if (str_ends_with($path, '/novo')) {
            $acao = 'criar';
        } elseif (str_ends_with($path, '/editar')) {
            $acao = 'editar';
        } elseif (str_ends_with($path, '/salvar')) {
            $acao = (int) ($request->param('id', $request->input('id', 0))) > 0 ? 'editar' : 'criar';
        } elseif (str_ends_with($path, '/excluir')) {
            $acao = 'excluir';
        }

        if ($definition === null || !Auth::can((string) $definition['modulo'], $acao)) {
            http_response_code(403);
            View::render('errors/403', ['titulo' => 'Acesso negado']);
            return;
        }
        $next($request);
    }
}
