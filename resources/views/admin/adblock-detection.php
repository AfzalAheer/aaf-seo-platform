<section class="page-header">
    <div>
        <h1>Adblock Detection</h1>
        <p>Configure a lightweight, browser-local notice shown to visitors when a content blocker appears to hide advertising elements.</p>
    </div>
</section>

<section class="panel">
    <div class="panel-body">
        <form method="post" action="/admin/adblock-detection/save" class="grid">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <label>
                <input type="checkbox" name="enabled" value="1" <?= $settings['enabled'] ? 'checked' : '' ?>>
                Enable public visitor notice
            </label>
            <label>
                Visitor notice
                <textarea name="notice" maxlength="500" required style="min-height:8rem"><?= htmlspecialchars($settings['notice'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>
            <p class="muted">When enabled, public pages check a small, non-networked ad placeholder in the visitor's browser. If it appears to be hidden, the notice below is shown. Visitors can dismiss it for the current browser session. No detection result, IP address, fingerprint, or visitor identifier is sent to or stored by the server. Detection is heuristic and may produce false positives or miss some blockers. This feature never blocks access or disables the visitor's content blocker.</p>
            <button type="submit">Save Adblock Settings</button>
        </form>
    </div>
</section>

<section class="panel" style="margin-top:1rem">
    <div class="panel-body">
        <h2>Browser diagnostic</h2>
        <p id="adblock-result" role="status" aria-live="polite">Checking this administrator browser…</p>
        <p>This separate diagnostic checks the current administrator browser only. It does not send or store its result.</p>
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
