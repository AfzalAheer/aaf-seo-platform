<?php

/**
 * addons/sample-seo-audit-pro/routes.php component for the AAF platform.
 */

declare(strict_types=1);

return [
    '/addons/sample-seo-audit-pro/status' => static fn(): array => [
        'addon' => 'sample-seo-audit-pro',
        'status' => 'active',
    ],
];
