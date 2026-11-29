<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'admin'): void
    {
        $data['titulo'] ??= (string) config('site_titulo', 'ERP Empréstimos');
        $data['flash'] = self::flash();
        $content = self::renderTemplate($template, $data);

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $data['conteudo'] = $content;
        echo self::renderTemplate('layouts/' . $layout, $data);
    }

    public static function renderTemplate(string $template, array $data = []): string
    {
        $file = ROOT_PATH . '/app/Views/' . str_replace('..', '', $template) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View não encontrada: {$template}");
        }

        $data = array_merge([
            'flash' => [],
            'usuario' => Auth::user(),
            'baseUrl' => base_url(),
        ], $data);

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    /** @return array<int,array{tipo:string,mensagem:string}> */
    public static function flash(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($messages) ? $messages : [];
    }
}
