<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

final class AuthMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        if (!Auth::check()) {
            flash('Faça login para acessar o painel.', 'warning');
            header('Location: ' . base_url('/login'));
            exit;
        }
        $next($request);
    }
}
