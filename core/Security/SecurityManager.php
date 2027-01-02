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
        // A fresh nonce allows only the trusted inline admin style/script blocks
        // rendered by the application while keeping the Content Security Policy strict.
        $cspNonce = base64_encode(random_bytes(18));
        $_SERVER['AAF_CSP_NONCE'] = $cspNonce;

        $requestPath = rtrim($request->path(), '/');
        $richEditorRoutes = ['/admin/tools/edit', '/admin/tools/manage', '/admin/blog'];
        $isRichEditorRoute = in_array($requestPath, $richEditorRoutes, true)
            || str_starts_with($requestPath, '/admin/blog/');
        // /theme-preview sets its own narrowly scoped same-origin framing policy in the route.
        // Do not emit the global DENY / frame-ancestors none headers on that one endpoint.
        $isThemePreviewRoute = $requestPath === '/theme-preview';

        foreach ((array) $this->config->get('security.headers', []) as $name => $value) {
            if ($isThemePreviewRoute && in_array(strtolower((string) $name), ['x-frame-options', 'content-security-policy'], true)) {
                continue;
            }
            if (strcasecmp((string) $name, 'Content-Security-Policy') === 0 && is_string($value)) {
                $value = str_replace('%NONCE%', $cspNonce, $value);
                if ($isRichEditorRoute) {
                    // Keep style elements protected by the per-response nonce.
                    // SunEditor uses inline style attributes for live layout and blob
                    // image previews; style-src-attr is the narrowly scoped CSP
                    // directive for those attributes and does not authorize <style> blocks.
                    $value = preg_replace_callback(
                        '/(?<![a-z-])img-src\\s+([^;]+)/',
                        static function (array $matches): string {
                            $sources = preg_split('/\\s+/', trim($matches[1])) ?: [];
                            if (!in_array('blob:', $sources, true)) {
                                $sources[] = 'blob:';
                            }
                            return 'img-src ' . implode(' ', $sources);
                        },
                        $value
                    ) ?? $value;
                }
            }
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
        $configuredSavePath = (string) (getenv('SESSION_SAVE_PATH') ?: 'storage/sessions');
        $isAbsoluteSavePath = str_starts_with($configuredSavePath, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $configuredSavePath) === 1;
        $savePath = $isAbsoluteSavePath
            ? $configuredSavePath
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $configuredSavePath;
        if (is_link($savePath)) {
            throw new \RuntimeException('Session storage must not be a symbolic link.');
        }
        if (!is_dir($savePath) && !mkdir($savePath, 0700, true) && !is_dir($savePath)) {
            throw new \RuntimeException('Unable to create secure session storage.');
        }
        @chmod($savePath, 0700);
        session_save_path($savePath);

        $ttl = max(300, (int) $this->config->get('security.session.ttl', 7200));
        $secureCookie = $request->isHttps();
        $cookieName = (string) $this->config->get('security.session.cookie_name', 'aaf_session');
        session_name($cookieName);
        session_set_cookie_params([
            'lifetime' => $ttl,
            'path' => '/',
            'domain' => '',
            'secure' => $secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.use_cookies', '1');
        ini_set('session.cookie_secure', $secureCookie ? '1' : '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.gc_maxlifetime', (string) $ttl);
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
     * @return string
     */
    public function hashPassword(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            $hash = password_hash($password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 1,
            ]);
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, [
                'cost' => 12,
            ]);
        }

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
