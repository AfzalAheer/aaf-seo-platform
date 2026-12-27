
<div class="page-header">


<div>


<h1>

System diagnostics
</h1>


<p>

Inspect runtime, database, security, integrity, and maintenance state.
</p>


</div>


<div class="page-actions">


<form method="post" action="/admin/integrity/build">


<input type="hidden" name="_csrf" value="<?= $csrf ?>">


<button class="button" type="submit">

Build integrity manifest
</button>


</form>


</div>


</div>



<section class="kpi-grid">



<article class="card kpi">


<span class="kpi-label">

PHP
</span>


<strong class="kpi-value" style="font-size:20px">

<?= htmlspecialchars(PHP_VERSION,ENT_QUOTES,'UTF-8') ?>
</strong>


<span class="kpi-change">

Runtime active
</span>


</article>



<article class="card kpi">


<span class="kpi-label">

Database
</span>


<strong class="kpi-value" style="font-size:20px">

PDO
</strong>


<span class="kpi-change">

Connected if available
</span>


</article>



<article class="card kpi">


<span class="kpi-label">

Maintenance
</span>


<strong class="kpi-value" style="font-size:20px">

<?= !empty($maintenance)?'On':'Off' ?>
</strong>


<span class="kpi-change">

Lock state
</span>


</article>



<article class="card kpi">


<span class="kpi-label">

Recovery
</span>


<strong class="kpi-value" style="font-size:20px">

<?= !empty($recovery)?'On':'Off' ?>
</strong>


<span class="kpi-change">

Lock state
</span>


</article>



</section>

<section class="panel" style="margin-top:16px">
    <header class="panel-header">
        <h2>Operational controls</h2>
        <span class="status">Restricted actions</span>
    </header>
    <div class="panel-body grid-2">
        <article>
            <h3>Maintenance mode</h3>
            <p>Temporarily place the public application into maintenance mode.</p>
            <div class="page-actions">
                <form method="post" action="/admin/maintenance">
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="enabled" value="1">
                    <button class="button" type="submit" <?= !empty($maintenance) ? 'disabled' : '' ?>>Enable maintenance</button>
                </form>
                <form method="post" action="/admin/maintenance">
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="enabled" value="0">
                    <button class="button" type="submit" <?= empty($maintenance) ? 'disabled' : '' ?>>Disable maintenance</button>
                </form>
            </div>
        </article>
        <article>
            <h3>Recovery mode</h3>
            <p>Enable the restricted recovery state for controlled maintenance operations.</p>
            <div class="page-actions">
                <form method="post" action="/admin/recovery">
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="enabled" value="1">
                    <button class="button" type="submit" <?= !empty($recovery) ? 'disabled' : '' ?>>Enable recovery</button>
                </form>
                <form method="post" action="/admin/recovery">
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="enabled" value="0">
                    <button class="button" type="submit" <?= empty($recovery) ? 'disabled' : '' ?>>Disable recovery</button>
                </form>
            </div>
        </article>
    </div>
</section>

<section class="grid-2">



<article class="panel">


<header class="panel-header">


<h2>

Health report
</h2>


</header>


<div class="panel-body">


<pre>

<?= htmlspecialchars(json_encode($health ?? [],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),ENT_QUOTES,'UTF-8') ?>
</pre>


</div>


</article>



<article class="panel">


<header class="panel-header">


<h2>

Security audit
</h2>


</header>


<div class="panel-body">


<pre>

<?= htmlspecialchars(json_encode($securityAudit ?? [],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),ENT_QUOTES,'UTF-8') ?>
</pre>


</div>


</article>



</section>



<section class="panel" style="margin-top:16px">


<header class="panel-header">


<h2>

Integrity state
</h2>


</header>


<div class="panel-body">


<pre>

<?= htmlspecialchars(json_encode($integrity ?? [],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),ENT_QUOTES,'UTF-8') ?>
</pre>


</div>


</section>




<section class="panel" style="margin-top:16px">


    
<header class="panel-header">


<h2>

Diagnostic interpretation
</h2>


</header>


    
<div class="panel-body">


        
<h3>

Health
</h3>


        
<p>

Confirm runtime and database reports against deployment configuration.
</p>


        
<h3>

Security audit
</h3>


        
<p>

Investigate findings before deployment and record accepted risk or remediation.
</p>


        
<h3>

Integrity
</h3>


        
<p>

A missing manifest is not proof of compromise. Establish and protect a trusted baseline.
</p>


        
<h3>

Maintenance
</h3>


        
<p>

Maintenance and recovery locks should be reviewed for stale or unexpected activation.
</p>


    
</div>



</section>


