
<div class="page-header">


<div>


<h1>

Application logs
</h1>


<p>

Inspect recent application, security, and operational log entries.
</p>


</div>


<div class="page-actions">


<a class="button secondary" href="/admin/logs">

Refresh
</a>


</div>


</div>



<section class="panel">



<form class="toolbar" method="get" action="/admin/logs">


<div class="search-field">


<label>

Log file
</label>


<select name="file">

<?php foreach (($files ?? []) as $file): ?>
<option value="<?= htmlspecialchars((string)$file,ENT_QUOTES,'UTF-8') ?>" <?= ($selected ?? '')=== (string)$file?'selected':'' ?>>

<?= htmlspecialchars((string)$file,ENT_QUOTES,'UTF-8') ?>
</option>

<?php endforeach; ?>
</select>


</div>


<div>


<label>

Severity
</label>


<select name="level">


<option value="">

All levels
</option>


<option>

Emergency
</option>


<option>

Alert
</option>


<option>

Critical
</option>


<option>

Error
</option>


<option>

Warning
</option>


<option>

Notice
</option>


<option>

Info
</option>


</select>


</div>


<div class="search-field">


<label>

Search text
</label>


<input name="q" type="search" value="<?= htmlspecialchars((string)($query ?? ''),ENT_QUOTES,'UTF-8') ?>">


</div>


<button class="button" type="submit">

View
</button>


</form>



<div class="panel-body">


<pre style="max-height:70vh;overflow:auto;background:#0f172a;color:#e2e8f0;padding:16px;border-radius:8px">

<?= htmlspecialchars((string)($logContent ?? 'Select a log file to view the latest entries.'),ENT_QUOTES,'UTF-8') ?>
</pre>


</div>



</section>



<section class="grid-2" style="margin-top:16px">


<article class="panel">


<header class="panel-header">


<h2>

Log handling
</h2>


</header>


<div class="panel-body">


<p>

Logs may contain personal or security-sensitive values. Restrict access, avoid sharing raw logs externally, and follow retention policies.
</p>


</div>


</article>


<article class="panel">


<header class="panel-header">


<h2>

Retention guidance
</h2>


</header>


<div class="panel-body">


<ul>


<li>

Set size and time rotation.
</li>


<li>

Protect logs from public web access.
</li>


<li>

Forward critical events to monitored infrastructure.
</li>


<li>

Redact secrets and credentials.
</li>


</ul>


</div>


</article>


</section>




<section class="panel" style="margin-top:16px">


    
<header class="panel-header">


<h2>

Incident review checklist
</h2>


</header>


    
<div class="panel-body">


        
<ol>


            
<li>

Identify the first and last relevant timestamps.
</li>


            
<li>

Correlate request identifiers and administrator accounts.
</li>


            
<li>

Preserve original evidence and hashes when required.
</li>


            
<li>

Redact secrets before collaborative review.
</li>


            
<li>

Document containment and remediation actions.
</li>


        
</ol>


    
</div>



</section>


