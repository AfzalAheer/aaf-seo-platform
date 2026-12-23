<?php

declare(strict_types=1);

namespace AAF\Http;

/**
 * MiddlewarePipeline class implementation.
 */
final class MiddlewarePipeline
{
    /** @var callable[] */
    private array $middleware = [];

    /**
     * Execute the use operation.
     *
     * @return mixed
     */
    public function use(callable $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    /**
     * Execute the run operation.
     *
     * @return mixed
     */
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
