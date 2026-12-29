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
$maxTrend = max(1, ...array_map(static fn (array $day): int => max((int) ($day['pageviews'] ?? 0), (int) ($day['unique_visitors'] ?? 0)), $dailyTrend));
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
$trendCount = count($dailyTrend);
if ($trendCount > 0) {
    foreach ($dailyTrend as $idx => $day) {
        $x = $trendCount === 1
            ? $padL + ($plotW / 2)
            : $padL + (($idx / ($trendCount - 1)) * $plotW);
        $viewsVal = max(0, (int) ($day['pageviews'] ?? 0));
        $uniqueVal = max(0, (int) ($day['unique_visitors'] ?? 0));
        $yViews = $padT + $plotH - (($viewsVal / $maxTrend) * $plotH);
        $yUnique = $padT + $plotH - (($uniqueVal / $maxTrend) * $plotH);
        $chartPointsViews[] = [
            'x' => round($x, 1),
            'y' => round($yViews, 1),
            'val' => $viewsVal,
            'unique' => $uniqueVal,
            'date' => (string) ($day['date'] ?? ''),
            'label' => gmdate('D', strtotime((string) ($day['date'] ?? 'now'))),
        ];
        $chartPointsUnique[] = [
            'x' => round($x, 1),
            'y' => round($yUnique, 1),
            'val' => $uniqueVal,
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
$baseLineY = $padT + $plotH;
$viewsAreaPath = $viewsLinePath !== '' ? "{$viewsLinePath} L {$chartPointsViews[count($chartPointsViews) - 1]['x']} {$baseLineY} L {$chartPointsViews[0]['x']} {$baseLineY} Z" : '';
$uniqueAreaPath = $uniqueLinePath !== '' ? "{$uniqueLinePath} L {$chartPointsUnique[count($chartPointsUnique) - 1]['x']} {$baseLineY} L {$chartPointsUnique[0]['x']} {$baseLineY} Z" : '';
?>
<style nonce="<?= $cspNonce ?>">
    .afzalaheer-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--muted);
    }
    .afzalaheer-breadcrumb a { text-decoration: none; color: var(--brand); font-weight: 600; }
    .afzalaheer-page-title { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; }
    .afzalaheer-page-title h1 { margin: 0; font-size: 23px; font-weight: 600; }
    .afzalaheer-page-title small { color: var(--muted); font-size: 14px; font-weight: 400; }

    /* AfzalAheer 4 Small-Box KPI Cards */
    .afzalaheer-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
    .small-box {
        position: relative;
        border-radius: 3px;
        color: #ffffff;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.12);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 128px;
    }
    .small-box.bg-aqua { background: #00c0ef; }
    .small-box.bg-green { background: #00a65a; }
    .small-box.bg-yellow { background: #f39c12; }
    .small-box.bg-red { background: #dd4b39; }
    .small-box .inner { position: relative; z-index: 2; padding: 14px 15px 10px; }
    .small-box h3 {
        margin: 0 0 6px;
        font-size: 34px;
        font-weight: 700;
        line-height: 1.05;
        font-variant-numeric: tabular-nums;
    }
    .small-box p { margin: 0; font-size: 14px; font-weight: 600; }
    .small-box .small-box-sub { display: block; margin-top: 4px; font-size: 11.5px; opacity: 0.88; }
    .small-box .icon-watermark {
        position: absolute;
        top: 10px;
        inset-inline-end: 12px;
        z-index: 1;
        color: rgba(0, 0, 0, 0.16);
        pointer-events: none;
        transition: transform .25s ease;
    }
    .small-box:hover .icon-watermark { transform: scale(1.08); }
    .small-box-footer {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 6px 10px;
        background: rgba(0, 0, 0, 0.12);
        color: rgba(255, 255, 255, 0.92);
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
    }
    .small-box-footer:hover { background: rgba(0, 0, 0, 0.20); color: #ffffff; }

    /* AfzalAheer Boxed Panels */
    .afzalaheer-box {
        background: var(--surface);
        border: 1px solid var(--border-light, var(--border));
        border-top: 3px solid #3c8dbc;
        border-radius: 3px;
        box-shadow: var(--shadow);
        margin-bottom: 18px;
        overflow: hidden;
    }
    .afzalaheer-box.box-success { border-top-color: #00a65a; }
    .afzalaheer-box.box-info { border-top-color: #00c0ef; }
    .afzalaheer-box.box-warning { border-top-color: #f39c12; }
    .afzalaheer-box.box-danger { border-top-color: #dd4b39; }
    .afzalaheer-box.collapsed .afzalaheer-box-body,
    .afzalaheer-box.collapsed .afzalaheer-box-footer,
    .afzalaheer-box.collapsed .table-wrap,
    .afzalaheer-box.collapsed .ext-pill-row { display: none; }
    .afzalaheer-box-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 15px;
        border-bottom: 1px solid var(--border-light, var(--border));
    }
    .afzalaheer-box-title { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .afzalaheer-box-title h2 { margin: 0; font-size: 15.5px; font-weight: 600; }
    .afzalaheer-box-tools { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .box-collapse-btn {
        width: 26px;
        height: 26px;
        display: grid;
        place-items: center;
        background: transparent;
        color: var(--muted);
        border-radius: 3px;
        font-weight: 700;
        font-size: 15px;
    }
    .box-collapse-btn:hover { background: var(--surface-2); color: var(--text); }
    .afzalaheer-box-body { padding: 15px; }
    .afzalaheer-box-footer {
        padding: 10px 15px;
        border-top: 1px solid var(--border-light, var(--border));
        background: var(--surface-2);
        font-size: 12px;
        color: var(--muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    /* SVG Area Chart */
    .afzalaheer-chart-legend { display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 10px; font-size: 12.5px; color: var(--muted); }
    .afzalaheer-chart-legend span { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; }
    .afzalaheer-chart-legend i { display: inline-block; width: 11px; height: 11px; border-radius: 2px; background: #00c0ef; }
    .afzalaheer-chart-legend i.unique { background: #00a65a; }
    .afzalaheer-chart-stage { position: relative; width: 100%; }
    .afzalaheer-area-svg { width: 100%; height: auto; display: block; overflow: visible; }
    .afzalaheer-grid-line { stroke: var(--border-light, var(--border)); stroke-width: 1; }
    .afzalaheer-axis-text { fill: var(--muted); font-size: 11px; font-variant-numeric: tabular-nums; }
    .afzalaheer-chart-dot { cursor: pointer; transition: r .15s ease; }
    .afzalaheer-chart-dot:hover { r: 6; }
    .afzalaheer-chart-tooltip {
        position: absolute;
        pointer-events: none;
        display: none;
        z-index: 10;
        background: #222d32;
        color: #ffffff;
        padding: 7px 10px;
        border-radius: 3px;
        font-size: 12px;
        line-height: 1.45;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
        white-space: nowrap;
    }
    .afzalaheer-chart-tooltip.visible { display: block; }
    .afzalaheer-chart-table-wrap { margin-top: 14px; border-top: 1px solid var(--border-light, var(--border)); padding-top: 10px; }
    .afzalaheer-chart-table-wrap summary { cursor: pointer; font-size: 12px; font-weight: 600; color: var(--brand); }

    /* Pills & Badges */
    .afzalaheer-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 3px;
        font-size: 11.5px;
        font-weight: 700;
        background: #3c8dbc;
        color: #ffffff;
    }
    .afzalaheer-badge.green { background: #00a65a; }
    .afzalaheer-badge.aqua { background: #00c0ef; }
    .afzalaheer-badge.yellow { background: #f39c12; }
    .afzalaheer-badge.red { background: #dd4b39; }
    .afzalaheer-badge.neutral { background: var(--surface-2); color: var(--text); border: 1px solid var(--border); }
    .tool-link { color: var(--brand); text-decoration: none; font-weight: 600; }
    .tool-link:hover { text-decoration: underline; }

    .dashboard-stat-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .dashboard-stat { border: 1px solid var(--border-light, var(--border)); background: var(--surface-2); border-radius: 3px; padding: 11px; }
    .dashboard-stat strong { display: block; font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .dashboard-stat span { color: var(--muted); font-size: 11.5px; }
    .dashboard-quick-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .dashboard-quick-link { display: flex; flex-direction: column; gap: 2px; border: 1px solid var(--border-light, var(--border)); border-radius: 3px; padding: 10px; text-decoration: none; background: var(--surface-2); }
    .dashboard-quick-link:hover { border-color: var(--brand); }
    .dashboard-quick-link small { color: var(--muted); font-size: 11.5px; }
    .ext-pill-row { display: flex; flex-wrap: wrap; gap: 6px; padding: 12px 15px; border-top: 1px solid var(--border-light, var(--border)); }
    .update-callout {
        background: #dff0d8;
        color: #2b542c;
        border: 1px solid #d0e9c6;
        border-inline-start: 4px solid #00a65a;
        border-radius: 3px;
        padding: 13px 16px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    [data-theme="dark"] .update-callout { background: rgba(0, 166, 90, 0.14); color: #a7f3d0; border-color: rgba(0, 166, 90, 0.3); }

    @media (max-width: 1100px) {
        .afzalaheer-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .afzalaheer-kpi-grid, .dashboard-stat-grid, .dashboard-quick-grid { grid-template-columns: 1fr; }
    }

    /* Premium SaaS dashboard refinement */
    .afzalaheer-kpi-grid { gap: 14px; }
    .small-box {
        min-height: 136px;
        border: 1px solid rgba(16,185,129,.24);
        border-radius: 14px;
        background: linear-gradient(135deg, #047857 0%, #059669 58%, #10b981 100%);
        box-shadow: 0 8px 24px rgba(6,95,70,.10);
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .small-box:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(6,95,70,.16); }
    .small-box.bg-aqua { background: linear-gradient(135deg, #065f46, #059669); }
    .small-box.bg-green { background: linear-gradient(135deg, #047857, #10b981); }
    .small-box.bg-yellow { background: linear-gradient(135deg, #0f766e, #14b8a6); }
    .small-box.bg-red { background: linear-gradient(135deg, #166534, #16a34a); }
    .small-box .inner { padding: 18px 18px 12px; }
    .small-box h3 { font-size: clamp(28px, 3vw, 36px); letter-spacing: -.035em; }
    .small-box p { font-size: 13px; font-weight: 650; letter-spacing: .01em; }
    .small-box-footer { background: rgba(2,44,34,.16); padding: 8px 12px; }
    .afzalaheer-box {
        border: 1px solid var(--border-light, var(--border));
        border-top: 1px solid var(--border-light, var(--border));
        border-radius: 14px;
        box-shadow: 0 6px 22px rgba(15,23,42,.045);
        margin-bottom: 20px;
    }
    .afzalaheer-box.box-success,
    .afzalaheer-box.box-info,
    .afzalaheer-box.box-warning,
    .afzalaheer-box.box-danger { border-top-color: var(--border-light, var(--border)); }
    .afzalaheer-box-header { padding: 15px 18px; }
    .afzalaheer-box-body { padding: 18px; }
    .afzalaheer-box-footer { padding: 12px 18px; }
    .afzalaheer-box-title h2 { font-size: 15px; letter-spacing: -.01em; }
    .dashboard-stat,
    .dashboard-quick-link { border-radius: 10px; }
    .dashboard-quick-link { padding: 13px; transition: border-color .18s ease, background .18s ease, transform .18s ease; }
    .dashboard-quick-link:hover { transform: translateY(-1px); background: var(--surface); }
    .afzalaheer-badge { border-radius: 999px; }
    .afzalaheer-badge.green { background: #059669; }
    .afzalaheer-badge.aqua { background: #0f766e; }
    .afzalaheer-badge.yellow { background: #a16207; }
    .afzalaheer-badge.red { background: #b91c1c; }
    .afzalaheer-chart-legend i { background: #059669; border-radius: 999px; }
    .afzalaheer-chart-legend i.unique { background: #0f766e; }
    .afzalaheer-chart-tooltip { border-radius: 9px; }
    #analyticsRefreshStatus { font-size: 11px; }
    #analyticsRefresh:disabled { opacity: .6; cursor: wait; }
    @media (prefers-reduced-motion: reduce) {
        .small-box, .dashboard-quick-link { transition: none; }
        .small-box:hover, .dashboard-quick-link:hover { transform: none; }
    }
    .dashboard-page-header {
        align-items: center;
        gap: 22px;
        margin-bottom: 22px;
        padding: 24px 26px;
        border: 1px solid var(--border-light, var(--border));
        border-radius: 18px;
        background: linear-gradient(115deg, var(--surface) 0%, var(--surface-2) 100%);
        box-shadow: 0 10px 28px rgba(15, 23, 42, .045);
    }
    .dashboard-heading { min-width: 0; }
    .dashboard-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        color: #087b55;
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .15em;
    }
    .dashboard-eyebrow span { color: var(--muted); opacity: .7; }
    .dashboard-page-header .afzalaheer-page-title { align-items: center; gap: 12px; }
    .dashboard-page-header .afzalaheer-page-title h1 {
        color: var(--text);
        font-size: clamp(25px, 3vw, 31px);
        font-weight: 800;
        letter-spacing: -.045em;
    }
    .dashboard-page-header .afzalaheer-page-title small {
        padding: 4px 9px;
        border: 1px solid rgba(8, 123, 85, .16);
        border-radius: 999px;
        background: rgba(8, 123, 85, .07);
        color: #087b55;
        font-size: 10px;
        font-weight: 750;
    }
    .dashboard-subtitle {
        max-width: 650px;
        margin: 8px 0 9px;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.65;
    }
    .dashboard-page-header .afzalaheer-breadcrumb { margin-top: 0; font-size: 11px; }
    .dashboard-page-header .page-actions { flex-wrap: wrap; gap: 9px; }
    .dashboard-page-header .page-actions .button { min-height: 39px; border-radius: 10px; padding: 9px 13px; font-size: 12px; }
    .afzalaheer-kpi-grid { gap: 16px; margin-bottom: 22px; }
    .small-box {
        min-height: 148px;
        border-radius: 16px;
        border-color: rgba(16, 185, 129, .22);
        box-shadow: 0 9px 26px rgba(6, 95, 70, .09);
    }
    .small-box .inner { padding: 20px 20px 13px; }
    .small-box .icon-watermark { top: 14px; inset-inline-end: 16px; color: rgba(255,255,255,.17); }
    .small-box .small-box-sub { font-size: 11px; font-weight: 550; }
    .small-box-footer {
        justify-content: flex-start;
        padding-inline: 20px;
        border-top: 1px solid rgba(255,255,255,.13);
        font-size: 11px;
    }
    .afzalaheer-box { border-radius: 16px; }
    .afzalaheer-box-header { min-height: 58px; }
    .afzalaheer-box-title { gap: 10px; }
    .afzalaheer-box-title > svg { color: #0b9467; }
    .afzalaheer-box-title h2 { font-size: 15px; font-weight: 750; }
    .panel-tag { border-radius: 999px; padding: 5px 9px; font-size: 10px; font-weight: 750; }
    .afzalaheer-box-body { padding: 20px; }
    .afzalaheer-box-footer { border-radius: 0 0 16px 16px; }
    @media (max-width: 700px) {
        .dashboard-page-header { align-items: flex-start; flex-direction: column; padding: 20px; }
        .dashboard-page-header .page-actions { width: 100%; }
        .dashboard-page-header .page-actions .button { flex: 1 1 auto; }
        .afzalaheer-box-header { align-items: flex-start; flex-direction: column; }
        .afzalaheer-box-tools { width: 100%; flex-wrap: wrap; }
    }
    [data-theme="dark"] .dashboard-page-header {
        border-color: var(--border);
        background: linear-gradient(115deg, var(--surface) 0%, var(--surface-2) 100%);
        box-shadow: 0 10px 28px rgba(0, 0, 0, .12);
    }
    [data-theme="dark"] .dashboard-eyebrow,
    [data-theme="dark"] .dashboard-page-header .afzalaheer-page-title small { color: #6ee7b7; }
    [data-theme="dark"] .dashboard-page-header .afzalaheer-page-title small {
        border-color: rgba(110, 231, 183, .2);
        background: rgba(16, 185, 129, .12);
    }

    .dashboard-section-heading {
        display: flex;
        align-items: baseline;
        flex-wrap: wrap;
        gap: 8px 14px;
        margin: 24px 2px 13px;
        padding: 0 2px 10px;
        border-bottom: 1px solid var(--border-light, var(--border));
    }
    .dashboard-section-heading span {
        color: var(--brand);
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .14em;
    }
    .dashboard-section-heading h2 {
        margin: 0;
        color: var(--text);
        font-size: 17px;
        font-weight: 800;
        letter-spacing: -.025em;
    }
    .dashboard-section-heading p {
        flex-basis: 100%;
        margin: -2px 0 0;
        color: var(--muted);
        font-size: 12px;
    }
    [data-theme="dark"] .dashboard-section-heading { border-color: var(--border); }
</style>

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
        <a class="button" href="/admin/license">Review signed update</a>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="page-header dashboard-page-header">
    <div class="dashboard-heading">
        <span class="dashboard-eyebrow">AAF CONTROL CENTER <span aria-hidden="true">/</span> OVERVIEW</span>
        <div class="afzalaheer-page-title">
            <h1>Dashboard</h1>
            <small>Workspace overview</small>
        </div>
        <p class="dashboard-subtitle">A clear view of your website performance, audience activity and platform operations.</p>
        <div class="afzalaheer-breadcrumb">
            <a href="/admin">Home</a>
            <span aria-hidden="true">&rsaquo;</span>
            <span>Dashboard</span>
        </div>
    </div>
    <div class="page-actions">
        <?php if (!empty($canViewAudit)): ?><a class="button secondary" href="/admin/audit">View audit trail</a><?php endif; ?>
        <?php if (!empty($canViewBackups)): ?><a class="button" href="/admin/backups">Create backup</a><?php endif; ?>
    </div>
</div>

<?php if (!empty($canViewAnalytics) || !empty($canViewUsers)): ?>
<section class="afzalaheer-kpi-grid" id="live-stats" aria-label="Website and account metrics">
    <?php if (!empty($canViewAnalytics)): ?>
    <article class="small-box bg-aqua">
        <div class="inner">
            <h3 id="liveOnline"><?= number_format((int) ($analytics['online'] ?? 0)) ?></h3>
            <p>Users Online</p>
            <span class="small-box-sub"><span class="live-dot" style="background:#fff;box-shadow:none" aria-hidden="true"></span> Active in last 5 minutes</span>
        </div>
        <div class="icon-watermark" aria-hidden="true">
            <svg width="68" height="68" viewBox="0 0 24 24" fill="currentColor"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
        </div>
        <a class="small-box-footer" href="#analytics">More info <span aria-hidden="true">&rarr;</span></a>
    </article>

    <article class="small-box bg-green">
        <div class="inner">
            <h3 id="livePageviews"><?= number_format((int) ($analytics['pageviews_today'] ?? 0)) ?></h3>
            <p>Today Pageviews</p>
            <span class="small-box-sub">UTC day · public pages</span>
        </div>
        <div class="icon-watermark" aria-hidden="true">
            <svg width="68" height="68" viewBox="0 0 24 24" fill="currentColor"><path d="M3 13h2v8H3v-8zm4-6h2v14H7V7zm4 4h2v10h-2V11zm4-8h2v18h-2V3zm4 9h2v9h-2v-9z"/></svg>
        </div>
        <a class="small-box-footer" href="#analytics">More info <span aria-hidden="true">&rarr;</span></a>
    </article>
    <?php endif; ?>

    <?php if (!empty($canViewUsers)): ?>
    <article class="small-box bg-yellow">
        <div class="inner">
            <h3><?= number_format((int) ($kpis['new_users_today'] ?? 0)) ?></h3>
            <p>New users today</p>
            <span class="small-box-sub"><?= number_format((int) ($kpis['users'] ?? 0)) ?> total registered accounts</span>
        </div>
        <div class="icon-watermark" aria-hidden="true">
            <svg width="68" height="68" viewBox="0 0 24 24" fill="currentColor"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
        </div>
        <a class="small-box-footer" href="/admin/users">Manage users <span aria-hidden="true">&rarr;</span></a>
    </article>
    <?php endif; ?>

    <?php if (!empty($canViewAnalytics)): ?>
    <article class="small-box bg-red">
        <div class="inner">
            <h3 id="liveUnique"><?= number_format((int) ($analytics['unique_visitors_today'] ?? 0)) ?></h3>
            <p>Today Unique Visitors</p>
            <span class="small-box-sub">Privacy-preserving estimate</span>
        </div>
        <div class="icon-watermark" aria-hidden="true">
            <svg width="68" height="68" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
        </div>
        <a class="small-box-footer" href="#top-analytics">Audience &amp; tools <span aria-hidden="true">&rarr;</span></a>
    </article>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!empty($canViewAnalytics)): ?>
<section class="afzalaheer-box box-info" id="analytics">
    <header class="afzalaheer-box-header">
        <div class="afzalaheer-box-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
            <h2>Pageviews History</h2>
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
            <p class="muted-copy">Seven-day comparison of daily public pageviews and unique visitors.</p>
            <div class="afzalaheer-chart-legend" aria-label="Chart legend">
                <span><i aria-hidden="true"></i> Pageviews</span>
                <span><i class="unique" aria-hidden="true"></i> Unique visitors</span>
            </div>
            <div class="afzalaheer-chart-stage">
                <svg class="afzalaheer-area-svg" viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" role="img" aria-label="Seven-day SVG area chart of daily public pageviews and unique visitors">
                    <defs>
                        <linearGradient id="afzalaheerViewsGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#00c0ef" stop-opacity="0.38"/>
                            <stop offset="100%" stop-color="#00c0ef" stop-opacity="0.03"/>
                        </linearGradient>
                        <linearGradient id="afzalaheerUniqueGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#00a65a" stop-opacity="0.32"/>
                            <stop offset="100%" stop-color="#00a65a" stop-opacity="0.03"/>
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
                            data-chart-views="<?= (int) $pt['val'] ?>"
                            data-chart-unique="<?= (int) $pt['unique'] ?>"
                        >
                            <title><?= htmlspecialchars($pt['date'] . ': ' . number_format($pt['val']) . ' pageviews, ' . number_format($pt['unique']) . ' unique visitors', ENT_QUOTES, 'UTF-8') ?></title>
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
                            data-chart-views="<?= (int) $pt['val'] ?>"
                            data-chart-unique="<?= (int) $pt['unique'] ?>"
                        >
                            <title><?= htmlspecialchars($pt['date'] . ': ' . number_format($pt['val']) . ' pageviews, ' . number_format($pt['unique']) . ' unique visitors', ENT_QUOTES, 'UTF-8') ?></title>
                        </circle>
                    <?php endforeach; ?>
                </svg>
                <div class="afzalaheer-chart-tooltip" id="afzalaheerChartTooltip" role="status"></div>
            </div>

            <details class="afzalaheer-chart-table-wrap" open>
                <summary>Exact daily traffic totals (UTC)</summary>
                <div class="table-wrap" style="margin-top:8px">
                    <table>
                        <thead><tr><th scope="col">Date</th><th scope="col">Pageviews</th><th scope="col">Unique visitors</th></tr></thead>
                        <tbody>
                        <?php foreach ($dailyTrend as $day): ?>
                            <tr>
                                <th scope="row" style="background:transparent;border-bottom:1px solid var(--border-light, var(--border))"><?= htmlspecialchars((string) ($day['date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></th>
                                <td><?= number_format(max(0, (int) ($day['pageviews'] ?? 0))) ?></td>
                                <td><?= number_format(max(0, (int) ($day['unique_visitors'] ?? 0))) ?></td>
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
                <thead><tr><th>Tool Name</th><th>Username</th><th>User Location</th><th>Time</th></tr></thead>
                <tbody>
                <?php foreach (($analytics['recent'] ?? []) as $visit): ?>
                    <?php
                    $toolSlug = trim((string) ($visit['tool_slug'] ?? ''));
                    $visitPath = (string) ($visit['path'] ?? '/');
                    $displayTool = $toolSlug !== '' ? ucwords(str_replace('-', ' ', $toolSlug)) : $visitPath;
                    $toolHref = $toolSlug !== '' ? '/tools/' . rawurlencode($toolSlug) : $visitPath;
                    $username = trim((string) ($visit['username'] ?? 'Guest'));
                    $country = (string) ($visit['country_code'] ?? '—');
                    ?>
                    <tr>
                        <td><a class="tool-link" href="<?= htmlspecialchars($toolHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($displayTool, ENT_QUOTES, 'UTF-8') ?></a></td>
                        <td><span class="afzalaheer-badge neutral"><?= htmlspecialchars($username !== '' ? $username : 'Guest', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><span class="afzalaheer-badge aqua"><?= htmlspecialchars($country !== '' ? $country : '—', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars((string) ($visit['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($analytics['recent'])): ?>
                    <tr><td colspan="4" class="empty-state">No visitor activity yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="afzalaheer-box-footer">
            <span>Public page &amp; SEO tool visits</span>
            <span>Visitor IPs redacted</span>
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
                <a class="button secondary" style="min-height:28px;font-size:12px" href="/admin/miscellaneous">Operations</a>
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
                <?php if (!empty($canViewTools)): ?><a class="button secondary" style="min-height:28px;font-size:12px" href="/admin/tools">Tools Management</a><?php endif; ?>
                <?php if (!empty($canViewUsers)): ?><a class="button secondary" style="min-height:28px;font-size:12px" href="/admin/users">Manage users</a><?php endif; ?>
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
                <?php if (!empty($canViewTools)): ?><a class="dashboard-quick-link" href="/admin/tools"><strong>SEO Tools</strong><small>Manage tools &amp; status</small></a><?php endif; ?>
                <?php if (!empty($canViewUsers)): ?><a class="dashboard-quick-link" href="/admin/users"><strong>Users</strong><small>Accounts and access</small></a><?php endif; ?>
                <?php if (!empty($canViewThemes)): ?><a class="dashboard-quick-link" href="/admin/themes"><strong>Interface</strong><small>Themes &amp; branding</small></a><?php endif; ?>
                <?php if (!empty($canViewAddons)): ?><a class="dashboard-quick-link" href="/admin/addons"><strong>Addons</strong><small>Extension packages</small></a><?php endif; ?>
                <?php if (!empty($canViewSeo)): ?><a class="dashboard-quick-link" href="/admin/seo"><strong>Sitemap &amp; SEO</strong><small>Indexing and redirects</small></a><?php endif; ?>
                <?php if (!empty($canViewAds)): ?><a class="dashboard-quick-link" href="/admin/ads"><strong>Advertisements</strong><small>Ad slots &amp; GDPR</small></a><?php endif; ?>
                <?php if (!empty($canViewBlog)): ?><a class="dashboard-quick-link" href="/admin/blog"><strong>Pages &amp; Blog</strong><small>Content management</small></a><?php endif; ?>
                <?php if (!empty($canViewSettings)): ?><a class="dashboard-quick-link" href="/admin/basic-settings"><strong>Basic Settings</strong><small>Site identity, SEO &amp; social links</small></a><?php endif; ?>
                <?php if (!empty($canViewDiagnostics)): ?><a class="dashboard-quick-link" href="/admin/miscellaneous"><strong>Operations</strong><small>Platform diagnostics &amp; health</small></a><a class="dashboard-quick-link" href="/admin/adblock-diagnostics"><strong>Adblock Detection</strong><small>Ad delivery browser check</small></a><?php endif; ?>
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
                <a class="button secondary" style="min-height:28px;font-size:12px" href="/admin/audit">View all</a>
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
                    <div style="margin-top:12px"><a class="button" href="/admin/license">Review signed update</a></div>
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
      tooltip.innerHTML = '<strong>' + date.replace(/[<>&"]/g, '') + '</strong><br>Pageviews: ' + views + '<br>Unique: ' + unique;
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
      const response = await fetch('/admin/analytics/live', {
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
    const points = Array.from(document.querySelectorAll('.afzalaheer-chart-dot'));
    if (!points.length) {
      if (status) status.textContent = 'No chart history is available to export';
      return;
    }
    const quote = value => '"' + String(value ?? '').replace(/"/g, '""') + '"';
    const rows = [['Date (UTC)', 'Pageviews', 'Unique visitors']];
    points.forEach(point => rows.push([
      point.getAttribute('data-chart-date') || '',
      Number(point.getAttribute('data-chart-views') || 0),
      Number(point.getAttribute('data-chart-unique') || 0)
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