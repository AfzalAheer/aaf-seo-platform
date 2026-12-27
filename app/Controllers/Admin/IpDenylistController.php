<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use AAF\\Http\\Request;
use AAF\\Http\\Response;
use DateTimeImmutable;
use PDOException;

final class IpDenylistController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $entries = $this->pdo->query(
            'SELECT id, label, reason, expires_at, created_at
             FROM ip_denylist ORDER BY created_at DESC, id DESC'
        )->fetchAll(\\PDO::FETCH_ASSOC);
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/ip-denylist.php';
        return $this->html('IP Access Rules', 'ip-denylist', (string) ob_get_clean());
    }

    public function add(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }

        $ip = trim((string) $request->input('ip_address', ''));
        $label = trim((string) $request->input('label', ''));
        $reason = trim((string) $request->input('reason', ''));
        $expiresInput = trim((string) $request->input('expires_at', ''));

        if (filter_var($ip, FILTER_VALIDATE_IP) === false
            || strlen($label) > 100 || strlen($reason) > 255
            || ($label === '' && $reason === '')) {
            return (new Response())->status(422)->json(['error' => 'Enter a valid IP address and a short label or reason.']);
        }

        $appKey = (string) (getenv('APP_KEY') ?: '');
        if (strlen($appKey) < 32) {
            return (new Response())->status(503)->json(['error' => 'Application security key is not configured.']);
        }

        $expiresAt = null;
        if ($expiresInput !== '') {
            try {
                $expiry = new DateTimeImmutable($expiresInput);
                if ($expiry->getTimestamp() <= time()) {
                    return (new Response())->status(422)->json(['error' => 'Expiry must be in the future.']);
                }
                $expiresAt = $expiry->setTimezone(new \\DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            } catch (\\Throwable) {
                return (new Response())->status(422)->json(['error' => 'Expiry date is invalid.']);
            }
        }

        $packed = inet_pton($ip);
        if ($packed === false) {
            return (new Response())->status(422)->json(['error' => 'IP address is invalid.']);
        }
        $fingerprint = hash_hmac('sha256', $packed, $appKey);

        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO ip_denylist (ip_fingerprint, label, reason, expires_at, created_by)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $fingerprint,
                $label !== '' ? $label : 'Restricted address',
                $reason !== '' ? $reason : null,
                $expiresAt,
                isset($_SESSION['aaf_user_id']) ? (int) $_SESSION['aaf_user_id'] : null,
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                return (new Response())->status(409)->json(['error' => 'This address is already restricted.']);
            }
            throw $exception;
        }

        $this->audit('add', 'ip_denylist');
        return (new Response())->header('Location', '/admin/ip-access')->status(302)->body('');
    }

    public function remove(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $id = filter_var($request->input('id', null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            return (new Response())->status(422)->json(['error' => 'A valid entry ID is required.']);
        }
        $statement = $this->pdo->prepare('DELETE FROM ip_denylist WHERE id = ?');
        $statement->execute([(int) $id]);
        if ($statement->rowCount() > 0) {
            $this->audit('remove', 'ip_denylist', (int) $id);
        }
        return (new Response())->header('Location', '/admin/ip-access')->status(302)->body('');
    }
}
