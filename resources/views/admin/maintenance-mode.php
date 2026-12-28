<?php
$escapedMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
?>
<div class="page-header">
    <div>
        <h1>Maintenance Mode</h1>
        <p>Control whether visitors can access the public website and customize the maintenance notice.</p>
    </div>
    <div class="page-actions">
        <span class="status"><?= $enabled ? 'Site Offline' : 'Site Online' ?></span>
    </div>
</div>
<section class="panel">
    <header class="panel-header">
        <h2>Site Online / Offline</h2>
        <span class="status"><?= $enabled ? 'Maintenance enabled' : 'Website online' ?></span>
    </header>
    <div class="panel-body">
        <form method="post" action="/admin/maintenance-mode/save">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <div class="form-group">
                <label for="maintenance_enabled">Maintenance mode</label>
                <label class="checkbox-row" for="maintenance_enabled">
                    <input id="maintenance_enabled" type="checkbox" name="maintenance_enabled" value="1" <?= $enabled ? 'checked' : '' ?>>
                    <span>Enable maintenance mode (visitors cannot access the public website).</span>
                </label>
                <small>Administrators can continue accessing the admin control panel.</small>
            </div>
            <div class="form-group">
                <label for="maintenance_message">Maintenance message</label>
                <textarea id="maintenance_message" name="maintenance_message" rows="5" maxlength="2000" required><?= $escapedMessage ?></textarea>
                <small>This message is displayed to public visitors while maintenance mode is enabled.</small>
            </div>
            <div class="page-actions">
                <button class="button" type="submit">Save Settings</button>
            </div>
        </form>
    </div>
</section>
