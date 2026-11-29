<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;

final class CsrfMiddleware
{
    public function handle(Request $request, callable $next): void
    {
        if ($request->method() === 'POST' && !$request->wantsJson()) {
            $token = (string) $request->input('_csrf', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
            if (!Auth::verifyCsrf($token)) {
                http_response_code(419);
                View::render('errors/419', ['titulo' => 'Sessão expirada'], 'admin');
                return;
            }
        }
        $next($request);
    }
}
