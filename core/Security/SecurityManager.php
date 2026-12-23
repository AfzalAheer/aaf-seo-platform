<?php

/**
 * core/Security/SecurityManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

use AAF\Http\Request;
use AAF\Support\ConfigManager;

/**
 * SecurityManager class implementation.
 */
final class SecurityManager
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly ConfigManager $config)
    {
    }

    /**
     * Execute the applyHttpHeaders operation.
     *
     * @return mixed
     */
    public function applyHttpHeaders(Request $request): void
    {
        foreach ((array) $this->config->get('security.headers', []) as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($request->isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    /**
     * Execute the configureSecureSession operation.
     *
     * @return mixed
     */
    public function configureSecureSession(Request $request): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $savePath = dirname(__DIR__, 2) . '/' . (getenv('SESSION_SAVE_PATH') ?: 'storage/sessions');
        if (is_dir($savePath)) {
            session_save_path($savePath);
        }
        $cookieName = (string) $this->config->get('security.session.cookie_name', 'aaf_session');
        session_name($cookieName);
        session_set_cookie_params([
            'lifetime' => (int) $this->config->get('security.session.ttl', 7200),
            'path' => '/',
            'domain' => '',
            'secure' => $request->isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_start();
    }

    /**
     * Execute the csrfToken operation.
     *
     * @return mixed
     */
    public function csrfToken(): string
    {
        if (empty($_SESSION['_aaf_csrf']) || !is_string($_SESSION['_aaf_csrf'])) {
            $_SESSION['_aaf_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_aaf_csrf'];
    }

    /**
     * Execute the validateCsrf operation.
     *
     * @return mixed
     */
    public function validateCsrf(string $token): bool
    {
        $stored = is_string($_SESSION['_aaf_csrf'] ?? null) ? $_SESSION['_aaf_csrf'] : '';
        return $stored !== '' && hash_equals($stored, $token);
    }

    /**
     * Execute the escape operation.
     *
     * @return mixed
     */
    public function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Execute the hashPassword operation.
     *
     * @return mixed
     */
    public function hashPassword(string $password): string
    {
        $hash = password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 1,
        ]);
        if (!is_string($hash)) {
            throw new \RuntimeException('Password hashing failed');
        }
        return $hash;
    }

    /**
     * Execute the verifyPassword operation.
     *
     * @return mixed
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
