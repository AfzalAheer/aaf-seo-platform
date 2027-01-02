<?php
$e = static fn(mixed $v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$preview = is_array($preview ?? null) ? $preview : [];
$result = is_array($result ?? null) ? $result : null;
?>
<style nonce="<?= $e($_SERVER['AAF_CSP_NONCE'] ?? '') ?>">
.ops-hero{padding:25px 27px;border:1px solid #b7f0d5;border-radius:20px;background:radial-gradient(circle at 92% 0,rgba(16,185,129,.2),transparent 35%),linear-gradient(130deg,#fff,#effdf6);margin-bottom:17px}.ops-hero h1{margin:0 0 7px;font-size:clamp(23px,3vw,31px);letter-spacing:-.8px}.ops-hero p{margin:0;color:#64748b;max-width:760px}.ops-kicker{font-size:11px;color:#047857;font-weight:800;letter-spacing:.11em;text-transform:uppercase;margin-bottom:9px}
.ops-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin:14px 0}.ops-kpi{border:1px solid var(--border);border-radius:13px;padding:13px 15px;background:var(--surface);box-shadow:var(--shadow)}.ops-kpi small{display:block;font-size:10px;color:var(--muted);font-weight:800;text-transform:uppercase}.ops-kpi strong{display:block;font-size:21px;margin-top:4px}
.ops-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(300px,.9fr);gap:15px;align-items:start}.ops-panel{border:1px solid var(--border);border-radius:15px;background:var(--surface);box-shadow:var(--shadow);overflow:hidden}.ops-head{padding:15px 17px;border-bottom:1px solid var(--border-light)}.ops-head h2{font-size:15px;margin:0}.ops-body{padding:15px 17px}.ops-muted{font-size:11px;color:var(--muted);line-height:1.6}.ops-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:13px}.ops-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--border);border-radius:9px;padding:9px 12px;background:var(--surface);color:var(--text);font-size:12px;font-weight:700;text-decoration:none;cursor:pointer}.ops-btn.primary{background:#059669;border-color:#059669;color:white}.ops-alert{border:1px solid rgba(16,185,129,.25);background:rgba(16,185,129,.07);border-radius:10px;padding:11px 12px;font-size:12px;line-height:1.5;margin-bottom:12px}.ops-warning{border:1px solid #fcd34d;background:#fffbeb;color:#92400e;border-radius:10px;padding:11px 12px;font-size:11px;line-height:1.55}.ops-links{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.ops-link{display:block;padding:13px;border:1px solid var(--border-light);border-radius:11px;color:var(--text);text-decoration:none}.ops-link strong{display:block;font-size:12px}.ops-link span{display:block;font-size:11px;color:var(--muted);margin-top:4px}
[data-theme="dark"] .ops-hero{background:radial-gradient(circle at 92% 0,rgba(16,185,129,.14),transparent 35%),linear-gradient(130deg,#172536,#142b28);border-color:#285746}[data-theme="dark"] .ops-hero p{color:#a8b7c8}[data-theme="dark"] .ops-warning{background:#352b16;color:#fcd98b;border-color:#71551d}
@media(max-width:950px){.ops-grid{grid-template-columns:1fr}}@media(max-width:650px){.ops-hero{padding:18px;border-radius:15px}.ops-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.ops-kpi{padding:10px}.ops-kpi strong{font-size:18px}.ops-links{grid-template-columns:1fr}.ops-body,.ops-head{padding:12px}}
</style>
<section class="ops-hero"><div class="ops-kicker">System health · safe operations</div><h1>Miscellaneous Operations</h1><p>Review cache retention, scheduled task health, maintenance state and recovery status. Cleanup is restricted to expired cache files inside the approved cache directory.</p></section>
<?php if (($error ?? '') !== ''): ?><div class="notice <?= str_contains($error, 'failed') || str_contains($error, 'unavailable') ? 'error' : 'success' ?>" role="status"><?= $e($error) ?></div><?php endif; ?>
<?php if ($result !== null): ?><div class="ops-alert">Cleanup completed: <?= (int)($result['deleted'] ?? 0) ?> files removed · <?= number_format(((int)($result['deleted_bytes'] ?? 0))/1048576,2) ?> MB reclaimed. <?= !empty($result['truncated']) ? 'The run reached its safety cap; review again for remaining expired files.' : 'Retention policy applied.' ?></div><?php endif; ?>
<div class="ops-kpis">
 <div class="ops-kpi"><small>Expired cache files</small><strong><?= number_format((int)($preview['files'] ?? 0)) ?></strong></div>
 <div class="ops-kpi"><small>Reclaimable size</small><strong><?= number_format(((int)($preview['bytes'] ?? 0))/1048576,2) ?> MB</strong></div>
 <div class="ops-kpi"><small>Enabled scheduled tasks</small><strong><?= (int)($taskCount ?? 0) ?></strong></div>
 <div class="ops-kpi"><small>Maintenance / recovery</small><strong><?= !empty($maintenance) ? 'Maintenance on' : (!empty($recovery) ? 'Recovery on' : 'Normal') ?></strong></div>
</div>
<div class="ops-grid">
<section class="ops-panel">
 <header class="ops-head"><h2>Safe cache cleanup</h2><span class="ops-muted">7-day retention · dry-run first · bounded execution</span></header>
 <div class="ops-body">
  <div class="ops-alert">Only <code>.cache</code> and <code>.tmp</code> files older than <?= (int)($preview['retention_days'] ?? 7) ?> days under <code>storage/cache</code> are candidates. Backups, logs, uploads, application files and user workspace data are never touched.</div>
  <p class="ops-muted">Preview cutoff: <?= gmdate('Y-m-d H:i:s', (int)($preview['cutoff'] ?? time()-604800)) ?> UTC. Maximum scan: 10,000 files. Maximum deletion per run: 1,000 files. Symlinks and paths outside the cache root are skipped.</p>
  <?php if (!empty($preview['truncated'])): ?><div class="ops-warning">The preview reached its scan cap. Run cleanup once, then preview again to inspect remaining candidates.</div><?php endif; ?>
  <form method="post" action="/admin/miscellaneous/cleanup/preview" class="ops-actions"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><button class="ops-btn" type="submit">Refresh dry-run preview</button></form>
  <form method="post" action="/admin/miscellaneous/cleanup/run" class="ops-actions" onsubmit="return confirm('Remove only expired cache files older than 7 days?')">
   <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="confirm" value="CLEAN EXPIRED CACHE">
   <button class="ops-btn primary" type="submit" <?= (int)($preview['files'] ?? 0) === 0 ? 'disabled' : '' ?>>Run safe cleanup</button>
  </form>
  <p class="ops-muted">A filesystem lock prevents overlapping cleanup runs. Every completed operation is audited.</p>
 </div>
</section>
<section class="ops-panel">
 <header class="ops-head"><h2>Operational tools</h2></header>
 <div class="ops-body">
  <div class="ops-links">
   <a class="ops-link" href="/admin/cache"><strong>Cache management</strong><span>Inspect cache and manual controls</span></a>
   <a class="ops-link" href="/admin/scheduler"><strong>Scheduled tasks</strong><span>UTC schedules, heartbeat and run history</span></a>
   <a class="ops-link" href="/admin/logs"><strong>Error logs</strong><span>Bounded, redacted application logs</span></a>
   <a class="ops-link" href="/admin/diagnostics"><strong>System diagnostics</strong><span>Runtime health and integrity</span></a>
   <a class="ops-link" href="/admin/adblock-diagnostics"><strong>Ad delivery diagnostics</strong><span>Administrator-browser checks only</span></a>
   <a class="ops-link" href="/admin/backups"><strong>Backups</strong><span>Database recovery points</span></a>
   <a class="ops-link" href="/admin/file-manager"><strong>File Manager</strong><span>Approved private file storage</span></a>
   <a class="ops-link" href="/admin/database-editor"><strong>Database Editor</strong><span>Scoped database record management</span></a>
  </div>
  <div class="ops-alert" style="margin-top:13px">Latest scheduler result: <?= $e(is_array($latestRun) ? (string)($latestRun['status'] ?? 'Unknown') . ' · ' . (string)($latestRun['finished_at'] ?? 'No finish time') : 'No scheduler run recorded yet') ?></div>
 </div>
</section>
</div>
