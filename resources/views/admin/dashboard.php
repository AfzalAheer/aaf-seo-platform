<?php
$analytics = $analytics ?? [];
$recentAudit = $recentAudit ?? [];
$catalog = $catalog ?? [];
?>
<?php
$updateNoticePath = dirname(__DIR__, 3) . '/storage/update-status.json';
$updateNotice = is_file($updateNoticePath) ? json_decode((string) @file_get_contents($updateNoticePath), true) : null;
if (is_array($updateNotice) && !empty($updateNotice['available'])):
?>
<section class="card" style="margin-bottom:16px;border-color:#86efac">
    <strong>AAF update <?= htmlspecialchars((string)($updateNotice['version'] ?? ''), ENT_QUOTES, 'UTF-8') ?> is available.</strong>
    <p><?= nl2br(htmlspecialchars((string)($updateNotice['notes'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></p>
    <a class="button" href="/admin/license">Review signed update</a>
</section>
<?php endif; ?>

<div class="page-header">
    <div>
        <span class="eyebrow">AAF CONTROL CENTER</span>
        <h1>Dashboard overview</h1>
        <p>Your website activity, audience and platform health at a glance.</p>
    </div>
    <div class="page-actions">
        <a class="button secondary" href="/admin/audit">Audit trail</a>
        <a class="button" href="/admin/backups">Create backup</a>
    </div>
</div>

<section class="kpi-grid" aria-label="Website analytics">
    <article class="card kpi"><span class="kpi-label">Visitors online</span><strong class="kpi-value" id="liveOnline"><?= number_format((int)($analytics['online'] ?? 0)) ?></strong><span class="kpi-change"><span class="live-dot"></span> Active in last 5 minutes</span></article>
    <article class="card kpi"><span class="kpi-label">Pageviews today</span><strong class="kpi-value" id="livePageviews"><?= number_format((int)($analytics['pageviews_today'] ?? 0)) ?></strong><span class="kpi-change">UTC day · all public pages</span></article>
    <article class="card kpi"><span class="kpi-label">Unique visitors today</span><strong class="kpi-value" id="liveUnique"><?= number_format((int)($analytics['unique_visitors_today'] ?? 0)) ?></strong><span class="kpi-change">Privacy-preserving session estimate</span></article>
    <article class="card kpi"><span class="kpi-label">Registered users</span><strong class="kpi-value"><?= number_format((int)($kpis['users'] ?? 0)) ?></strong><span class="kpi-change">All registered accounts</span></article>
</section>

<section class="grid-2 dashboard-panels">
    <article class="panel">
        <header class="panel-header"><div><h2>Top pages today</h2><p class="panel-subtitle">Most visited public pages and tools</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body">
            <?php if (!empty($analytics['top_pages'])): ?>
                <div class="rank-list">
                <?php $maxPage = max(1, ...array_values($analytics['top_pages'])); foreach ($analytics['top_pages'] as $path => $views): ?>
                    <div class="rank-row"><div class="rank-label"><span><?= htmlspecialchars((string)$path, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int)$views) ?></strong></div><div class="rank-track"><span style="width:<?= min(100, (int)round(((int)$views / $maxPage) * 100)) ?>%"></span></div></div>
                <?php endforeach; ?>
                </div>
            <?php else: ?><p class="empty-state">No public pageviews recorded yet. Visit your website to start collecting analytics.</p><?php endif; ?>
        </div>
    </article>
    <article class="panel">
        <header class="panel-header"><div><h2>Audience snapshot</h2><p class="panel-subtitle">Country and device breakdown</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body">
            <h3 class="mini-heading">Top countries</h3>
            <?php if (!empty($analytics['countries'])): ?>
                <div class="country-list"><?php foreach ($analytics['countries'] as $country => $count): ?><div><span><?= htmlspecialchars((string)$country, ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int)$count) ?></strong></div><?php endforeach; ?></div>
            <?php else: ?><p class="muted-copy">Country attribution is unavailable. Enable the trusted Cloudflare country header to show it.</p><?php endif; ?>
            <h3 class="mini-heading device-heading">Devices</h3>
            <div class="device-grid"><?php foreach (($analytics['devices'] ?? []) as $device => $count): ?><div class="device-stat"><span><?= htmlspecialchars(ucfirst((string)$device), ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int)$count) ?></strong></div><?php endforeach; ?></div>
        </div>
    </article>
</section>

<section class="grid-2 dashboard-panels">    <article class="panel">
        <header class="panel-header"><div><h2>Top tools today</h2><p class="panel-subtitle">Most frequently used SEO tools</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body"><?php if (!empty($analytics['top_tools'])): ?><div class="rank-list"><?php $maxTool=max(1,...array_values($analytics['top_tools'])); foreach($analytics['top_tools'] as $tool=>$uses): ?><div class="rank-row"><div class="rank-label"><span><?= htmlspecialchars((string)$tool,ENT_QUOTES,'UTF-8') ?></span><strong><?= number_format((int)$uses) ?></strong></div><div class="rank-track"><span style="width:<?= min(100,(int)round(((int)$uses/$maxTool)*100)) ?>%"></span></div></div><?php endforeach; ?></div><?php else: ?><p class="empty-state">No tool visits recorded today.</p><?php endif; ?></div>
    </article>
    <article class="panel">
        <header class="panel-header"><div><h2>Traffic sources</h2><p class="panel-subtitle">Referring domains only; URL parameters are discarded</p></div><span class="panel-tag">Today</span></header>
        <div class="panel-body"><?php if (!empty($analytics['referrers'])): ?><div class="country-list"><?php foreach($analytics['referrers'] as $host=>$count): ?><div><span><?= htmlspecialchars((string)$host,ENT_QUOTES,'UTF-8') ?></span><strong><?= number_format((int)$count) ?></strong></div><?php endforeach; ?></div><?php else: ?><p class="empty-state">No external referrers recorded today.</p><?php endif; ?></div>
    </article>
</section>
<section class="panel dashboard-recent">
    <header class="panel-header"><div><h2>Recent visitor activity</h2><p class="panel-subtitle">Recent page visits · visitor identities are not exposed</p></div><span class="panel-tag">30-day retention</span></header>
    <div class="table-wrap"><table><thead><tr><th>Page / tool</th><th>Country</th><th>Device</th><th>Referrer</th><th>Visited at (UTC)</th></tr></thead><tbody>
    <?php foreach (($analytics['recent'] ?? []) as $visit): ?><tr><td><strong><?= htmlspecialchars((string)($visit['path'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td><td><?= htmlspecialchars((string)($visit['country_code'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(ucfirst((string)($visit['device_type'] ?? 'unknown')), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)($visit['referrer_host'] ?? 'Direct / unknown'), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)($visit['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
    <?php if (empty($analytics['recent'])): ?><tr><td colspan="5" class="empty-state">No visitor activity yet.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>

<section class="grid-2 dashboard-panels">
    <article class="panel"><header class="panel-header"><div><h2>Platform snapshot</h2><p class="panel-subtitle">Installed modules and administration</p></div></header><div class="panel-body"><div class="quick-grid">
        <a class="quick-card" href="/admin/tools"><span class="quick-icon">⚙</span><strong>Tools manager</strong><small>Configure available tools</small></a>
        <a class="quick-card" href="/admin/users"><span class="quick-icon">♙</span><strong>User manager</strong><small>Accounts and access</small></a>
        <a class="quick-card" href="/admin/themes"><span class="quick-icon">◈</span><strong>Themes</strong><small>Appearance and branding</small></a>
        <a class="quick-card" href="/admin/addons"><span class="quick-icon">＋</span><strong>AddonsAF</strong><small>Extend your platform</small></a>
        <a class="quick-card" href="/admin/seo"><span class="quick-icon">⌕</span><strong>SEO settings</strong><small>Indexing and redirects</small></a>
        <a class="quick-card" href="/admin/diagnostics"><span class="quick-icon">⌁</span><strong>Diagnostics</strong><small>System checks</small></a>
    </div></div></article>
    <article class="panel"><header class="panel-header"><div><h2>Recent admin activity</h2><p class="panel-subtitle">Latest recorded control-panel actions</p></div><a class="button secondary" href="/admin/audit">View all</a></header><div class="table-wrap"><table><thead><tr><th>Action</th><th>Area</th><th>Time</th></tr></thead><tbody>
    <?php foreach (($recentAudit ?? []) as $event): ?><tr><td><?= htmlspecialchars((string)($event['action'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)($event['entity_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)($event['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
    <?php if (empty($recentAudit)): ?><tr><td colspan="3" class="empty-state">No administrative events recorded.</td></tr><?php endif; ?>
    </tbody></table></div></article>
</section>

<script nonce="<?= htmlspecialchars((string)($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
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
