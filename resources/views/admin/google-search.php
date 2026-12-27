<div class="page-header">
    <div><h1>Google Custom Search</h1><p>Store the API key encrypted with APP_KEY and test the connection over verified HTTPS.</p></div>
</div>
<?php if ((string)($_GET['saved'] ?? '') === '1'): ?><div class="panel-body"><p class="status active">Search settings saved.</p></div><?php endif; ?>
<section class="panel">
    <header class="panel-header"><h2>API configuration</h2><span class="status"><?= $configured ? 'Configured' : 'Not configured' ?></span></header>
    <form method="post" action="/admin/google-search/save" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="field"><label for="api_key">Google API key</label><input id="api_key" name="api_key" type="password" autocomplete="new-password" placeholder="<?= $configured ? htmlspecialchars($maskedKey . ' · leave blank to keep current key', ENT_QUOTES, 'UTF-8') : 'Enter API key' ?>"></div>
        <div class="field"><label for="search_engine_id">Programmable Search Engine ID (cx)</label><input id="search_engine_id" name="search_engine_id" maxlength="255" value="<?= htmlspecialchars($searchEngineId, ENT_QUOTES, 'UTF-8') ?>" required></div>
        <button class="button" type="submit">Save encrypted settings</button>
    </form>
</section>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Connection test</h2></header>
    <form method="post" action="/admin/google-search/test" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <p>Runs one fixed, low-volume test query. Maximum five tests per administrator per hour.</p>
        <button class="button secondary" type="submit" <?= !$configured ? 'disabled' : '' ?>>Test Google connection</button>
    </form>
</section>
<section class="panel" style="margin-top:16px"><div class="panel-body"><p>API keys are encrypted at rest and never rendered back into the form. Keep APP_KEY backed up securely; changing it requires a planned secret re-encryption process.</p></div></section>
