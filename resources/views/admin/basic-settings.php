<?php
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="page-header">
    <div>
        <h1>Basic Site Settings</h1>
        <p>Manage the site's identity, search metadata, contact details, analytics measurement ID, URL preferences and social profiles.</p>
    </div>
    <div class="page-actions">
        <button class="button" type="submit" form="basicSiteSettings">Save changes</button>
    </div>
</section>

<form id="basicSiteSettings" method="post" action="/admin/basic-settings/save">
    <input type="hidden" name="_csrf" value="<?= $token ?>">

    <section class="panel">
        <header class="panel-header"><h2>Site identity &amp; SEO metadata</h2></header>
        <div class="panel-body grid-2">
            <label>Website title
                <input name="site[title]" maxlength="160" value="<?= $escape($settings['title']) ?>" required>
            </label>
            <label>Site name
                <input name="site[site_name]" maxlength="120" value="<?= $escape($settings['site_name']) ?>">
            </label>
            <label style="grid-column:1/-1">Meta description
                <textarea name="site[description]" maxlength="500" rows="3"><?= $escape($settings['description']) ?></textarea>
            </label>
            <label style="grid-column:1/-1">Meta keywords
                <textarea name="site[keywords]" maxlength="1000" rows="2"><?= $escape($settings['keywords']) ?></textarea>
            </label>
            <label>Contact email
                <input type="email" name="site[email]" maxlength="254" value="<?= $escape($settings['email']) ?>">
            </label>
            <label>Copyright text
                <input name="site[copyright]" maxlength="200" value="<?= $escape($settings['copyright']) ?>">
            </label>
        </div>
    </section>

    <section class="panel" style="margin-top:1rem">
        <header class="panel-header"><h2>Analytics</h2></header>
        <div class="panel-body">
            <label>Google Analytics Measurement ID
                <input name="site[google_analytics_id]" maxlength="32" placeholder="G-XXXXXXXXXX" value="<?= $escape($settings['google_analytics_id']) ?>">
            </label>
            <p class="muted">Enter the measurement ID only. Arbitrary JavaScript or HTML is not accepted or executed from this setting.</p>
        </div>
    </section>

    <section class="panel" style="margin-top:1rem">
        <header class="panel-header"><h2>Canonical URL preferences</h2></header>
        <div class="panel-body grid-2">
            <label><input type="checkbox" name="site[force_https]" value="1" <?= $settings['force_https'] === '1' ? 'checked' : '' ?>> Prefer HTTPS</label>
            <label><input type="checkbox" name="site[force_www]" value="1" <?= $settings['force_www'] === '1' ? 'checked' : '' ?>> Prefer www hostname</label>
            <p class="muted" style="grid-column:1/-1">When enabled, the application redirects public requests to the canonical HTTPS/www host from APP_URL. Production must have a valid TLS certificate and the correct canonical APP_URL; forwarded HTTPS is trusted only from IPs listed in AAF_TRUSTED_PROXIES.</p>
        </div>
    </section>

    <section class="panel" style="margin-top:1rem">
        <header class="panel-header"><h2>Social profiles</h2></header>
        <div class="panel-body grid-2">
            <?php foreach (['facebook'=>'Facebook','x'=>'X','instagram'=>'Instagram','youtube'=>'YouTube','linkedin'=>'LinkedIn','github'=>'GitHub'] as $key=>$label): ?>
            <label><?= $label ?> URL
                <input type="url" name="site[social][<?= $key ?>]" maxlength="500" placeholder="https://…" value="<?= $escape($socialLinks[$key] ?? '') ?>">
            </label>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="page-actions" style="margin-top:1rem">
        <button class="button" type="submit">Save Basic Settings</button>
        <a class="button secondary" href="/admin">Back to dashboard</a>
    </div>
</form>
