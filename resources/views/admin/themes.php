<style>
.theme-manager-intro .panel-body{display:flex;align-items:center;justify-content:space-between;gap:1.25rem;flex-wrap:wrap}
.theme-manager-intro h2{margin:.1rem 0 .4rem}
.theme-manager-intro p{margin:0;color:var(--muted,#64748b);max-width:58ch}
.theme-manager-stats{display:grid;min-width:110px;padding:1rem 1.25rem;border:1px solid var(--border,#dbe3ed);border-radius:14px}
.theme-manager-stats strong{font-size:1.7rem;color:var(--brand,#10b981)}
.theme-manager-stats span{font-size:.8rem;color:var(--muted,#64748b)}
.theme-clone-form{display:grid;gap:.5rem;min-width:220px;margin-top:.75rem;padding:.75rem;border:1px solid var(--border,#dbe3ed);border-radius:12px}
.theme-clone-form label{display:grid;gap:.25rem;font-size:.78rem}
.theme-clone-form input{width:100%;min-width:0}
@media(max-width:700px){.theme-manager-intro .panel-body{align-items:stretch}.theme-manager-stats{min-width:0}}
</style>
<section class="panel theme-manager-intro">
  <div class="panel-body">
    <div>
      <h2>Theme Studio</h2>
      <p>Manage installed designs, clone a theme into an independent buyer-owned copy, and customize that copy without changing its source.</p>
    </div>
    <div class="theme-manager-stats"><strong><?= count($themes) ?></strong><span>Installed themes</span></div>
    <a class="button secondary" href="/admin/themes/builder">Open Theme Builder</a>
  </div>
</section>

<section class="panel">

  <h2>
Installed themes</h2>

  <table>
<thead>
<tr>
<th>
Theme</th>
<th>
Slug</th>
<th>
Status</th>
<th>
Actions</th>
</tr>
</thead>
<tbody>

  <?php foreach ($themes as $theme): $slug=(string)($theme['slug']??''); ?>
    <tr>
<td>
<?= htmlspecialchars((string)($theme['name']??$slug),ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= $active=== $slug?'Active':'Inactive' ?></td>
<td>

      <form method="post" action="/admin/themes/activate" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="slug" value="<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?>">
<button <?= $active=== $slug?'disabled':'' ?>>
Activate</button>
</form>
<form method="post" action="/admin/themes/clone" class="theme-clone-form">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="source_slug" value="<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?>">
<label>New theme name<input name="name" value="<?= htmlspecialchars((string)($theme['name']??$slug),ENT_QUOTES,'UTF-8') ?>" maxlength="100" required></label>
<label>New theme slug<input name="slug" value="<?= htmlspecialchars($slug.'-custom',ENT_QUOTES,'UTF-8') ?>" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required></label>
<label>Description<input name="description" value="<?= htmlspecialchars((string)($theme['description']??''),ENT_QUOTES,'UTF-8') ?>" maxlength="500"></label>
<button class="secondary">Clone theme</button>
</form>

    </td>
</tr>

  <?php endforeach; ?>
  </tbody>
</table>

</section>

<section class="panel" style="margin-top:1rem">

  <h2>
Customize active theme</h2>
<p>Customization applies to the active theme. Clone first when you want a separate buyer-designed version.</p>

  <form method="post" action="/admin/themes/customize" class="grid">

    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">

    <label>
Brand color<input type="color" name="brand_color" value="<?= htmlspecialchars((string)($settings['brand_color']??'#185abd'),ENT_QUOTES,'UTF-8') ?>">
</label>

    <label>
Logo URL<input name="logo" value="<?= htmlspecialchars((string)($settings['logo']??''),ENT_QUOTES,'UTF-8') ?>">
</label>

    <label>
Custom CSS<textarea name="custom_css">
<?= htmlspecialchars((string)($settings['custom_css']??''),ENT_QUOTES,'UTF-8') ?></textarea>
</label>

    <label>
Custom JS<textarea name="custom_js">
<?= htmlspecialchars((string)($settings['custom_js']??''),ENT_QUOTES,'UTF-8') ?></textarea>
</label>

    <button>
Save customization</button>

  </form>

</section>

<section class="panel" style="margin-top:1rem">
<h2>
Import theme ZIP</h2>
<form method="post" action="/admin/themes/upload" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="file" name="theme" accept=".zip" required>
<button style="margin-top:.75rem">
Upload and install</button>
</form>
</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Theme operations guide</h2>
</header>

    <div class="panel-body">

        <div class="grid-2">

            <div>

                <h3>
Activation workflow</h3>

                <p>
Confirm the target theme has passed responsive, accessibility, and template checks before activation.</p>

                <ol>

                    <li>
Review theme manifest and required template files.</li>

                    <li>
Activate on a staging environment.</li>

                    <li>
Test navigation, forms, and account pages.</li>

                    <li>
Confirm assets and CSP compatibility.</li>

                    <li>
Activate for production traffic.</li>

                </ol>

            </div>

            <div>

                <h3>
Customization workflow</h3>

                <p>
Store brand changes and custom code centrally, then review output after theme upgrades.</p>

                <ol>

                    <li>
Choose an accessible brand color.</li>

                    <li>
Provide a trusted logo URL.</li>

                    <li>
Review custom CSS for specificity conflicts.</li>

                    <li>
Review custom JavaScript for security and CSP impact.</li>

                    <li>
Retain a rollback copy.</li>

                </ol>

            </div>

        </div>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Theme quality checklist</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Area</th>
<th>
Expected result</th>
<th>
Release gate</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
Responsive layout</td>
<td>
Usable at mobile and desktop widths</td>
<td>
Required</td>
</tr>

                <tr>
<td>
Keyboard navigation</td>
<td>
All controls reachable and visible</td>
<td>
Required</td>
</tr>

                <tr>
<td>
Text contrast</td>
<td>
WCAG 2.2 AA text ratios</td>
<td>
Required</td>
</tr>

                <tr>
<td>
Dark mode</td>
<td>
Readable and persistent</td>
<td>
Required</td>
</tr>

                <tr>
<td>
RTL support</td>
<td>
Logical layout and direction</td>
<td>
Required</td>
</tr>

                <tr>
<td>
Custom assets</td>
<td>
Allowed origins and MIME types</td>
<td>
Required</td>
</tr>

                <tr>
<td>
Template variables</td>
<td>
Escaped and complete</td>
<td>
Required</td>
</tr>

            </tbody>

        </table>

    </div>

</section>
