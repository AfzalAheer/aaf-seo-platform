<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\AuditLogQuery;

final class AuditController extends AdminControllerBase
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));
        $entity = trim((string) $request->query('entity', ''));
        $requestedPage = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        $result = (new AuditLogQuery())->paginate($this->pdo, $query, $entity, $requestedPage === false ? 1 : $requestedPage);
        $audit = $result['events'];
        $total = $result['total'];
        $page = $result['page'];
        $pages = $result['pages'];
        $previousUrl = '?' . http_build_query(['page' => max(1, $page - 1), 'q' => $query, 'entity' => $entity]);
        $nextUrl = '?' . http_build_query(['page' => min($pages, $page + 1), 'q' => $query, 'entity' => $entity]);
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/audit.php';
        return $this->html('Audit log', 'audit', (string) ob_get_clean());
    }
}
