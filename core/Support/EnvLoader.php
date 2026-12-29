<?php

/**
 * core/Support/EnvLoader.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Support;

/**
 * EnvLoader class implementation.
 */
final class EnvLoader
{
    /**
     * Execute the load operation.
     *
     * @return mixed
     */
    public function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (strlen($value) >= 2 && $value[0] === '"' && $value[strlen($value) - 1] === '"') {
                // Installer-generated values use JSON string escaping so quotes,
                // backslashes and newlines cannot create additional .env entries.
                $decoded = json_decode($value, true);
                $value = is_string($decoded) ? $decoded : substr($value, 1, -1);
            } elseif (strlen($value) >= 2 && $value[0] === "'" && $value[strlen($value) - 1] === "'") {
                $value = substr($value, 1, -1);
            }
            // Explicit process environment values (for example, a deployment-specific
            // APP_URL supplied by PHP-FPM, a container or the test runner) must take
            // precedence over values in the dotenv file.
            $processValue = getenv($key);
            if ($processValue !== false) {
                $_ENV[$key] = $processValue;
                continue;
            }
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv($key . '=' . $value);
            }
        }
    }
}
