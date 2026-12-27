<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\RateLimiter;
use AAF\Support\SmtpMailer;

final class AdminMailController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/send-email.php';
        return $this->html('Send Email', 'send-email', (string) ob_get_clean());
    }

    public function send(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $recipient = strtolower(trim((string) $request->input('recipient', '')));
        $subject = trim((string) $request->input('subject', ''));
        $body = trim((string) $request->input('body', ''));
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false
            || $subject === '' || strlen($subject) > 180 || preg_match('/[\r\n]/', $subject)
            || $body === '' || strlen($body) > 10000) {
            return (new Response())->status(422)->json(['error' => 'Check the recipient, subject, and message length.']);
        }

        $actorId = (int) ($_SESSION['aaf_user_id'] ?? 0);
        if ($actorId < 1) return (new Response())->status(401)->json(['error' => 'Unauthenticated']);
        try {
            $limiter = new RateLimiter(dirname(__DIR__, 3) . '/storage/rate-limits');
            if (!$limiter->allow('admin-mail-send:' . $actorId, 5, 3600)) {
                return (new Response())->status(429)->json(['error' => 'Mail send limit reached. Try again later.']);
            }
            $sent = (new SmtpMailer())->sendMessage($this->pdo, $recipient, $subject, $body);
        } catch (\Throwable $exception) {
            error_log('[AAF admin mail] ' . $exception->getMessage());
            return (new Response())->status(503)->json(['error' => 'Mail delivery is temporarily unavailable.']);
        }
        if (!$sent) return (new Response())->status(503)->json(['error' => 'SMTP delivery failed. Check the mail transport settings.']);

        $this->audit('send', 'admin_email');
        return (new Response())->header('Location', '/admin/send-email?sent=1')->status(302)->body('');
    }
}
