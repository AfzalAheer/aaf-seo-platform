<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\VisitorInsightsService;

final class VisitorInsightsController extends AdminControllerBase
{
    public function live(Request $request): Response
    {
        $insights = (new VisitorInsightsService($this->pdo, (string) (getenv('APP_KEY') ?: '')))->summary();
        return (new Response())->header('Cache-Control', 'no-store')->json([
            'active_visitors' => (int) ($insights['active_visitors'] ?? 0),
            'active_sessions' => $insights['active_sessions'] ?? [],
        ]);
    }

    public function index(Request $request): Response
    {
        $insights = (new VisitorInsightsService($this->pdo, (string) (getenv('APP_KEY') ?: '')))->summary();
        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/visitors.php';
        return $this->html('Visitor Insights', 'visitors', (string) ob_get_clean());
    }
}
