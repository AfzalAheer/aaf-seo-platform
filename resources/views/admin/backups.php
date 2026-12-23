<div class="page-header">
<div>
<h1>
SQL backups</h1>
<p>
Create, download, and restore validated application database backups.</p>
</div>
<div class="page-actions">
<form method="post" action="/admin/backup/create">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">
<button class="button" type="submit">
Create backup</button>
</form>
</div>
</div>

<section class="panel">
<header class="panel-header">
<h2>
Backup inventory</h2>
<span class="status active">
Local storage</span>
</header>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>
File</th>
<th>
Size</th>
<th>
Created</th>
<th>
Integrity</th>
<th>
Actions</th>
</tr>
</thead>
<tbody>

<?php foreach (($backups ?? []) as $backup): ?>
<tr>
<td>
<code>
<?= htmlspecialchars((string)$backup['name'],ENT_QUOTES,'UTF-8') ?></code>
</td>
<td>
<?= htmlspecialchars((string)$backup['size'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)$backup['created'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<span class="status active">
Available</span>
</td>
<td>
<a class="button secondary" href="/admin/backup/download?file=<?= rawurlencode((string)$backup['name']) ?>">
Download</a>
</td>
</tr>

<?php endforeach; ?>
<?php if(empty($backups)): ?><tr>
<td colspan="5">
No SQL backups are currently stored.</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>

<section class="grid-2" style="margin-top:16px">

<article class="panel">
<header class="panel-header">
<h2>
Restore backup</h2>
</header>
<form method="post" action="/admin/backup/restore" enctype="multipart/form-data" class="panel-body">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">
<div class="field">
<label>
SQL file</label>
<input name="backup" type="file" accept=".sql,text/sql" required>
</div>
<div class="notice error">
Restoring replaces database objects and data. Snapshot the live database and verify a maintenance window first.</div>
<button class="button danger" type="submit">
Restore selected backup</button>
</form>
</article>

<article class="panel">
<header class="panel-header">
<h2>
Backup policy</h2>
</header>
<div class="panel-body">
<ul>
<li>
Create backups before migrations or destructive restores.</li>
<li>
Store production copies off-host and encrypted.</li>
<li>
Test restore procedures on isolated infrastructure.</li>
<li>
Monitor backup age and capacity.</li>
<li>
Restrict backup directory web access.</li>
</ul>
</div>
</article>

</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Restore runbook</h2>
</header>

    <div class="panel-body">

        <ol>

            <li>
Declare a maintenance window and notify affected operators.</li>

            <li>
Download and verify the chosen backup from trusted storage.</li>

            <li>
Create a fresh snapshot of the live database.</li>

            <li>
Restore only to the approved target environment.</li>

            <li>
Run migrations and application smoke tests if required.</li>

            <li>
Validate critical accounts, tools, and configuration.</li>

            <li>
Document outcome and retain evidence.</li>

        </ol>

    </div>

</section>

