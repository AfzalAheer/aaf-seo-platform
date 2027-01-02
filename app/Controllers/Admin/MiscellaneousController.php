<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\SafeCleanupService;
use Throwable;

final class MiscellaneousController extends AdminControllerBase
{
    private function cleanupService(): SafeCleanupService
    {
        return new SafeCleanupService(dirname(__DIR__, 3));
    }

    private function renderPage(array $preview, ?array $result = null, string $error = ''): Response
    {
        $root = dirname(__DIR__, 3);
        $taskCount = 0;
        $latestRun = null;
        try {
            $taskCount = (int)$this->pdo->query('SELECT COUNT(*) FROM scheduled_tasks WHERE enabled = 1')->fetchColumn();
            $latestRun = $this->pdo->query('SELECT status, finished_at FROM scheduler_runs ORDER BY id DESC LIMIT 1')->fetch(\PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable) {
            // Older installations may not yet have scheduler tables.
        }
        $maintenance = is_file($root . '/storage/maintenance.lock');
        $recovery = is_file($root . '/storage/recovery.lock');
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include $root . '/resources/views/admin/miscellaneous.php';
        return $this->html('Miscellaneous Operations', 'miscellaneous', (string)ob_get_clean());
    }

    public function index(Request $request): Response
    {
        try {
            return $this->renderPage($this->cleanupService()->preview(), $_SESSION['_cleanup_result'] ?? null);
        } catch (Throwable $exception) {
            error_log('[AAF cleanup] Preview failed: ' . $exception->getMessage());
            return $this->renderPage(['files'=>0,'bytes'=>0,'cutoff'=>time()-604800,'retention_days'=>7,'truncated'=>false], null,
                'Safe cleanup preview is temporarily unavailable. No files were changed.');
        } finally {
            unset($_SESSION['_cleanup_result']);
        }
    }

    public function previewCleanup(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        try {
            $preview = $this->cleanupService()->preview();
            $_SESSION['_cleanup_previewed_at'] = time();
            $this->audit('preview_cleanup', 'cache');
            return $this->renderPage($preview, null, 'Dry run only — no files have been deleted.');
        } catch (Throwable $exception) {
            error_log('[AAF cleanup] Preview failed: ' . $exception->getMessage());
            return $this->renderPage(['files'=>0,'bytes'=>0,'cutoff'=>time()-604800,'retention_days'=>7,'truncated'=>false], null,
                'Cleanup preview failed safely. No files were changed.');
        }
    }

    public function runCleanup(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        $previewedAt = (int)($_SESSION['_cleanup_previewed_at'] ?? 0);
        if ($previewedAt < time() - 300 || $previewedAt > time()) {
            return (new Response())->status(409)->json(['error'=>'Run a fresh dry-run preview before cleanup.']);
        }
        unset($_SESSION['_cleanup_previewed_at']);
        if ($request->input('confirm') !== 'CLEAN EXPIRED CACHE') {
            return (new Response())->status(422)->json(['error'=>'Confirm the exact cleanup action before running it.']);
        }
        try {
            $result = $this->cleanupService()->clean();
            $this->audit('cleanup_expired_cache', 'cache');
            $_SESSION['_cleanup_result'] = $result;
            $_SESSION['_flash'] = 'Safe cache cleanup finished. ' . (int)$result['deleted'] . ' expired files removed.';
            return (new Response())->header('Location', '/admin/miscellaneous')->status(303)->body('');
        } catch (Throwable $exception) {
            error_log('[AAF cleanup] Run failed: ' . $exception->getMessage());
            return (new Response())->status(503)->json(['error'=>'Cleanup was blocked. No unapproved storage paths were changed.']);
        }
    }
}
