
<div class="page-header">


<div>


<h1>

Platform settings
</h1>


<p>

Manage application configuration stored in the settings registry.
</p>


</div>


<div class="page-actions">


<button class="button" type="submit" form="settingsForm">

Save settings
</button>


</div>


</div>



<section class="panel">


<header class="panel-header">


<h2>

Configuration registry
</h2>


<span class="status active">

Database backed
</span>


</header>



<form id="settingsForm" method="post" action="/admin/settings/save" class="panel-body">


<input type="hidden" name="_csrf" value="<?= $csrf ?>">



<div class="toolbar" style="border:0;padding:0 0 14px">


<div class="search-field">


<label>

Find setting
</label>


<input id="settingsSearch" type="search" placeholder="Search key or value">


</div>


</div>



<div class="grid-2">


<?php foreach (($settings ?? []) as $setting): $key=(string)$setting['key']; ?>

<div class="field" data-setting-row>


<label for="setting<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>">

<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>
</label>

<?php if(strlen((string)($setting['value'] ?? ''))>160): ?>
<textarea id="setting<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" name="settings[<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>]">

<?= htmlspecialchars((string)($setting['value'] ?? ''),ENT_QUOTES,'UTF-8') ?>
</textarea>

<?php else: ?>
<input id="setting<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>" name="settings[<?= htmlspecialchars($key,ENT_QUOTES,'UTF-8') ?>]" value="<?= htmlspecialchars((string)($setting['value'] ?? ''),ENT_QUOTES,'UTF-8') ?>">

<?php endif; ?>
</div>


<?php endforeach; ?>

</div>


<?php if(empty($settings)): ?>
<p>

No settings records are available.
</p>

<?php endif; ?>

</form>


</section>



<section class="grid-2" style="margin-top:16px">


<article class="panel">


<header class="panel-header">


<h2>

Configuration policy
</h2>


</header>


<div class="panel-body">


<p>

Use environment variables for deployment secrets and database settings where possible. Database settings should contain non-secret operational defaults.
</p>


</div>


</article>


<article class="panel">


<header class="panel-header">


<h2>

Change review
</h2>


</header>


<div class="panel-body">


<p>

Review settings changes against staging, document the expected effect, and retain a rollback value.
</p>


</div>


</article>


</section>



<script nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

document.getElementById('settingsSearch').addEventListener('input',event=>

{const q=event.target.value.toLowerCase();document.querySelectorAll('[data-setting-row]').forEach(row=>

row.style.display=row.textContent.toLowerCase().includes(q)?'':'none')});
</script>




<section class="panel" style="margin-top:16px">


    
<header class="panel-header">


<h2>

Settings operations
</h2>


</header>


    
<div class="panel-body">


        
<h3>

Before saving
</h3>


        
<p>

Record the current value, expected effect, and rollback value for every operational setting changed.
</p>


        
<h3>

After saving
</h3>


        
<p>

Reload the affected feature and verify public or administrative behavior in a non-destructive smoke test.
</p>


        
<h3>

Security
</h3>


        
<p>

Do not place passwords or private keys in settings that are exposed to templates or logs.
</p>


        
<h3>

Audit
</h3>


        
<p>

Review the audit trail after a configuration change and retain evidence of approval when required.
</p>


    
</div>



</section>


