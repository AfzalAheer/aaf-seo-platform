<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Database\Connection;
use AAF\Http\Request;
use AAF\Http\Response;
use AAF\Security\SecurityManager;
use App\Services\AdminFileManager;
use Throwable;

final class FileManagerController extends AdminControllerBase
{
    private AdminFileManager $manager;

    public function __construct(Connection $connection, ?SecurityManager $security = null)
    {
        parent::__construct($connection, $security);
        $this->manager = new AdminFileManager(dirname(__DIR__, 3));
    }

    private function basePath(): string
    {
        $script = parse_url((string)($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
        if (is_string($script) && preg_match('~^(.*?)/index\.php$~D', $script, $m) === 1) {
            $base = rtrim((string)$m[1], '/');
            return preg_match('#^(?:/[A-Za-z0-9._~-]+)*$#D', $base) ? $base : '';
        }
        $base = rtrim((string)(parse_url((string)(getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
        return preg_match('#^(?:/[A-Za-z0-9._~-]+)*$#D', $base) ? $base : '';
    }

    private function redirect(string $directory = ''): Response
    {
        $url = $this->basePath() . '/admin/file-manager';
        if ($directory !== '') $url .= '?dir=' . rawurlencode($directory);
        return (new Response())->header('Location', $url)->status(303)->body('');
    }

    private function csrfValid(Request $request): bool
    {
        return $this->security !== null && $this->verifyCsrf($this->security, $request->input('_csrf', ''));
    }

    private function failed(Throwable $exception, string $operation): Response
    {
        error_log('[AAF file manager] ' . $operation . ' failed: ' . $exception->getMessage());
        return (new Response())->status(422)->json(['error' => 'The File Manager could not complete this operation. Check the path, file type and size limits.']);
    }

    public function index(Request $request): Response
    {
        $directory = trim((string)$request->query('dir', ''));
        $selected = trim((string)$request->query('file', ''));
        $content = '';
        $error = '';
        try {
            $listing = $this->manager->listing($directory);
            if ($selected !== '') $content = $this->manager->read($selected);
        } catch (Throwable $exception) {
            error_log('[AAF file manager] Browse failed: ' . $exception->getMessage());
            $listing = ['folders'=>[],'files'=>[]];
            $selected = '';
            $error = 'This folder or file is unavailable or outside the approved workspace.';
        }
        $folders = $listing['folders'];
        $files = $listing['files'];
        $trashItems = $this->manager->trashItems();
        $snapshotItems = $this->manager->snapshotItems();
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $basePath = $this->basePath();
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/file-manager.php';
        return $this->html('File Manager', 'file-manager', (string)ob_get_clean());
    }

    public function save(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $path = (string)$request->input('path', '');
            $this->manager->write($path, (string)$request->input('content', ''));
            $this->audit('save', 'file-manager');
            return $this->redirect((string)$request->input('dir', ''));
        } catch (Throwable $exception) { return $this->failed($exception, 'save'); }
    }

    public function createFolder(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $path = trim((string)$request->input('path', ''));
            $directory = trim((string)$request->input('dir', ''));
            $this->manager->createFolder(($directory !== '' ? $directory . '/' : '') . $path);
            $this->audit('create_folder', 'file-manager');
            return $this->redirect((string)$request->input('dir', ''));
        } catch (Throwable $exception) { return $this->failed($exception, 'create folder'); }
    }

    public function upload(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        $file = $request->file('upload');
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null)) {
            return (new Response())->status(422)->json(['error' => 'Choose a valid file to upload.']);
        }
        try {
            $name = trim((string)$request->input('name', (string)($file['name'] ?? '')));
            $directory = trim((string)$request->input('dir', ''));
            $path = ($directory !== '' ? $directory . '/' : '') . $name;
            $this->manager->upload($path, $file['tmp_name']);
            $this->audit('upload', 'file-manager');
            return $this->redirect($directory);
        } catch (Throwable $exception) { return $this->failed($exception, 'upload'); }
    }

    public function rename(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $this->manager->renameFile((string)$request->input('path', ''), (string)$request->input('new_name', ''));
            $this->audit('rename', 'file-manager');
            return $this->redirect((string)$request->input('dir', ''));
        } catch (Throwable $exception) { return $this->failed($exception, 'rename'); }
    }

    public function move(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $this->manager->moveFile((string)$request->input('path', ''), (string)$request->input('destination', ''));
            $this->audit('move', 'file-manager');
            return $this->redirect((string)$request->input('dir', ''));
        } catch (Throwable $exception) { return $this->failed($exception, 'move'); }
    }

    public function delete(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        if ($request->input('confirm') !== 'DELETE') return (new Response())->status(422)->json(['error' => 'Confirm deletion to move the file to recovery trash.']);
        try {
            $this->manager->deleteFile((string)$request->input('path', ''));
            $this->audit('trash', 'file-manager');
            return $this->redirect((string)$request->input('dir', ''));
        } catch (Throwable $exception) { return $this->failed($exception, 'delete'); }
    }

    public function deleteFolder(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $this->manager->deleteFolder((string)$request->input('path', ''));
            $this->audit('delete_empty_folder', 'file-manager');
            return $this->redirect((string)$request->input('dir', ''));
        } catch (Throwable $exception) { return $this->failed($exception, 'delete empty folder'); }
    }

    public function recover(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $this->manager->recover((string)$request->input('id', ''));
            $this->audit('recover', 'file-manager');
            return $this->redirect();
        } catch (Throwable $exception) { return $this->failed($exception, 'recover'); }
    }

    public function restoreSnapshot(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $this->manager->restoreSnapshot((string)$request->input('id', ''));
            $this->audit('restore_snapshot', 'file-manager');
            return $this->redirect();
        } catch (Throwable $exception) { return $this->failed($exception, 'snapshot restore'); }
    }

    public function download(Request $request): Response
    {
        try {
            $file = $this->manager->download((string)$request->query('file', ''));
            $this->audit('download', 'file-manager');
            return (new Response())->header('Content-Type', $file['mime'])
                ->header('Content-Disposition', 'attachment; filename="' . rawurlencode($file['name']) . '"')
                ->header('X-Content-Type-Options', 'nosniff')->header('Cache-Control', 'private, no-store')
                ->body($file['content']);
        } catch (Throwable $exception) {
            error_log('[AAF file manager] Download failed: ' . $exception->getMessage());
            return (new Response())->status(404)->json(['error' => 'File not found or download type not allowed.']);
        }
    }

    public function zip(Request $request): Response
    {
        if (!$this->csrfValid($request)) return $this->forbidden();
        try {
            $paths = $request->input('paths', []);
            if (!is_array($paths)) return (new Response())->status(422)->json(['error'=>'Select files for ZIP export.']);
            $archive = $this->manager->zip($paths);
            $this->audit('zip_export', 'file-manager');
            return (new Response())->header('Content-Type', 'application/zip')
                ->header('Content-Disposition', 'attachment; filename="' . $archive['name'] . '"')
                ->header('X-Content-Type-Options', 'nosniff')->header('Cache-Control', 'private, no-store')
                ->body($archive['content']);
        } catch (Throwable $exception) { return $this->failed($exception, 'zip export'); }
    }
}
