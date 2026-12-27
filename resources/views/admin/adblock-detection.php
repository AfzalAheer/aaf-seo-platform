<section class="page-header">
    <div>
        <h1>Adblock Detection</h1>
        <p>Manage the site's adblock notice settings.</p>
    </div>
</section>

<section class="panel">
    <div class="panel-body">
        <form method="post" action="/admin/adblock-detection/save" class="grid">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <label>
                <input type="checkbox" name="enabled" value="1" <?= $settings['enabled'] ? 'checked' : '' ?>>
                Enable adblock notice setting
            </label>
            <label>
                Visitor notice
                <textarea name="notice" maxlength="500" required style="min-height:8rem"><?= htmlspecialchars($settings['notice'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>
            <p class="muted">This saves the administrator's configuration. It does not currently block visitors, ban IP addresses, or record visitor detection results. Detection and enforcement need a separate, verified public-site integration.</p>
            <button type="submit">Save Adblock Settings</button>
        </form>
    </div>
</section>

<section class="panel" style="margin-top:1rem">
    <div class="panel-body">
        <h2>Browser diagnostic</h2>
        <p id="adblock-result" role="status" aria-live="polite">Checking this administrator browser…</p>
        <p>This check runs only in your current browser and does not send or store its result.</p>
    </div>
</section>
<div class="ad-unit ad-banner adsbox" aria-hidden="true" style="position:absolute;left:-10000px;top:-10000px;width:10px;height:10px">ad</div>
<script nonce="<?= htmlspecialchars((string)($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
(function () {
    var node = document.querySelector('.adsbox');
    var blocked = !node || node.offsetHeight === 0 || node.offsetWidth === 0
        || getComputedStyle(node).display === 'none'
        || getComputedStyle(node).visibility === 'hidden';
    var target = document.getElementById('adblock-result');
    target.textContent = blocked
        ? 'A content blocker may be hiding ad elements in this browser.'
        : 'No blocker was detected by this simple browser check.';
})();
</script>
