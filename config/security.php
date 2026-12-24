<?php

declare(strict_types=1);

return [
    'session' => [
        'cookie_name' => 'aaf_session',
        'ttl' => 7200,
    ],
    'headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'nonce-%NONCE%'; style-src 'self' 'nonce-%NONCE%'; style-src-attr 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'",
    ],
];
