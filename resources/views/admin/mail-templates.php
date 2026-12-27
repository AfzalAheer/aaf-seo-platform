<div class="page-header">
    <div>
        <h1>Mail templates</h1>
        <p>Edit the plain-text messages used for account verification and password recovery.</p>
    </div>
</div>

<section class="panel">
    <header class="panel-header">
        <h2>Available templates</h2>
        <span class="status active">Database backed</span>
    </header>
    <div class="panel-body">
        <p>Supported variables: <code>{{app_name}}</code>, <code>{{reset_url}}</code>, <code>{{verification_url}}</code>, <code>{{expires_minutes}}</code>, <code>{{support_email}}</code>.</p>
        <?php foreach (($templates ?? []) as $template): ?>
            <form method="post" action="/admin/mail-templates/save" class="panel" style="margin-top:14px">
                <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                <input type="hidden" name="template_key" value="<?= htmlspecialchars((string)$template['template_key'], ENT_QUOTES, 'UTF-8') ?>">
                <header class="panel-header">
                    <h3><?= htmlspecialchars((string)$template['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <label><input type="checkbox" name="is_active" value="1" <?= !empty($template['is_active']) ? 'checked' : '' ?>> Enabled</label>
                </header>
                <div class="panel-body">
                    <div class="field">
                        <label>Subject</label>
                        <input name="subject" maxlength="180" required value="<?= htmlspecialchars((string)$template['subject'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="field">
                        <label>Plain-text body</label>
                        <textarea name="body_text" rows="8" maxlength="12000" required><?= htmlspecialchars((string)$template['body_text'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <button class="button" type="submit">Save template</button>
                    <small>Updated: <?= htmlspecialchars((string)($template['updated_at'] ?? 'Not yet updated'), ENT_QUOTES, 'UTF-8') ?></small>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</section>
