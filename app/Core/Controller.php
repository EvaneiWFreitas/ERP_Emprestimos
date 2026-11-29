<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $template, array $data = [], string $layout = 'admin'): void
    {
        View::render($template, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . (str_starts_with($path, 'http') ? $path : base_url($path)));
        exit;
    }

    protected function flash(string $mensagem, string $tipo = 'success'): void
    {
        $_SESSION['_flash'][] = ['mensagem' => $mensagem, 'tipo' => $tipo];
    }

    protected function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? base_url('/');
        header('Location: ' . $referer);
        exit;
    }

    protected function validateCsrf(Request $request): bool
    {
        $token = (string) $request->input('_csrf', '');
        $header = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return Auth::verifyCsrf($token !== '' ? $token : $header);
    }

    protected function denyIfMissing(string $modulo, string $acao): void
    {
        if (!Auth::can($modulo, $acao)) {
            http_response_code(403);
            $this->view('errors/403', ['titulo' => 'Acesso negado']);
            exit;
        }
    }
}
