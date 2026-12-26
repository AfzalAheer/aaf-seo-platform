<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$appUrl = (string) (getenv('APP_URL') ?: 'http://127.0.0.1:8080');
$statusPath = $root . '/.installation_status';
$previousStatus = is_file($statusPath) ? (string) file_get_contents($statusPath) : null;
if (file_put_contents($statusPath, 'installing' . PHP_EOL, LOCK_EX) === false) {
    throw new RuntimeException('Unable to prepare the pending-install marker fixture.');
}

try {
    $result = (new App\Services\PostInstallBootVerifier())->verifyApplication($root, $appUrl);
} finally {
    if ($previousStatus === null) {
        @unlink($statusPath);
    } else {
        file_put_contents($statusPath, $previousStatus, LOCK_EX);
    }
}

foreach ($result['checks'] as $check) {
    echo ($check['passed'] ? 'PASS ' : 'FAIL ')
        . $check['path'] . ' — HTTP ' . $check['status'] . ' — ' . $check['message'] . PHP_EOL;
}

if (!$result['success']) {
    fwrite(STDERR, $result['message'] . PHP_EOL);
    exit(1);
}

echo "Post-install internal application boot verification passed." . PHP_EOL;
