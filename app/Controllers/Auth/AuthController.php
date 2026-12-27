<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use AAF\Database\Connection;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\AuthManager;
use AAF\Security\IpGuard;
use AAF\Security\RateLimiter;
use AAF\Security\SessionManager;
use AAF\Security\SecurityPolicy;
use AAF\Security\TwoFactorManager;
use App\Services\AdminLoginHistoryService;
use App\Services\FeatureFlagService;
use PDO;
use Throwable;

/** Handles server-side login, registration, two-factor checks, and logout. */
final class AuthController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly AuthManager $auth,
        private readonly SessionManager $sessions,
        private readonly TwoFactorManager $twoFactor,
        private readonly RateLimiter $rateLimiter,
        private readonly IpGuard $ipGuard
    ) {
    }

    public function login(Request $request, bool $adminOnly = false): Response
    {
        $loginPath = $adminOnly ? '/admin/login' : '/login';
        if (!$this->hasValidCsrfToken($request)) {
            return (new Response())->json(['error' => 'CSRF token validation failed'], 419);
        }
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $ip = $this->clientIp();
        $user = $this->auth->attempt($email, $password, $ip);

        if (!is_array($user)) {
            $this->logLogin(null, $email, $ip, false);
            return $this->loginError('Email or password is incorrect.', $loginPath);
        }

        if ($adminOnly) {
            $roleId = (int) ($user['role_id'] ?? 0);
            $isAdministrator = false;
            if ($roleId > 0) {
                try {
                    $isAdministrator = (new \AAF\Security\RbacManager($this->connection->getPdo()))
                        ->hasPermission($roleId, 'dashboard.view');
                } catch (Throwable $exception) {
                    error_log('[AAF admin auth] Permission check failed: ' . $exception->getMessage());
                }
            }
            if (!$isAdministrator) {
                $this->logLogin((int) $user['id'], $email, $ip, false, 'admin_access_denied');
                return $this->loginError('Administrator email or password is incorrect.', $loginPath);
            }
        }

        $authMethod = 'password';
        if ((int) ($user['two_factor_enabled'] ?? 0) === 1) {
            if (!$this->rateLimiter->allow('login-2fa:' . (int) $user['id'] . ':' . $ip, (new SecurityPolicy())->getInt($this->connection->getPdo(), 'two_factor_attempts'), 900)) {
                $this->logLogin((int) $user['id'], $email, $ip, false, 'mfa_failure');
                return $this->loginError('Too many verification attempts. Try again later.', $loginPath);
            }
            $secret = $this->twoFactor->decryptSecret(
                (string) ($user['two_factor_secret'] ?? ''),
                (string) (getenv('AAF_2FA_ENCRYPTION_KEY') ?: '')
            );
            $code = strtoupper(trim((string) $request->input('code', '')));
            $validCode = $secret !== null && $this->twoFactor->verify($secret, $code);
            $validRecoveryCode = !$validCode && $this->consumeRecoveryCode((int) $user['id'], $code);
            if (!$validCode && !$validRecoveryCode) {
                $this->logLogin((int) $user['id'], $email, $ip, false, 'mfa_failure');
                return $this->loginError('Email, password, or verification code is incorrect.', $loginPath);
            }
            $authMethod = $validCode ? 'password+totp' : 'password+recovery';
        }

        if (!session_regenerate_id(true)) {
            return (new Response())->status(503)->body('Unable to establish a secure session. Please try again.');
        }
        $_SESSION['aaf_user_id'] = (int) $user['id'];
        $_SESSION['aaf_authenticated_at'] = time();
        $_SESSION['_aaf_csrf'] = bin2hex(random_bytes(32));

        try {
            $this->sessions->track(
                (int) $user['id'],
                session_id(),
                $ip,
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device'), 0, 255)
            );
        } catch (Throwable $exception) {
            unset($_SESSION['aaf_user_id'], $_SESSION['aaf_authenticated_at']);
            error_log('[AAF auth] Session tracking failed: ' . $exception->getMessage());
            return (new Response())->status(503)->body('Session service is unavailable. Please sign in again.');
        }

        $this->logLogin((int) $user['id'], $email, $ip, true, '', $authMethod);
        unset($_SESSION['_flash_error']);
        return $this->redirect($adminOnly ? '/admin' : '/dashboard');
    }

    public function register(Request $request): Response
    {
        if (!$this->hasValidCsrfToken($request)) {
            return (new Response())->json(['error' => 'CSRF token validation failed'], 419);
        }
        if (!(new FeatureFlagService())->isEnabled($this->connection->getPdo(), 'user_registration')) {
            return (new Response())->status(403)->json(['error' => 'Public registration is currently disabled.']);
        }
        $ip = $this->clientIp();
        if (!$this->ipGuard->allowed($ip) || !$this->rateLimiter->allow('register:' . $ip, (new SecurityPolicy())->getInt($this->connection->getPdo(), 'registration_per_hour'), 3600)) {
            return $this->registerError('Account creation is temporarily unavailable. Try again later.');
        }

        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $confirmation = (string) $request->input('password_confirmation', '');
        if ($name === '' || strlen($name) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($email) > 190 || strlen($password) < 12 || !hash_equals($password, $confirmation)
            || (string) $request->input('terms', '') !== '1') {
            return $this->registerError('Check your details, accept the terms, and use a matching password of at least 12 characters.');
        }

        $baseUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
        if (strtolower((string) (getenv('APP_ENV') ?: '')) === 'production' && !str_starts_with(strtolower($baseUrl), 'https://')) {
            return $this->registerError('Account verification is temporarily unavailable. Please contact support.');
        }

        $pdo = $this->connection->getPdo();
        $rawToken = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                "INSERT INTO users (role_id, name, email, password_hash, status) VALUES (NULL, ?, ?, ?, 'pending')"
            );
            $statement->execute([$name, $email, $this->auth->hashPassword($password)]);
            $userId = (int) $pdo->lastInsertId();
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 86400);
            $pdo->prepare(
                'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
            )->execute([$userId, hash('sha256', $rawToken), $expiresAt]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AAF auth] Registration failed: ' . $exception->getMessage());
            return $this->registerError('Unable to create this account. Sign in or use password reset if you already registered.');
        }

        $verificationUrl = $baseUrl . '/email/verify?token=' . rawurlencode($rawToken);
        if (!(new \AAF\Support\SmtpMailer())->sendEmailVerification($pdo, $email, $verificationUrl)) {
            $pdo->prepare('DELETE FROM users WHERE id = ? AND status = ?')->execute([$userId, 'pending']);
            return $this->registerError('We could not send the verification email. Check mail settings and try again.');
        }

        $_SESSION['_flash_success'] = 'We sent a verification link to your email. Verify it before signing in.';
        return $this->redirect('/login');
    }

    public function resendVerification(Request $request): Response
    {
        if (!$this->hasValidCsrfToken($request)) {
            return (new Response())->json(['error' => 'CSRF token validation failed'], 419);
        }
        $email = strtolower(trim((string) $request->input('email', '')));
        $ip = $this->clientIp();
        $generic = 'If a pending account matches that email, a new verification link has been sent.';
        if (!$this->rateLimiter->allow('verification-resend-ip:' . $ip, 3, 3600)
            || !$this->rateLimiter->allow('verification-resend-email:' . $email, 3, 3600)) {
            $_SESSION['_flash_success'] = $generic;
            return $this->redirect('/login');
        }

        $baseUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost'), '/');
        if (strtolower((string) (getenv('APP_ENV') ?: '')) === 'production' && !str_starts_with(strtolower($baseUrl), 'https://')) {
            $_SESSION['_flash_success'] = $generic;
            return $this->redirect('/login');
        }

        try {
            $pdo = $this->connection->getPdo();
            $statement = $pdo->prepare("SELECT id FROM users WHERE email = ? AND status = 'pending' AND email_verified_at IS NULL LIMIT 1");
            $statement->execute([$email]);
            $userId = (int) $statement->fetchColumn();
            if ($userId > 0) {
                $rawToken = bin2hex(random_bytes(32));
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')->execute([$userId]);
                $pdo->prepare('INSERT INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                    ->execute([$userId, hash('sha256', $rawToken), gmdate('Y-m-d H:i:s', time() + 86400)]);
                $pdo->commit();

                $url = $baseUrl . '/email/verify?token=' . rawurlencode($rawToken);
                if (!(new \AAF\Support\SmtpMailer())->sendEmailVerification($pdo, $email, $url)) {
                    $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = ?')->execute([$userId]);
                }
            }
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AAF auth] Verification resend failed: ' . $exception->getMessage());
        }

        $_SESSION['_flash_success'] = $generic;
        return $this->redirect('/login');
    }

    public function verifyEmail(Request $request): Response
    {
        if (!$this->hasValidCsrfToken($request)) {
            return (new Response())->json(['error' => 'CSRF token validation failed'], 419);
        }
        $rawToken = trim((string) $request->input('token', ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return (new Response())->status(400)->body('This verification link is invalid or expired.');
        }

        $pdo = $this->connection->getPdo();
        $pdo->beginTransaction();
        try {
            $forUpdate = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $statement = $pdo->prepare(
                'SELECT user_id FROM email_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? LIMIT 1' . $forUpdate
            );
            $statement->execute([hash('sha256', $rawToken), gmdate('Y-m-d H:i:s')]);
            $userId = (int) $statement->fetchColumn();
            if ($userId < 1) {
                $pdo->commit();
                return (new Response())->status(400)->body('This verification link is invalid or expired.');
            }
            $verifiedAt = gmdate('Y-m-d H:i:s');
            $pdo->prepare('UPDATE users SET status = ?, email_verified_at = ? WHERE id = ?')
                ->execute(['active', $verifiedAt, $userId]);
            $pdo->prepare('UPDATE email_verification_tokens SET used_at = ? WHERE token_hash = ?')
                ->execute([$verifiedAt, hash('sha256', $rawToken)]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AAF auth] Email verification failed: ' . $exception->getMessage());
            return (new Response())->status(503)->body('Email verification is temporarily unavailable.');
        }

        $_SESSION['_flash_success'] = 'Your email is verified. You can now sign in.';
        return $this->redirect('/login');
    }

    public function logout(Request $request): Response
    {
        if (!$this->hasValidCsrfToken($request)) {
            return (new Response())->json(['error' => 'CSRF token validation failed'], 419);
        }
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId > 0 && session_id() !== '') {
            try {
                $this->sessions->revokeCurrent($userId, session_id());
            } catch (Throwable $exception) {
                error_log('[AAF auth] Current session revocation failed: ' . $exception->getMessage());
            }
        }
        if ($userId > 0) {
            try {
                (new AdminLoginHistoryService(
                    $this->connection->getPdo(),
                    (string) (getenv('APP_KEY') ?: '')
                ))->recordLogout(
                    $userId,
                    $this->clientIp(),
                    (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')
                );
            } catch (Throwable $exception) {
                error_log('[AAF auth] Admin sign-out event write failed: ' . $exception->getMessage());
            }
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        return $this->redirect('/login');
    }

    private function hasValidCsrfToken(Request $request): bool
    {
        $token = $request->header('X-CSRF-Token');
        if (!is_string($token)) {
            $token = $request->input('_csrf', '');
        }
        $stored = is_string($_SESSION['_aaf_csrf'] ?? null) ? $_SESSION['_aaf_csrf'] : '';
        return is_string($token) && $token !== '' && $stored !== '' && hash_equals($stored, $token);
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
                    $update = $pdo->prepare('UPDATE users SET two_factor_recovery_codes = ? WHERE id = ?');
                    $update->execute([json_encode(array_values($hashes), JSON_THROW_ON_ERROR), $userId]);
                    $pdo->commit();
                    return true;
                }
            }
            $pdo->commit();
            return false;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AAF auth] Recovery-code verification failed: ' . $exception->getMessage());
            return false;
        }
    }

    private function logLogin(
        ?int $userId,
        string $email,
        string $ip,
        bool $successful,
        string $eventType = '',
        string $authMethod = 'password'
    ): void {
        try {
            $statement = $this->connection->getPdo()->prepare(
                'INSERT INTO user_login_logs (user_id, email, ip_address, successful, user_agent) VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $userId,
                substr($email, 0, 190),
                $ip,
                $successful ? 1 : 0,
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            error_log('[AAF auth] Login audit write failed: ' . $exception->getMessage());
        }

        try {
            (new AdminLoginHistoryService(
                $this->connection->getPdo(),
                (string) (getenv('APP_KEY') ?: '')
            ))->recordLogin(
                $userId,
                $email,
                $ip,
                (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
                $successful,
                $eventType,
                $authMethod
            );
        } catch (Throwable $exception) {
            error_log('[AAF auth] Administrator authentication event write failed: ' . $exception->getMessage());
        }
    }

    private function clientIp(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }

    private function loginError(string $message, string $path = '/login'): Response
    {
        $_SESSION['_flash_error'] = $message;
        return $this->redirect($path);
    }

    private function registerError(string $message): Response
    {
        $_SESSION['_flash_error'] = $message;
        return $this->redirect('/register');
    }

    private function redirect(string $path): Response
    {
        return (new Response())->header('Location', $path)->status(302)->body('');
    }
}
