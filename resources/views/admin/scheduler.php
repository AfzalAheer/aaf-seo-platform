<div class="page-header">
    <div><h1>Scheduled tasks</h1><p>Monitor the cron heartbeat and queue health without exposing server paths or executing arbitrary commands.</p></div>
</div>
<section class="grid-2">
    <article class="panel">
        <header class="panel-header"><h2>Scheduler heartbeat</h2><span class="status <?= $latest && ($latest['status'] ?? '') === 'success' ? 'active' : '' ?>"><?= $latest ? htmlspecialchars((string)$latest['status'], ENT_QUOTES, 'UTF-8') : 'Not recorded' ?></span></header>
        <div class="panel-body">
            <p><strong>Last successful run:</strong> <?= htmlspecialchars((string)($latest['finished_at'] ?? 'No heartbeat yet'), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Duration:</strong> <?= (int)($latest['duration_ms'] ?? 0) ?> ms</p>
            <p>Configure a separate heartbeat command every five minutes from the application root:</p>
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
    <header class="panel-header"><h2>Allowlisted scheduled tasks</h2><span class="status">No arbitrary commands</span></header>
    <div class="panel-body"><p>Configure the hosting cron service to execute <code>php bin/scheduler-run.php</code> once every minute. Task expressions use UTC.</p></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Task</th><th>Schedule (UTC)</th><th>Enabled</th><th>Last run</th><th>Status</th><th>Save</th></tr></thead>
        <tbody>
        <?php foreach (($tasks ?? []) as $task): $definition = $taskDefinitions[$task['task_key']] ?? null; if (!$definition) continue; ?>
            <tr>
                <td><strong><?= htmlspecialchars((string)$definition['label'], ENT_QUOTES, 'UTF-8') ?></strong><br><small><?= htmlspecialchars((string)$definition['description'], ENT_QUOTES, 'UTF-8') ?></small></td>
                <td colspan="5">
                    <form method="post" action="/admin/scheduler/tasks/save" class="toolbar">
                        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                        <input type="hidden" name="task_key" value="<?= htmlspecialchars((string)$task['task_key'], ENT_QUOTES, 'UTF-8') ?>">
                        <input name="cron_expression" value="<?= htmlspecialchars((string)$task['cron_expression'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" aria-label="Cron expression" required>
                        <select name="enabled" aria-label="Task enabled">
                            <option value="1" <?= (int)$task['enabled'] === 1 ? 'selected' : '' ?>>Enabled</option>
                            <option value="0" <?= (int)$task['enabled'] === 0 ? 'selected' : '' ?>>Disabled</option>
                        </select>
                        <small><?= htmlspecialchars((string)($task['last_run_at'] ?? 'Never'), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)($task['last_status'] ?? 'Not run'), ENT_QUOTES, 'UTF-8') ?></small>
                        <button class="button secondary" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($tasks)): ?><tr><td colspan="6">No scheduled tasks are configured.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>

<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Recent scheduler run history</h2><span class="status"><?= count($runs ?? []) ?> records</span></header>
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
