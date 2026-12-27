<div class="page-header">
    <div><h1>Feature controls</h1><p>Manage only platform capabilities that are wired to server-side enforcement.</p></div>
</div>
<?php if ((string)($_GET['saved'] ?? '') === '1'): ?><div class="panel-body"><p class="status active">Feature controls saved.</p></div><?php endif; ?>
<section class="panel">
    <header class="panel-header"><h2>Platform features</h2><span class="status">Server enforced</span></header>
    <form method="post" action="/admin/features/save" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <?php foreach ($definitions as $name => $definition): ?>
            <div class="field">
                <label for="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($definition['label'], ENT_QUOTES, 'UTF-8') ?></label>
                <select id="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                    <option value="1" <?= (int)$values[$name] === 1 ? 'selected' : '' ?>>Enabled</option>
                    <option value="0" <?= (int)$values[$name] === 0 ? 'selected' : '' ?>>Disabled</option>
                </select>
                <small><?= htmlspecialchars($definition['description'], ENT_QUOTES, 'UTF-8') ?></small>
            </div>
        <?php endforeach; ?>
        <button class="button" type="submit">Save feature controls</button>
    </form>
</section>
