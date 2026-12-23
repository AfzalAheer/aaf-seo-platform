<?php

/**
 * core/Security/CsrfMiddleware.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

use AAF\Http\Request;
use AAF\Http\Response;

/**
 * CsrfMiddleware class implementation.
 */
final class CsrfMiddleware
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly SecurityManager $security)
    {
    }

    /**
     * Execute the __invoke operation.
     *
     * @return mixed
     */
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
