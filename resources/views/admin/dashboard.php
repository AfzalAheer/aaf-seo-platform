<div class="page-header">
    <div>
        <h1>Dashboard</h1>
        <p>Platform health, operational metrics, and recent administrative activity.</p>
    </div>
    <div class="page-actions">
        <a class="button secondary" href="/admin/audit">View audit trail</a>
        <a class="button" href="/admin/backups">Create backup</a>
    </div>
</div>

<section class="kpi-grid" aria-label="Platform metrics">
    <article class="card kpi">
        <span class="kpi-label">Registered users</span>
        <strong class="kpi-value"><?= number_format((int)($kpis['users'] ?? 0)) ?></strong>
        <span class="kpi-change">Live database total</span>
    </article>
    <article class="card kpi">
        <span class="kpi-label">Active tools</span>
        <strong class="kpi-value"><?= number_format((int)($kpis['tools'] ?? 0)) ?></strong>
        <span class="kpi-change">Enabled in catalog</span>
    </article>
    <article class="card kpi">
        <span class="kpi-label">Audit events</span>
        <strong class="kpi-value"><?= number_format((int)($kpis['audit'] ?? 0)) ?></strong>
        <span class="kpi-change">Recorded actions</span>
    </article>
    <article class="card kpi">
        <span class="kpi-label">System status</span>
        <strong class="kpi-value" style="font-size:24px">Operational</strong>
        <span class="kpi-change">Application available</span>
    </article>
</section>

<section class="grid-2">
    <article class="panel">
        <header class="panel-header">
            <h2>Platform activity</h2>
            <a class="button secondary" href="/admin/audit">Full audit trail</a>
        </header>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Entity</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($recentAudit ?? []) as $event): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)($event['action'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($event['entity_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($event['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentAudit)): ?>
                        <tr><td colspan="3">No audit events are currently recorded.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="panel">
        <header class="panel-header">
            <h2>Quick actions</h2>
            <button class="button secondary" type="button" data-modal-open="#quickModal">Open menu</button>
        </header>
        <div class="panel-body">
            <div class="grid-2">
                <a class="card" href="/admin/users"><strong>Manage users</strong><br><small>Accounts and access</small></a>
                <a class="card" href="/admin/tools"><strong>Configure tools</strong><br><small>Status and SEO</small></a>
                <a class="card" href="/admin/themes"><strong>Manage themes</strong><br><small>Activation and design</small></a>
                <a class="card" href="/admin/backups"><strong>Data backup</strong><br><small>Create or restore SQL</small></a>
            </div>
        </div>
    </article>
</section>

<section class="panel" style="margin-top:16px">
    <header class="panel-header">
        <h2>Tool catalog snapshot</h2>
        <a class="button secondary" href="/admin/tools">Manage catalog</a>
    </header>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Tool</th><th>Slug</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach (array_slice(($catalog ?? []), 0, 10) as $tool): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$tool['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><code><?= htmlspecialchars((string)$tool['slug'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><span class="status <?= (int)($tool['is_active'] ?? 1) ? 'active' : 'suspended' ?>"><?= (int)($tool['is_active'] ?? 1) ? 'Enabled' : 'Disabled' ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($catalog)): ?>
                    <tr><td colspan="3">No tools are available in the database catalog.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="quickModal" role="dialog" aria-modal="true" aria-labelledby="quickTitle">
    <div class="modal-dialog">
        <header class="modal-header"><h2 id="quickTitle">Quick actions</h2><button class="icon-button" type="button" data-modal-close>×</button></header>
        <div class="modal-body">
            <p>Choose an operational area to continue.</p>
            <div class="grid-2">
                <a class="button" href="/admin/users">Add or edit users</a>
                <a class="button" href="/admin/seo">Manage SEO</a>
                <a class="button" href="/admin/blog">Create blog post</a>
                <a class="button" href="/admin/diagnostics">Run diagnostics</a>
            </div>
        </div>

        <section class="panel" style="margin-top:16px" aria-label="Operational summary">
            <header class="panel-header">
                <h2>Operational summary</h2>
                <span class="status active">Systems responsive</span>
            </header>
            <div class="panel-body">
                <div class="grid-2">
                    <div>
                        <h3>Administrative health</h3>
                        <p>The control panel is connected to the application database and audit subsystem.</p>
                        <ul>
                            <li>Database-backed KPI data is refreshed on every dashboard request.</li>
                            <li>Recent audit records are limited to the latest operational events.</li>
                            <li>Critical actions remain protected by session CSRF validation.</li>
                        </ul>
                    </div>
                    <div>
                        <h3>Recommended review</h3>
                        <p>For a production environment, review the following areas regularly.</p>
                        <ul>
                            <li>Administrator account assignments and role permissions.</li>
                            <li>Pending suspended account or login anomalies.</li>
                            <li>Latest backup timestamp and restore test evidence.</li>
                            <li>SMTP, cache, and scheduled diagnostics status.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
