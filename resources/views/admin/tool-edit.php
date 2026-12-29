<?php
$toolEditScriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
$toolEditBasePath = '';
if (is_string($toolEditScriptPath) && preg_match('~^(.*?)/index\.php$~D', $toolEditScriptPath, $toolEditScriptMatch) === 1) {
    $toolEditBasePath = rtrim((string) $toolEditScriptMatch[1], '/');
} else {
    $toolEditBasePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
}
if ($toolEditBasePath !== '' && preg_match('~^(?:/[A-Za-z0-9._~-]+)+$~D', $toolEditBasePath) !== 1) {
    $toolEditBasePath = '';
}
$toolEditHref = static fn (string $path): string => $toolEditBasePath . (str_starts_with($path, '/') ? $path : '/' . $path);
?>
<style nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
.tool-editor{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.tool-editor .field{min-width:0}.tool-editor .wide{grid-column:1/-1}
.tool-editor input,.tool-editor select,.tool-editor textarea{width:100%;max-width:100%}
.tool-editor textarea{min-height:110px}.tool-editor .about-editor{min-height:260px;font-family:ui-monospace,monospace}
.tool-editor .field-help{display:block;color:var(--muted);font-size:.82rem;margin-top:5px}
.tool-editor .toggle-row{display:flex;gap:18px;flex-wrap:wrap;padding:12px;border:1px solid var(--border);border-radius:10px}
.tool-editor .toggle-row label{display:flex;align-items:center;gap:8px}
.tool-editor .toggle-row input{width:auto}
.tool-editor-actions{display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap}
.tool-editor-section{border:1px solid var(--border);border-radius:14px;background:var(--surface);overflow:hidden;margin-bottom:14px}
.tool-editor-section>.panel-body{padding:20px}
.serp-counter{display:flex;justify-content:space-between;gap:10px;color:var(--muted);font-size:11px;margin-top:5px}
.serp-preview{padding:14px;border:1px solid var(--border);border-radius:10px;background:var(--surface-2)}
.serp-preview strong{display:block;color:#1a0dab;font-size:16px;font-weight:500}
.serp-preview p{margin:4px 0 0;color:var(--muted);font-size:12px}
[data-theme="dark"] .serp-preview strong{color:#93c5fd}
@media(max-width:680px){.tool-editor{grid-template-columns:1fr}.tool-editor .wide{grid-column:auto}.tool-editor-actions>*{flex:1}}
</style>
<header class="page-header">
 <div><p class="muted"><a href="<?= htmlspecialchars($returnTo,ENT_QUOTES,'UTF-8') ?>">Tools Management</a> / Edit tool</p>
 <h1><?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?></h1>
 <p>Configure availability, access, SEO metadata and the public tool information page.</p></div>
 <div class="page-actions"><span class="status <?= (int)$tool['is_active']?'active':'suspended' ?>"><?= (int)$tool['is_active']?'Active':'Inactive' ?></span></div>
</header>
<?php if (!empty($tool['addon_slug'])): ?>
<section class="panel"><div class="panel-body"><strong>Registered by add-on:</strong> <?= htmlspecialchars((string)$tool['addon_slug'],ENT_QUOTES,'UTF-8') ?>
<p class="muted">The add-on owns the implementation class. You can manage its public listing, access rules and SEO content here; implementation code remains protected.</p></div></section>
<?php endif; ?>
<form method="post" action="<?= htmlspecialchars($toolEditHref('/admin/tools/update'), ENT_QUOTES, 'UTF-8') ?>" class="panel">
 <input type="hidden" name="_csrf" value="<?= $csrf ?>">
 <input type="hidden" name="id" value="<?= (int)$tool['id'] ?>">
 <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo,ENT_QUOTES,'UTF-8') ?>">
 <div class="panel-body tool-editor-section">
  <h2>General &amp; Category</h2>
  <div class="tool-editor">
   <div class="field"><label for="toolName">Tool name</label><input id="toolName" name="name" maxlength="150" required value="<?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?>"></div>
   <div class="field"><label for="toolSlug">Public URL slug</label><input id="toolSlug" name="slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="150" required value="<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?>"><small class="field-help">Public URL: /tools/<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?>. Slug changes automatically create a 301 redirect.</small></div>
   <div class="field"><label for="toolCategory">Category</label><select id="toolCategory" name="category_id" required><?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$tool['category_id']===(int)$category['id']?'selected':'' ?>><?= htmlspecialchars((string)$category['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select></div>
   <div class="field"><label for="toolIcon">Icon identifier</label><input id="toolIcon" name="icon" maxlength="100" value="<?= htmlspecialchars((string)($tool['icon']??''),ENT_QUOTES,'UTF-8') ?>"></div>
   <div class="field"><label for="toolOrder">Sort order</label><input id="toolOrder" type="number" name="sort_order" min="0" max="1000000" value="<?= (int)$tool['sort_order'] ?>"></div>
   <div class="field"><label for="toolAccess">Access requirement</label><select id="toolAccess" name="access_level"><?php foreach(['public'=>'No login required','login'=>'Login required','premium'=>'Premium access'] as $value=>$label): ?><option value="<?= $value ?>" <?= (string)$tool['access_level']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select><small class="field-help">Access is enforced by the public tool request flow; Premium requires a valid entitlement.</small></div>
   <div class="field"><label for="dailyLimit">Daily usage limit</label><input id="dailyLimit" name="daily_limit" type="number" min="0" max="1000000" value="<?= (int)($tool['daily_limit'] ?? 0) ?>"><small class="field-help">0 means unlimited. Enforced per account or privacy-preserving guest identifier, per database day.</small></div>
   <div class="field wide"><label>Tool availability and protection</label><div class="toggle-row">
    <label><input type="checkbox" name="is_active" value="1" <?= (int)$tool['is_active']?'checked':'' ?>> Active / visible</label>
    <label><input type="checkbox" name="is_featured" value="1" <?= (int)$tool['is_featured']?'checked':'' ?>> Featured</label>
    <label><input type="checkbox" name="maintenance_mode" value="1" <?= (int)$tool['maintenance_mode']?'checked':'' ?>> Maintenance mode</label>
    <label><input type="checkbox" name="captcha_enabled" value="1" <?= (int)$tool['captcha_enabled']?'checked':'' ?>> CAPTCHA protection</label>
   </div><small class="field-help">CAPTCHA uses Cloudflare Turnstile. Configure TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY before enabling.</small></div>
  </div>
 </div>
 <div class="panel-body tool-editor-section">
  <h2>SEO Meta &amp; Search Preview</h2>
  <div class="tool-editor">
   <div class="field wide"><label for="metaTitle">Meta title</label><input id="metaTitle" name="meta_title" maxlength="255" data-serp-title value="<?= htmlspecialchars((string)($tool['meta_title']??''),ENT_QUOTES,'UTF-8') ?>"><div class="serp-counter"><span>Recommended: 50–60 characters</span><span data-title-count>0 / 60</span></div></div>
   <div class="field wide"><label for="metaDescription">Meta description</label><textarea id="metaDescription" name="meta_description" maxlength="500" data-serp-description><?= htmlspecialchars((string)($tool['meta_description']??''),ENT_QUOTES,'UTF-8') ?></textarea><div class="serp-counter"><span>Recommended: 140–160 characters</span><span data-description-count>0 / 160</span></div><small class="field-help">Write a distinct, accurate summary for this tool. Avoid keyword stuffing.</small></div>
   <div class="field wide"><label>Google-style snippet preview</label><div class="serp-preview" aria-live="polite"><strong data-serp-preview-title><?= htmlspecialchars((string)(($tool['meta_title'] ?? '') ?: $tool['name']),ENT_QUOTES,'UTF-8') ?></strong><p data-serp-preview-description><?= htmlspecialchars((string)(($tool['meta_description'] ?? '') ?: 'Add a concise description to preview this search snippet.'),ENT_QUOTES,'UTF-8') ?></p></div></div>
   <div class="field wide"><label for="metaKeywords">Meta keywords</label><input id="metaKeywords" name="meta_keywords" maxlength="500" value="<?= htmlspecialchars((string)($tool['meta_keywords']??''),ENT_QUOTES,'UTF-8') ?>"></div>
   <div class="field wide"><label for="canonical">Canonical path</label><input id="canonical" name="canonical_url" maxlength="500" placeholder="/tools/<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?>" value="<?= htmlspecialchars((string)($tool['canonical_url']??''),ENT_QUOTES,'UTF-8') ?>"><small class="field-help">Use a site-relative path only.</small></div>
  </div>
 </div>
 <div class="panel-body tool-editor-section">
  <h2>About This Tool</h2>
  <?php
   $editorId = 'aboutTool';
   $editorName = 'long_article_html';
   $editorValue = (string) ($tool['long_article_html'] ?? '');
   include __DIR__ . '/partials/rich-text-editor.php';
   ?>
 </div>
 <footer class="panel-body tool-editor-actions"><a class="button secondary" href="<?= htmlspecialchars($returnTo,ENT_QUOTES,'UTF-8') ?>">Cancel</a><button class="button" type="submit">Save tool settings</button></footer>
</form>
<script defer nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($toolEditBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tool-edit.js"></script>
