<?php
$analytics = $analytics ?? [];
$recentAudit = $recentAudit ?? [];
$recentUsers = $recentUsers ?? [];
$serverSnapshot = $serverSnapshot ?? [];
$extraServerStats = $extraServerStats ?? [];
$kpis = $kpis ?? [];
$updateNotice = $updateNotice ?? null;
$releaseAnnouncement = $releaseAnnouncement ?? null;
$releaseAnnouncementState = $releaseAnnouncementState ?? '';
$adminLoginHistory = $adminLoginHistory ?? [];
$dailyTrend = $analytics['daily_trend'] ?? [];
$maxTrend = max(1, ...array_map(static fn (array $day): int => max((int) ($day['pageviews'] ?? 0), (int) ($day['unique_visitors'] ?? 0), (int) ($day['tool_usage'] ?? 0)), $dailyTrend));
$dashboardScriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
$dashboardBasePath = '';
if (is_string($dashboardScriptPath) && preg_match('~^(.*?)/index\.php$~D', $dashboardScriptPath, $dashboardScriptMatch) === 1) {
    $dashboardBasePath = rtrim((string) $dashboardScriptMatch[1], '/');
} else {
    $dashboardBasePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
}
if ($dashboardBasePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $dashboardBasePath) !== 1) {
    $dashboardBasePath = '';
}
$dashboardHref = static fn (string $path): string => $dashboardBasePath . (str_starts_with($path, '/') ? $path : '/' . $path);
$cspNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8');

$formatDashboardBytes = static function (mixed $bytes): string {
    if (!is_numeric($bytes) || (float) $bytes < 0) {
        return 'Not available';
    }
    $value = (float) $bytes;
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $unit = 0;
    while ($value >= 1024 && $unit < count($units) - 1) {
        $value /= 1024;
        $unit++;
    }
    return number_format($value, $unit === 0 ? 0 : 1) . ' ' . $units[$unit];
};

$memoryUsedBytes = $extraServerStats['memory_used_bytes'] ?? memory_get_usage(true);
$cpuLoadValue = $extraServerStats['cpu_load'] ?? (
    function_exists('sys_getloadavg')
        ? (($load = @sys_getloadavg()) && is_array($load) ? number_format((float) $load[0], 2) : 'Not reported')
        : 'Not reported'
);
$databaseSizeBytes = $extraServerStats['database_size_bytes'] ?? null;
$dashboardHealthKnown = $serverSnapshot !== [];
$dashboardHealthOk = ($serverSnapshot['database_status'] ?? '') === 'available' && !empty($serverSnapshot['storage_writable']);
$dashboardHealthLabel = !$dashboardHealthKnown ? 'Restricted' : ($dashboardHealthOk ? 'Healthy' : 'Needs attention');
$dashboardTrendRows = array_values(is_array($analytics['daily_trend'] ?? null) ? $analytics['daily_trend'] : []);
$dashboardYesterday = $dashboardTrendRows[count($dashboardTrendRows) - 2] ?? [];
$dashboardTrendLabel = static function (int $current, int $previous): string {
    if ($previous < 1) return $current > 0 ? 'New today' : 'No change';
    $change = (int) round((($current - $previous) / $previous) * 100);
    return ($change > 0 ? '+' : '') . $change . '% vs yesterday';
};
$dashboardTrendClass = static fn (int $current, int $previous): string => $current >= $previous ? 'is-up' : 'is-down';

// Build SVG coordinates for the 7-day Pageviews History area chart
$svgW = 700;
$svgH = 220;
$padL = 42;
$padR = 18;
$padT = 18;
$padB = 34;
$plotW = $svgW - $padL - $padR;
$plotH = $svgH - $padT - $padB;
$chartPointsViews = [];
$chartPointsUnique = [];
$chartPointsTools = [];
$trendCount = count($dailyTrend);
if ($trendCount > 0) {
    foreach ($dailyTrend as $idx => $day) {
        $x = $trendCount === 1
            ? $padL + ($plotW / 2)
            : $padL + (($idx / ($trendCount - 1)) * $plotW);
        $viewsVal = max(0, (int) ($day['pageviews'] ?? 0));
        $uniqueVal = max(0, (int) ($day['unique_visitors'] ?? 0));
        $toolVal = max(0, (int) ($day['tool_usage'] ?? 0));
        $yViews = $padT + $plotH - (($viewsVal / $maxTrend) * $plotH);
        $yUnique = $padT + $plotH - (($uniqueVal / $maxTrend) * $plotH);
        $yTools = $padT + $plotH - (($toolVal / $maxTrend) * $plotH);
        $chartPointsViews[] = [
            'x' => round($x, 1),
            'y' => round($yViews, 1),
            'val' => $viewsVal,
            'unique' => $uniqueVal,
            'tool_usage' => $toolVal,
            'date' => (string) ($day['date'] ?? ''),
            'label' => gmdate('D', strtotime((string) ($day['date'] ?? 'now'))),
        ];
        $chartPointsUnique[] = [
            'x' => round($x, 1),
            'y' => round($yUnique, 1),
            'val' => $uniqueVal,
        ];
        $chartPointsTools[] = [
            'x' => round($x, 1),
            'y' => round($yTools, 1),
            'val' => $toolVal,
        ];
    }
}
$buildSmoothPath = static function (array $pts): string {
    $n = count($pts);
    if ($n === 0) return '';
    if ($n === 1) return "M {$pts[0]['x']} {$pts[0]['y']}";
    $d = "M {$pts[0]['x']} {$pts[0]['y']}";
    for ($i = 0; $i < $n - 1; $i++) {
        $cx = round(($pts[$i]['x'] + $pts[$i + 1]['x']) / 2, 1);
        $d .= " C {$cx} {$pts[$i]['y']}, {$cx} {$pts[$i + 1]['y']}, {$pts[$i + 1]['x']} {$pts[$i + 1]['y']}";
    }
    return $d;
};
$viewsLinePath = $buildSmoothPath($chartPointsViews);
$uniqueLinePath = $buildSmoothPath($chartPointsUnique);
$toolsLinePath = $buildSmoothPath($chartPointsTools);
$baseLineY = $padT + $plotH;
$viewsAreaPath = $viewsLinePath !== '' ? "{$viewsLinePath} L {$chartPointsViews[count($chartPointsViews) - 1]['x']} {$baseLineY} L {$chartPointsViews[0]['x']} {$baseLineY} Z" : '';
$uniqueAreaPath = $uniqueLinePath !== '' ? "{$uniqueLinePath} L {$chartPointsUnique[count($chartPointsUnique) - 1]['x']} {$baseLineY} L {$chartPointsUnique[0]['x']} {$baseLineY} Z" : '';
$toolsAreaPath = $toolsLinePath !== '' ? "{$toolsLinePath} L {$chartPointsTools[count($chartPointsTools) - 1]['x']} {$baseLineY} L {$chartPointsTools[0]['x']} {$baseLineY} Z" : '';
?>


<?php if (is_array($updateNotice) && !empty($updateNotice['available'])): ?>
<section class="update-callout" aria-label="Script update notice">
    <div>
        <strong>AAF update <?= htmlspecialchars((string) ($updateNotice['version'] ?? ''), ENT_QUOTES, 'UTF-8') ?> is available!</strong>
        <div style="font-size:13px;margin-top:3px">Installed version: <?= htmlspecialchars((string) ($updateNotice['current_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?>.</div>
        <?php if (!empty($updateNotice['notes'])): ?>
            <div style="font-size:12.5px;margin-top:4px"><?= nl2br(htmlspecialchars((string) ($updateNotice['notes'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
        <?php endif; ?>
    </div>
    <?php if (!empty($canViewLicense)): ?>
        <a class="button" href="<?= htmlspecialchars($dashboardHref('/admin/license'), ENT_QUOTES, 'UTF-8') ?>">Review signed update</a>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="dashboard-welcome" aria-label="Welcome and quick actions">
    <div class="dashboard-welcome-copy">
        <span class="dashboard-welcome-kicker">YOUR WORKSPACE AT A GLANCE</span>
        <h1>Welcome Back, Admin</h1>
        <p>Monitor traffic, manage your SEO tools and keep your platform running smoothly.</p>
    </div>
    <div class="dashboard-welcome-actions">
        <?php if (!empty($canViewTools)): ?><a class="dashboard-action-pill primary" href="<?= htmlspecialchars($dashboardHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>">＋ Manage Tools</a><?php endif; ?>
        <?php if (!empty($canViewSeo)): ?><a class="dashboard-action-pill" href="<?= htmlspecialchars($dashboardHref('/admin/seo'), ENT_QUOTES, 'UTF-8') ?>">Sitemap &amp; SEO</a><?php endif; ?>
        <?php if (!empty($canViewDiagnostics)): ?><a class="dashboard-action-pill" href="<?= htmlspecialchars($dashboardHref('/admin/cache'), ENT_QUOTES, 'UTF-8') ?>">Cache Management</a><?php endif; ?>
        <a class="dashboard-action-pill" href="<?= htmlspecialchars(rtrim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '/')), '/') . '/', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">View Live Site ↗</a>
    </div>
    <div class="dashboard-health <?= !$dashboardHealthKnown ? 'is-restricted' : ($dashboardHealthOk ? 'is-healthy' : 'is-attention') ?>">
        <span class="dashboard-health-dot" aria-hidden="true"></span>
        <span>System <?= htmlspecialchars($dashboardHealthLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
</section>

<div class="page-header dashboard-page-header">
    <div class="dashboard-heading">
        <span class="dashboard-eyebrow">AAF CONTROL CENTER <span aria-hidden="true">/</span> OVERVIEW</span>
        <div class="afzalaheer-page-title">
            <h1>Dashboard</h1>
            <small>Workspace overview</small>
        </div>
        <p class="dashboard-subtitle">A clear view of your website performance, audience activity and platform operations.</p>
        <div class="afzalaheer-breadcrumb">
            <a href="<?= htmlspecialchars($dashboardHref('/admin'), ENT_QUOTES, 'UTF-8') ?>">Home</a>
            <span aria-hidden="true">&rsaquo;</span>
            <span>Dashboard</span>
        </div>
    </div>
    <div class="page-actions">
        <?php if (!empty($canViewAudit)): ?><a class="button secondary" href="<?= htmlspecialchars($dashboardHref('/admin/audit'), ENT_QUOTES, 'UTF-8') ?>">View audit trail</a><?php endif; ?>
        <?php if (!empty($canViewBackups)): ?><a class="button" href="<?= htmlspecialchars($dashboardHref('/admin/backups'), ENT_QUOTES, 'UTF-8') ?>">Create backup</a><?php endif; ?>
    </div>
</div>

<?php if (!empty($canViewAnalytics) || !empty($canViewUsers)): ?>
<section class="afzalaheer-kpi-grid dashboard-kpi-grid" id="live-stats" aria-label="Key website metrics">
    <?php if (!empty($canViewAnalytics)): ?>
    <article class="small-box dashboard-kpi kpi-teal">
        <div class="dashboard-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/><path d="M5.6 5.6 4 4m14.4 1.6L20 4"/></svg></div>
        <div class="inner"><h3 id="liveOnline"><?= number_format((int) ($analytics['online'] ?? 0)) ?></h3><p>Users Online</p><span class="small-box-sub">Public visitors active in the last <?= number_format((int) ($analytics['live_window_seconds'] ?? 300)) ?> seconds</span></div>
        <a class="small-box-footer" href="<?= htmlspecialchars($dashboardHref('/admin/visitors'), ENT_QUOTES, 'UTF-8') ?>">View visitor insights <span aria-hidden="true">→</span></a>
    </article>
    <article class="small-box dashboard-kpi kpi-indigo">
        <div class="dashboard-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M3 3v18h18M7 14l4-4 3 3 6-7"/></svg></div>
        <div class="inner"><h3 id="livePageviews"><?= number_format((int) ($analytics['pageviews_today'] ?? 0)) ?></h3><p>Today Pageviews</p><span class="small-box-sub">Public pages · UTC day</span><span class="dashboard-kpi-trend <?= $dashboardTrendClass((int)($analytics['pageviews_today'] ?? 0), (int)($dashboardYesterday['pageviews'] ?? 0)) ?>"><?= htmlspecialchars($dashboardTrendLabel((int)($analytics['pageviews_today'] ?? 0), (int)($dashboardYesterday['pageviews'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></span></div>
        <a class="small-box-footer" href="#analytics">View traffic history <span aria-hidden="true">→</span></a>
    </article>
    <article class="small-box dashboard-kpi kpi-violet">
        <div class="dashboard-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg></div>
        <div class="inner"><h3 id="liveUnique"><?= number_format((int) ($analytics['unique_visitors_today'] ?? 0)) ?></h3><p>Today Unique Visitors</p><span class="small-box-sub">Privacy-preserving daily estimate</span><span class="dashboard-kpi-trend <?= $dashboardTrendClass((int)($analytics['unique_visitors_today'] ?? 0), (int)($dashboardYesterday['unique_visitors'] ?? 0)) ?>"><?= htmlspecialchars($dashboardTrendLabel((int)($analytics['unique_visitors_today'] ?? 0), (int)($dashboardYesterday['unique_visitors'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></span></div>
        <a class="small-box-footer" href="#analytics">Explore audience <span aria-hidden="true">→</span></a>
    </article>
    <?php endif; ?>
    <?php if (!empty($canViewTools)): ?>
    <article class="small-box dashboard-kpi kpi-emerald">
        <div class="dashboard-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg></div>
        <div class="inner"><h3><?= number_format((int) ($kpis['active_tools'] ?? 0)) ?></h3><p>Active Tools</p><span class="small-box-sub"><?= number_format((int) ($kpis['tools'] ?? 0)) ?> built-in &amp; add-on tools registered</span></div>
        <a class="small-box-footer" href="<?= htmlspecialchars($dashboardHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>">Manage tools <span aria-hidden="true">→</span></a>
    </article>
    <?php endif; ?>
    <?php if (!empty($canViewUsers)): ?>
    <article class="small-box dashboard-kpi kpi-sky">
        <div class="dashboard-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div class="inner"><h3><?= number_format((int) ($kpis['new_users_today'] ?? 0)) ?></h3><p>Today New Users</p><span class="small-box-sub">New registrations · UTC day</span></div>
        <a class="small-box-footer" href="<?= htmlspecialchars($dashboardHref('/admin/users'), ENT_QUOTES, 'UTF-8') ?>">Manage users <span aria-hidden="true">→</span></a>
    </article>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!empty($canViewAnalytics)): ?>
<section class="afzalaheer-box box-info" id="analytics">
    <header class="afzalaheer-box-header">
        <div class="afzalaheer-box-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
            <h2>Pageviews History &amp; Tool Usage</h2>
        </div>
        <div class="afzalaheer-box-tools">
            <span class="panel-tag">Last 7 UTC Days</span>
            <button type="button" class="button secondary" id="analyticsExportCsv" style="min-height:30px;font-size:12px">Export CSV</button>
            <button type="button" class="button secondary" id="analyticsRefresh" style="min-height:30px;font-size:12px">Refresh live metrics</button>
            <button type="button" class="button secondary" id="analyticsPause" style="min-height:30px;font-size:12px" aria-pressed="false">Pause live</button>
            <span id="analyticsRefreshStatus" class="muted-copy" role="status" aria-live="polite">Auto-refresh every 30 seconds</span>
            <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
        </div>
    </header>
    <div class="afzalaheer-box-body">
        <?php if (!empty($dailyTrend)): ?>
            <p class="muted-copy">Seven-day comparison of public pageviews, unique visitors and SEO tool page visits.</p>
            <div class="afzalaheer-chart-legend" aria-label="Chart legend">
                <span><i aria-hidden="true"></i> Pageviews</span>
                <span><i class="unique" aria-hidden="true"></i> Unique visitors</span>
                <span><i class="tools" aria-hidden="true"></i> Tool page visits</span>
            </div>
            <div class="afzalaheer-chart-stage">
                <svg class="afzalaheer-area-svg" width="700" height="220" viewBox="0 0 <?= (int) $svgW ?> <?= (int) $svgH ?>" role="img" aria-label="Seven-day SVG area chart of daily public pageviews, unique visitors and tool page visits">
                    <defs>
                        <linearGradient id="afzalaheerViewsGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#00c0ef" stop-opacity="0.38"/>
                            <stop offset="100%" stop-color="#00c0ef" stop-opacity="0.03"/>
                        </linearGradient>
                        <linearGradient id="afzalaheerUniqueGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#00a65a" stop-opacity="0.32"/>
                            <stop offset="100%" stop-color="#00a65a" stop-opacity="0.03"/>
                        </linearGradient>
                        <linearGradient id="afzalaheerToolsGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#8b5cf6" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="#8b5cf6" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>
                    <?php for ($g = 0; $g <= 4; $g++): ?>
                        <?php
                        $gy = round($padT + (($g / 4) * $plotH), 1);
                        $gVal = (int) round($maxTrend - (($g / 4) * $maxTrend));
                        ?>
                        <line class="afzalaheer-grid-line" x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $svgW - $padR ?>" y2="<?= $gy ?>"/>
                        <text class="afzalaheer-axis-text" x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end"><?= number_format($gVal) ?></text>
                    <?php endfor; ?>

                    <?php if ($viewsAreaPath !== ''): ?>
                        <path d="<?= htmlspecialchars($viewsAreaPath, ENT_QUOTES, 'UTF-8') ?>" fill="url(#afzalaheerViewsGrad)"/>
                        <path d="<?= htmlspecialchars($viewsLinePath, ENT_QUOTES, 'UTF-8') ?>" fill="none" stroke="#00c0ef" stroke-width="2.5" stroke-linecap="round"/>
                    <?php endif; ?>
                    <?php if ($uniqueAreaPath !== ''): ?>
                        <path d="<?= htmlspecialchars($uniqueAreaPath, ENT_QUOTES, 'UTF-8') ?>" fill="url(#afzalaheerUniqueGrad)"/>
                        <path d="<?= htmlspecialchars($uniqueLinePath, ENT_QUOTES, 'UTF-8') ?>" fill="none" stroke="#00a65a" stroke-width="2.5" stroke-linecap="round"/>
                    <?php endif; ?>
                    <?php if ($toolsAreaPath !== ''): ?>
                        <path d="<?= htmlspecialchars($toolsAreaPath, ENT_QUOTES, 'UTF-8') ?>" fill="url(#afzalaheerToolsGrad)"/>
                        <path d="<?= htmlspecialchars($toolsLinePath, ENT_QUOTES, 'UTF-8') ?>" fill="none" stroke="#8b5cf6" stroke-width="2.5" stroke-linecap="round"/>
                    <?php endif; ?>

                    <?php foreach ($chartPointsViews as $idx => $pt): ?>
                        <?php $ptU = $chartPointsUnique[$idx]; ?>
                        <text class="afzalaheer-axis-text" x="<?= $pt['x'] ?>" y="<?= $svgH - 10 ?>" text-anchor="middle"><?= htmlspecialchars($pt['label'], ENT_QUOTES, 'UTF-8') ?></text>
                        <circle
                            class="afzalaheer-chart-dot"
                            cx="<?= $pt['x'] ?>"
                            cy="<?= $pt['y'] ?>"
                            r="4"
                            fill="#00c0ef"
                            stroke="#ffffff"
                            stroke-width="1.5"
                            tabindex="0"
                            data-chart-date="<?= htmlspecialchars($pt['date'], ENT_QUOTES, 'UTF-8') ?>"
                            data-chart-series="pageviews"
                            data-chart-views="<?= (int) $pt['val'] ?>"
                            data-chart-unique="<?= (int) $pt['unique'] ?>"
                            data-chart-tools="<?= (int) $pt['tool_usage'] ?>"
                        >
                            <title><?= htmlspecialchars($pt['date'] . ': ' . number_format($pt['val']) . ' pageviews, ' . number_format($pt['unique']) . ' unique visitors, ' . number_format($pt['tool_usage']) . ' tool page visits', ENT_QUOTES, 'UTF-8') ?></title>
                        </circle>
                        <circle
                            class="afzalaheer-chart-dot"
                            cx="<?= $ptU['x'] ?>"
                            cy="<?= $ptU['y'] ?>"
                            r="4"
                            fill="#00a65a"
                            stroke="#ffffff"
                            stroke-width="1.5"
                            tabindex="0"
                            data-chart-date="<?= htmlspecialchars($pt['date'], ENT_QUOTES, 'UTF-8') ?>"
                            data-chart-series="unique"
                            data-chart-views="<?= (int) $pt['val'] ?>"
                            data-chart-unique="<?= (int) $pt['unique'] ?>"
                            data-chart-tools="<?= (int) $pt['tool_usage'] ?>"
                        >
                            <title><?= htmlspecialchars($pt['date'] . ': ' . number_format($pt['val']) . ' pageviews, ' . number_format($pt['unique']) . ' unique visitors, ' . number_format($pt['tool_usage']) . ' tool page visits', ENT_QUOTES, 'UTF-8') ?></title>
                        </circle>
                    <?php endforeach; ?>
                </svg>
                <div class="afzalaheer-chart-tooltip" id="afzalaheerChartTooltip" role="status"></div>
            </div>

            <details class="afzalaheer-chart-table-wrap" open>
                <summary>Exact daily traffic totals (UTC)</summary>
                <div class="table-wrap" style="margin-top:8px">
                    <table>
                        <thead><tr><th scope="col">Date</th><th scope="col">Pageviews</th><th scope="col">Unique visitors</th><th scope="col">Tool page visits</th></tr></thead>
                        <tbody>
                        <?php foreach ($dailyTrend as $day): ?>
                            <tr>
                                <th scope="row" style="background:transparent;border-bottom:1px solid var(--border-light, var(--border))"><?= htmlspecialchars((string) ($day['date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></th>
                                <td><?= number_format(max(0, (int) ($day['pageviews'] ?? 0))) ?></td>
                                <td><?= number_format(max(0, (int) ($day['unique_visitors'] ?? 0))) ?></td>
                                <td><?= number_format(max(0, (int) ($day['tool_usage'] ?? 0))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php else: ?>
            <p class="empty-state">Trend data is not available yet.</p>
        <?php endif; ?>
    </div>
    <div class="afzalaheer-box-footer">
        <span>Unique visitors are estimates based on rotating, one-day HMAC session identifiers.</span>
        <span>30-day retention</span>
    </div>
</section>
<?php else: ?>
<section class="afzalaheer-box"><div class="afzalaheer-box-body"><p class="empty-state">Analytics details are not available to your administrator role.</p></div></section>
<?php endif; ?>

<section class="grid-2">
    <?php if (!empty($canViewAnalytics)): ?>
    <article class="afzalaheer-box box-success" id="recent-access">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title">
                <h2>Recent Access History</h2>
            </div>
            <div class="afzalaheer-box-tools">
                <span class="afzalaheer-badge green">Live</span>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tool / Page</th><th>Category</th><th>Country</th><?php if (!empty($canViewVisitorIdentifiers)): ?><th>Visitor IP</th><th>Browser / OS</th><?php endif; ?><th>Device</th><th>Visitor</th><th>Visitor ID</th><th>Time</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach (($analytics['recent'] ?? []) as $visit): ?>
                    <?php
                    $toolSlug = trim((string) ($visit['tool_slug'] ?? ''));
                    $visitPath = (string) ($visit['path'] ?? '/');
                    $displayTool = $toolSlug !== '' ? ucwords(str_replace('-', ' ', $toolSlug)) : $visitPath;
                    $safeVisitPath = is_string($visitPath) && str_starts_with($visitPath, '/') && !str_starts_with($visitPath, '//') && !str_contains($visitPath, '\\\\') && preg_match('/[\\r\\n]/', $visitPath) !== 1 ? $visitPath : '/';
                    $toolHref = $toolSlug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $toolSlug) === 1 ? '/tools/' . rawurlencode($toolSlug) : $safeVisitPath;
                    $toolHref = $dashboardHref($toolHref);
                    $username = trim((string) ($visit['username'] ?? 'Guest'));
                    $country = (string) ($visit['country_code'] ?? '—');
                    ?>
                    <tr>
                        <td><a class="tool-link" href="<?= htmlspecialchars($toolHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($displayTool, ENT_QUOTES, 'UTF-8') ?></a></td>
                        <td><span class="afzalaheer-badge aqua"><?= htmlspecialchars((string) (($visit['category_name'] ?? '') !== '' ? $visit['category_name'] : 'Page'), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars((string) ($visit['country_code'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php if (!empty($canViewVisitorIdentifiers)): ?>
                        <td><code><?= htmlspecialchars((string) ($visit['ip_address'] ?? 'Unavailable'), ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars((string) ($visit['browser_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) ($visit['platform_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endif; ?>
                        <td><?= htmlspecialchars((string) ($visit['device_type'] ?? 'unknown'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="afzalaheer-badge neutral"><?= htmlspecialchars($username !== '' ? $username : 'Guest', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><code title="Privacy-preserving daily visitor fingerprint"><?= htmlspecialchars((string) (($visit['visitor_id'] ?? '') !== '' ? $visit['visitor_id'] : 'Protected'), ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars((string) ($visit['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="button secondary" href="<?= htmlspecialchars($toolHref, ENT_QUOTES, 'UTF-8') ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($analytics['recent'])): ?>
                    <tr><td colspan="<?= !empty($canViewVisitorIdentifiers) ? 10 : 8 ?>" class="empty-state">No visitor activity yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="afzalaheer-box-footer">
            <span>Public page &amp; SEO tool visits</span>
            <span>Visitor IP and browser details are restricted to authorized roles; IP values are encrypted at rest.</span>
        </div>
    </article>
    <?php endif; ?>
</section>
<?php if (!empty($canViewAuthHistory)): ?>
<section class="panel dashboard-recent">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title">
                <h2>Administrator login history</h2>
            </div>
            <div class="afzalaheer-box-tools">
                <span class="afzalaheer-badge yellow">Latest 9</span>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Administrator</th><th>Login Date</th><th>Event / Method</th><th>Country</th><th>Browser</th></tr></thead>
                <tbody>
                <?php foreach ($adminLoginHistory as $login): ?>
                    <?php
                    $eventLabel = (string) ($login['event'] ?? 'Sign-in event');
                    $methodLabel = (string) ($login['method'] ?? 'password');
                    $isFailure = stripos($eventLabel, 'fail') !== false;
                    $browserName = (string) ($login['browser'] ?? 'Unknown');
                    ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ($login['name'] ?? 'Administrator account'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($login['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="afzalaheer-badge <?= $isFailure ? 'red' : 'green' ?>" title="<?= htmlspecialchars($eventLabel, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($eventLabel, ENT_QUOTES, 'UTF-8') ?><small style="display:block;margin-top:2px"><?= htmlspecialchars($methodLabel, ENT_QUOTES, 'UTF-8') ?></small>
                            </span>
                        </td>
                        <td><span class="afzalaheer-badge neutral"><?= htmlspecialchars((string) ($login['country'] ?? 'Protected'), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <span style="display:inline-flex;align-items:center;gap:5px">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                <?= htmlspecialchars($browserName, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!empty($adminLoginHistoryError)): ?>
                    <tr><td colspan="5" class="empty-state">Login history is temporarily unavailable.</td></tr>
                <?php elseif (empty($adminLoginHistory)): ?>
                    <tr><td colspan="5" class="empty-state">No administrator sign-in events recorded yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="afzalaheer-box-footer">
            <span>Network addresses &amp; raw browser strings are redacted.</span>
        </div>
    </section>
    <?php endif; ?>
<section class="grid-2">
    <?php if (!empty($canViewDiagnostics)): ?>
    <article class="afzalaheer-box box-danger">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title"><h2>Runtime environment</h2></div>
            <div class="afzalaheer-box-tools">
                <a class="button secondary" style="min-height:28px;font-size:12px" href="<?= htmlspecialchars($dashboardHref('/admin/miscellaneous'), ENT_QUOTES, 'UTF-8') ?>">Operations</a>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <tbody>
                    <tr><td>Server IP</td><td><span class="afzalaheer-badge neutral">Redacted (Security Policy)</span></td></tr>
                    <tr><td>Server Disk Space</td><td><strong><?= $formatDashboardBytes($serverSnapshot['disk_total_bytes'] ?? null) ?></strong></td></tr>
                    <tr><td>Free Disk Space</td><td><strong><?= $formatDashboardBytes($serverSnapshot['disk_free_bytes'] ?? null) ?></strong></td></tr>
                    <tr><td>Disk Space used by Script</td><td><strong><?= ($serverSnapshot['storage_status'] ?? '') === 'available' ? $formatDashboardBytes($serverSnapshot['storage_bytes'] ?? null) : (($serverSnapshot['storage_status'] ?? '') === 'limit_reached' ? 'Scan limit reached' : 'Not available') ?></strong></td></tr>
                    <tr><td>Memory Used</td><td><strong><?= $formatDashboardBytes($memoryUsedBytes) ?></strong></td></tr>
                    <tr><td>Current CPU Load</td><td><strong><?= htmlspecialchars((string) $cpuLoadValue, ENT_QUOTES, 'UTF-8') ?></strong></td></tr>
                    <tr><td>PHP Version</td><td><span class="afzalaheer-badge green"><?= htmlspecialchars((string) ($serverSnapshot['php_version'] ?? PHP_VERSION), ENT_QUOTES, 'UTF-8') ?></span></td></tr>
                    <tr><td>MySQL / MariaDB Version</td><td><strong><?= htmlspecialchars((string) ($serverSnapshot['database_version'] ?? 'Not reported'), ENT_QUOTES, 'UTF-8') ?></strong> <small style="color:var(--muted)">(<?= htmlspecialchars((string) ($serverSnapshot['database_driver'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?>)</small></td></tr>
                    <tr><td>Database Size</td><td><strong><?= $formatDashboardBytes($databaseSizeBytes) ?></strong></td></tr>
                    <tr><td>Cache Status</td><td><span class="status <?= ($extraServerStats['cache_status'] ?? '') === 'available' ? 'active' : 'pending' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($extraServerStats['cache_status'] ?? 'unavailable'))), ENT_QUOTES, 'UTF-8') ?></span> <small><?= isset($extraServerStats['cache_files']) ? number_format((int) $extraServerStats['cache_files']) . ' files' : '' ?></small></td></tr>
                    <tr><td>Scheduler Heartbeat</td><td><strong><?= htmlspecialchars((string) (($extraServerStats['scheduler_heartbeat'] ?? '') !== '' ? $extraServerStats['scheduler_heartbeat'] : 'No run recorded'), ENT_QUOTES, 'UTF-8') ?></strong> <small>(<?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($extraServerStats['scheduler_status'] ?? 'unavailable'))), ENT_QUOTES, 'UTF-8') ?>)</small></td></tr>
                    <tr><td>Storage Writable</td><td><span class="status <?= !empty($serverSnapshot['storage_writable']) ? 'active' : 'pending' ?>"><?= !empty($serverSnapshot['storage_writable']) ? 'Yes' : 'No / unavailable' ?></span></td></tr>
                </tbody>
            </table>
        </div>
        <div class="ext-pill-row">
            <?php foreach (($serverSnapshot['extensions'] ?? []) as $extension => $available): ?>
                <span class="afzalaheer-badge <?= $available ? 'green' : 'yellow' ?>"><?= htmlspecialchars((string) $extension, ENT_QUOTES, 'UTF-8') ?>: <?= $available ? 'OK' : 'Missing' ?></span>
            <?php endforeach; ?>
        </div>
    </article>
    <?php endif; ?>

    <article class="afzalaheer-box box-success">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title"><h2>Latest New Users &amp; Platform Snapshot</h2></div>
            <div class="afzalaheer-box-tools">
                <?php if (!empty($canViewTools)): ?><a class="button secondary" style="min-height:28px;font-size:12px" href="<?= htmlspecialchars($dashboardHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>">Tools Management</a><?php endif; ?>
                <?php if (!empty($canViewUsers)): ?><a class="button secondary" style="min-height:28px;font-size:12px" href="<?= htmlspecialchars($dashboardHref('/admin/users'), ENT_QUOTES, 'UTF-8') ?>">Manage users</a><?php endif; ?>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="afzalaheer-box-body">
            <?php if (!empty($canViewUsers) || !empty($canViewTools) || !empty($canViewBlog) || !empty($canViewAudit)): ?>
            <div class="dashboard-stat-grid">
                <?php if (!empty($canViewUsers)): ?>
                <div class="dashboard-stat"><strong><?= number_format((int) ($kpis['users'] ?? 0)) ?></strong><span>Registered users</span></div>
                <div class="dashboard-stat"><strong><?= number_format((int) ($kpis['active_users'] ?? 0)) ?></strong><span>Active users</span></div>
                <?php endif; ?>
                <?php if (!empty($canViewTools)): ?>
                <div class="dashboard-stat"><strong><?= number_format((int) ($kpis['active_tools'] ?? 0)) ?></strong><span>Available tools</span></div>
                <div class="dashboard-stat"><strong><?= number_format((int) ($kpis['categories'] ?? 0)) ?></strong><span>Tool categories</span></div>
                <?php endif; ?>
                <?php if (!empty($canViewBlog)): ?>
                <div class="dashboard-stat"><strong><?= number_format((int) ($kpis['posts'] ?? 0)) ?></strong><span>Blog posts</span></div>
                <?php endif; ?>
                <?php if (!empty($canViewAudit)): ?>
                <div class="dashboard-stat"><strong><?= number_format((int) ($kpis['audit'] ?? 0)) ?></strong><span>Audit events</span></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($canViewUsers)): ?>
                <h3 class="mini-heading">Latest New Users</h3>
                <div class="table-wrap" style="margin-bottom:16px;border:1px solid var(--border-light, var(--border))">
                    <table>
                        <thead><tr><th>Name</th><th>Status</th><th>Registered (UTC)</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentUsers as $user): ?>
                            <?php
                            $uStatus = strtolower((string) ($user['status'] ?? 'unknown'));
                            $uBadge = $uStatus === 'active' ? 'active' : ($uStatus === 'pending' ? 'pending' : 'suspended');
                            ?>
                            <tr><td><strong><?= htmlspecialchars((string) ($user['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td><td><span class="status <?= htmlspecialchars($uBadge, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst((string) ($user['status'] ?? 'unknown')), ENT_QUOTES, 'UTF-8') ?></span></td><td><?= htmlspecialchars((string) ($user['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (!empty($recentUsersError)): ?>
                            <tr><td colspan="3" class="empty-state">Latest user records are temporarily unavailable.</td></tr>
                        <?php elseif (empty($recentUsers)): ?>
                            <tr><td colspan="3" class="empty-state">No user accounts have been registered yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <h3 class="mini-heading">Quick access</h3>
            <div class="dashboard-quick-grid">
                <?php if (!empty($canViewTools)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>"><strong>SEO Tools</strong><small>Manage tools &amp; status</small></a><?php endif; ?>
                <?php if (!empty($canViewUsers)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/users'), ENT_QUOTES, 'UTF-8') ?>"><strong>Users</strong><small>Accounts and access</small></a><?php endif; ?>
                <?php if (!empty($canViewThemes)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/themes'), ENT_QUOTES, 'UTF-8') ?>"><strong>Interface</strong><small>Themes &amp; branding</small></a><?php endif; ?>
                <?php if (!empty($canViewAddons)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/addons'), ENT_QUOTES, 'UTF-8') ?>"><strong>Addons</strong><small>Extension packages</small></a><?php endif; ?>
                <?php if (!empty($canViewSeo)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/seo'), ENT_QUOTES, 'UTF-8') ?>"><strong>Sitemap &amp; SEO</strong><small>Indexing and redirects</small></a><?php endif; ?>
                <?php if (!empty($canViewAds)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/ads'), ENT_QUOTES, 'UTF-8') ?>"><strong>Advertisements</strong><small>Ad slots &amp; GDPR</small></a><?php endif; ?>
                <?php if (!empty($canViewBlog)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/blog'), ENT_QUOTES, 'UTF-8') ?>"><strong>Pages &amp; Blog</strong><small>Content management</small></a><?php endif; ?>
                <?php if (!empty($canViewSettings)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/basic-settings'), ENT_QUOTES, 'UTF-8') ?>"><strong>Basic Settings</strong><small>Site identity, SEO &amp; social links</small></a><?php endif; ?>
                <?php if (!empty($canViewDiagnostics)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/miscellaneous'), ENT_QUOTES, 'UTF-8') ?>"><strong>Operations</strong><small>Platform diagnostics &amp; health</small></a><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/adblock-diagnostics'), ENT_QUOTES, 'UTF-8') ?>"><strong>Adblock Detection</strong><small>Ad delivery browser check</small></a><?php endif; ?>
                <?php if (!empty($canViewScheduler)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/scheduler'), ENT_QUOTES, 'UTF-8') ?>"><strong>Cron Job / Scheduler</strong><small>Scheduled platform tasks</small></a><?php endif; ?>
                <?php if (!empty($canViewWorkspace)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/file-workspace'), ENT_QUOTES, 'UTF-8') ?>"><strong>Private File Workspace</strong><small>Restricted operational files</small></a><?php endif; ?>
                <?php if (!empty($canViewBackups)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/backups'), ENT_QUOTES, 'UTF-8') ?>"><strong>Database Backups</strong><small>Managed backup &amp; restore</small></a><?php endif; ?>
                <?php if (!empty($canViewLogs)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/logs'), ENT_QUOTES, 'UTF-8') ?>"><strong>Error Logs</strong><small>Application diagnostics</small></a><?php endif; ?>
                <?php if (!empty($canViewLocalization)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/localization'), ENT_QUOTES, 'UTF-8') ?>"><strong>Language Editor</strong><small>Localization &amp; translations</small></a><?php endif; ?>
                <?php if (!empty($canViewRoles)): ?><a class="dashboard-quick-link" href="<?= htmlspecialchars($dashboardHref('/admin/roles'), ENT_QUOTES, 'UTF-8') ?>"><strong>Administrators &amp; Roles</strong><small>Admin accounts and permissions</small></a><?php endif; ?>
            </div>
        </div>
    </article>
</section>

<section class="grid-2">
    <?php if (!empty($canViewAudit)): ?>
    <article class="afzalaheer-box">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title"><h2>Recent Admin Activity</h2></div>
            <div class="afzalaheer-box-tools">
                <a class="button secondary" style="min-height:28px;font-size:12px" href="<?= htmlspecialchars($dashboardHref('/admin/audit'), ENT_QUOTES, 'UTF-8') ?>">View all</a>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Action</th><th>Area</th><th>Time (UTC)</th></tr></thead>
                <tbody>
                <?php foreach ($recentAudit as $event): ?><tr><td><?= htmlspecialchars((string) ($event['action'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td><td><span class="afzalaheer-badge neutral"><?= htmlspecialchars((string) ($event['entity_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td><td><?= htmlspecialchars((string) ($event['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
                <?php if (!empty($recentAuditError)): ?>
                    <tr><td colspan="3" class="empty-state">Recent administrative activity is temporarily unavailable.</td></tr>
                <?php elseif (empty($recentAudit)): ?>
                    <tr><td colspan="3" class="empty-state">No administrative events recorded.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
    <?php endif; ?>

    <article class="afzalaheer-box box-info">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title"><h2>Latest release announcements</h2></div>
            <div class="afzalaheer-box-tools">
                <span class="afzalaheer-badge">Signed update feed</span>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="afzalaheer-box-body">
            <?php if (is_array($releaseAnnouncement)): ?>
                <h3 style="margin:0 0 6px;font-size:16px"><?= htmlspecialchars('AAF ' . (string) $releaseAnnouncement['version'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p style="margin:0 0 6px;color:var(--muted);font-size:12.5px">Installed: <strong><?= htmlspecialchars((string) ($releaseAnnouncement['installed_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></strong> · Verified latest: <strong><?= htmlspecialchars((string) $releaseAnnouncement['version'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                <?php if (!empty($releaseAnnouncement['published_at'])): ?>
                    <p style="margin:0 0 8px;color:var(--muted);font-size:12px">Published: <?= htmlspecialchars((string) $releaseAnnouncement['published_at'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if (!empty($releaseAnnouncement['notes'])): ?>
                    <p style="margin:8px 0;font-size:13px;line-height:1.6"><?= nl2br(htmlspecialchars((string) $releaseAnnouncement['notes'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php else: ?>
                    <p class="empty-state">This verified release did not include announcement notes.</p>
                <?php endif; ?>
                <p style="margin:10px 0 0;color:var(--muted);font-size:12px">Last verified check: <?= htmlspecialchars((string) ($releaseAnnouncement['checked_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?> UTC</p>
                <?php if (!empty($canViewLicense) && is_array($updateNotice) && !empty($updateNotice['available'])): ?>
                    <div style="margin-top:12px"><a class="button" href="<?= htmlspecialchars($dashboardHref('/admin/license'), ENT_QUOTES, 'UTF-8') ?>">Review signed update</a></div>
                <?php endif; ?>
            <?php elseif ($releaseAnnouncementState === 'stale'): ?>
                <p class="empty-state">The cached signed release check is older than seven days. Refresh it with the scheduled update-check task.</p>
            <?php elseif ($releaseAnnouncementState === 'no_release'): ?>
                <p class="empty-state">The latest update check completed successfully; the update service reported no published release.</p>
            <?php elseif ($releaseAnnouncementState === 'unverified'): ?>
                <p class="empty-state">The cached update status has no verified signed manifest. Update availability is not being shown.</p>
            <?php elseif ($releaseAnnouncementState === 'unavailable'): ?>
                <p class="empty-state">Release announcements are temporarily unavailable. The dashboard did not contact an external service.</p>
            <?php elseif ($releaseAnnouncementState === 'fresh'): ?>
                <p class="empty-state">The latest signed update check did not include a release announcement.</p>
            <?php else: ?>
                <p class="empty-state">No verified release announcement is cached yet. Run the signed update-check task to populate this panel.</p>
            <?php endif; ?>
        </div>
    </article>
</section>


<?php if (!empty($canViewAnalytics)): ?>
<section class="dashboard-section-heading" aria-label="Additional analytics"><span>ADDITIONAL INSIGHTS</span><h2>Audience &amp; Content Performance</h2><p>Explore your most visited pages, popular SEO tools and traffic sources.</p></section>
<section class="grid-2" id="top-analytics">
    <article class="afzalaheer-box">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title"><h2>Top Pages &amp; Tools Today</h2></div>
            <div class="afzalaheer-box-tools">
                <span class="afzalaheer-badge">Today</span>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="afzalaheer-box-body">
            <h3 class="mini-heading">Most visited pages</h3>
            <?php if (!empty($analytics['top_pages'])): ?>
                <div class="rank-list" style="margin-bottom:18px">
                <?php $maxPage = max(1, ...array_values($analytics['top_pages'])); foreach ($analytics['top_pages'] as $path => $views): ?>
                    <div class="rank-row"><div class="rank-label"><span><?= htmlspecialchars((string) $path, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $views) ?></strong></div><div class="rank-track"><span style="width:<?= min(100, (int) round(((int) $views / $maxPage) * 100)) ?>%"></span></div></div>
                <?php endforeach; ?>
                </div>
            <?php else: ?><p class="empty-state" style="margin-bottom:16px">No public pageviews recorded yet.</p><?php endif; ?>

            <h3 class="mini-heading">Top SEO tools today</h3>
            <?php if (!empty($analytics['top_tools'])): ?>
                <div class="rank-list">
                <?php $maxTool = max(1, ...array_values($analytics['top_tools'])); foreach ($analytics['top_tools'] as $tool => $uses): ?>
                    <div class="rank-row"><div class="rank-label"><span><?= htmlspecialchars((string) $tool, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $uses) ?></strong></div><div class="rank-track"><span style="width:<?= min(100, (int) round(((int) $uses / $maxTool) * 100)) ?>%"></span></div></div>
                <?php endforeach; ?>
                </div>
            <?php else: ?><p class="empty-state">No tool visits recorded today.</p><?php endif; ?>
        </div>
    </article>

    <article class="afzalaheer-box">
        <header class="afzalaheer-box-header">
            <div class="afzalaheer-box-title"><h2>Audience &amp; Traffic Sources</h2></div>
            <div class="afzalaheer-box-tools">
                <span class="afzalaheer-badge aqua">Today</span>
                <button type="button" class="box-collapse-btn" data-box-collapse aria-label="Minimize panel" aria-expanded="true">&minus;</button>
            </div>
        </header>
        <div class="afzalaheer-box-body">
            <h3 class="mini-heading">Top countries</h3>
            <?php if (!empty($analytics['countries'])): ?>
                <div class="country-list"><?php foreach ($analytics['countries'] as $country => $count): ?><div><span><?= htmlspecialchars((string) $country, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $count) ?></strong></div><?php endforeach; ?></div>
            <?php else: ?><p class="muted-copy">Country attribution is unavailable until a trusted Cloudflare country header is configured.</p><?php endif; ?>

            <h3 class="mini-heading device-heading">Devices</h3>
            <div class="device-grid"><?php foreach (($analytics['devices'] ?? []) as $device => $count): ?><div class="device-stat"><span><?= htmlspecialchars(ucfirst((string) $device), ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $count) ?></strong></div><?php endforeach; ?></div>

            <h3 class="mini-heading device-heading">Traffic sources</h3>
            <?php if (!empty($analytics['referrers'])): ?>
                <div class="country-list"><?php foreach ($analytics['referrers'] as $host => $count): ?><div><span><?= htmlspecialchars((string) $host, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $count) ?></strong></div><?php endforeach; ?></div>
            <?php else: ?><p class="empty-state">No external referrers recorded today.</p><?php endif; ?>
        </div>
    </article>
</section>
<?php endif; ?>

<script nonce="<?= $cspNonce ?>">
(() => {
  // Box minimize / expand toggles
  document.querySelectorAll('[data-box-collapse]').forEach(btn => {
    btn.addEventListener('click', () => {
      const box = btn.closest('.afzalaheer-box');
      if (!box) return;
      const collapsed = box.classList.toggle('collapsed');
      btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      btn.textContent = collapsed ? '+' : '−';
    });
  });

  // Interactive SVG area chart hover / focus tooltip
  const tooltip = document.getElementById('afzalaheerChartTooltip');
  const stage = tooltip?.closest('.afzalaheer-chart-stage');
  if (tooltip && stage) {
    const showTip = el => {
      const date = el.getAttribute('data-chart-date') || '';
      const views = new Intl.NumberFormat().format(Number(el.getAttribute('data-chart-views') || 0));
      const unique = new Intl.NumberFormat().format(Number(el.getAttribute('data-chart-unique') || 0));
      const tools = new Intl.NumberFormat().format(Number(el.getAttribute('data-chart-tools') || 0));
      tooltip.innerHTML = '<strong>' + date.replace(/[<>&"]/g, '') + '</strong><br>Pageviews: ' + views + '<br>Unique: ' + unique + '<br>Tool page visits: ' + tools;
      const rect = el.getBoundingClientRect();
      const stageRect = stage.getBoundingClientRect();
      const left = Math.min(Math.max(8, rect.left - stageRect.left - 40), Math.max(8, stageRect.width - 150));
      const top = Math.max(4, rect.top - stageRect.top - 64);
      tooltip.style.left = left + 'px';
      tooltip.style.top = top + 'px';
      tooltip.classList.add('visible');
    };
    const hideTip = () => tooltip.classList.remove('visible');
    stage.querySelectorAll('.afzalaheer-chart-dot').forEach(dot => {
      dot.addEventListener('mouseenter', () => showTip(dot));
      dot.addEventListener('focus', () => showTip(dot));
      dot.addEventListener('mouseleave', hideTip);
      dot.addEventListener('blur', hideTip);
    });
  }
})();
</script>

<?php if (!empty($canViewAnalytics)): ?>
<script nonce="<?= $cspNonce ?>">
(() => {
  const number = value => new Intl.NumberFormat().format(Number(value || 0));
  const status = document.getElementById('analyticsRefreshStatus');
  const refreshButton = document.getElementById('analyticsRefresh');
  const pauseButton = document.getElementById('analyticsPause');
  let paused = false;
  let refreshing = false;
  let timer = null;

  const schedule = () => {
    if (timer !== null) window.clearInterval(timer);
    timer = paused ? null : window.setInterval(() => refresh(), 30000);
  };

  const refresh = async () => {
    if (refreshing || document.visibilityState === 'hidden') return;
    refreshing = true;
    if (refreshButton) refreshButton.disabled = true;
    if (status) status.textContent = 'Refreshing live metrics…';
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch(<?= json_encode($dashboardHref('/admin/analytics/live'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, {
        credentials: 'same-origin',
        headers: {'Accept': 'application/json'},
        signal: controller.signal
      });
      if (!response.ok) throw new Error('Analytics endpoint returned ' + response.status);
      const data = await response.json();
      const online = document.getElementById('liveOnline');
      const views = document.getElementById('livePageviews');
      const unique = document.getElementById('liveUnique');
      if (online) online.textContent = number(data.online);
      if (views) views.textContent = number(data.pageviews_today);
      if (unique) unique.textContent = number(data.unique_visitors_today);
      if (status) status.textContent = 'Updated ' + new Intl.DateTimeFormat(undefined, {hour:'2-digit', minute:'2-digit', second:'2-digit'}).format(new Date());
    } catch (error) {
      if (status) status.textContent = error && error.name === 'AbortError' ? 'Refresh timed out' : 'Live metrics temporarily unavailable';
    } finally {
      window.clearTimeout(timeout);
      refreshing = false;
      if (refreshButton) refreshButton.disabled = false;
    }
  };

  refreshButton?.addEventListener('click', refresh);
  pauseButton?.addEventListener('click', () => {
    paused = !paused;
    pauseButton.setAttribute('aria-pressed', paused ? 'true' : 'false');
    pauseButton.textContent = paused ? 'Resume live' : 'Pause live';
    if (status) status.textContent = paused ? 'Auto-refresh paused' : 'Auto-refresh every 30 seconds';
    schedule();
  });

  document.getElementById('analyticsExportCsv')?.addEventListener('click', () => {
    const points = Array.from(document.querySelectorAll('.afzalaheer-chart-dot[data-chart-series="pageviews"]'));
    if (!points.length) {
      if (status) status.textContent = 'No chart history is available to export';
      return;
    }
    const quote = value => '"' + String(value ?? '').replace(/"/g, '""') + '"';
    const rows = [['Date (UTC)', 'Pageviews', 'Unique visitors', 'SEO tool usage']];
    points.forEach(point => rows.push([
      point.getAttribute('data-chart-date') || '',
      Number(point.getAttribute('data-chart-views') || 0),
      Number(point.getAttribute('data-chart-unique') || 0),
      Number(point.getAttribute('data-chart-tools') || 0)
    ]));
    const csv = '\uFEFF' + rows.map(row => row.map(quote).join(',')).join('\r\n');
    const blob = new Blob([csv], {type:'text/csv;charset=utf-8'});
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'aaf-pageviews-history.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    if (status) status.textContent = 'CSV export prepared';
  });

  schedule();
})();
</script>
<?php endif; ?>