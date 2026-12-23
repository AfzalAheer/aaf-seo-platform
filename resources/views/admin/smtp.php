<div class="page-header">
<div>
<h1>
SMTP configuration</h1>
<p>
Configure outbound mail transport and send a test message.</p>
</div>
<div class="page-actions">
<button class="button" type="submit" form="smtpSave">
Save SMTP</button>
</div>
</div>

<section class="grid-2">

<article class="panel">
<header class="panel-header">
<h2>
Server settings</h2>
<span class="status active">
Encrypted recommended</span>
</header>
<form id="smtpSave" method="post" action="/admin/smtp/save" class="panel-body">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">

<div class="field">
<label>
SMTP host</label>
<input name="smtp_host" value="<?= htmlspecialchars((string)($smtp['smtp_host'] ?? ''),ENT_QUOTES,'UTF-8') ?>" required>
</div>

<div class="grid-2">
<div class="field">
<label>
Port</label>
<input name="smtp_port" type="number" min="1" max="65535" value="<?= htmlspecialchars((string)($smtp['smtp_port'] ?? ''),ENT_QUOTES,'UTF-8') ?>">
</div>
<div class="field">
<label>
Encryption</label>
<select name="smtp_encryption">
<option value="">
None</option>
<option value="tls" <?= ($smtp['smtp_encryption'] ?? '')==='tls'?'selected':'' ?>>
TLS</option>
<option value="ssl" <?= ($smtp['smtp_encryption'] ?? '')==='ssl'?'selected':'' ?>>
SSL</option>
</select>
</div>
</div>

<div class="field">
<label>
Username</label>
<input name="smtp_username" autocomplete="username" value="<?= htmlspecialchars((string)($smtp['smtp_username'] ?? ''),ENT_QUOTES,'UTF-8') ?>">
</div>

<div class="field">
<label>
Password</label>
<input name="smtp_password" type="password" autocomplete="new-password" value="<?= htmlspecialchars((string)($smtp['smtp_password'] ?? ''),ENT_QUOTES,'UTF-8') ?>">
</div>

<div class="grid-2">
<div class="field">
<label>
From address</label>
<input name="smtp_from_address" type="email" value="<?= htmlspecialchars((string)($smtp['smtp_from_address'] ?? ''),ENT_QUOTES,'UTF-8') ?>">
</div>
<div class="field">
<label>
From name</label>
<input name="smtp_from_name" value="<?= htmlspecialchars((string)($smtp['smtp_from_name'] ?? ''),ENT_QUOTES,'UTF-8') ?>">
</div>
</div>

</form>
</article>

<article class="panel">
<header class="panel-header">
<h2>
Send test mail</h2>
</header>
<form method="post" action="/admin/smtp/test" class="panel-body">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">
<div class="field">
<label>
Recipient</label>
<input name="smtp_test_address" type="email" required>
</div>
<button class="button" type="submit">
Send test message</button>
<p>
Use a monitored mailbox and verify sender policy, TLS, and spam placement.</p>
</form>

<div class="panel-body" style="border-top:1px solid var(--border)">
<h3>
Delivery checklist</h3>
<ul>
<li>
Host and port are correct.</li>
<li>
Encryption mode matches provider.</li>
<li>
Sender domain has SPF/DKIM/DMARC.</li>
<li>
Application logs contain no credentials.</li>
</ul>
</div>
</article>

</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Provider configuration reference</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Field</th>
<th>
Production guidance</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
Host</td>
<td>
Use the provider SMTP endpoint and approved DNS name.</td>
</tr>

                <tr>
<td>
Port</td>
<td>
Use a port supported by the provider and network policy.</td>
</tr>

                <tr>
<td>
Encryption</td>
<td>
Prefer TLS or SSL and verify certificate validation.</td>
</tr>

                <tr>
<td>
Username</td>
<td>
Use a dedicated application account or API credential.</td>
</tr>

                <tr>
<td>
Password</td>
<td>
Store securely and rotate after exposure.</td>
</tr>

                <tr>
<td>
From address</td>
<td>
Use an authenticated sender on a controlled domain.</td>
</tr>

            </tbody>

        </table>

    </div>

</section>

