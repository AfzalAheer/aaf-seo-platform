<?php

declare(strict_types=1);

namespace App\Controllers;

use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\RateLimiter;
use AAF\Security\SecurityManager;
use PDO;
use Throwable;

final class CommentController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly SecurityManager $security,
        private readonly RateLimiter $rateLimiter
    ) {
    }

    public function renderSection(string $type, string $key): string
    {
        if (!in_array($type, ['tool', 'article'], true) || $key === '') {
            return '';
        }

        $statement = $this->pdo->prepare(
            "SELECT author_name, body, created_at FROM public_comments
             WHERE content_type = ? AND content_key = ? AND status = 'approved'
             ORDER BY created_at DESC LIMIT 30"
        );
        $statement->execute([$type, $key]);
        $comments = $statement->fetchAll(PDO::FETCH_ASSOC);
        $escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrf = $escape($this->security->csrfToken());
        $items = '';
        foreach ($comments as $comment) {
            $items .= '<article class="community-comment"><header><strong>' . $escape($comment['author_name'] ?? 'Visitor')
                . '</strong><time datetime="' . $escape($comment['created_at'] ?? '') . '">' . $escape($comment['created_at'] ?? '') . '</time></header>'
                . '<p>' . nl2br($escape($comment['body'] ?? ''), false) . '</p></article>';
        }
        if ($items === '') {
            $items = '<p class="community-empty">No approved comments yet. Start a helpful discussion.</p>';
        }

        $returnTo = $escape((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));
        $appUrl = (string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? ''));
        $appBasePath = parse_url($appUrl, PHP_URL_PATH);
        $formAction = rtrim(is_string($appBasePath) ? $appBasePath : '', '/') . '/comments/submit';
        $formAction = $escape($formAction);
        $typeValue = $escape($type);
        $keyValue = $escape($key);

        return '<section class="community-panel" aria-labelledby="community-heading">'
            . '<p class="eyebrow">Community</p><h2 id="community-heading">Community comments</h2>'
            . '<p class="community-note">Comments are reviewed before they appear publicly. Please keep your contribution relevant and respectful.</p>'
            . '<div class="community-comments" aria-live="polite">' . $items . '</div>'
            . '<form class="community-form" method="post" action="' . $formAction . '">'
            . '<input type="hidden" name="_csrf" value="' . $csrf . '"><input type="hidden" name="content_type" value="' . $typeValue . '">'
            . '<input type="hidden" name="content_key" value="' . $keyValue . '"><input type="hidden" name="return_to" value="' . $returnTo . '">'
            . '<label>Your name<input name="author_name" maxlength="80" autocomplete="name" required></label>'
            . '<label>Email (optional)<input name="author_email" type="email" maxlength="190" autocomplete="email"></label>'
            . '<label>Your comment<textarea name="body" rows="4" maxlength="2000" required></textarea></label>'
            . '<label class="community-honeypot" aria-hidden="true">Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label>'
            . '<button class="button" type="submit">Submit for review</button></form></section>';
    }

    public function submit(Request $request): Response
    {
        if (!$this->security->validateCsrf((string) $request->input('_csrf', ''))) {
            return (new Response())->status(403)->json(['error' => 'Your session expired. Refresh the page and try again.']);
        }

        $type = trim((string) $request->input('content_type', ''));
        $key = trim((string) $request->input('content_key', ''));
        $name = trim((string) $request->input('author_name', ''));
        $email = strtolower(trim((string) $request->input('author_email', '')));
        $body = trim((string) $request->input('body', ''));
        $returnTo = (string) $request->input('return_to', '/');

        if ((string) $request->input('website', '') !== '') {
            return $this->redirect('/'); // Quietly discard automated form submissions.
        }
        if (!in_array($type, ['tool', 'article'], true)
            || $key === '' || strlen($key) > 191
            || $name === '' || strlen($name) > 320
            || ($email !== '' && (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190))
            || $body === '' || strlen($body) > 8000) {
            return (new Response())->status(422)->json(['error' => 'Please provide a valid name and comment (maximum 2,000 characters).']);
        }

        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $appKey = (string) (getenv('APP_KEY') ?: '');
        if ($appKey === '' || $ip === '') {
            return (new Response())->status(503)->json(['error' => 'Comments are temporarily unavailable.']);
        }
        try {
            if (!$this->rateLimiter->allow('public-comment:' . hash_hmac('sha256', $ip, $appKey), 3, 3600)) {
                return (new Response())->status(429)->json(['error' => 'Please wait before submitting another comment.']);
            }
            $ipHash = hash_hmac('sha256', $ip, $appKey);
            $insert = $this->pdo->prepare(
                "INSERT INTO public_comments (content_type, content_key, author_name, author_email, body, status, ip_hash)
                 VALUES (?, ?, ?, ?, ?, 'pending', ?)"
            );
            $insert->execute([$type, $key, $name, $email !== '' ? $email : null, $body, $ipHash]);
        } catch (Throwable $exception) {
            error_log('[AAF public comment] ' . $exception->getMessage());
            return (new Response())->status(503)->json(['error' => 'Comments are temporarily unavailable.']);
        }

        $safeReturn = parse_url($returnTo, PHP_URL_PATH);
        if (!is_string($safeReturn) || !str_starts_with($safeReturn, '/') || str_starts_with($safeReturn, '//') || preg_match('/[\r\n]/', $safeReturn)) {
            $safeReturn = '/';
        }
        return (new Response())->status(303)->header('Location', $safeReturn . (str_contains($safeReturn, '?') ? '&' : '?') . 'comment=pending')->body('');
    }

    private function redirect(string $path): Response
    {
        return (new Response())->status(303)->header('Location', $path)->body('');
    }
}
