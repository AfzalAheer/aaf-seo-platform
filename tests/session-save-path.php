<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$php = PHP_BINARY;
$failures = [];
$passed = 0;

$check = static function (string $name, bool $ok, string $detail = '') use (&$failures, &$passed): void {
    if ($ok) {
        echo "PASS {$name}\n";
        $passed++;
        return;
    }
    echo "FAIL {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    $failures[] = $name;
};

$childCode = <<<'CHILD'
require %ROOT% . '/vendor/autoload.php';
putenv('SESSION_SAVE_PATH=' . ($argv[1] ?? ''));
$config = new AAF\Support\ConfigManager();
$config->loadDirectory(%ROOT% . '/config');
$request = new AAF\Http\Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/'], [], [], [], []);
try {
    (new AAF\Security\SecurityManager($config))->configureSecureSession($request);
    echo session_save_path();
    session_write_close();
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage());
    exit(3);
}
CHILD;
$childCode = str_replace('%ROOT%', var_export($root, true), $childCode);

$runChild = static function (string $savePath) use ($php, $childCode, $root): array {
    $pipes = [];
    $process = proc_open(
        [$php, '-r', $childCode, '--', $savePath],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $root
    );
    if (!is_resource($process)) {
        return [false, '', 'Unable to start isolated PHP session test process.', -1];
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $status = proc_close($process);
    return [$status === 0, trim((string) $stdout), trim((string) $stderr), $status];
};

$absolutePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aaf-session-absolute-' . bin2hex(random_bytes(5));
if (!mkdir($absolutePath, 0700, true) && !is_dir($absolutePath)) {
    fwrite(STDERR, "Unable to create absolute session-path fixture.\n");
    exit(1);
}
[$absoluteOk, $absoluteOutput, $absoluteError] = $runChild($absolutePath);
$check(
    'SESSION_SAVE_PATH accepts an absolute directory',
    $absoluteOk && $absoluteOutput === $absolutePath,
    $absoluteError !== '' ? $absoluteError : "Expected {$absolutePath}; received {$absoluteOutput}"
);
foreach (glob($absolutePath . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
    if (is_file($file)) unlink($file);
}
rmdir($absolutePath);

$relativeName = 'storage' . DIRECTORY_SEPARATOR . '.session-path-regression-' . bin2hex(random_bytes(5));
$relativePath = $root . DIRECTORY_SEPARATOR . $relativeName;
$storageRoot = $root . DIRECTORY_SEPARATOR . 'storage';
$storageCreated = false;
if (!is_dir($storageRoot)) $storageCreated = mkdir($storageRoot, 0700, true);
[$relativeOk, $relativeOutput, $relativeError] = $runChild($relativeName);
$check(
    'SESSION_SAVE_PATH resolves a relative directory inside the application root',
    $relativeOk && $relativeOutput === $relativePath,
    $relativeError !== '' ? $relativeError : "Expected {$relativePath}; received {$relativeOutput}"
);
if (is_dir($relativePath)) {
    foreach (glob($relativePath . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) unlink($file);
    }
    rmdir($relativePath);
}
if ($storageCreated && is_dir($storageRoot)) @rmdir($storageRoot);

$linkRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aaf-session-symlink-' . bin2hex(random_bytes(5));
$targetPath = $linkRoot . DIRECTORY_SEPARATOR . 'target';
$linkPath = $linkRoot . DIRECTORY_SEPARATOR . 'linked';
mkdir($targetPath, 0700, true);
if (@symlink($targetPath, $linkPath)) {
    [$linkOk, $linkOutput, $linkError, $linkStatus] = $runChild($linkPath);
    $check(
        'SESSION_SAVE_PATH rejects a symbolic-link directory',
        !$linkOk && $linkStatus === 3 && str_contains($linkError, 'Session storage must not be a symbolic link.'),
        $linkError !== '' ? $linkError : "Unexpected exit status {$linkStatus}; output: {$linkOutput}"
    );
    unlink($linkPath);
} else {
    echo "SKIP SESSION_SAVE_PATH symlink rejection (symlink creation unavailable)\n";
}
rmdir($targetPath);
rmdir($linkRoot);

echo "\nPassed: {$passed}\n";
if ($failures !== []) {
    fwrite(STDERR, 'Failed: ' . implode(', ', $failures) . "\n");
    exit(1);
}
