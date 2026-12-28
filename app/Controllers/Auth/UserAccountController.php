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

    /** Accept a self-service customer profile avatar upload. */
    public function uploadAvatar(Request $request): Response
    {
        $csrfToken = (string) $request->input('_csrf', '');
        $storedCsrfToken = is_string($_SESSION['_aaf_csrf'] ?? null) ? $_SESSION['_aaf_csrf'] : '';
        if ($storedCsrfToken === '' || !hash_equals($storedCsrfToken, $csrfToken)) {
            return (new Response())->json(['error' => 'Your session token expired. Refresh the page and try again.'], 403);
        }
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) return (new Response())->json(['error' => 'Unauthenticated'], 401);

        $file = $_FILES['avatar'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || (int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 2 * 1024 * 1024
            || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return (new Response())->json(['error' => 'Choose an image up to 2 MB.'], 422);
        }
        $info = @getimagesize((string) $file['tmp_name']);
        if (!is_array($info) || !isset($info['mime'], $info[0], $info[1])
            || (int) $info[0] < 1 || (int) $info[1] < 1
            || (int) $info[0] > 4096 || (int) $info[1] > 4096
            || (int) $info[0] * (int) $info[1] > 4_000_000
            || !in_array((string) $info['mime'], ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)
            || !function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
            return (new Response())->json(['error' => 'Unsupported or invalid image.'], 422);
        }
        $bytes = @file_get_contents((string) $file['tmp_name']);
        $image = is_string($bytes) ? @imagecreatefromstring($bytes) : false;
        if (!$image instanceof \GdImage) return (new Response())->json(['error' => 'Image could not be decoded.'], 422);

        $publicPath = dirname(__DIR__, 3) . '/public';
        $publicRoot = realpath($publicPath);
        if ($publicRoot === false || is_link($publicPath)) {
            imagedestroy($image);
            return (new Response())->json(['error' => 'Avatar storage unavailable.'], 503);
        }
        $uploads = $publicRoot . '/uploads';
        $directory = $uploads . '/user-avatars';
        foreach ([$uploads, $directory] as $path) {
            if (is_link($path) || (!is_dir($path) && !@mkdir($path, 0750) && !is_dir($path))) {
                imagedestroy($image);
                return (new Response())->json(['error' => 'Avatar storage unavailable.'], 503);
            }
            if (realpath($path) !== $path || is_link($path)) {
                imagedestroy($image);
                return (new Response())->json(['error' => 'Avatar storage path is not trusted.'], 503);
            }
        }
        try {
            $filename = bin2hex(random_bytes(20)) . '.webp';
        } catch (\Throwable) {
            imagedestroy($image);
            return (new Response())->json(['error' => 'Unable to prepare image.'], 503);
        }
        $destination = $directory . '/' . $filename;
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 512 / max($width, $height));
        if ($scale < 1) {
            $newWidth = max(1, (int) round($width * $scale));
            $newHeight = max(1, (int) round($height * $scale));
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }
        $written = @imagewebp($image, $destination, 82);
        imagedestroy($image);
        if (!$written || !is_file($destination) || is_link($destination)) {
            @unlink($destination);
            return (new Response())->json(['error' => 'Image processing failed.'], 503);
        }

        $pdo = $this->connection->getPdo();
        try {
            $old = $pdo->prepare('SELECT avatar FROM users WHERE id = ? AND status = ? LIMIT 1');
            $old->execute([$userId, 'active']);
            $oldAvatar = (string) ($old->fetchColumn() ?: '');
            $pdo->beginTransaction();
            $update = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ? AND status = ?');
            $update->execute(['/uploads/user-avatars/' . $filename, $userId, 'active']);
            if ($update->rowCount() !== 1) throw new \RuntimeException('Avatar update did not affect exactly one active account.');
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (is_file($destination) && !is_link($destination)) @unlink($destination);
            error_log('[AAF customer profile] Avatar update failed: ' . $exception->getMessage());
            return (new Response())->json(['error' => 'Unable to save avatar.'], 503);
        }
        if (preg_match('~^/uploads/user-avatars/([a-f0-9]{40})\\.webp$~', $oldAvatar, $match)) {
            $oldFile = $directory . '/' . $match[1] . '.webp';
            if (is_file($oldFile) && !is_link($oldFile)) @unlink($oldFile);
        }
        return (new Response())->json(['status' => 'updated', 'avatar' => '/uploads/user-avatars/' . $filename]);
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
    public function disableTwoFactor(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        if (!$this->rateLimiter->allow('2fa-disable:' . $userId . ':' . $ip, 3, 900)) {
            return (new Response())->json(['error' => 'Too many attempts'], 429);
        }
        $statement = $this->connection->getPdo()->prepare(
            'SELECT password_hash, two_factor_secret, two_factor_recovery_codes, two_factor_enabled FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute([$userId]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || (int) $user['two_factor_enabled'] !== 1) {
            return (new Response())->json(['error' => 'Two-factor authentication is not enabled'], 409);
        }
        if (!password_verify((string) $request->input('password', ''), (string) $user['password_hash'])) {
            return (new Response())->json(['error' => 'Current password is incorrect'], 403);
        }
        $code = strtoupper(trim((string) $request->input('code', '')));
        $secret = $this->twoFactor->decryptSecret(
            (string) $user['two_factor_secret'],
            (string) (getenv('AAF_2FA_ENCRYPTION_KEY') ?: '')
        );
        $validCode = $secret !== null && $this->twoFactor->verify($secret, $code);
        if (!$validCode && !$this->consumeRecoveryCode($userId, $code)) {
            return (new Response())->json(['error' => 'Invalid authenticator or recovery code'], 422);
        }

        $this->connection->getPdo()->prepare(
            'UPDATE users SET two_factor_secret = NULL, two_factor_enabled = 0, two_factor_recovery_codes = NULL WHERE id = ?'
        )->execute([$userId]);
        if (!$this->rotateAllSessions($userId)) {
            return (new Response())->json(['error' => 'Two-factor authentication was disabled. Sign in again.'], 503);
        }
        return (new Response())->json(['status' => 'disabled']);
    }

    public function regenerateRecoveryCodes(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        if (!$this->rateLimiter->allow('2fa-recovery-regenerate:' . $userId . ':' . $ip, 3, 900)) {
            return (new Response())->json(['error' => 'Too many attempts'], 429);
        }
        $statement = $this->connection->getPdo()->prepare(
            'SELECT password_hash, two_factor_secret, two_factor_enabled FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute([$userId]);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        if (!is_array($user) || (int) $user['two_factor_enabled'] !== 1) {
            return (new Response())->json(['error' => 'Two-factor authentication is not enabled'], 409);
        }
        if (!password_verify((string) $request->input('password', ''), (string) $user['password_hash'])) {
            return (new Response())->json(['error' => 'Current password is incorrect'], 403);
        }
        $secret = $this->twoFactor->decryptSecret(
            (string) $user['two_factor_secret'],
            (string) (getenv('AAF_2FA_ENCRYPTION_KEY') ?: '')
        );
        if ($secret === null || !$this->twoFactor->verify($secret, (string) $request->input('code', ''))) {
            return (new Response())->json(['error' => 'Invalid authenticator code'], 422);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $hashes = array_map(static fn(string $code): string => password_hash($code, $algorithm), $codes);
        $this->connection->getPdo()->prepare('UPDATE users SET two_factor_recovery_codes = ? WHERE id = ?')
            ->execute([json_encode($hashes, JSON_THROW_ON_ERROR), $userId]);
        if (!$this->rotateAllSessions($userId)) {
            return (new Response())->json(['error' => 'Recovery codes were rotated. Sign in again.'], 503);
        }
        return (new Response())->json(['status' => 'rotated', 'recovery_codes' => $codes]);
    }

    private function consumeRecoveryCode(int $userId, string $code): bool
    {
        if ($code === '') {
            return false;
        }
        $pdo = $this->connection->getPdo();
        $pdo->beginTransaction();
        try {
            $forUpdate = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $statement = $pdo->prepare('SELECT two_factor_recovery_codes FROM users WHERE id = ? LIMIT 1' . $forUpdate);
            $statement->execute([$userId]);
            $hashes = json_decode((string) $statement->fetchColumn(), true);
            if (!is_array($hashes)) {
                $pdo->commit();
                return false;
            }
            foreach ($hashes as $index => $hash) {
                if (is_string($hash) && password_verify($code, $hash)) {
                    unset($hashes[$index]);
                    $pdo->prepare('UPDATE users SET two_factor_recovery_codes = ? WHERE id = ?')
                        ->execute([json_encode(array_values($hashes), JSON_THROW_ON_ERROR), $userId]);
                    $pdo->commit();
                    return true;
                }
            }
            $pdo->commit();
            return false;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AAF 2FA] Recovery-code operation failed: ' . $exception->getMessage());
            return false;
        }
    }

    private function rotateAllSessions(int $userId): bool
    {
        try {
            $this->sessions->revoke($userId);
            if (!session_regenerate_id(true)) {
                return false;
            }
            $this->sessions->track(
                $userId,
                session_id(),
                (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device'), 0, 255)
            );
            $_SESSION['_aaf_csrf'] = bin2hex(random_bytes(32));
            return true;
        } catch (\Throwable $exception) {
            error_log('[AAF 2FA] Session rotation failed: ' . $exception->getMessage());
            return false;
        }
    }

}
