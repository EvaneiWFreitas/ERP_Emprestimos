<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string,array<int,array{pattern:string,regex:string,handler:mixed,middlewares:array<int,string>,name:?string}>> */
    private array $routes = [];

    public function get(string $pattern, mixed $handler, array $middlewares = [], ?string $name = null): void
    {
        $this->add('GET', $pattern, $handler, $middlewares, $name);
    }

    public function post(string $pattern, mixed $handler, array $middlewares = [], ?string $name = null): void
    {
        $this->add('POST', $pattern, $handler, $middlewares, $name);
    }

    private function add(string $method, string $pattern, mixed $handler, array $middlewares, ?string $name): void
    {
        $names = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function (array $m) use (&$names): string {
            $names[] = $m[1];
            return '(?P<' . $m[1] . '>[^/]+)';
        }, $pattern);
        $this->routes[$method][] = [
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '$#u',
            'handler' => $handler,
            'middlewares' => $middlewares,
            'name' => $name,
        ];
    }

    public function dispatch(Request $request): void
    {
        $found = false;
        foreach ($this->routes[$request->method()] ?? [] as $route) {
            if (!preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }
            $found = true;
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $request->setParam($key, rawurldecode($value));
                }
            }

            $handler = $route['handler'];
            $pipeline = function (Request $req) use ($handler): void {
                $this->invoke($handler, $req);
            };
            foreach (array_reverse($route['middlewares']) as $middlewareSpec) {
                $middlewareClass = is_array($middlewareSpec) ? array_shift($middlewareSpec) : $middlewareSpec;
                $middleware = new $middlewareClass(...(is_array($middlewareSpec) ? $middlewareSpec : []));
                $pipeline = fn(Request $req) => $middleware->handle($req, $pipeline);
            }

            $this->invoke($pipeline, $request);
            return;
        }

        if (!$found) {
            http_response_code(404);
            if ($request->wantsJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['erro' => 'Rota não encontrada']);
                return;
            }
            View::render('errors/404', ['titulo' => 'Página não encontrada'], 'admin');
        }
    }

    private function invoke(mixed $handler, Request $request): void
    {
        if (is_array($handler) && count($handler) === 2 && is_string($handler[0]) && is_string($handler[1])) {
            $class = $handler[0];
            $controller = new $class();
            $method = $handler[1];
            $controller->{$method}($request);
            return;
        }
        $handler($request);
    }
}
