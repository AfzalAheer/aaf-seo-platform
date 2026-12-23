<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use AAF\Database\Connection;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\SessionManager;
use AAF\Security\TwoFactorManager;

final class UserAccountController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly SessionManager $sessions,
        private readonly TwoFactorManager $twoFactor
    ) {
    }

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

    public function sessions(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        return (new Response())->json(['sessions' => $this->sessions->activeSessions($userId)]);
    }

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

    public function beginTwoFactor(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($userId < 1) {
            return (new Response())->json(['error' => 'Unauthenticated'], 401);
        }
        $secret = $this->twoFactor->generateSecret();
        $_SESSION['aaf_pending_2fa_secret'] = $secret;
        return (new Response())->json(['secret' => $secret]);
    }

    public function confirmTwoFactor(Request $request): Response
    {
        $userId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        $secret = (string) ($_SESSION['aaf_pending_2fa_secret'] ?? '');
        if ($userId < 1 || $secret === '') {
            return (new Response())->json(['error' => 'Unauthenticated or setup not started'], 401);
        }
        if (!$this->twoFactor->verify($secret, (string) $request->input('code', ''))) {
            return (new Response())->json(['error' => 'Invalid verification code'], 422);
        }
        $codes = $this->twoFactor->generateRecoveryCodes();
        $hashes = array_map(static fn(string $code): string => password_hash($code, PASSWORD_ARGON2ID), $codes);
        $statement = $this->connection->getPdo()->prepare('UPDATE users SET two_factor_secret = ?, two_factor_enabled = 1, two_factor_recovery_codes = ? WHERE id = ?');
        $statement->execute([$secret, json_encode($hashes, JSON_THROW_ON_ERROR), $userId]);
        unset($_SESSION['aaf_pending_2fa_secret']);
        return (new Response())->json(['status' => 'enabled', 'recovery_codes' => $codes]);
    }
}
