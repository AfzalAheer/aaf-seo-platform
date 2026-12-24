<?php

declare(strict_types=1);

return [
    'name' => getenv('APP_NAME') ?: 'AAF SEO Platform',
    'version' => '0.5.0',
    'env' => getenv('APP_ENV') ?: 'local',
    'debug' => filter_var(getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN),
    'url' => getenv('APP_URL') ?: 'http://localhost',
];
