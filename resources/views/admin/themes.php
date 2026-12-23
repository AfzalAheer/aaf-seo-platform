<section class="panel">
  <h2>Installed themes</h2>
  <table><thead><tr><th>Theme</th><th>Slug</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($themes as $theme): $slug=(string)($theme['slug']??''); ?>
    <tr><td><?= htmlspecialchars((string)($theme['name']??$slug),ENT_QUOTES,'UTF-8') ?></td><td><?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?></td><td><?= $active=== $slug?'Active':'Inactive' ?></td><td>
      <form method="post" action="/admin/themes/activate" class="inline"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="slug" value="<?= htmlspecialchars($slug,ENT_QUOTES,'UTF-8') ?>"><button <?= $active=== $slug?'disabled':'' ?>>Activate</button></form>
    </td></tr>
  <?php endforeach; ?>
  </tbody></table>
</section>
<section class="panel" style="margin-top:1rem">
  <h2>Customize active theme</h2>
  <form method="post" action="/admin/themes/customize" class="grid">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
    <label>Brand color<input type="color" name="brand_color" value="<?= htmlspecialchars((string)($settings['brand_color']??'#185abd'),ENT_QUOTES,'UTF-8') ?>"></label>
    <label>Logo URL<input name="logo" value="<?= htmlspecialchars((string)($settings['logo']??''),ENT_QUOTES,'UTF-8') ?>"></label>
    <label>Custom CSS<textarea name="custom_css"><?= htmlspecialchars((string)($settings['custom_css']??''),ENT_QUOTES,'UTF-8') ?></textarea></label>
    <label>Custom JS<textarea name="custom_js"><?= htmlspecialchars((string)($settings['custom_js']??''),ENT_QUOTES,'UTF-8') ?></textarea></label>
    <button>Save customization</button>
  </form>
</section>
<section class="panel" style="margin-top:1rem"><h2>Upload theme ZIP</h2><form method="post" action="/admin/themes/upload" enctype="multipart/form-data"><input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>"><input type="file" name="theme" accept=".zip" required><button style="margin-top:.75rem">Upload and install</button></form></section>
