<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$appUrl = (string) (getenv('APP_URL') ?: 'http://127.0.0.1:8080');
$result = (new App\\Services\\PostInstallBootVerifier())->verifyApplication($root, $appUrl);

foreach ($result['checks'] as $check) {
    echo ($check['passed'] ? 'PASS ' : 'FAIL ')
        . $check['path'] . ' — HTTP ' . $check['status'] . ' — ' . $check['message'] . PHP_EOL;
}

if (!$result['success']) {
    fwrite(STDERR, $result['message'] . PHP_EOL);
    exit(1);
}

echo "Post-install internal application boot verification passed." . PHP_EOL;
