<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\SafeCleanupService;
use Throwable;

final class CacheController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        try {
            $preview = (new SafeCleanupService(dirname(__DIR__, 3)))->preview();
        } catch (Throwable $exception) {
            error_log('[AAF cache] Preview failed: ' . $exception->getMessage());
            $preview = ['files'=>0,'bytes'=>0,'retention_days'=>7];
        }
        $token = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        $content = '<section class="page-header"><div><h1>Cache management</h1><p>Review expired cache artifacts and run the protected dry-run workflow before cleanup.</p></div></section>'
            . '<section class="kpi-grid"><article class="card kpi"><span class="kpi-label">Expired cache files</span><strong class="kpi-value">' . (int)$preview['files'] . '</strong></article>'
            . '<article class="card kpi"><span class="kpi-label">Reclaimable storage</span><strong class="kpi-value">' . number_format(((int)$preview['bytes']) / 1048576, 2) . ' MB</strong></article>'
            . '<article class="card kpi"><span class="kpi-label">Retention</span><strong class="kpi-value">' . (int)$preview['retention_days'] . ' days</strong></article></section>'
            . '<section class="panel" style="margin-top:16px"><div class="panel-body"><p>Only old <code>.cache</code> and <code>.tmp</code> files inside the approved <code>storage/cache</code> directory can be removed. Symlinks, backups, logs, uploads and application files are excluded.</p>'
            . '<a class="button" href="/admin/miscellaneous">Open safe cleanup dry-run</a></div></section>';
        return $this->html('Cache Management', 'cache', $content);
    }

    /** Backward-compatible endpoint; cleanup is delegated to the audited dry-run workflow. */
    public function clear(Request $request): Response
    {
        if ($this->security === null || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) return $this->forbidden();
        return (new Response())->status(409)->json(['error' => 'Use Miscellaneous Operations to preview and run the protected cache cleanup.']);
    }
}
