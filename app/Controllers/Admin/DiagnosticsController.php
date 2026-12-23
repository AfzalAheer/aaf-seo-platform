<?php

/**
 * app/Controllers/Admin/DiagnosticsController.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Diagnostics\FileIntegrityMonitor;
use AAF\Diagnostics\HealthMonitor;
use AAF\Diagnostics\SecurityAuditor;
use AAF\Http\Request;
use AAF\Http\Response;

/**
 * DiagnosticsController class implementation.
 */
final class DiagnosticsController extends AdminControllerBase
{
    /**
     * Execute the index operation.
     *
     * @return mixed
     */
    public function index(Request $request): Response
    {
        $basePath = dirname(__DIR__, 3);
        $health = (new HealthMonitor())->report();
        $securityAudit = (new SecurityAuditor())->audit($basePath);
        $manifest = $basePath . '/storage/integrity.json';
        $integrity = is_file($manifest) ? (new FileIntegrityMonitor())->verify($basePath, $manifest) : ['manifest_missing' => true];
        $maintenance = is_file($basePath . '/storage/maintenance.lock');
        $recovery = is_file($basePath . '/storage/recovery.lock');
        $csrf = htmlspecialchars($this->security?->csrfToken() ?? '', ENT_QUOTES, 'UTF-8');
        ob_start();
        include $basePath . '/resources/views/admin/diagnostics.php';
        return $this->html('Diagnostics', 'diagnostics', (string) ob_get_clean());
    }
}
