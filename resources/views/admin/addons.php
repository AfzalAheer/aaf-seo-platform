<section class="panel">
<h2>
Upload / inspect addon</h2>

  <form method="post" action="/admin/addons/install" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="file" name="addon" accept=".zip" required>
<button>
Install addon ZIP</button>
</form>

  <form method="post" action="/admin/addons/inspect" enctype="multipart/form-data" style="margin-top:.75rem">
<input type="file" name="addon" accept=".zip" required>
<button class="secondary">
Inspect manifest</button>
</form>

</section>

<section class="panel" style="margin-top:1rem">
<h2>
Installed addons</h2>
<table>
<thead>
<tr>
<th>
Name</th>
<th>
Slug</th>
<th>
Version</th>
<th>
Actions</th>
</tr>
</thead>
<tbody>

<?php foreach($addons as$a):$slug=(string)($a['slug']??''); ?>
<tr>
<td>
<?= htmlspecialchars((string)($a['name']??$slug),ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)($a['version']??''),ENT_QUOTES,'UTF-8') ?></td>
<td>

<form method="post" action="/admin/addons/activate" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="slug" value="<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="active" value="1">
<button>
Activate</button>
</form>

<form method="post" action="/admin/addons/activate" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="slug" value="<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="active" value="0">
<button class="secondary">
Deactivate</button>
</form>

</td>
</tr>
<?php endforeach;?>
</tbody>
</table>
</section>

<section class="panel" style="margin-top:1rem">
<h2>
Rollback</h2>
<form method="post" action="/admin/addons/rollback" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<label>
Addon slug<input name="slug" required>
</label>
<label>
Snapshot path or ID<input name="snapshot" required>
</label>
<button>
Rollback</button>
</form>
</section>

<section class="panel" style="margin-top:1rem">
<h2>
License activation</h2>
<form method="post" action="/admin/addons/license" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<label>
Addon slug<input name="slug" required>
</label>
<label>
License key<input name="license_key" required>
</label>
<label>
Endpoint URL<input name="endpoint" type="url" required>
</label>
<button>
Activate license</button>
</form>
</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Addons lifecycle</h2>
</header>

    <div class="panel-body">

        <div class="grid-2">

            <div>

                <h3>
Installation</h3>

                <p>
Inspect archive paths and the manifest before extraction. Only install reviewed packages from trusted sources.</p>

                <ol>

                    <li>
Validate archive size and ZIP support.</li>

                    <li>
Inspect addon.json.</li>

                    <li>
Create a pre-update snapshot when replacing an addon.</li>

                    <li>
Extract and verify installed manifest.</li>

                    <li>
Run addon migrations outside public request handling.</li>

                </ol>

            </div>

            <div>

                <h3>
Activation</h3>

                <p>
Activation and deactivation should be reversible and observable in audit logs.</p>

                <ol>

                    <li>
Confirm required permissions.</li>

                    <li>
Activate in a staged environment.</li>

                    <li>
Verify routes and scheduled tasks.</li>

                    <li>
Activate for production.</li>

                    <li>
Monitor errors and resource usage.</li>

                </ol>

            </div>

        </div>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Rollback checklist</h2>
</header>

    <div class="panel-body">

        <ul>

            <li>
Identify the target snapshot and verify it belongs to the addon.</li>

            <li>
Take a fresh database backup if the addon owns schema.</li>

            <li>
Disable the addon before destructive rollback.</li>

            <li>
Restore the snapshot under the addon directory.</li>

            <li>
Run smoke tests for public routes and settings.</li>

            <li>
Review the audit trail after rollback.</li>

        </ul>

    </div>

</section>
