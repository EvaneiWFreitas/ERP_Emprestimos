<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return rtrim((string) (defined('BASE_URL') ? BASE_URL : ''), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return base_url('public/assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('config')) {
    function config(string $chave, mixed $default = ''): mixed
    {
        static $cache = [];
        if (array_key_exists($chave, $cache)) {
            return $cache[$chave];
        }
        try {
            $row = Database::fetch('SELECT valor FROM configuracoes WHERE chave = ? LIMIT 1', [$chave]);
            $cache[$chave] = $row === null ? $default : ($row['valor'] ?? $default);
        } catch (Throwable $e) {
            $cache[$chave] = $default;
        }
        return $cache[$chave];
    }
}

if (!function_exists('config_set')) {
    function config_set(string $chave, string $valor, string $grupo = 'geral'): void
    {
        Database::query(
            'INSERT INTO configuracoes (chave, valor, grupo, updated_at, updated_by) VALUES (?, ?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = NOW(), updated_by = VALUES(updated_by)',
            [$chave, $valor, $grupo, Auth::id()]
        );
    }
}

if (!function_exists('money')) {
    function money(mixed $value): string
    {
        return 'R$ ' . number_format((float) $value, 2, ',', '.');
    }
}

if (!function_exists('decimal')) {
    function decimal(mixed $value, int $scale = 2): string
    {
        return number_format((float) $value, $scale, '.', '');
    }
}

if (!function_exists('data_br')) {
    function data_br(?string $date): string
    {
        if (!$date || $date === '0000-00-00') {
            return '-';
        }
        $timestamp = strtotime($date);
        return $timestamp ? date('d/m/Y', $timestamp) : '-';
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Auth::csrfToken()) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('set_old')) {
    function set_old(array $data): void
    {
        $_SESSION['_old'] = $data;
    }
}

if (!function_exists('clear_old')) {
    function clear_old(): void
    {
        unset($_SESSION['_old']);
    }
}

if (!function_exists('flash')) {
    function flash(string $mensagem, string $tipo = 'success'): void
    {
        $_SESSION['_flash'][] = ['mensagem' => $mensagem, 'tipo' => $tipo];
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): void
    {
        header('Location: ' . base_url($path));
        exit;
    }
}

if (!function_exists('can')) {
    function can(string $modulo, string $acao): bool
    {
        return Auth::can($modulo, $acao);
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower(trim($text))) ?? '';
        return trim($text, '-');
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('installed')) {
    function installed(): bool
    {
        return is_file(ROOT_PATH . '/.env') && is_file(ROOT_PATH . '/storage/installed.lock');
    }
}
