<?php

declare(strict_types=1);

namespace AAF\Http;

use RuntimeException;

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, callable $handler): void
    {
        $this->routes[strtoupper($method)][$path] = $handler;
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();
        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null && $method === 'HEAD') {
            $handler = $this->routes['GET'][$path] ?? null;
        }

        // Exact routes always win. Parameterized routes are checked only
        // after exact matches so existing static endpoints keep precedence.
        if ($handler === null) {
            $lookupMethod = $method === 'HEAD' ? 'GET' : $method;
            foreach ($this->routes[$lookupMethod] ?? [] as $route => $candidate) {
                if (!str_contains($route, '{')) {
                    continue;
                }
                $segments = explode('/', trim($route, '/'));
                $quotedSegments = [];
                foreach ($segments as $segment) {
                    $quotedSegments[] = preg_match('/^\{[a-zA-Z][a-zA-Z0-9_]*\}$/', $segment) === 1
                        ? '[^/]+'
                        : preg_quote($segment, '~');
                }
                $pattern = '~^/' . implode('/', $quotedSegments) . '$~D';
                if (preg_match($pattern, $path) === 1) {
                    $handler = $candidate;
                    break;
                }
            }
        }

        if ($handler === null) {
            return (new Response())->json([
                'error' => 'Not Found',
                'status' => 404,
                'path' => $path,
                'message' => 'The requested resource could not be found.',
            ], 404);
        }
        $result = $handler($request);
        if ($result instanceof Response) {
            return $result;
        }
        if (is_array($result)) {
            return (new Response())->json($result);
        }
        throw new RuntimeException('Route handler must return a Response or array');
    }
}
