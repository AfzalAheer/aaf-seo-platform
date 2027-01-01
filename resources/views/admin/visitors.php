<div class="page-header">
    <div><h1>Visitor insights</h1><p>Recent visitor events. IP addresses are encrypted at rest and decrypted only for administrators with the dedicated visitor-identifiers permission.</p></div>
</div>
<section class="grid-2">
    <article class="panel"><div class="panel-body"><small>Active in last five minutes</small><h2><?= (int)$insights['active_visitors'] ?></h2></div></article>
    <article class="panel"><div class="panel-body"><small>Events in last 24 hours</small><h2><?= (int)$insights['events_last_24h'] ?></h2></div></article>
</section>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Visitors online now</h2><span class="status"><?= count($insights['active_sessions'] ?? []) ?> active · last 90 seconds</span></header>
    <div class="table-wrap"><table>
        <thead><tr><th>Last activity (UTC)</th><th>Current page</th><th>Country</th><th>IP address</th><th>Browser / OS</th><th>Device</th></tr></thead>
        <tbody>
        <?php foreach (($insights['active_sessions'] ?? []) as $session): ?>
            <tr>
                <td><?= htmlspecialchars((string)$session['last_seen'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$session['current_path'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($session['country_code'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><code><?= htmlspecialchars((string)($session['ip_address'] ?? 'Unavailable'), ENT_QUOTES, 'UTF-8') ?></code></td>
                <td><?= htmlspecialchars((string)($session['browser_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string)($session['platform_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$session['device_type'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($insights['active_sessions'])): ?><tr><td colspan="6">No active visitors in the last 90 seconds.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Recent visitor events</h2><span class="status"><?= count($insights['recent_events'] ?? []) ?> rows · maximum 100</span></header>
    <div class="table-wrap"><table>
        <thead><tr><th>Time (UTC)</th><th>Page</th><th>Tool</th><th>Country</th><th>IP address</th><th>Browser / OS</th><th>Device</th><th>Referrer</th></tr></thead>
        <tbody>
        <?php foreach (($insights['recent_events'] ?? []) as $event): ?>
            <tr>
                <td><?= htmlspecialchars((string)$event['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$event['path'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($event['tool_slug'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($event['country_code'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><code><?= htmlspecialchars((string)($event['ip_address'] ?? 'Unavailable'), ENT_QUOTES, 'UTF-8') ?></code></td>
                <td><?= htmlspecialchars((string)($event['browser_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string)($event['platform_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)$event['device_type'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string)($event['referrer_host'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($insights['recent_events'])): ?><tr><td colspan="8">No recent events.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<section class="panel" style="margin-top:16px"><div class="panel-body"><p>Active visitor counts use short-lived distinct visitor hashes. IP addresses are encrypted at rest; full user-agent strings, cookies, and query strings are not retained. Visitor IP access is separately permission-gated.</p></div></section>
