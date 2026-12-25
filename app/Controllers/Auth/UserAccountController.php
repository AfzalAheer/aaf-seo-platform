<?php

/**
 * app/Controllers/Auth/UserAccountController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Auth;

use AAF\Database\Connection;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\SessionManager;
use AAF\Security\RateLimiter;
use AAF\Security\TwoFactorManager;

/**
 * UserAccountController class implementation.
 */
final class UserAccountController
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly SessionManager $sessions,
        private readonly TwoFactorManager $twoFactor,
        private readonly RateLimiter $rateLimiter
    ) {
    }

    /**
     * Execute the profile operation.
     *
     * @return mixed
     */
    public function profile(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        $statement = $this->connection->getPdo()->prepare('SELECT id, name, email, avatar, email_verified_at, status, two_factor_enabled FROM users WHERE id = ?');
        $statement->execute([$userId]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        return is_array($user) ? (new Response())->json(['user' => $user]) : (new Response())->json(['error' => 'Not Found'], 404);
    }

    /**
     * Execute the updateProfile operation.
     *
     * @return mixed
     */
    public function updateProfile(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        $name = trim((string) $request->input('name', ''));
        if ($name === '' || strlen($name) > 150) {
            return (new Response())->json(['error' => 'Invalid name'], 422);
        }
        $statement = $this->connection->getPdo()->prepare('UPDATE users SET name = ? WHERE id = ?');
        $statement->execute([$name, $userId]);
        return (new Response())->json(['status' => 'updated']);
    }

    /**
     * Execute the sessions operation.
     *
     * @return mixed
     */
    public function sessions(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        return (new Response())->json(['sessions' => $this->sessions->activeSessions($userId)]);
    }

    /**
     * Execute the revokeSession operation.
     *
     * @return mixed
     */
    public function revokeSession(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        $sessionId = (int) $request->input('session_id', 0);
        if ($sessionId < 1) {
            return (new Response())->json(['error' => 'Invalid session'], 422);
        }
        $this->sessions->revoke($userId, $sessionId);
        return (new Response())->json(['status' => 'revoked']);
    }

    /**
     * Execute the beginTwoFactor operation.
     *
     * @return mixed
     */
    public function beginTwoFactor(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        $encryptionKey = (string) (getenv('AAF_2FA_ENCRYPTION_KEY') ?: '');
        if (strlen($encryptionKey) < 32 || !function_exists('sodium_crypto_secretbox')) {
            return (new Response())->json(['error' => 'Configure a 32-character AAF_2FA_ENCRYPTION_KEY and sodium before enabling 2FA'], 503);
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->rateLimiter->allow('2fa-setup:' . $userId . ':' . $ip, 3, 900)) {
            return (new Response())->json(['error' => 'Too many setup attempts'], 429);
        }
        $statement = $this->connection->getPdo()->prepare('SELECT email, password_hash, two_factor_enabled FROM users WHERE id = ? LIMIT 1');
        $statement->execute([$userId]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || (int) $user['two_factor_enabled'] === 1) {
            return (new Response())->json(['error' => 'Two-factor authentication is already enabled or account is unavailable'], 409);
        }
        if (!password_verify((string) $request->input('password', ''), (string) $user['password_hash'])) {
            return (new Response())->json(['error' => 'Current password is incorrect'], 403);
        }
        $secret = $this->twoFactor->generateSecret();
        $_SESSION['aaf_pending_2fa_secret'] = $secret;
        $_SESSION['aaf_pending_2fa_started_at'] = time();
        $label = rawurlencode('AAF:' . (string) $user['email']);
        $uri = 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=AAF&algorithm=SHA1&digits=6&period=30';
        return (new Response())->json(['secret' => $secret, 'otpauth_uri' => $uri]);
    }

    /**
     * Execute the confirmTwoFactor operation.
     *
     * @return mixed
     */
    public function confirmTwoFactor(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $secret = (string) ($_SESSION['aaf_pending_2fa_secret'] ?? '');
        $startedAt = (int) ($_SESSION['aaf_pending_2fa_started_at'] ?? 0);
        if ($userId < 1 || $secret === '' || $startedAt < 1 || time() - $startedAt > 600) {
            unset($_SESSION['aaf_pending_2fa_secret'], $_SESSION['aaf_pending_2fa_started_at']);
            return (new Response())->json(['error' => 'Unauthenticated or setup expired; start again'], 401);
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!$this->rateLimiter->allow('2fa-confirm:' . $userId . ':' . $ip, 5, 900)) {
            return (new Response())->json(['error' => 'Too many verification attempts'], 429);
        }
        if (!$this->twoFactor->verify($secret, (string) $request->input('code', ''))) {
            return (new Response())->json(['error' => 'Invalid verification code'], 422);
        }
        $encryptionKey = (string) (getenv('AAF_2FA_ENCRYPTION_KEY') ?: '');
        try {
            $encryptedSecret = $this->twoFactor->encryptSecret($secret, $encryptionKey);
        } catch (\Throwable) {
            return (new Response())->json(['error' => 'Two-factor encryption is not configured securely'], 503);
        }
        $codes = $this->twoFactor->generateRecoveryCodes();
        $hashes = array_map(
            static fn(string $code): string => password_hash($code, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT),
            $codes
        );
        $statement = $this->connection->getPdo()->prepare('UPDATE users SET two_factor_secret = ?, two_factor_enabled = 1, two_factor_recovery_codes = ? WHERE id = ?');
        $statement->execute([$encryptedSecret, json_encode($hashes, JSON_THROW_ON_ERROR), $userId]);

        $oldSessionId = session_id();
        $this->sessions->revokeCurrent($userId, $oldSessionId);
        if (!session_regenerate_id(true)) {
            return (new Response())->json(['error' => 'Session rotation failed. Sign in again.'], 503);
        }
        try {
            $this->sessions->track(
                $userId,
                session_id(),
                (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device'), 0, 255)
            );
        } catch (\Throwable $exception) {
            error_log('[AAF 2FA] Session tracking failed after setup: ' . $exception->getMessage());
            return (new Response())->json(['error' => 'Two-factor authentication is enabled. Please sign in again.'], 503);
        }
        $_SESSION['_aaf_csrf'] = bin2hex(random_bytes(32));
        unset($_SESSION['aaf_pending_2fa_secret'], $_SESSION['aaf_pending_2fa_started_at']);
        return (new Response())->json(['status' => 'enabled', 'recovery_codes' => $codes]);
    }
}
