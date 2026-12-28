<?php

/**
 * core/Http/Request.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Http;

/**
 * Request class implementation.
 */
final class Request
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(
        private readonly array $server,
        private readonly array $query,
        private readonly array $body,
        private readonly array $cookies,
        private readonly array $files
    ) {
    }

    /**
     * Execute the fromGlobals operation.
     *
     * @return mixed
     */
    public static function fromGlobals(): self
    {
        $body = $_POST;
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains(strtolower($contentType), 'application/json')) {
            $json = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($json)) {
                $body = $json;
            }
        }
        return new self($_SERVER, $_GET, $body, $_COOKIE, $_FILES);
    }

    /**
     * Execute the method operation.
     *
     * @return mixed
     */
    public function method(): string
    {
        return strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    /**
     * Execute the path operation.
     *
     * @return string
     */
    public function path(): string
    {
        $uri = (string) ($this->server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';

        $scriptName = str_replace('\\', '/', (string) ($this->server['SCRIPT_NAME'] ?? ''));

        // Only strip a deployment prefix when SCRIPT_NAME identifies the
        // actual front controller. Built-in-server router scripts (for
        // example tests/php-server-router.php) are not URL base paths.
        if ($scriptName !== '' && basename($scriptName) === 'index.php') {
            $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
            if ($baseDir !== '' && $baseDir !== '.'
                && ($path === $baseDir || str_starts_with($path, $baseDir . '/'))) {
                $path = substr($path, strlen($baseDir));
            } elseif ($path === $scriptName) {
                $path = '/';
            }
        }

        if ($path === '' || $path === '/index.php') {
            return '/';
        }

        return '/' . ltrim($path, '/');
    }

    /**
     * Execute the query operation.
     *
     * @return mixed
     */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Execute the input operation.
     *
     * @return mixed
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    /**
     * Execute the header operation.
     *
     * @return mixed
     */
    public function header(string $name, mixed $default = null): mixed
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$normalized] ?? $default;
    }

    /**
     * Execute the cookie operation.
     *
     * @return mixed
     */
    public function cookie(string $name, mixed $default = null): mixed
    {
        return $this->cookies[$name] ?? $default;
    }

    /**
     * Return one uploaded file from the request.
     *
     * @return array<string,mixed>|null
     */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) ? $file : null;
    }

    /**
     * Execute the isHttps operation.
     *
     * @return mixed
     */
    public function isHttps(): bool
    {
        return (($this->server['HTTPS'] ?? '') !== '' && strtolower((string) $this->server['HTTPS']) !== 'off')
            || (int) ($this->server['SERVER_PORT'] ?? 0) === 443;
    }
}
