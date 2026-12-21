<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middlewares = []): void
    {
        $this->add('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, array $handler, array $middlewares = []): void
    {
        $this->add('POST', $path, $handler, $middlewares);
    }

    private function add(string $method, string $path, array $handler, array $middlewares): void
    {
        $this->routes[$method][$path] = [
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        $route = $this->routes[$method][$path] ?? null;
        if ($route === null) {
            Response::abort(404, 'Halaman atau endpoint tidak ditemukan.');
            return;
        }

        foreach ($route['middlewares'] as $middlewareSpec) {
            $parts = explode(':', $middlewareSpec, 2);
            $middlewareClass = $parts[0];
            $param = $parts[1] ?? null;

            $instance = new $middlewareClass();
            if (!$instance->handle($param)) {
                return;
            }
        }

        [$controllerClass, $action] = $route['handler'];
        $controller = new $controllerClass();
        $controller->$action();
    }
}
