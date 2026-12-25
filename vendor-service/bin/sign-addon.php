#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Publisher-only AddonsAF package builder.
 * Never copy this script or its signing secret into buyer builds.
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}
if ($argc !== 3) {
    fwrite(STDERR, "Usage: AAF_ADDON_SIGNING_SECRET=<base64-secret-key> AAF_ADDON_KEY_ID=<key-id> php sign-addon.php <addon-directory> <output.zip>\n");
    exit(2);
}
if (!extension_loaded('sodium') || !class_exists(ZipArchive::class)) {
    throw new RuntimeException('Publisher signing requires PHP Sodium and ZIP extensions.');
}

$secretKey = base64_decode(getenv('AAF_ADDON_SIGNING_SECRET') ?: '', true);
if ($secretKey === false || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    throw new RuntimeException('AAF_ADDON_SIGNING_SECRET must be a base64-encoded Ed25519 secret key (64 bytes).');
}

$keyId = getenv('AAF_ADDON_KEY_ID') ?: 'legacy';
if (!preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/', $keyId)) {
    throw new RuntimeException('AAF_ADDON_KEY_ID must be a lowercase key identifier (1-64 characters).');
}

$source = realpath($argv[1]);
if ($source === false || !is_dir($source) || is_link($argv[1])) {
    throw new RuntimeException('Add-on source directory is missing or is a symlink.');
}
$sourcePrefix = rtrim($source, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
$manifestPath = $source . DIRECTORY_SEPARATOR . 'addon.json';
if (!is_file($manifestPath) || is_link($manifestPath)) {
    throw new RuntimeException('Source directory must contain a regular addon.json manifest.');
}
$manifest = json_decode((string) file_get_contents($manifestPath), true, 64, JSON_THROW_ON_ERROR);
if (!is_array($manifest)) {
    throw new RuntimeException('addon.json must contain a JSON object.');
}
unset($manifest['signature'], $manifest['signature_key_id'], $manifest['files']);

foreach (['slug', 'name', 'version', 'entry'] as $field) {
    if (!isset($manifest[$field]) || !is_string($manifest[$field]) || trim($manifest[$field]) === '') {
        throw new RuntimeException("Manifest field {$field} is required.");
    }
}
if (!preg_match('/^[a-z0-9-]+$/', $manifest['slug'])) {
    throw new RuntimeException('Manifest slug must contain lowercase letters, digits, and hyphens only.');
}
$entry = str_replace(chr(92), '/', $manifest['entry']);
if (str_starts_with($entry, '/') || preg_match('/^[A-Za-z]:/', $entry)
    || str_contains($entry, "\0") || preg_match('~(^|/)[.][.](/|$)~', $entry)
    || in_array('.', explode('/', $entry), true) || str_ends_with($entry, '/')) {
    throw new RuntimeException('Manifest entry path is unsafe.');
}

$outputParent = realpath(dirname($argv[2]));
if ($outputParent === false || !is_dir($outputParent)) {
    throw new RuntimeException('Output parent directory must already exist.');
}
$outputFinal = $outputParent . DIRECTORY_SEPARATOR . basename($argv[2]);
if (str_starts_with($outputFinal, $sourcePrefix)) {
    throw new RuntimeException('Output ZIP must be outside the add-on source directory.');
}
$tempOutput = $outputFinal . '.tmp-' . bin2hex(random_bytes(6));

$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($iterator as $item) {
    // Inspect directories too: LEAVES_ONLY may hide a symlinked directory.
    if ($item->isLink()) {
        throw new RuntimeException('Symlinks are not allowed in publisher add-on packages.');
    }
    if ($item->isDir()) {
        continue;
    }
    if (!$item->isFile()) {
        throw new RuntimeException('Only regular files and directories are allowed in publisher add-on packages.');
    }
    $absolute = $item->getPathname();
    $relative = str_replace(chr(92), '/', substr($absolute, strlen($sourcePrefix)));
    if ($relative === 'addon.json' || in_array($relative, ['.active', '.disabled'], true)) {
        continue;
    }
    if ($relative === '' || str_starts_with($relative, '/') || preg_match('~(^|/)[.][.](/|$)~', $relative)
        || str_contains($relative, "\0")) {
        throw new RuntimeException('Unsafe file path in add-on source.');
    }
    $files[$relative] = hash_file('sha256', $absolute);
}
ksort($files, SORT_STRING);
if ($files === [] || !isset($files[$entry])) {
    throw new RuntimeException('The manifest entry must exist in the signed package file set.');
}
$manifest['files'] = $files;
$manifest['signature_key_id'] = $keyId;

$normalize = static function (array $value) use (&$normalize): array {
    foreach ($value as &$item) {
        if (is_array($item)) {
            $item = $normalize($item);
        }
    }
    unset($item);
    if (!array_is_list($value)) {
        ksort($value, SORT_STRING);
    }
    return $value;
};
$canonical = json_encode(
    $normalize($manifest),
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
);
$manifest['signature'] = base64_encode(sodium_crypto_sign_detached($canonical, $secretKey));
$publicKey = sodium_crypto_sign_publickey_from_secretkey($secretKey);
if (!sodium_crypto_sign_verify_detached(base64_decode($manifest['signature'], true), $canonical, $publicKey)) {
    throw new RuntimeException('Internal signature self-check failed.');
}

$zip = new ZipArchive();
if ($zip->open($tempOutput, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    throw new RuntimeException('Unable to create temporary add-on archive.');
}
try {
    foreach (array_keys($files) as $relative) {
        $absolute = $source . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!$zip->addFile($absolute, $relative)) {
            throw new RuntimeException('Unable to add package file: ' . $relative);
        }
    }
    if (!$zip->addFromString('addon.json', json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))) {
        throw new RuntimeException('Unable to add signed addon.json manifest.');
    }
    if (!$zip->close()) {
        throw new RuntimeException('Unable to finalize add-on archive.');
    }
} catch (Throwable $exception) {
    $zip->close();
    @unlink($tempOutput);
    throw $exception;
}
chmod($tempOutput, 0600);
if (!rename($tempOutput, $outputFinal)) {
    @unlink($tempOutput);
    throw new RuntimeException('Unable to atomically publish the signed add-on ZIP.');
}
printf(
    "Signed AddonsAF package created.\nSlug: %s\nFiles: %d\nSHA-256: %s\nOutput: %s\n",
    $manifest['slug'],
    count($files),
    hash_file('sha256', $outputFinal),
    $outputFinal
);
