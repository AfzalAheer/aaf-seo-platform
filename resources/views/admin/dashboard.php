<?php
$analytics = $analytics ?? [];
$recentAudit = $recentAudit ?? [];
$recentUsers = $recentUsers ?? [];
$serverSnapshot = $serverSnapshot ?? [];
$kpis = $kpis ?? [];
$dailyTrend = $analytics['daily_trend'] ?? [];
$maxTrend = max(1, ...array_map(static fn (array $day): int => max((int) ($day['pageviews'] ?? 0), (int) ($day['unique_visitors'] ?? 0)), $dailyTrend));
?>
<style nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    .dashboard-trend { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:12px; align-items:end; min-height:190px; }
    .dashboard-trend-day { min-width:0; display:flex; flex-direction:column; align-items:center; gap:8px; }
    .dashboard-trend-track { height:132px; width:100%; display:flex; align-items:flex-end; justify-content:center; border-bottom:1px solid var(--border); }
    .dashboard-trend-bar { width:min(34px,70%); min-height:3px; border-radius:7px 7px 2px 2px; background:linear-gradient(180deg,#34d399,#059669); }
    .dashboard-trend-bars { display:flex; align-items:flex-end; justify-content:center; gap:4px; width:100%; height:100%; }
    .dashboard-trend-bar { width:min(18px,38%); }
    .dashboard-trend-bar.unique { background:linear-gradient(180deg,#93c5fd,#2563eb); }
    .dashboard-trend-legend { display:flex; flex-wrap:wrap; gap:14px; margin:14px 0 8px; color:var(--muted); font-size:12px; }
    .dashboard-trend-legend span { display:inline-flex; align-items:center; gap:6px; }
    .dashboard-trend-legend i { display:inline-block; width:10px; height:10px; border-radius:3px; background:#059669; }
    .dashboard-trend-legend i.unique { background:#2563eb; }
    .dashboard-trend-data { width:100%; border-collapse:collapse; margin-top:12px; font-size:12px; }
    .dashboard-trend-data th,.dashboard-trend-data td { padding:7px 9px; text-align:right; border-bottom:1px solid var(--border); }
    .dashboard-trend-data th:first-child,.dashboard-trend-data td:first-child { text-align:left; }
    .dashboard-trend-value { font-size:11px; color:var(--muted); font-weight:700; text-align:center; overflow-wrap:anywhere; }
    .dashboard-trend-label { font-size:11px; color:var(--muted); }
    .dashboard-stat-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
    .dashboard-stat { border:1px solid var(--border); background:var(--surface-2); border-radius:10px; padding:13px; min-width:0; }
    .dashboard-stat strong { display:block; font-size:22px; line-height:1.3; }
    .dashboard-stat span { color:var(--muted); font-size:12px; }
    .dashboard-runtime-list { display:grid; gap:10px; }
    .dashboard-runtime-row { display:flex; justify-content:space-between; gap:12px; padding-bottom:9px; border-bottom:1px solid var(--border); }
    .dashboard-runtime-row:last-child { border-bottom:0; padding-bottom:0; }
    .dashboard-status { font-weight:700; font-size:12px; }
    .dashboard-status.ok { color:var(--success); }
    .dashboard-status.missing { color:var(--warning); }
    .dashboard-quick-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .dashboard-quick-link { display:flex; flex-direction:column; gap:3px; border:1px solid var(--border); border-radius:9px; padding:12px; text-decoration:none; background:var(--surface-2); }
    .dashboard-quick-link:hover { border-color:var(--brand); }
    .dashboard-quick-link small { color:var(--muted); }
    .dashboard-table-note { color:var(--muted); font-size:12px; }
    @media (max-width:900px) { .dashboard-stat-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:520px) { .dashboard-trend { gap:5px; } .dashboard-trend-track { height:100px; } .dashboard-quick-grid { grid-template-columns:1fr; } }
</style>

<?php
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
?>
<?php if (is_array($updateNotice) && !empty($updateNotice['available'])): ?>
<section class="card" style="margin-bottom:16px;border-color:#86efac">
    <strong>AAF update <?= htmlspecialchars((string) ($updateNotice['version'] ?? ''), ENT_QUOTES, 'UTF-8') ?> is available.</strong>
    <p>Installed version: <?= htmlspecialchars((string) ($updateNotice['current_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?>.</p>
    <p><?= nl2br(htmlspecialchars((string) ($updateNotice['notes'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
    <?php if (!empty($canViewLicense)): ?><a class="button" href="/admin/license">Review signed update</a><?php endif; ?>
</section>
<?php endif; ?>

<div class="page-header">
    <div>
        <span class="eyebrow">AAF CONTROL CENTER</span>
        <h1>Dashboard overview</h1>
        <p>Website activity, audience, recent administration and platform health.</p>
    </div>
    <div class="page-actions">
        <?php if (!empty($canViewAudit)): ?><a class="button secondary" href="/admin/audit">Audit trail</a><?php endif; ?>
        <?php if (!empty($canViewBackups)): ?><a class="button" href="/admin/backups">Backups</a><?php endif; ?>
    </div>
</div>

<?php if (!empty($canViewAnalytics) || !empty($canViewUsers)): ?>
<section class="kpi-grid" aria-label="Website and account metrics">
    <?php if (!empty($canViewAnalytics)): ?>
    <article class="card kpi"><span class="kpi-label">Visitors online</span><strong class="kpi-value" id="liveOnline"><?= number_format((int) ($analytics['online'] ?? 0)) ?></strong><span class="kpi-change"><span class="live-dot"></span> Active in last 5 minutes</span></article>
    <article class="card kpi"><span class="kpi-label">Pageviews today</span><strong class="kpi-value" id="livePageviews"><?= number_format((int) ($analytics['pageviews_today'] ?? 0)) ?></strong><span class="kpi-change">UTC day · public pages</span></article>
    <article class="card kpi"><span class="kpi-label">Unique visitors today</span><strong class="kpi-value" id="liveUnique"><?= number_format((int) ($analytics['unique_visitors_today'] ?? 0)) ?></strong><span class="kpi-change">Privacy-preserving estimate</span></article>
    <?php endif; ?>
    <?php if (!empty($canViewUsers)): ?>
    <article class="card kpi"><span class="kpi-label">New users today</span><strong class="kpi-value"><?= number_format((int) ($kpis['new_users_today'] ?? 0)) ?></strong><span class="kpi-change"><?= number_format((int) ($kpis['users'] ?? 0)) ?> total registered accounts</span></article>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!empty($canViewAnalytics)): ?>
<section class="panel" id="analytics" style="margin-bottom:16px">
    <header class="panel-header"><div><h2>Traffic overview</h2><p class="panel-subtitle">Daily public pageviews and unique visitors · last 7 UTC days</p></div><span class="panel-tag">7 days</span></header>
    <div class="panel-body">
        <?php if (!empty($dailyTrend)): ?>
            <div class="dashboard-trend-legend" aria-label="Chart legend">
                <span><i aria-hidden="true"></i> Pageviews</span>
                <span><i class="unique" aria-hidden="true"></i> Unique visitors</span>
            </div>
            <div class="dashboard-trend" role="img" aria-label="Seven-day comparison of daily public pageviews and unique visitors. Exact values are provided in the table below.">
                <?php foreach ($dailyTrend as $day): ?>
                    <?php
                    $views = max(0, (int) ($day['pageviews'] ?? 0));
                    $uniqueVisitors = max(0, (int) ($day['unique_visitors'] ?? 0));
                    $viewsHeight = $views > 0 ? max(3, (int) round(($views / $maxTrend) * 100)) : 0;
                    $uniqueHeight = $uniqueVisitors > 0 ? max(3, (int) round(($uniqueVisitors / $maxTrend) * 100)) : 0;
                    ?>
                    <div class="dashboard-trend-day">
                        <span class="dashboard-trend-value"><?= number_format($views) ?> / <?= number_format($uniqueVisitors) ?></span>
                        <div class="dashboard-trend-track">
                            <div class="dashboard-trend-bars">
                                <span class="dashboard-trend-bar" style="height:<?= $viewsHeight ?>%"></span>
                                <span class="dashboard-trend-bar unique" style="height:<?= $uniqueHeight ?>%"></span>
                            </div>
                        </div>
                        <span class="dashboard-trend-label"><?= htmlspecialchars(gmdate('D', strtotime((string) ($day['date'] ?? 'now'))), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="table-wrap"><table class="dashboard-trend-data">
                <caption class="dashboard-table-note">Exact daily traffic totals (UTC)</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Pageviews</th><th scope="col">Unique visitors</th></tr></thead>
                <tbody>
                <?php foreach ($dailyTrend as $day): ?>
                    <tr>
                        <th scope="row"><?= htmlspecialchars((string) ($day['date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></th>
                        <td><?= number_format(max(0, (int) ($day['pageviews'] ?? 0))) ?></td>
                        <td><?= number_format(max(0, (int) ($day['unique_visitors'] ?? 0))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <p class="dashboard-table-note">Unique visitors are estimates based on rotating, one-day HMAC session identifiers. No raw IP addresses or full user-agent strings are shown.</p>
        <?php else: ?>
            <p class="empty-state">Trend data is not available yet.</p>
        <?php endif; ?>
    </div>
</section>

<section class="grid-2 dashboard-panels">
    <article class="panel">
        <header class="panel-header"><div><h2>Top pages today</h2><p class="panel-subtitle">Most visited public pages and tools</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body">
            <?php if (!empty($analytics['top_pages'])): ?>
                <div class="rank-list">
                <?php $maxPage = max(1, ...array_values($analytics['top_pages'])); foreach ($analytics['top_pages'] as $path => $views): ?>
                    <div class="rank-row"><div class="rank-label"><span><?= htmlspecialchars((string) $path, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $views) ?></strong></div><div class="rank-track"><span style="width:<?= min(100, (int) round(((int) $views / $maxPage) * 100)) ?>%"></span></div></div>
                <?php endforeach; ?>
                </div>
            <?php else: ?><p class="empty-state">No public pageviews recorded yet.</p><?php endif; ?>
        </div>
    </article>
    <article class="panel">
        <header class="panel-header"><div><h2>Audience snapshot</h2><p class="panel-subtitle">Country and device breakdown</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body">
            <h3 class="mini-heading">Top countries</h3>
            <?php if (!empty($analytics['countries'])): ?>
                <div class="country-list"><?php foreach ($analytics['countries'] as $country => $count): ?><div><span><?= htmlspecialchars((string) $country, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $count) ?></strong></div><?php endforeach; ?></div>
            <?php else: ?><p class="muted-copy">Country attribution is unavailable until a trusted Cloudflare country header is configured.</p><?php endif; ?>
            <h3 class="mini-heading device-heading">Devices</h3>
            <div class="device-grid"><?php foreach (($analytics['devices'] ?? []) as $device => $count): ?><div class="device-stat"><span><?= htmlspecialchars(ucfirst((string) $device), ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $count) ?></strong></div><?php endforeach; ?></div>
        </div>
    </article>
</section>

<section class="grid-2 dashboard-panels">
    <article class="panel">
        <header class="panel-header"><div><h2>Top tools today</h2><p class="panel-subtitle">Most frequently visited SEO tools</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body">
            <?php if (!empty($analytics['top_tools'])): ?>
                <div class="rank-list"><?php $maxTool = max(1, ...array_values($analytics['top_tools'])); foreach ($analytics['top_tools'] as $tool => $uses): ?>
                    <div class="rank-row"><div class="rank-label"><span><?= htmlspecialchars((string) $tool, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $uses) ?></strong></div><div class="rank-track"><span style="width:<?= min(100, (int) round(((int) $uses / $maxTool) * 100)) ?>%"></span></div></div>
                <?php endforeach; ?></div>
            <?php else: ?><p class="empty-state">No tool visits recorded today.</p><?php endif; ?>
        </div>
    </article>
    <article class="panel">
        <header class="panel-header"><div><h2>Traffic sources</h2><p class="panel-subtitle">Referring hostnames only; query strings are discarded</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body">
            <?php if (!empty($analytics['referrers'])): ?>
                <div class="country-list"><?php foreach ($analytics['referrers'] as $host => $count): ?><div><span><?= htmlspecialchars((string) $host, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int) $count) ?></strong></div><?php endforeach; ?></div>
            <?php else: ?><p class="empty-state">No external referrers recorded today.</p><?php endif; ?>
        </div>
    </article>
</section>

<section class="panel dashboard-recent" style="margin-bottom:16px">
    <header class="panel-header"><div><h2>Recent visitor activity</h2><p class="panel-subtitle">Recent public page visits · visitor identities are not exposed</p></div><span class="panel-tag">30-day retention</span></header>
    <div class="table-wrap"><table><thead><tr><th>Page / tool</th><th>Country</th><th>Device</th><th>Referrer</th><th>Visited at (UTC)</th></tr></thead><tbody>
    <?php foreach (($analytics['recent'] ?? []) as $visit): ?><tr><td><strong><?= htmlspecialchars((string) ($visit['path'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td><td><?= htmlspecialchars((string) ($visit['country_code'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(ucfirst((string) ($visit['device_type'] ?? 'unknown')), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) ($visit['referrer_host'] ?? 'Direct / unknown'), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) ($visit['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
    <?php if (empty($analytics['recent'])): ?><tr><td colspan="5" class="empty-state">No visitor activity yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php else: ?>
<section class="panel" style="margin-bottom:16px"><div class="panel-body"><p class="empty-state">Analytics details are not available to your administrator role.</p></div></section>
<?php endif; ?>

<section class="grid-2 dashboard-panels">
    <?php if (!empty($canViewUsers)): ?>
    <article class="panel">
        <header class="panel-header"><div><h2>Latest registered users</h2><p class="panel-subtitle">Most recent account registrations</p></div><?php if (!empty($canViewUsers)): ?><a class="button secondary" href="/admin/users">Manage users</a><?php endif; ?></header>
        <div class="table-wrap"><table><thead><tr><th>Name</th><th>Status</th><th>Registered (UTC)</th></tr></thead><tbody>
        <?php foreach ($recentUsers as $user): ?>
            <tr><td><strong><?= htmlspecialchars((string) ($user['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td><td><?= htmlspecialchars(ucfirst((string) ($user['status'] ?? 'unknown')), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) ($user['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!empty($recentUsersError)): ?>
            <tr><td colspan="3" class="empty-state">Latest user records are temporarily unavailable.</td></tr>
        <?php elseif (empty($recentUsers)): ?>
            <tr><td colspan="3" class="empty-state">No user accounts have been registered yet.</td></tr>
        <?php endif; ?>
        </tbody></table></div>
    </article>
    <?php endif; ?>
    <?php if (!empty($canViewAudit)): ?>
<article class="panel">
        <header class="panel-header"><div><h2>Recent admin activity</h2><p class="panel-subtitle">Latest recorded control-panel actions</p></div><a class="button secondary" href="/admin/audit">View all</a></header>
        <div class="table-wrap"><table><thead><tr><th>Action</th><th>Area</th><th>Time (UTC)</th></tr></thead><tbody>
        <?php foreach ($recentAudit as $event): ?><tr><td><?= htmlspecialchars((string) ($event['action'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) ($event['entity_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) ($event['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
        <?php if (!empty($recentAuditError)): ?>
            <tr><td colspan="3" class="empty-state">Recent administrative activity is temporarily unavailable.</td></tr>
        <?php elseif (empty($recentAudit)): ?>
            <tr><td colspan="3" class="empty-state">No administrative events recorded.</td></tr>
        <?php endif; ?>
        </tbody></table></div>
    </article>
<?php endif; ?>
</section>
<?php if (!empty($canViewAuthHistory)): ?>
<section class="panel dashboard-recent" style="margin-bottom:16px">
    <header class="panel-header">
        <div><h2>Administrator login history</h2><p class="panel-subtitle">Recent successful and failed sign-in attempts for administrator accounts</p></div>
        <span class="panel-tag">Latest 9</span>
    </header>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Administrator</th><th>Result</th><th>Method</th><th>Browser</th><th>Time (UTC)</th></tr></thead>
            <tbody>
            <?php foreach (($adminLoginHistory ?? []) as $login): ?>
                <tr>
                    <td><strong><?= htmlspecialchars((string) ($login['name'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars((string) ($login['event'] ?? 'Sign-in event'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($login['method'] ?? 'other'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($login['browser'] ?? 'Unknown browser'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($login['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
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
    <p class="dashboard-table-note">Network addresses, attempted email identifiers and full browser signatures are not displayed.</p>
</section>
<?php endif; ?>

<section class="grid-2 dashboard-panels">
    <article class="panel">
        <header class="panel-header"><div><h2>Platform snapshot</h2><p class="panel-subtitle">Current application inventory</p></div></header>
        <div class="panel-body">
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
                <?php if (!empty($canViewAudit)): ?><div class="dashboard-stat"><strong><?= number_format((int) ($kpis['audit'] ?? 0)) ?></strong><span>Audit events</span></div><?php endif; ?>
            </div>
            <?php else: ?>
            <p class="empty-state">Platform inventory metrics are not available to your administrator role.</p>
            <?php endif; ?>
            <h3 class="mini-heading" style="margin-top:18px">Quick access</h3>
            <div class="dashboard-quick-grid">
                <?php if (!empty($canViewTools)): ?><a class="dashboard-quick-link" href="/admin/tools"><strong>Tools manager</strong><small>Configure SEO tools</small></a><?php endif; ?>
                <?php if (!empty($canViewUsers)): ?><a class="dashboard-quick-link" href="/admin/users"><strong>User manager</strong><small>Accounts and access</small></a><?php endif; ?>
                <?php if (!empty($canViewThemes)): ?><a class="dashboard-quick-link" href="/admin/themes"><strong>Themes</strong><small>Appearance and branding</small></a><?php endif; ?>
                <?php if (!empty($canViewAddons)): ?><a class="dashboard-quick-link" href="/admin/addons"><strong>AddonsAF</strong><small>Extension packages</small></a><?php endif; ?>
                <?php if (!empty($canViewSeo)): ?><a class="dashboard-quick-link" href="/admin/seo"><strong>SEO settings</strong><small>Indexing and redirects</small></a><?php endif; ?>
                <?php if (!empty($canViewDiagnostics)): ?><a class="dashboard-quick-link" href="/admin/diagnostics"><strong>Diagnostics</strong><small>System checks</small></a><?php endif; ?>
                <?php if (!empty($canViewAds)): ?><a class="dashboard-quick-link" href="/admin/ads"><strong>Ads & AdSense</strong><small>Ad placements and consent</small></a><?php endif; ?>
                <?php if (!empty($canViewBlog)): ?><a class="dashboard-quick-link" href="/admin/blog"><strong>Blog CMS</strong><small>Posts and categories</small></a><?php endif; ?>
            </div>
        </div>
    </article>
    <?php if (!empty($canViewDiagnostics)): ?>
    <article class="panel">
        <header class="panel-header"><div><h2>Runtime environment</h2><p class="panel-subtitle">Safe application-level diagnostics</p></div><?php if (!empty($canViewDiagnostics)): ?><a class="button secondary" href="/admin/diagnostics">Full diagnostics</a><?php endif; ?></header>
        <div class="panel-body">
            <div class="dashboard-runtime-list">
                <div class="dashboard-runtime-row"><span>PHP runtime</span><strong><?= htmlspecialchars((string) ($serverSnapshot['php_version'] ?? PHP_VERSION), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div class="dashboard-runtime-row"><span>Database driver</span><strong><?= htmlspecialchars((string) ($serverSnapshot['database_driver'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div class="dashboard-runtime-row"><span>Database version</span><strong><?= htmlspecialchars((string) ($serverSnapshot['database_version'] ?? 'Not reported'), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div class="dashboard-runtime-row"><span>Database metadata status</span><strong class="dashboard-status <?= ($serverSnapshot['database_status'] ?? '') === 'available' ? 'ok' : 'missing' ?>"><?= ($serverSnapshot['database_status'] ?? '') === 'available' ? 'Available' : 'Not available' ?></strong></div>
                <?php foreach (($serverSnapshot['extensions'] ?? []) as $extension => $available): ?>
                    <div class="dashboard-runtime-row"><span><?= htmlspecialchars((string) $extension, ENT_QUOTES, 'UTF-8') ?></span><strong class="dashboard-status <?= $available ? 'ok' : 'missing' ?>"><?= $available ? 'Available' : 'Unavailable' ?></strong></div>
                <?php endforeach; ?>
                <div class="dashboard-runtime-row"><span>Disk metrics status</span><strong class="dashboard-status <?= ($serverSnapshot['disk_status'] ?? '') === 'available' ? 'ok' : 'missing' ?>"><?= ($serverSnapshot['disk_status'] ?? '') === 'available' ? 'Available' : 'Not available' ?></strong></div>
                <div class="dashboard-runtime-row"><span>Disk capacity</span><strong><?= $formatDashboardBytes($serverSnapshot['disk_total_bytes'] ?? null) ?></strong></div>
                <div class="dashboard-runtime-row"><span>Disk free</span><strong><?= $formatDashboardBytes($serverSnapshot['disk_free_bytes'] ?? null) ?></strong></div>
                <div class="dashboard-runtime-row"><span>Application storage size</span><strong><?= ($serverSnapshot['storage_status'] ?? '') === 'available' ? $formatDashboardBytes($serverSnapshot['storage_bytes'] ?? null) : (($serverSnapshot['storage_status'] ?? '') === 'limit_reached' ? 'Scan limit reached' : 'Not available') ?></strong></div>
                <div class="dashboard-runtime-row"><span>Storage writable</span><strong class="dashboard-status <?= !empty($serverSnapshot['storage_writable']) ? 'ok' : 'missing' ?>"><?= !empty($serverSnapshot['storage_writable']) ? 'Yes' : 'No / unavailable' ?></strong></div>
            </div>
            <p class="dashboard-table-note" style="margin-top:14px">This panel does not expose server IPs, raw visitor IPs, filesystem paths, or operating-system process details.</p>
        </div>
    </article>
    <?php endif; ?>
</section>

<section class="panel dashboard-recent" style="margin-bottom:16px">
    <header class="panel-header">
        <div><h2>Latest release announcements</h2><p class="panel-subtitle">Release notes from the locally cached, signature-verified update check</p></div>
        <span class="panel-tag">Signed update feed</span>
    </header>
    <div class="panel-body">
        <?php if (is_array($releaseAnnouncement)): ?>
            <h3><?= htmlspecialchars('AAF ' . (string) $releaseAnnouncement['version'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="dashboard-table-note">Installed: <?= htmlspecialchars((string) ($releaseAnnouncement['installed_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?> · Verified latest: <?= htmlspecialchars((string) $releaseAnnouncement['version'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (!empty($releaseAnnouncement['published_at'])): ?>
                <p class="dashboard-table-note">Published: <?= htmlspecialchars((string) $releaseAnnouncement['published_at'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (!empty($releaseAnnouncement['notes'])): ?>
                <p><?= nl2br(htmlspecialchars((string) $releaseAnnouncement['notes'], ENT_QUOTES, 'UTF-8')) ?></p>
            <?php else: ?>
                <p class="empty-state">This verified release did not include announcement notes.</p>
            <?php endif; ?>
            <p class="dashboard-table-note">Last verified check: <?= htmlspecialchars((string) ($releaseAnnouncement['checked_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?> UTC</p>
            <?php if (!empty($canViewLicense) && is_array($updateNotice) && !empty($updateNotice['available'])): ?>
                <a class="button secondary" href="/admin/license">Review signed update</a>
            <?php endif; ?>
        <?php elseif (($releaseAnnouncementState ?? '') === 'stale'): ?>
            <p class="empty-state">The cached signed release check is older than seven days. Refresh it with the scheduled update-check task.</p>
        <?php elseif (($releaseAnnouncementState ?? '') === 'no_release'): ?>
            <p class="empty-state">The latest update check completed successfully; the update service reported no published release.</p>
        <?php elseif (($releaseAnnouncementState ?? '') === 'unverified'): ?>
            <p class="empty-state">The cached update status has no verified signed manifest. Update availability is not being shown.</p>
        <?php elseif (($releaseAnnouncementState ?? '') === 'unavailable'): ?>
            <p class="empty-state">Release announcements are temporarily unavailable. The dashboard did not contact an external service.</p>
        <?php elseif (($releaseAnnouncementState ?? '') === 'fresh'): ?>
            <p class="empty-state">The latest signed update check did not include a release announcement.</p>
        <?php else: ?>
            <p class="empty-state">No verified release announcement is cached yet. Run the signed update-check task to populate this panel.</p>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($canViewAnalytics)): ?>
<script nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
(() => {
  const number = value => new Intl.NumberFormat().format(Number(value || 0));
  const refresh = async () => {
    try {
      const response = await fetch('/admin/analytics/live', {credentials:'same-origin', headers:{'Accept':'application/json'}});
      if (!response.ok) return;
      const data = await response.json();
      const online = document.getElementById('liveOnline');
      const views = document.getElementById('livePageviews');
      const unique = document.getElementById('liveUnique');
      if (online) online.textContent = number(data.online);
      if (views) views.textContent = number(data.pageviews_today);
      if (unique) unique.textContent = number(data.unique_visitors_today);
    } catch (_) {}
  };
  window.setInterval(refresh, 30000);
})();
</script>
<?php endif; ?>
