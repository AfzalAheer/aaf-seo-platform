<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\LogViewerService;

final class LogsController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $root = dirname(__DIR__, 3) . '/storage/logs';
        $service = new LogViewerService();
        $files = $service->listFiles($root);
        $selected = basename(trim((string)$request->query('file', '')));
        if (!in_array($selected, $files, true)) $selected = '';
        $query = trim((string)$request->query('q', ''));
        $level = strtoupper(trim((string)$request->query('level', '')));
        $logContent = $selected === ''
            ? 'Select a log file to view the latest sanitized entries.'
            : $service->tail($root, $selected, $query, $level);
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/logs.php';
        return $this->html('Logs', 'logs', (string)ob_get_clean());
    }
}
