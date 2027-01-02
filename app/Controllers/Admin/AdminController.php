<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Helpers\AfzalAheerTrackHelper;
use AAF\Http\Request;
use AAF\Http\Response;
use App\Services\AdminLoginHistoryService;
use App\Services\AdminServerHealthService;
use App\Services\VerifiedReleaseStatusService;

require_once dirname(__DIR__, 3) . '/core/helpers/afzalaheer_track_helper.php';

final class AdminController extends AdminControllerBase
{
    public function liveAnalytics(Request $request): Response
    {
        $analytics = AfzalAheerTrackHelper::summary(
            $this->pdo,
            (string) (getenv('APP_KEY') ?: ''),
            dirname(__DIR__, 3) . '/storage/analytics/events.json'
        );
        return (new Response())->json($analytics);
    }

    public function dashboard(Request $request): Response
    {
        $count = static function (\PDO $pdo, string $table): int {
            try {
                return (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
            } catch (\Throwable) {
                return 0;
            }
        };

        $viewerPermissions = [];
        try {
            $permissionQuery = $this->pdo->prepare(
                'SELECT p.slug FROM users u
                 INNER JOIN role_permissions rp ON rp.role_id = u.role_id
                 INNER JOIN permissions p ON p.id = rp.permission_id
                 WHERE u.id = ?'
            );
            $permissionQuery->execute([(int) ($_SESSION['aaf_user_id'] ?? 0)]);
            $viewerPermissions = array_fill_keys(
                array_map('strval', $permissionQuery->fetchAll(\PDO::FETCH_COLUMN)),
                true
            );
        } catch (\Throwable $exception) {
            error_log('[AAF dashboard] Viewer permissions unavailable: ' . $exception->getMessage());
        }

        $hasPermission = static function (string $permission) use ($viewerPermissions): bool {
            return isset($viewerPermissions[$permission]) || isset($viewerPermissions['admin.*']);
        };

        $canViewLicense = $hasPermission('license.view');
        $canViewAnalytics = $hasPermission('analytics.view');
        $canViewUsers = $hasPermission('users.view');
        $canViewAudit = $hasPermission('audit.view');
        $canViewBackups = $hasPermission('backups.view');
        $canViewTools = $hasPermission('tools.view');
        $canViewThemes = $hasPermission('themes.view');
        $canViewAddons = $hasPermission('addons.view');
        $canViewSeo = $hasPermission('seo.view');
        $canViewDiagnostics = $hasPermission('diagnostics.view');
        $canViewSettings = $hasPermission('settings.view');
        $canViewAds = $hasPermission('ads.view');
        $canViewBlog = $hasPermission('blog.view');
        $canViewAuthHistory = $hasPermission('auth.audit.view');
        $canViewVisitorIdentifiers = $hasPermission('analytics.identifiers.view');
        $canViewScheduler = $hasPermission('scheduler.view');
        $canViewWorkspace = $hasPermission('workspace.view');
        $canViewLogs = $hasPermission('logs.view');
        $canViewLocalization = $hasPermission('localization.view');
        $canViewRoles = $hasPermission('roles.view');

        $todayStart = gmdate('Y-m-d 00:00:00');
        $newUsersToday = 0;
        if ($canViewUsers) {
            try {
                $todayUsers = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE created_at >= ?');
                $todayUsers->execute([$todayStart]);
                $newUsersToday = (int) $todayUsers->fetchColumn();
            } catch (\Throwable) {
            }
        }

        $activeUsers = 0;
        if ($canViewUsers) {
            try {
                $activeUsers = (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
            } catch (\Throwable) {
                $activeUsers = $count($this->pdo, 'users');
            }
        }

        $activeTools = 0;
        if ($canViewTools) {
            try {
                $activeTools = (int) $this->pdo->query('SELECT COUNT(*) FROM tools WHERE is_active = 1 AND maintenance_mode = 0')->fetchColumn();
            } catch (\Throwable) {
                $activeTools = $count($this->pdo, 'tools');
            }
        }

        $kpis = [
            'users' => $canViewUsers ? $count($this->pdo, 'users') : 0,
            'active_users' => $activeUsers,
            'new_users_today' => $newUsersToday,
            'tools' => $canViewTools ? $count($this->pdo, 'tools') : 0,
            'active_tools' => $activeTools,
            'categories' => $canViewTools ? $count($this->pdo, 'tool_categories') : 0,
            'posts' => $canViewBlog ? $count($this->pdo, 'posts') : 0,
            'audit' => $canViewAudit ? $count($this->pdo, 'admin_audit_logs') : 0,
        ];

        $recentUsers = [];
        $recentUsersError = false;
        if ($canViewUsers) {
            try {
                $recentUsers = $this->pdo->query(
                    'SELECT id, name, status, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 7'
                )->fetchAll(\PDO::FETCH_ASSOC);
            } catch (\Throwable $exception) {
                $recentUsersError = true;
                error_log('[AAF dashboard] Latest users unavailable: ' . $exception->getMessage());
            }
        }

        $basePath = dirname(__DIR__, 3);
        $serverSnapshot = $canViewDiagnostics
            ? (new AdminServerHealthService())->snapshot($this->pdo, $basePath . '/storage')
            : [];

        $extraServerStats = [
            'memory_used_bytes' => null,
            'cpu_load' => 'Not reported',
            'database_size_bytes' => null,
            'cache_files' => null,
            'cache_status' => 'unavailable',
            'scheduler_heartbeat' => null,
            'scheduler_status' => 'unavailable',
        ];
        if ($canViewDiagnostics) {
            $extraServerStats['memory_used_bytes'] = memory_get_usage(true);
            if (function_exists('sys_getloadavg')) {
                $load = @sys_getloadavg();
                if (is_array($load) && isset($load[0]) && is_numeric($load[0])) {
                    $extraServerStats['cpu_load'] = number_format((float) $load[0], 2);
                }
            }
            $cacheRoot = $basePath . '/storage/cache';
            if (is_dir($cacheRoot) && !is_link($cacheRoot)) {
                try {
                    $cacheCount = 0;
                    $cacheIterator = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($cacheRoot, \FilesystemIterator::SKIP_DOTS),
                        \RecursiveIteratorIterator::LEAVES_ONLY
                    );
                    foreach ($cacheIterator as $cacheEntry) {
                        if ($cacheCount >= 10000) break;
                        if ($cacheEntry->isFile() && !$cacheEntry->isLink()) $cacheCount++;
                    }
                    $extraServerStats['cache_files'] = $cacheCount;
                    $extraServerStats['cache_status'] = 'available';
                } catch (\Throwable) {
                    $extraServerStats['cache_status'] = 'unavailable';
                }
            } else {
                $extraServerStats['cache_status'] = 'not_initialized';
            }
            try {
                $heartbeat = $this->pdo->query(
                    'SELECT status, finished_at FROM scheduler_runs ORDER BY id DESC LIMIT 1'
                )->fetch(\PDO::FETCH_ASSOC);
                if (is_array($heartbeat)) {
                    $extraServerStats['scheduler_heartbeat'] = (string) ($heartbeat['finished_at'] ?? '');
                    $extraServerStats['scheduler_status'] = (string) ($heartbeat['status'] ?? 'unknown');
                } else {
                    $extraServerStats['scheduler_status'] = 'no_runs';
                }
            } catch (\Throwable) {
                $extraServerStats['scheduler_status'] = 'unavailable';
            }

            try {
                $driver = (string) $this->pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
                if ($driver === 'mysql') {
                    $dbSize = $this->pdo->query(
                        'SELECT COALESCE(SUM(data_length + index_length), 0)
                         FROM information_schema.TABLES
                         WHERE table_schema = DATABASE()'
                    )->fetchColumn();
                    if (is_numeric($dbSize)) {
                        $extraServerStats['database_size_bytes'] = max(0, (int) $dbSize);
                    }
                }
            } catch (\Throwable) {
            }
        }

        $appConfig = require $basePath . '/config/app.php';
        $installedVersion = (string) ($appConfig['version'] ?? 'Unknown');
        $updateNotice = null;
        $releaseAnnouncement = null;
        $releaseAnnouncementState = 'not_checked';
        $updateStatusPath = $basePath . '/storage/update-status.json';
        $licenseConfig = require $basePath . '/config/license.php';
        $releaseStatus = (new VerifiedReleaseStatusService(
            $updateStatusPath,
            $installedVersion,
            (string) ($licenseConfig['public_key'] ?? '')
        ))->read();
        $releaseAnnouncement = $releaseStatus['announcement'];
        $updateNotice = $releaseStatus['update_notice'];
        $releaseAnnouncementState = $releaseStatus['state'];

        $recentAudit = [];
        $recentAuditError = false;
        if ($canViewAudit) {
            try {
                $recentAudit = $this->pdo->query(
                    'SELECT action, entity_type, created_at FROM admin_audit_logs ORDER BY created_at DESC LIMIT 8'
                )->fetchAll();
            } catch (\Throwable $exception) {
                $recentAuditError = true;
                error_log('[AAF dashboard] Recent admin activity unavailable: ' . $exception->getMessage());
            }
        }

        $adminLoginHistory = [];
        $adminLoginHistoryError = false;
        if ($canViewAuthHistory) {
            try {
                $adminLoginHistory = (new AdminLoginHistoryService(
                    $this->pdo,
                    (string) (getenv('APP_KEY') ?: '')
                ))->latest(9);
                foreach ($adminLoginHistory as &$loginEntry) {
                    if (!isset($loginEntry['country']) || $loginEntry['country'] === '') {
                        $loginEntry['country'] = 'Protected';
                    }
                }
                unset($loginEntry);
            } catch (\Throwable $exception) {
                $adminLoginHistoryError = true;
                error_log('[AAF dashboard] Authentication history unavailable: ' . $exception->getMessage());
            }
        }

        if ($canViewAnalytics) {
            $analytics = AfzalAheerTrackHelper::summary(
                $this->pdo,
                (string) (getenv('APP_KEY') ?: ''),
                dirname(__DIR__, 3) . '/storage/analytics/events.json'
            );
            if ($canViewVisitorIdentifiers) {
                try {
                    $visitorDetails = (new \App\Services\VisitorInsightsService(
                        $this->pdo,
                        (string) (getenv('APP_KEY') ?: '')
                    ))->summary();
                    $identifierIndex = [];
                    foreach (($visitorDetails['recent_events'] ?? []) as $visitorEvent) {
                        $identifierIndex[(string) ($visitorEvent['path'] ?? '') . '|' . (string) ($visitorEvent['created_at'] ?? '')] = $visitorEvent;
                    }
                    foreach (($analytics['recent'] ?? []) as &$recentVisit) {
                        $key = (string) ($recentVisit['path'] ?? '') . '|' . (string) ($recentVisit['created_at'] ?? '');
                        if (isset($identifierIndex[$key])) {
                            $detail = $identifierIndex[$key];
                            $recentVisit['ip_address'] = (string) ($detail['ip_address'] ?? 'Unavailable');
                            $recentVisit['browser_name'] = (string) ($detail['browser_name'] ?? 'Unknown');
                            $recentVisit['platform_name'] = (string) ($detail['platform_name'] ?? 'Unknown');
                        }
                    }
                    unset($recentVisit);
                } catch (\Throwable $exception) {
                    error_log('[AAF dashboard] Restricted visitor identifiers unavailable: ' . $exception->getMessage());
                }
            }
            if (isset($analytics['recent']) && is_array($analytics['recent'])) {
                foreach ($analytics['recent'] as &$recentVisit) {
                    if (is_array($recentVisit) && (!isset($recentVisit['username']) || $recentVisit['username'] === '')) {
                        $recentVisit['username'] = 'Guest';
                    }
                }
                unset($recentVisit);
            }
        } else {
            $analytics = [
                'online' => 0,
                'pageviews_today' => 0,
                'unique_visitors_today' => 0,
                'daily_trend' => [],
                'top_pages' => [],
                'top_tools' => [],
                'countries' => [],
                'devices' => ['desktop' => 0, 'mobile' => 0, 'tablet' => 0],
                'referrers' => [],
                'recent' => [],
            ];
        }

        $activeSection = str_starts_with($request->path(), '/admin/analytics') ? 'analytics' : 'dashboard';
        $pageTitle = $activeSection === 'analytics' ? 'Analytics' : 'Dashboard';

        ob_start();
        include dirname(__DIR__, 3) . '/resources/views/admin/dashboard.php';
        return $this->html($pageTitle, $activeSection, (string) ob_get_clean());
    }
}