<?php

declare(strict_types=1);

namespace AAF\Http;

use RuntimeException;

/**
 * Router class implementation.
 */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    /**
     * Execute the get operation.
     *
     * @return mixed
     */
    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    /**
     * Execute the post operation.
     *
     * @return mixed
     */
    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    /**
     * Execute the add operation.
     *
     * @return mixed
     */
    public function add(string $method, string $path, callable $handler): void
    {
        $this->routes[strtoupper($method)][$path] = $handler;
    }

    /**
     * Execute the dispatch operation.
     *
     * @return mixed
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $handler = $this->routes[$method][$request->path()] ?? null;
        if ($handler === null && $method === 'HEAD') {
            $handler = $this->routes['GET'][$request->path()] ?? null;
        }
        if ($handler === null) {
            return (new Response())->json([
                'error' => 'Not Found',
                'status' => 404,
                'path' => $request->path(),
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
