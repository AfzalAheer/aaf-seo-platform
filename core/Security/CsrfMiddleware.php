<?php

declare(strict_types=1);

namespace AAF\Security;

use AAF\Http\Request;
use AAF\Http\Response;

final class CsrfMiddleware
{
    public function __construct(private readonly SecurityManager $security)
    {
    }

    public function __invoke(Request $request, callable $next): Response
    {
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }
        $token = $request->header('X-CSRF-Token');
        if (!is_string($token)) {
            $token = $request->input('_csrf', '');
        }
        if (!is_string($token) || !$this->security->validateCsrf($token)) {
            return (new Response())->json(['error' => 'CSRF token validation failed'], 419);
        }
        return $next($request);
    }
}
