<div class="page-header">
<div>
<h1>
Audit trail</h1>
<p>
Review privileged actions and configuration changes across the platform.</p>
</div>
<div class="page-actions">
<button class="button secondary" type="button" data-admin-print>
Print report</button>
</div>
</div>

<section class="panel">

<form class="toolbar" method="get" action="/admin/audit">
<div class="search-field">
<label>
Search audit</label>
<input name="q" type="search" value="<?= htmlspecialchars((string)($query ?? ''),ENT_QUOTES,'UTF-8') ?>" placeholder="Actor, action, or entity">
</div>
<div>
<label>
Entity</label>
<input name="entity" value="<?= htmlspecialchars((string)($entity ?? ''),ENT_QUOTES,'UTF-8') ?>" placeholder="user, role, backup">
</div>
<button class="button" type="submit">
Apply</button>
<a class="button secondary" href="/admin/audit">
Reset</a>
</form>

<div class="table-wrap">
<table>
<thead>
<tr>
<th>
Timestamp</th>
<th>
Actor</th>
<th>
Action</th>
<th>
Entity</th>
<th>
Entity ID</th>

</tr>
</thead>
<tbody>

<?php foreach (($audit ?? []) as $event): ?>
<tr>
<td>
<?= htmlspecialchars((string)$event['created_at'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)($event['actor_name'] ?? 'System'),ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)$event['action'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)$event['entity_type'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)($event['entity_id'] ?? '—'),ENT_QUOTES,'UTF-8') ?></td>
</tr>

<?php endforeach; ?>
<?php if(empty($audit)): ?><tr>
<td colspan="5">
No audit events match the selected filters.</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>

<p><?= (int)($total ?? 0) ?> events · Page <?= (int)($page ?? 1) ?> of <?= (int)($pages ?? 1) ?></p>
<nav class="pagination">
<a href="<?= htmlspecialchars((string)($previousUrl ?? "?page=1"),ENT_QUOTES,"UTF-8") ?>">
&lsaquo;</a>
<span class="current">
<?= (int)($page ?? 1) ?></span>
<a href="<?= htmlspecialchars((string)($nextUrl ?? "?page=1"),ENT_QUOTES,"UTF-8") ?>">
&rsaquo;</a>
</nav>

</section>

<section class="grid-2" style="margin-top:16px">
<article class="panel">
<header class="panel-header">
<h2>
Review guidance</h2>
</header>
<div class="panel-body">
<p>
Investigate unexpected administrator actions, repeated denied operations, new account creation, permission changes, restore operations, and exports.</p>
</div>
</article>
<article class="panel">
<header class="panel-header">
<h2>
Retention & integrity</h2>
</header>
<div class="panel-body">
<p>
Store audit records with appropriate retention and integrity controls. Exported records should remain attributable to the source system and time zone.</p>
</div>
</article>
</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Audit event classes</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Class</th>
<th>
Examples</th>
<th>
Review priority</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
Identity</td>
<td>
Create, edit, suspend, role change</td>
<td>
High</td>
</tr>

                <tr>
<td>
Data</td>
<td>
Backup create, restore, delete</td>
<td>
Critical</td>
</tr>

                <tr>
<td>
Configuration</td>
<td>
Settings, SMTP, theme, addon</td>
<td>
High</td>
</tr>

                <tr>
<td>
Content</td>
<td>
Post publish or delete</td>
<td>
Medium</td>
</tr>

                <tr>
<td>
Platform</td>
<td>
Cache clear, maintenance mode</td>
<td>
High</td>
</tr>

            </tbody>

        </table>

    </div>

</section>

