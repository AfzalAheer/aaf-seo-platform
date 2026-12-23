<?php

declare(strict_types=1);

namespace AAF\Http;

final class MiddlewarePipeline
{
    /** @var callable[] */
    private array $middleware = [];

    public function use(callable $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function run(Request $request, callable $destination): Response
    {
        $pipeline = $destination;
        foreach (array_reverse($this->middleware) as $middleware) {
            $next = $pipeline;
            $pipeline = static fn(Request $request): Response => $middleware($request, $next);
        }
        return $pipeline($request);
    }
}
