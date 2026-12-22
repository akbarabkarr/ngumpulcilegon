<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Router web dan API.
 *
 * Fitur:
 * - Method GET/POST/PUT/PATCH/DELETE.
 * - Parameter dinamis {id} / {slug}.
 * - Route group dengan prefix dan middleware.
 * - Middleware global dan per-route.
 * - Method spoofing via _method untuk form HTML.
 */
final class Router
{
    /** @var array<int, array<string, mixed>> */
    private array $routes = [];

    /** @var array<int, array<string, mixed>> */
    private array $groupStack = [];

    /** @var array<int, string|array<int, mixed>> */
    private array $globalMiddleware = [];

    public function addGlobalMiddleware(string|array $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<int, string|array<int, mixed>> $middleware
     */
    public function get(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('GET', $uri, $action, $middleware);
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<int, string|array<int, mixed>> $middleware
     */
    public function post(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('POST', $uri, $action, $middleware);
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<int, string|array<int, mixed>> $middleware
     */
    public function put(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('PUT', $uri, $action, $middleware);
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<int, string|array<int, mixed>> $middleware
     */
    public function patch(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('PATCH', $uri, $action, $middleware);
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<int, string|array<int, mixed>> $middleware
     */
    public function delete(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('DELETE', $uri, $action, $middleware);
    }

    /**
     * @param array{prefix?: string, middleware?: array<int, string|array<int, mixed>>} $attributes
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;

        try {
            $callback($this);
        } finally {
            array_pop($this->groupStack);
        }
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method;

        if ($method === 'POST') {
            $spoofed = strtoupper((string) $request->input('_method', ''));

            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $spoofed;
            }
        }

        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }

            $allowed[] = $route['method'];

            if ($route['method'] !== $method) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return $this->run($route, $request, $params);
        }

        if ($allowed !== []) {
            throw new HttpException(405);
        }

        throw new HttpException(404);
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<int, string|array<int, mixed>> $middleware
     */
    private function add(string $method, string $uri, callable|array $action, array $middleware): void
    {
        $prefix = '';
        $groupMiddleware = [];

        foreach ($this->groupStack as $group) {
            if (!empty($group['prefix'])) {
                $prefix .= '/' . trim((string) $group['prefix'], '/');
            }

            if (!empty($group['middleware'])) {
                $groupMiddleware = array_merge($groupMiddleware, (array) $group['middleware']);
            }
        }

        $uri = '/' . trim($prefix . '/' . trim($uri, '/'), '/');

        if ($uri === '') {
            $uri = '/';
        }

        $segments = $uri === '/' ? [] : explode('/', trim($uri, '/'));
        $regexParts = [];

        foreach ($segments as $segment) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $match) === 1) {
                $regexParts[] = '(?P<' . $match[1] . '>[^/]+)';
            } else {
                $regexParts[] = preg_quote($segment, '#');
            }
        }

        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'regex' => '#^/' . implode('/', $regexParts) . '$#',
            'action' => $action,
            'middleware' => array_merge($groupMiddleware, $middleware),
        ];
    }

    /**
     * @param array<string, mixed> $route
     * @param array<string, string> $params
     */
    private function run(array $route, Request $request, array $params): Response
    {
        $core = fn (Request $req): Response => $this->invoke($route['action'], $req, $params);

        $middleware = array_merge($this->globalMiddleware, $route['middleware']);

        $next = $core;

        foreach (array_reverse($middleware) as $entry) {
            $next = static function (Request $req) use ($entry, $next): Response {
                if (is_array($entry)) {
                    $class = (string) $entry[0];
                    $arguments = array_slice($entry, 1);
                    $instance = new $class(...$arguments);
                } else {
                    $instance = new $entry();
                }

                if (!$instance instanceof Middleware) {
                    throw new \RuntimeException('Middleware tidak valid: ' . (is_object($instance) ? $instance::class : (string) $entry));
                }

                return $instance->handle($req, $next);
            };
        }

        return $next($request);
    }

    /**
     * @param callable|array<int, string> $action
     * @param array<string, string> $params
     */
    private function invoke(callable|array $action, Request $request, array $params): Response
    {
        if (is_array($action)) {
            [$class, $method] = $action;

            if (!class_exists($class)) {
                throw new \RuntimeException('Controller tidak ditemukan: ' . $class);
            }

            $result = (new $class())->{$method}($request, ...$params);
        } else {
            $result = $action($request, ...$params);
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        if (is_string($result)) {
            return Response::html($result);
        }

        throw new \RuntimeException('Handler route harus mengembalikan Response, array, atau string.');
    }
}
