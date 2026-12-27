<div class="page-header">
    <div><h1>Security & rate limits</h1><p>Adjust bounded authentication and account-recovery throttles. Values outside the reviewed ranges are rejected.</p></div>
</div>
<?php if ((string)($_GET['saved'] ?? '') === '1'): ?><div class="panel-body"><p class="status active">Security policies saved.</p></div><?php endif; ?>
<section class="panel">
    <header class="panel-header"><h2>Request throttling</h2><span class="status">Server-side enforcement</span></header>
    <form method="post" action="/admin/security/policies/save" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <?php foreach ($definitions as $key => $definition): ?>
            <div class="field">
                <label for="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($definition['label'], ENT_QUOTES, 'UTF-8') ?></label>
                <input id="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" type="number" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" min="<?= (int)$definition['min'] ?>" max="<?= (int)$definition['max'] ?>" value="<?= (int)$values[$key] ?>" required>
                <small>Window: <?= htmlspecialchars($definition['window'], ENT_QUOTES, 'UTF-8') ?> · Allowed range: <?= (int)$definition['min'] ?>–<?= (int)$definition['max'] ?></small>
            </div>
        <?php endforeach; ?>
        <button class="button" type="submit">Save rate limits</button>
    </form>
</section>
<section class="panel" style="margin-top:16px">
    <div class="panel-body">
        <h2>Protection notes</h2>
        <ul>
            <li>Limits are applied by server-side rate limiters and are not merely display settings.</li>
            <li>Cloudflare Turnstile remains configured per tool in Tools Management; site and secret keys are environment-only and never displayed here.</li>
            <li>These controls do not replace upstream CDN/WAF protection or infrastructure-level DDoS mitigation.</li>
        </ul>
    </div>
</section>
