<?php $themeViewNonce = htmlspecialchars((string)($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<style nonce="<?= $themeViewNonce ?>">
.theme-tool-picker{display:grid;gap:9px;padding:13px;border:1px solid var(--border,#dbe5e1);border-radius:15px;background:var(--surface-alt,#f8faf9)}.theme-tool-picker-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:13px}.theme-tool-picker-heading span{font-size:11px;color:var(--muted,#64748b)}.theme-tool-picker-search{width:100%;min-height:40px;padding:8px 11px;border:1px solid var(--border,#dbe5e1);border-radius:11px;background:var(--surface,#fff);color:var(--text,#173b35)}.theme-tool-picker-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;max-height:190px;overflow:auto;padding:3px}.theme-tool-option{display:flex;align-items:center;gap:8px;min-width:0;padding:8px 9px;border:1px solid transparent;border-radius:10px;background:var(--surface,#fff);font-size:12px}.theme-tool-option:hover{border-color:var(--border,#dbe5e1)}.theme-tool-option input{flex:0 0 auto}.theme-tool-option span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.theme-tool-option small{margin-left:auto;color:#b45309;font-size:10px}.theme-tool-option[hidden]{display:none}@media(max-width:620px){.theme-tool-picker-options{grid-template-columns:1fr}}
.theme-preview-controls{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.theme-preview-controls select{min-height:38px;padding:0 10px;border:1px solid var(--border,#dbe5e1);border-radius:11px;background:var(--surface,#fff);color:var(--text,#173b35)}.theme-live-preview-frame-wrap{display:flex;justify-content:center;overflow:auto;padding:12px;background:var(--surface-alt,#f4f8f6);border-radius:0 0 16px 16px}.theme-live-preview-frame-wrap iframe{display:block;width:100%;height:720px;max-width:100%;border:1px solid var(--border,#dbe5e1);border-radius:14px;background:#fff;box-shadow:0 14px 34px rgba(15,23,42,.12);transition:width .2s ease}@media(max-width:700px){.theme-preview-controls{width:100%}.theme-preview-controls>*{flex:1}.theme-live-preview-frame-wrap{justify-content:flex-start}}
.theme-card-author{display:grid;gap:4px;margin-top:9px;padding:10px 12px;border:1px solid var(--border,#dbe5e1);border-radius:12px;background:var(--surface-alt,#f8faf9);font-size:11px;color:var(--muted,#64748b);overflow-wrap:anywhere}.theme-card-author strong{color:var(--text,#173b35)}
.theme-brand-preview{display:flex;align-items:center;gap:12px;min-height:58px;padding:10px 12px;border:1px dashed var(--border,#dbe5e1);border-radius:14px;background:var(--surface-alt,#f8faf9)}.theme-brand-preview span{font-size:11px;color:var(--muted,#64748b);font-weight:700}.theme-brand-preview img{max-width:190px;max-height:46px;object-fit:contain}.theme-brand-preview img#theme-favicon-preview{width:32px;height:32px}
<style nonce="<?= $themeViewNonce ?>">
.theme-studio{display:grid;gap:20px}
.theme-settings-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.theme-settings-form fieldset{min-width:0;border:1px solid var(--border);border-radius:14px;padding:14px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.theme-settings-form legend{font-weight:800;padding:0 7px;color:var(--text)}
.theme-settings-form label{display:grid;gap:6px;min-width:0;font-size:12px;color:var(--muted)}
.theme-settings-form input:not([type=checkbox]),.theme-settings-form select,.theme-settings-form textarea{width:100%;min-width:0;border:1px solid var(--border);border-radius:10px;padding:10px;background:var(--surface-2);color:var(--text)}
.theme-settings-form input[type=color]{height:42px;padding:4px}
.theme-settings-form .theme-check{display:flex;align-items:center;gap:8px}
.theme-settings-form textarea{resize:vertical}
.theme-settings-form button{justify-self:start}
.theme-edit-panel .panel-header{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.theme-edit-panel .panel-header p{margin:4px 0 0;color:var(--muted);font-size:12px}
@media(max-width:760px){.theme-settings-form{grid-template-columns:1fr}.theme-settings-form fieldset{grid-template-columns:1fr}}

.theme-studio-hero{position:relative;overflow:hidden;background:linear-gradient(120deg,#0b1728 0%,#123b39 58%,#087f5b 100%);color:#f8fafc;border:0}
.theme-studio-hero:after{content:"";position:absolute;width:300px;height:300px;border:1px solid rgba(255,255,255,.12);border-radius:50%;right:-90px;top:-170px;box-shadow:0 0 0 32px rgba(255,255,255,.035),0 0 0 66px rgba(255,255,255,.025)}
.theme-studio-hero .panel-body{position:relative;z-index:1;display:flex;justify-content:space-between;align-items:center;gap:24px;padding:26px;flex-wrap:wrap}
.theme-studio-kicker{font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:#a7f3d0;font-weight:800}
.theme-studio-hero h1{font-size:clamp(24px,3vw,34px);line-height:1.12;margin:8px 0;color:#fff}
.theme-studio-hero p{max-width:620px;color:#d1fae5;margin:0}
.theme-studio-actions{display:flex;gap:10px;flex-wrap:wrap}
.theme-studio-hero .button{background:#fff;color:#064e3b;border:1px solid #fff}
.theme-studio-hero .button.secondary{background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.3)}
.theme-studio-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.theme-studio-metric{padding:16px 18px;border:1px solid var(--border);border-radius:14px;background:var(--surface)}
.theme-studio-metric strong{display:block;font-size:25px;line-height:1.2;color:var(--text)}
.theme-studio-metric span{font-size:12px;color:var(--muted)}
.theme-studio-heading{display:flex;justify-content:space-between;align-items:end;gap:12px;flex-wrap:wrap}
.theme-studio-heading h2{margin:0 0 4px}
.theme-studio-heading p{margin:0;color:var(--muted);font-size:13px}
.theme-studio-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.theme-card{overflow:hidden;border:1px solid var(--border);border-radius:16px;background:var(--surface);min-width:0;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
.theme-card:hover{transform:translateY(-2px);border-color:#10b981;box-shadow:0 14px 34px rgba(15,23,42,.10)}
.theme-card.is-active{border-color:#10b981;box-shadow:0 0 0 1px rgba(16,185,129,.18)}
.theme-card-preview{height:190px;padding:16px;background:linear-gradient(135deg,#e7f4ef,#e8eef8);overflow:hidden;position:relative}
.theme-card-preview.pro{background:linear-gradient(135deg,#0f172a,#1e3a5f)}
.theme-preview-window{height:100%;max-width:460px;margin:auto;border-radius:10px;overflow:hidden;background:#fff;box-shadow:0 12px 28px rgba(15,23,42,.18);display:grid;grid-template-rows:24px 1fr}
.theme-preview-top{background:#f8fafc;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;padding:0 9px;gap:4px}
.theme-preview-top i{width:5px;height:5px;border-radius:50%;background:#cbd5e1}
.theme-preview-body{padding:12px;display:grid;grid-template-columns:1.35fr .65fr;gap:9px;min-height:0}
.theme-preview-main{display:grid;align-content:start;gap:7px}
.theme-preview-pill{width:45px;height:6px;border-radius:10px;background:#10b981}
.theme-preview-title{width:82%;height:12px;border-radius:4px;background:#173b35}
.theme-preview-copy{width:94%;height:5px;border-radius:4px;background:#dbe5e1}
.theme-preview-button{width:58px;height:14px;border-radius:5px;background:#10b981}
.theme-preview-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;margin-top:5px}
.theme-preview-cards i{height:31px;border:1px solid #e2e8f0;border-radius:5px;background:linear-gradient(145deg,#fff,#f1f5f9)}
.theme-preview-side{border-radius:7px;background:#eff6f2;padding:8px;display:grid;align-content:start;gap:6px}
.theme-preview-side i{height:6px;border-radius:5px;background:#cbd5e1}
.theme-preview-side i:first-child{background:#86cbb2;width:70%}
.theme-card-preview.pro .theme-preview-window{background:#111c31}
.theme-card-preview.pro .theme-preview-top{background:#17243b;border-color:#26364f}
.theme-card-preview.pro .theme-preview-body{background:#111c31}
.theme-card-preview.pro .theme-preview-title{background:#e2e8f0}
.theme-card-preview.pro .theme-preview-copy{background:#53657d}
.theme-card-preview.pro .theme-preview-side{background:#1e2e47}
.theme-card-preview.pro .theme-preview-side i{background:#415875}
.theme-card-preview.pro .theme-preview-cards i{background:#1c2b42;border-color:#31435d}
.theme-card-preview.pro .theme-preview-button{background:#34d399}
.theme-card-content{padding:17px}
.theme-card-top{display:flex;justify-content:space-between;align-items:start;gap:12px}
.theme-card h3{margin:0;font-size:17px}
.theme-card-description{font-size:13px;color:var(--muted);margin:6px 0 12px;min-height:38px}
.theme-card-meta{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 14px}
.theme-chip{font-size:10px;font-weight:700;padding:4px 8px;border-radius:99px;background:var(--surface-2);color:var(--muted);border:1px solid var(--border)}
.theme-chip.active{background:#dcfce7;color:#166534;border-color:#bbf7d0}
.theme-card-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.theme-card-actions form{margin:0}
.theme-clone-details{margin-top:13px;border-top:1px solid var(--border);padding-top:12px}
.theme-clone-details summary{cursor:pointer;color:var(--brand);font-size:13px;font-weight:700}
.theme-clone-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:12px}
.theme-clone-form label{display:grid;gap:5px;font-size:12px;color:var(--muted)}
.theme-clone-form input{width:100%;min-width:0}
.theme-clone-form label:nth-child(3){grid-column:1/-1}
.theme-clone-form button{justify-self:start}
.theme-import-panel{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.theme-import-copy p{margin:4px 0 0;color:var(--muted);font-size:13px}
.theme-import-form{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.theme-import-form input{max-width:280px}
@media(max-width:760px){.theme-studio-grid{grid-template-columns:1fr}.theme-studio-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}.theme-studio-hero .panel-body{padding:20px}}
@media(max-width:520px){.theme-studio-metrics{grid-template-columns:1fr}.theme-card-preview{height:160px}.theme-clone-form{grid-template-columns:1fr}.theme-clone-form label:nth-child(3){grid-column:auto}.theme-import-form{width:100%}.theme-import-form input{max-width:100%;width:100%}}
@media(prefers-reduced-motion:reduce){.theme-card{transition:none}.theme-card:hover{transform:none}}
</style>
<div class="theme-studio">
  <section class="panel theme-studio-hero">
    <div class="panel-body">
      <div>
        <div class="theme-studio-kicker">Afzal Aheer Framework · Design workspace</div>
        <h1>Theme Studio</h1>
        <p>Shape the storefront, build a distinct brand experience, and create independent theme variants. Your source theme stays untouched when you clone.</p>
      </div>
      <div class="theme-studio-actions">
        <a class="button" href="/admin/themes/builder">Open Theme Builder</a>
        <a class="button secondary" href="#theme-library">Browse theme library</a>
      </div>
    </div>
  </section>

  <section class="panel theme-edit-panel" id="theme-edit">
    <header class="panel-header"><div><h2>Edit theme settings</h2><p>Branding, layout, tools, footer and design settings for <?= htmlspecialchars($editingThemeSlug, ENT_QUOTES, 'UTF-8') ?>. Saving does not activate this theme.</p></div><span class="theme-chip">Per-theme settings</span></header>
    <form id="theme-customize-form" method="post" action="/admin/themes/customize" enctype="multipart/form-data" class="panel-body theme-settings-form">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="theme_slug" value="<?= htmlspecialchars($editingThemeSlug, ENT_QUOTES, 'UTF-8') ?>">
      <fieldset><legend>Branding</legend>
        <label>Logo mode<select name="logo_mode" id="theme-logo-mode"><option value="image" <?= ($settings['logo_mode'] ?? 'image') === 'image' ? 'selected' : '' ?>>Image logo</option><option value="text" <?= ($settings['logo_mode'] ?? '') === 'text' ? 'selected' : '' ?>>Text logo</option><option value="html" <?= ($settings['logo_mode'] ?? '') === 'html' ? 'selected' : '' ?>>Safe HTML logo</option></select></label>
        <div class="theme-brand-preview" id="theme-logo-image-panel"><span>Current logo preview</span><img id="theme-logo-preview" src="<?= htmlspecialchars((string)($settings['logo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" alt="Theme logo preview" <?= empty($settings['logo']) ? 'hidden' : '' ?>></div>
        <label>Upload logo (PNG, JPEG, WEBP, GIF · max 2 MB)<input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif" data-image-preview="theme-logo-preview"></label>
        <label>Or logo image URL<input type="url" name="logo" value="<?= htmlspecialchars((string)($settings['logo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="/themes/your-theme/assets/logo.png" data-url-preview="theme-logo-preview"></label>
        <div class="theme-brand-preview" id="theme-favicon-panel"><span>Current favicon preview</span><img id="theme-favicon-preview" src="<?= htmlspecialchars((string)($settings['favicon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" alt="Favicon preview" <?= empty($settings['favicon']) ? 'hidden' : '' ?>></div>
        <label>Upload favicon (PNG, ICO, JPEG, WEBP, GIF · max 2 MB)<input type="file" name="favicon_file" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/jpeg,image/webp,image/gif,.ico" data-image-preview="theme-favicon-preview"></label>
        <label>Or favicon URL<input type="url" name="favicon" value="<?= htmlspecialchars((string)($settings['favicon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="/themes/your-theme/assets/favicon.ico" data-url-preview="theme-favicon-preview"></label>
        <label id="theme-logo-text-panel">Logo text<input name="logo_text" maxlength="80" value="<?= htmlspecialchars((string)($settings['logo_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
        <div class="theme-brand-preview" id="theme-logo-text-preview" aria-live="polite"><span>Text logo preview</span><strong><?= htmlspecialchars((string)($settings['logo_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></div>
        <label id="theme-logo-html-panel">Safe HTML logo markup<textarea name="logo_html" rows="3" maxlength="500" placeholder="<strong>Brand</strong> <em>Studio</em>"><?= htmlspecialchars((string)($settings['logo_html'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea><small>Only strong, em, b, i, span and br tags are retained; attributes and scripts are removed.</small></label>
        <div class="theme-brand-preview" id="theme-logo-html-preview" hidden><span>Safe HTML logo preview</span><strong id="theme-logo-html-preview-content"></strong></div>
      </fieldset>
      <fieldset><legend>Layout & navigation</legend>
        <label>Sidebar position<select name="sidebar_position"><option value="left" <?= ($settings['sidebar_position'] ?? 'left') === 'left' ? 'selected' : '' ?>>Left</option><option value="right" <?= ($settings['sidebar_position'] ?? '') === 'right' ? 'selected' : '' ?>>Right</option></select></label>
        <label>Text direction<select name="direction"><option value="ltr" <?= ($settings['direction'] ?? 'ltr') === 'ltr' ? 'selected' : '' ?>>LTR</option><option value="rtl" <?= ($settings['direction'] ?? '') === 'rtl' ? 'selected' : '' ?>>RTL</option></select></label>
        <label>Color mode<select name="mode"><option value="light" <?= ($settings['mode'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option><option value="dark" <?= ($settings['mode'] ?? '') === 'dark' ? 'selected' : '' ?>>Dark</option></select></label>
        <?php foreach (['show_language_switcher'=>'Language switcher','show_home_search'=>'Homepage search','show_sidebar_search'=>'Sidebar search','show_browse_more'=>'Browse More Tools'] as $key=>$label): ?>
        <label class="theme-check"><input type="checkbox" name="<?= $key ?>" value="1" <?= !empty($settings[$key]) ? 'checked' : '' ?>><?= $label ?></label>
        <?php endforeach; ?>
      </fieldset>
      <fieldset><legend>Colors & appearance</legend>
        <?php foreach (['brand_color'=>'Primary color','secondary_color'=>'Secondary color','widget_title_color'=>'Widget title color','footer_color_start'=>'Footer color 1','footer_color_end'=>'Footer color 2'] as $key=>$label): ?>
        <label><?= $label ?><input type="color" name="<?= $key ?>" value="<?= htmlspecialchars((string)($settings[$key] ?? ['brand_color'=>'#10b981','secondary_color'=>'#059669','widget_title_color'=>'#064e3b','footer_color_start'=>'#0f172a','footer_color_end'=>'#064e3b'][$key]), ENT_QUOTES, 'UTF-8') ?>"></label>
        <?php endforeach; ?>
      </fieldset>
      <fieldset><legend>Homepage & footer tools</legend>
        <?php
          $themeToolOptions = is_array($toolOptions ?? null) ? $toolOptions : [];
          $knownThemeToolSlugs = array_map(static fn(array $tool): string => (string)($tool['slug'] ?? ''), $themeToolOptions);
          foreach (array_unique(array_merge((array)($settings['popular_tools'] ?? []), (array)($settings['footer_tools'] ?? []))) as $selectedToolSlug) {
              $selectedToolSlug = (string) $selectedToolSlug;
              if ($selectedToolSlug !== '' && !in_array($selectedToolSlug, $knownThemeToolSlugs, true)) {
                  $themeToolOptions[] = ['slug' => $selectedToolSlug, 'name' => 'Unavailable: ' . $selectedToolSlug, 'unavailable' => true];
                  $knownThemeToolSlugs[] = $selectedToolSlug;
              }
          }
        ?>
        <div class="theme-tool-picker" data-tool-picker data-max="20">
          <div class="theme-tool-picker-heading"><strong>Popular tools</strong><span><b data-picker-count>0</b> / 20 selected</span></div>
          <input class="theme-tool-picker-search" type="search" data-picker-search placeholder="Search available tools…" aria-label="Search popular tools">
          <div class="theme-tool-picker-options">
            <?php foreach ($themeToolOptions as $tool): $toolSlug = (string)($tool['slug'] ?? ''); ?>
              <label class="theme-tool-option">
                <input type="checkbox" name="popular_tools[]" value="<?= htmlspecialchars($toolSlug, ENT_QUOTES, 'UTF-8') ?>" data-tool-name="<?= htmlspecialchars((string)($tool['name'] ?? $toolSlug), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-tool-icon="<?= htmlspecialchars((string)($tool['icon'] ?? 'TOOL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-tool-description="<?= htmlspecialchars((string)($tool['meta_description'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-tool-unavailable="<?= !empty($tool['unavailable']) ? '1' : '0' ?>" <?= in_array($toolSlug, (array)($settings['popular_tools'] ?? []), true) ? 'checked' : '' ?>>
                <span><?= htmlspecialchars((string)($tool['name'] ?? $toolSlug), ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!empty($tool['unavailable'])): ?><small>Unavailable</small><?php endif; ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="theme-tool-picker" data-tool-picker data-max="5">
          <div class="theme-tool-picker-heading"><strong>Footer tools</strong><span><b data-picker-count>0</b> / 5 selected</span></div>
          <input class="theme-tool-picker-search" type="search" data-picker-search placeholder="Search available tools…" aria-label="Search footer tools">
          <div class="theme-tool-picker-options">
            <?php foreach ($themeToolOptions as $tool): $toolSlug = (string)($tool['slug'] ?? ''); ?>
              <label class="theme-tool-option">
                <input type="checkbox" name="footer_tools[]" value="<?= htmlspecialchars($toolSlug, ENT_QUOTES, 'UTF-8') ?>" data-tool-name="<?= htmlspecialchars((string)($tool['name'] ?? $toolSlug), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-tool-icon="<?= htmlspecialchars((string)($tool['icon'] ?? 'TOOL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-tool-description="<?= htmlspecialchars((string)($tool['meta_description'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-tool-unavailable="<?= !empty($tool['unavailable']) ? '1' : '0' ?>" <?= in_array($toolSlug, (array)($settings['footer_tools'] ?? []), true) ? 'checked' : '' ?>>
                <span><?= htmlspecialchars((string)($tool['name'] ?? $toolSlug), ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!empty($tool['unavailable'])): ?><small>Unavailable</small><?php endif; ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <label>About Us content<textarea name="about_us" rows="4" maxlength="3000"><?= htmlspecialchars((string)($settings['about_us'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></label>
      </fieldset>
      <fieldset><legend>Custom CSS</legend><label>Stylesheet rules<textarea name="custom_css" rows="8" maxlength="20000" spellcheck="false"><?= htmlspecialchars((string)($settings['custom_css'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></label><small>Unsafe imports, scripts, remote URLs and style tags are rejected.</small></fieldset>
      <button class="button" type="submit">Save appearance settings</button>
    </form>
  </section>

  <section class="panel theme-live-preview-panel">
    <header class="panel-header">
      <div><h2>Live storefront preview</h2><p>Actual theme template. Unsaved visual settings update inside this isolated preview.</p></div>
      <div class="theme-preview-controls">
        <label for="theme-preview-device" class="sr-only">Preview viewport</label>
        <select id="theme-preview-device"><option value="desktop">Desktop</option><option value="tablet">Tablet</option><option value="mobile">Mobile</option></select>
        <button type="button" class="button secondary" id="theme-preview-reload">Refresh</button>
        <a class="button secondary" href="<?= htmlspecialchars($themePreviewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Open in new tab</a>
      </div>
    </header>
    <div class="theme-live-preview-frame-wrap">
      <iframe id="theme-live-preview-frame" src="<?= htmlspecialchars($themePreviewUrl, ENT_QUOTES, 'UTF-8') ?>" title="Actual storefront theme preview" loading="eager" sandbox="allow-scripts" referrerpolicy="no-referrer"></iframe>
    </div>
  </section>

  <section class="theme-studio-metrics" aria-label="Theme library summary">
    <div class="theme-studio-metric"><strong><?= count($themes) ?></strong><span>Installed themes</span></div>
    <div class="theme-studio-metric"><strong>1</strong><span>Active storefront</span></div>
    <div class="theme-studio-metric"><strong><?= count(array_filter($themes, static fn(array $item): bool => !empty($item['cloned_from']))) ?></strong><span>Custom theme copies</span></div>
  </section>

  <section id="theme-library">
    <div class="theme-studio-heading">
      <div><h2>Theme library</h2><p>Choose a storefront design or create a separate version to customize.</p></div>
      <span class="theme-chip"><?= count($themes) ?> available</span>
    </div>
    <div class="theme-studio-grid" style="margin-top:14px">
      <?php foreach ($themes as $theme):
        $slug = (string)($theme['slug'] ?? '');
        $name = (string)($theme['name'] ?? $slug);
        $description = (string)($theme['description'] ?? 'A customizable AAF storefront theme.');
        $isActive = $active === $slug;
        $isPro = str_contains($slug, 'pro') || str_contains(strtolower($name), 'grid');
        $supports = is_array($theme['supports'] ?? null) ? $theme['supports'] : ['responsive'];
        $authorName = (string)($theme['author'] ?? '');
        $authorEmail = (string)($theme['author_email'] ?? '');
        $authorWebsite = (string)($theme['author_website'] ?? '');
        $themeCopyright = (string)($theme['copyright'] ?? '');
      ?>
      <article class="theme-card <?= $isActive ? 'is-active' : '' ?>">
        <div class="theme-card-preview <?= $isPro ? 'pro' : '' ?>" aria-label="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> visual layout preview">
          <div class="theme-preview-window">
            <div class="theme-preview-top"><i></i><i></i><i></i></div>
            <div class="theme-preview-body">
              <div class="theme-preview-main"><i class="theme-preview-pill"></i><i class="theme-preview-title"></i><i class="theme-preview-copy"></i><i class="theme-preview-copy"></i><i class="theme-preview-button"></i><div class="theme-preview-cards"><i></i><i></i><i></i></div></div>
              <div class="theme-preview-side"><i></i><i></i><i></i><i></i></div>
            </div>
          </div>
        </div>
        <div class="theme-card-content">
          <div class="theme-card-top">
            <div><h3><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h3><div class="theme-card-description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></div></div>
            <?php if ($isActive): ?><span class="theme-chip active">Live</span><?php else: ?><span class="theme-chip">Installed</span><?php endif; ?>
          </div>
          <div class="theme-card-meta">
            <span class="theme-chip">v<?= htmlspecialchars((string)($theme['version'] ?? '1.0.0'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php foreach (array_slice($supports, 0, 5) as $support): ?><span class="theme-chip"><?= htmlspecialchars(strtoupper((string)$support), ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?>
            <?php if (!empty($theme['cloned_from'])): ?><span class="theme-chip">Custom copy</span><?php endif; ?>
          </div>
          <?php if ($authorName !== '' || $authorEmail !== '' || $authorWebsite !== '' || $themeCopyright !== ''): ?>
            <div class="theme-card-author">
              <?php if ($authorName !== ''): ?><span><strong>Author:</strong> <?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
              <?php if ($authorEmail !== ''): ?><span><strong>Email:</strong> <?= htmlspecialchars($authorEmail, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
              <?php if ($authorWebsite !== ''): ?><span><strong>Website:</strong> <?= htmlspecialchars($authorWebsite, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
              <?php if ($themeCopyright !== ''): ?><span><strong>Copyright:</strong> <?= htmlspecialchars($themeCopyright, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
          <div class="theme-card-actions">
            <a class="button secondary" href="<?= htmlspecialchars($appUrl . '/theme-preview?slug=' . rawurlencode($slug), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Live preview</a>
            <a class="button secondary" href="/admin/themes?edit=<?= rawurlencode($slug) ?>#theme-edit">Edit settings</a>
            <form method="post" action="/admin/themes/activate">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="slug" value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>">
              <button class="button <?= $isActive ? 'secondary' : '' ?>" type="submit" <?= $isActive ? 'disabled aria-disabled="true"' : '' ?>><?= $isActive ? 'Currently active' : 'Activate theme' ?></button>
            </form>
            <a class="button secondary" href="/admin/themes/builder?theme_slug=<?= rawurlencode($slug) ?>">Visual builder</a>
          </div>
          <details class="theme-clone-details">
            <summary>Clone this theme</summary>
            <form method="post" action="/admin/themes/clone" class="theme-clone-form">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="source_slug" value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>">
              <label>New theme name<input name="name" value="<?= htmlspecialchars($name . ' Custom', ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required></label>
              <label>New theme slug<input name="slug" value="<?= htmlspecialchars($slug . '-custom', ENT_QUOTES, 'UTF-8') ?>" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxlength="80" required></label>
              <label>Description<input name="description" value="<?= htmlspecialchars('Independent custom version of ' . $name, ENT_QUOTES, 'UTF-8') ?>" maxlength="500"></label>
              <label>Author / studio<input name="author" value="Afzal Aheer" maxlength="100"></label>
              <label>Author email<input name="author_email" type="email" maxlength="254" placeholder="you@example.com"></label>
              <label>Author website<input name="author_website" type="url" maxlength="2048" placeholder="https://example.com"></label>
              <label>Copyright<input name="copyright" value="© <?= date('Y') ?> Afzal Aheer" maxlength="200"></label>
              <button class="button secondary" type="submit">Create independent copy</button>
            </form>
          </details>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel-body theme-import-panel">
      <div class="theme-import-copy"><h2>Install a theme package</h2><p>Import a theme ZIP into the AAF theme library. Only install packages you trust.</p></div>
      <form method="post" action="/admin/themes/upload" enctype="multipart/form-data" class="theme-import-form">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="file" name="theme" accept=".zip" required aria-label="Theme ZIP package">
        <button class="button secondary" type="submit">Upload theme ZIP</button>
      </form>
    </div>
  </section>

<script nonce="<?= htmlspecialchars((string)($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
(function () {
    const mode = document.getElementById('theme-logo-mode');
    const textPanel = document.getElementById('theme-logo-text-panel');
    const htmlPanel = document.getElementById('theme-logo-html-panel');
    const textPreview = document.getElementById('theme-logo-text-preview');
    const textInput = document.querySelector('[name="logo_text"]');
    const htmlInput = document.querySelector('[name="logo_html"]');
    const htmlPreview = document.getElementById('theme-logo-html-preview');
    const htmlPreviewContent = document.getElementById('theme-logo-html-preview-content');
    function updateSafeHtmlPreview() {
        if (!htmlInput || !htmlPreviewContent) return;
        const parsed = new DOMParser().parseFromString(htmlInput.value, 'text/html');
        const allowed = new Set(['STRONG', 'EM', 'B', 'I', 'SPAN', 'BR']);
        function copySafeNode(node, parent) {
            if (node.nodeType === Node.TEXT_NODE) {
                parent.appendChild(document.createTextNode(node.nodeValue || ''));
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            if (['SCRIPT', 'STYLE', 'IFRAME', 'SVG', 'OBJECT'].includes(node.tagName)) return;
            if (allowed.has(node.tagName)) {
                const clean = document.createElement(node.tagName.toLowerCase());
                node.childNodes.forEach(function (child) { copySafeNode(child, clean); });
                parent.appendChild(clean);
                return;
            }
            node.childNodes.forEach(function (child) { copySafeNode(child, parent); });
        }
        const fragment = document.createDocumentFragment();
        parsed.body.childNodes.forEach(function (node) { copySafeNode(node, fragment); });
        htmlPreviewContent.replaceChildren(fragment);
    }
    function updateMode() {
        if (!mode) return;
        if (textPanel) textPanel.hidden = mode.value !== 'text';
        if (htmlPanel) htmlPanel.hidden = mode.value !== 'html';
        if (textPreview) textPreview.hidden = mode.value !== 'text';
        if (htmlPreview) htmlPreview.hidden = mode.value !== 'html';
        document.querySelectorAll('[id="theme-logo-image-panel"]').forEach(function (panel) {
            panel.hidden = mode.value !== 'image';
        });
        updateSafeHtmlPreview();
    }
    if (mode) {
        mode.addEventListener('change', function () { updateMode(); sendThemeDraftPreview(); });
        updateMode();
    }
    if (textInput && textPreview) {
        textInput.addEventListener('input', function () {
            const output = textPreview.querySelector('strong');
            if (output) output.textContent = textInput.value || 'Your logo text';
        });
    }
    if (htmlInput) htmlInput.addEventListener('input', updateSafeHtmlPreview);
    document.querySelectorAll('[data-image-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            const target = document.getElementById(input.getAttribute('data-image-preview'));
            if (!file || !target || !file.type.startsWith('image/')) return;
            const reader = new FileReader();
            reader.onload = function () {
                target.src = String(reader.result || '');
                target.hidden = false;
                if (typeof sendThemeDraftPreview === 'function') sendThemeDraftPreview();
            };
            reader.readAsDataURL(file);
        });
    });
    document.querySelectorAll('[data-url-preview]').forEach(function (input) {
        input.addEventListener('input', function () {
            const target = document.getElementById(input.getAttribute('data-url-preview'));
            if (!target) return;
            target.src = input.value.trim();
            target.hidden = input.value.trim() === '';
            if (typeof sendThemeDraftPreview === 'function') sendThemeDraftPreview();
        });
    });

    const customizeForm = document.getElementById('theme-customize-form');
    const previewFrame = document.getElementById('theme-live-preview-frame');
    const previewDevice = document.getElementById('theme-preview-device');
    const previewReload = document.getElementById('theme-preview-reload');
    let previewRequestId = 0;
    window.sendThemeDraftPreview = function () {
        if (!customizeForm || !previewFrame || !previewFrame.contentWindow) return;
        const requestId = ++previewRequestId;
        const value = function (name) {
            const field = customizeForm.querySelector('[name="' + name + '"]');
            return field ? field.value : '';
        };
        const checked = function (name) {
            const field = customizeForm.querySelector('[name="' + name + '"]');
            return !!(field && field.checked);
        };
        const logoPreview = document.getElementById('theme-logo-preview');
        const faviconPreview = document.getElementById('theme-favicon-preview');
        const draft = {
            brand_color: value('brand_color'),
            secondary_color: value('secondary_color'),
            widget_title_color: value('widget_title_color'),
            footer_color_start: value('footer_color_start'),
            footer_color_end: value('footer_color_end'),
            logo_mode: value('logo_mode'),
            logo: logoPreview && !logoPreview.hidden ? logoPreview.src : value('logo'),
            logo_text: value('logo_text'),
            logo_html: value('logo_html'),
            favicon: faviconPreview && !faviconPreview.hidden ? faviconPreview.src : value('favicon'),
            sidebar_position: value('sidebar_position'),
            direction: value('direction'),
            mode: value('mode'),
            show_language_switcher: checked('show_language_switcher'),
            show_home_search: checked('show_home_search'),
            show_sidebar_search: checked('show_sidebar_search'),
            show_browse_more: checked('show_browse_more'),
            about_us: value('about_us'),
            custom_css: value('custom_css'),
            popular_tools: Array.from(customizeForm.querySelectorAll('[name="popular_tools[]"]:checked')).map(function (field) {
                return {slug: field.value, name: field.dataset.toolName || field.value, icon: field.dataset.toolIcon || 'TOOL', description: field.dataset.toolDescription || '', unavailable: field.dataset.toolUnavailable === '1'};
            }),
            footer_tools: Array.from(customizeForm.querySelectorAll('[name="footer_tools[]"]:checked')).map(function (field) {
                return {slug: field.value, name: field.dataset.toolName || field.value, unavailable: field.dataset.toolUnavailable === '1'};
            })
        };
        // A sandboxed iframe without allow-same-origin has an opaque origin;
        // '*' is required as targetOrigin. The receiver authenticates this parent
        // through event.source and validates the complete versioned payload.
        previewFrame.contentWindow.postMessage({
            type: 'AAF_THEME_PREVIEW_DRAFT',
            version: 1,
            requestId: requestId,
            settings: draft
        }, '*');
    };
    if (previewFrame) {
        window.addEventListener('message', function (event) {
            if (event.source !== previewFrame.contentWindow || event.origin !== 'null'
                || !event.data || event.data.type !== 'AAF_THEME_PREVIEW_ACK'
                || event.data.version !== 1 || !Number.isSafeInteger(event.data.requestId)
                || typeof event.data.accepted !== 'boolean') return;
            previewFrame.dataset.previewAck = event.data.accepted ? 'accepted' : 'rejected';
            previewFrame.dataset.previewAckId = String(event.data.requestId);
        });
    }
    if (customizeForm) {
        customizeForm.addEventListener('input', window.sendThemeDraftPreview);
        customizeForm.addEventListener('change', window.sendThemeDraftPreview);
    }
    if (previewFrame) previewFrame.addEventListener('load', window.sendThemeDraftPreview);
    if (previewDevice && previewFrame) {
        previewDevice.addEventListener('change', function () {
            const widths = {desktop: '100%', tablet: '768px', mobile: '390px'};
            previewFrame.style.width = widths[previewDevice.value] || '100%';
        });
    }
    if (previewReload && previewFrame) {
        previewReload.addEventListener('click', function () {
            previewFrame.src = previewFrame.src;
        });
    }

    document.querySelectorAll('[data-tool-picker]').forEach(function (picker) {
        const maximum = Math.max(1, parseInt(picker.getAttribute('data-max') || '1', 10));
        const boxes = Array.from(picker.querySelectorAll('input[type="checkbox"]'));
        const count = picker.querySelector('[data-picker-count]');
        const search = picker.querySelector('[data-picker-search]');
        function refreshPicker() {
            const selected = boxes.filter(function (box) { return box.checked; }).length;
            if (count) count.textContent = String(selected);
            const term = search ? search.value.trim().toLowerCase() : '';
            boxes.forEach(function (box) {
                box.disabled = !box.checked && selected >= maximum;
                const label = box.closest('.theme-tool-option');
                if (label) label.hidden = term !== '' && !label.textContent.toLowerCase().includes(term);
            });
        }
        boxes.forEach(function (box) { box.addEventListener('change', refreshPicker); });
        if (search) search.addEventListener('input', refreshPicker);
        refreshPicker();
    });
})();
</script>

</div>
