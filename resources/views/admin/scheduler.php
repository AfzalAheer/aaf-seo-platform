<div class="page-header">
    <div><h1>Scheduled tasks</h1><p>Monitor the cron heartbeat and queue health without exposing server paths or executing arbitrary commands.</p></div>
</div>
<section class="grid-2">
    <article class="panel">
        <header class="panel-header"><h2>Scheduler heartbeat</h2><span class="status <?= $latest && ($latest['status'] ?? '') === 'success' ? 'active' : '' ?>"><?= $latest ? htmlspecialchars((string)$latest['status'], ENT_QUOTES, 'UTF-8') : 'Not recorded' ?></span></header>
        <div class="panel-body">
            <p><strong>Last successful run:</strong> <?= htmlspecialchars((string)($latest['finished_at'] ?? 'No heartbeat yet'), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Duration:</strong> <?= (int)($latest['duration_ms'] ?? 0) ?> ms</p>
            <p>Configure your hosting cron scheduler to run this command every five minutes from the application root:</p>
            <pre><code>php bin/scheduler-heartbeat.php</code></pre>
        </div>
    </article>
    <article class="panel">
        <header class="panel-header"><h2>Queue summary</h2></header>
        <div class="panel-body grid-2">
            <div><strong><?= (int)$pendingJobs ?></strong><p>Pending jobs</p></div>
            <div><strong><?= (int)$failedJobs ?></strong><p>Failed jobs</p></div>
        </div>
    </article>
</section>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Recent heartbeat history</h2><span class="status"><?= count($runs ?? []) ?> records</span></header>
    <div class="table-wrap"><table>
        <thead><tr><th>Task</th><th>Status</th><th>Started (UTC)</th><th>Finished (UTC)</th><th>Duration</th></tr></thead>
        <tbody>
        <?php foreach (($runs ?? []) as $run): ?>
            <tr><td><?= htmlspecialchars((string)$run['task_name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)$run['status'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)$run['started_at'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)($run['finished_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td><td><?= (int)$run['duration_ms'] ?> ms</td></tr>
        <?php endforeach; ?>
        <?php if (empty($runs)): ?><tr><td colspan="5">No scheduler heartbeat has been recorded.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
