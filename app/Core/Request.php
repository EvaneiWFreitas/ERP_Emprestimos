<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $path;
    private string $method;
    /** @var array<string,mixed> */
    private array $params = [];
    /** @var array<string,mixed> */
    private array $body;

    public function __construct(string $path = '', ?string $method = null)
    {
        $this->path = '/' . trim($path, '/');
        $this->path = $this->path === '/' ? '/' : rtrim($this->path, '/');
        $this->method = strtoupper($method ?? $_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->body = $_POST;

        if (str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            $decoded = json_decode(file_get_contents('php://input') ?: '', true);
            if (is_array($decoded)) {
                $this->body = $decoded;
            }
        } elseif ($this->method === 'PUT' || $this->method === 'PATCH') {
            parse_str(file_get_contents('php://input') ?: '', $parsed);
            $this->body = $parsed;
        }
    }

    public static function capture(): self
    {
        $route = $_GET['r'] ?? '';
        if ($route === '' && isset($_SERVER['REQUEST_URI'])) {
            $uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
            $base = dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
            $base = rtrim(str_replace('\\', '/', $base), '/');
            if ($base !== '' && str_starts_with($uriPath, $base . '/')) {
                $uriPath = substr($uriPath, strlen($base));
            } elseif ($base !== '' && $uriPath === $base) {
                $uriPath = '/';
            }
            $route = ltrim($uriPath, '/');
        }
        return new self((string) $route);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function segment(int $index): ?string
    {
        $parts = explode('/', trim($this->path, '/'));
        return $parts[$index] ?? null;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $_GET[$key] ?? $default;
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        return array_merge($_GET, $this->body);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body) || array_key_exists($key, $_GET);
    }

    public function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    public function setParam(string $key, mixed $value): void
    {
        $this->params[$key] = $value;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function wantsJson(): bool
    {
        return str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
    }

    public function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
    }
}
