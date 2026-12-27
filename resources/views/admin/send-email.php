<div class="page-header">
    <div><h1>Send email</h1><p>Send one plain-text message to one recipient using the configured SMTP transport.</p></div>
</div>
<?php if ((string)($_GET['sent'] ?? '') === '1'): ?>
    <div class="panel-body"><p class="status active">Message accepted by the SMTP server.</p></div>
<?php endif; ?>
<section class="panel">
    <header class="panel-header"><h2>Compose message</h2><span class="status">Rate limited</span></header>
    <form method="post" action="/admin/send-email/send" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="field"><label for="recipient">Recipient email</label><input id="recipient" name="recipient" type="email" autocomplete="email" required></div>
        <div class="field"><label for="subject">Subject</label><input id="subject" name="subject" maxlength="180" required></div>
        <div class="field"><label for="body">Plain-text message</label><textarea id="body" name="body" rows="10" maxlength="10000" required></textarea></div>
        <button class="button" type="submit">Send one email</button>
    </form>
</section>
<section class="panel" style="margin-top:16px">
    <div class="panel-body"><p>Safety limits: five messages per administrator per hour, one recipient per request, no bulk sending, no HTML execution, and no recipient address stored in the audit record.</p></div>
</section>
