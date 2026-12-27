<?php

declare(strict_types=1);

namespace App\\Controllers\\Admin;

use AAF\\Http\\Request;
use AAF\\Http\\Response;

final class MailTemplatesController extends AdminControllerBase
{
    private const ALLOWED_TOKENS = [
        '{{app_name}}',
        '{{reset_url}}',
        '{{verification_url}}',
        '{{expires_minutes}}',
        '{{support_email}}',
    ];

    public function index(Request $request): Response
    {
        $templates = $this->pdo->query(
            'SELECT template_key, name, subject, body_text, is_active, updated_at
             FROM mail_templates ORDER BY name ASC'
        )->fetchAll(\\PDO::FETCH_ASSOC);
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/mail-templates.php';
        return $this->html('Mail Templates', 'mail-templates', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }

        $key = trim((string) $request->input('template_key', ''));
        $subject = trim((string) $request->input('subject', ''));
        $body = trim((string) $request->input('body_text', ''));
        $active = filter_var($request->input('is_active', false), FILTER_VALIDATE_BOOLEAN);

        if (!preg_match('/^[a-z][a-z0-9_]{2,63}$/', $key)
            || $subject === '' || strlen($subject) > 180
            || preg_match('/[\\r\\n]/', $subject)
            || $body === '' || strlen($body) > 12000) {
            return (new Response())->status(422)->json(['error' => 'Check the template key, subject, and body length.']);
        }

        preg_match_all('/\\{\\{[a-z_]+\\}\\}/', $subject . "\\n" . $body, $matches);
        foreach ($matches[0] as $token) {
            if (!in_array($token, self::ALLOWED_TOKENS, true)) {
                return (new Response())->status(422)->json(['error' => 'The template contains an unsupported variable.']);
            }
        }

        $statement = $this->pdo->prepare(
            'UPDATE mail_templates SET subject = ?, body_text = ?, is_active = ? WHERE template_key = ?'
        );
        $statement->execute([$subject, $body, $active ? 1 : 0, $key]);
        if ($statement->rowCount() < 1) {
            $exists = $this->pdo->prepare('SELECT 1 FROM mail_templates WHERE template_key = ?');
            $exists->execute([$key]);
            if (!$exists->fetchColumn()) {
                return (new Response())->status(404)->json(['error' => 'Mail template not found.']);
            }
        }

        $this->audit('update', 'mail_template');
        return (new Response())->header('Location', '/admin/mail-templates')->status(302)->body('');
    }
}
