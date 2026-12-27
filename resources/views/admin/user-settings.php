<div class="page-header">
    <div><h1>User preferences</h1><p>Manage display and notification preferences only. Passwords, authentication factors, and recovery secrets are not editable here.</p></div>
</div>
<?php if ((string)($_GET['saved'] ?? '') === '1'): ?><div class="panel-body"><p class="status active">Preferences saved.</p></div><?php endif; ?>
<section class="panel">
    <form method="get" action="/admin/user-settings" class="panel-body">
        <div class="field"><label for="user_id">Select user</label><select id="user_id" name="user_id" required>
            <?php foreach (($users ?? []) as $user): ?>
                <option value="<?= (int)$user['id'] ?>" <?= (int)$user['id'] === (int)($userId ?? 0) ? 'selected' : '' ?>><?= htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select></div>
        <button class="button secondary" type="submit">Load preferences</button>
    </form>
</section>
<?php if (!empty($selectedUser)): ?>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2><?= htmlspecialchars((string)$selectedUser['name'], ENT_QUOTES, 'UTF-8') ?></h2></header>
    <form method="post" action="/admin/user-settings/save" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="user_id" value="<?= (int)$selectedUser['id'] ?>">
        <div class="field"><label for="theme_mode">Theme mode</label><select id="theme_mode" name="theme_mode">
            <?php foreach (['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'] as $value => $label): ?><option value="<?= $value ?>" <?= ($preferences['theme_mode'] ?? 'system') === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label for="locale">Language</label><select id="locale" name="locale">
            <?php foreach (($locales ?? []) as $localeRow): ?><option value="<?= htmlspecialchars((string)$localeRow['locale_code'], ENT_QUOTES, 'UTF-8') ?>" <?= ($preferences['locale'] ?? 'en') === $localeRow['locale_code'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$localeRow['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label for="timezone">Timezone</label><select id="timezone" name="timezone">
            <?php foreach (($timezones ?? []) as $timezone): ?><option value="<?= htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8') ?>" <?= ($preferences['timezone'] ?? 'UTC') === $timezone ? 'selected' : '' ?>><?= htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
        </select></div>
        <label><input type="checkbox" name="email_notifications" value="1" <?= ($preferences['email_notifications'] ?? '0') === '1' ? 'checked' : '' ?>> Email notifications</label>
        <label><input type="checkbox" name="compact_mode" value="1" <?= ($preferences['compact_mode'] ?? '0') === '1' ? 'checked' : '' ?>> Compact layout</label>
        <button class="button" type="submit">Save preferences</button>
    </form>
</section>
<?php endif; ?>
