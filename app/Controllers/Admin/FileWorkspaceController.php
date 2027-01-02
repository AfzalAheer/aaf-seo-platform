<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\AdminFileWorkspace;

final class FileWorkspaceController extends AdminControllerBase
{
    private AdminFileWorkspace $workspace;

    public function __construct(\AAF\Database\Connection $connection, ?\AAF\Security\SecurityManager $security = null)
    {
        parent::__construct($connection, $security);
        $this->workspace = new AdminFileWorkspace();
    }

    private function adminPath(string $path): string
    {
        $scriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
        $basePath = '';
        if (is_string($scriptPath) && preg_match('~^(.*?)/index\\.php$~D', $scriptPath, $matches) === 1) {
            $basePath = rtrim((string) $matches[1], '/');
        } else {
            $basePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
        }
        if ($basePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $basePath) !== 1) {
            $basePath = '';
        }
        return $basePath . $path;
    }

    public function index(Request $request): Response
    {
        $files = [];
        $selected = trim((string) $request->query('file', ''));
        $content = '';
        $message = '';
        try {
            $files = $this->workspace->listing();
            if ($selected !== '') {
                $content = $this->workspace->read($selected);
            }
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            $selected = '';
        }
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/file-workspace.php';
        return $this->html('File Workspace', 'file-workspace', (string) ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        try {
            $name = (string) $request->input('name', '');
            $this->workspace->save($name, (string) $request->input('content', ''));
            $this->audit('save', 'workspace-file');
            return (new Response())->header('Location', $this->adminPath('/admin/file-workspace?file=' . rawurlencode($name)))->status(303)->body('');
        } catch (\InvalidArgumentException $exception) {
            return (new Response())->status(422)->json(['error' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            error_log('[AAF file workspace] Save failed: ' . $exception->getMessage());
            return (new Response())->status(422)->json(['error' => 'Workspace file could not be saved.']);
        }
    }

    public function delete(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        try {
            $name = (string) $request->input('name', '');
            $this->workspace->delete($name);
            $this->audit('delete', 'workspace-file');
            return (new Response())->header('Location', $this->adminPath('/admin/file-workspace'))->status(303)->body('');
        } catch (\Throwable $exception) {
            error_log('[AAF file workspace] Delete failed: ' . $exception->getMessage());
            return (new Response())->status(422)->json(['error' => 'Workspace file could not be deleted.']);
        }
    }

    public function download(Request $request): Response
    {
        try {
            $name = (string) $request->query('file', '');
            $content = $this->workspace->read($name);
            $this->audit('download', 'workspace-file');
            return (new Response())
                ->header('Content-Type', 'text/plain; charset=utf-8')
                ->header('Content-Disposition', 'attachment; filename="' . $name . '"')
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('Cache-Control', 'private, no-store')
                ->body($content);
        } catch (\Throwable) {
            return (new Response())->status(404)->json(['error' => 'Workspace file not found.']);
        }
    }
}
