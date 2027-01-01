<?php
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$selectedName = (string) ($selected ?? '');
$workspaceScriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
$workspaceBasePath = '';
if (is_string($workspaceScriptPath) && preg_match('~^(.*?)/index\.php$~D', $workspaceScriptPath, $workspaceScriptMatch) === 1) {
    $workspaceBasePath = rtrim((string) $workspaceScriptMatch[1], '/');
} else {
    $workspaceBasePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
}
if ($workspaceBasePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $workspaceBasePath) !== 1) {
    $workspaceBasePath = '';
}
$workspaceHref = static fn (string $path): string => $workspaceBasePath . $path;
?>
<style nonce="<?= $escape($_SERVER['AAF_CSP_NONCE'] ?? '') ?>">
.workspace-hero{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;padding:26px;border:1px solid var(--border);border-radius:20px;background:linear-gradient(125deg,rgba(16,185,129,.13),rgba(59,130,246,.06));margin-bottom:20px}
.workspace-hero h1{margin:0 0 8px;font-size:25px;letter-spacing:-.04em}.workspace-hero p{margin:0;color:var(--muted);max-width:720px;line-height:1.6}
.workspace-grid{display:grid;grid-template-columns:minmax(250px,.78fr) minmax(0,1.7fr);gap:18px;align-items:start}
.workspace-panel{border:1px solid var(--border);border-radius:18px;background:var(--surface, var(--panel));padding:18px;min-width:0}
.workspace-panel h2{font-size:16px;margin:0 0 14px}.workspace-file{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:11px 12px;border:1px solid var(--border);border-radius:12px;margin:8px 0;text-decoration:none;color:inherit}
.workspace-file.active{border-color:#10b981;background:rgba(16,185,129,.08)}.workspace-file small{display:block;color:var(--muted);margin-top:3px}
.workspace-editor label{display:block;font-size:12px;font-weight:700;margin:12px 0 6px;color:var(--muted)}
.workspace-editor input,.workspace-editor textarea{width:100%;border:1px solid var(--border);border-radius:11px;background:var(--background,transparent);color:inherit;padding:11px;font:inherit}
.workspace-editor textarea{min-height:360px;resize:vertical;font:13px/1.65 ui-monospace,SFMono-Regular,Consolas,monospace}
.workspace-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.workspace-note{font-size:12px;color:var(--muted);line-height:1.6}
.workspace-empty{padding:30px 12px;text-align:center;color:var(--muted);border:1px dashed var(--border);border-radius:12px}
@media(max-width:850px){.workspace-grid{grid-template-columns:1fr}.workspace-hero{display:block}.workspace-hero .workspace-note{margin-top:12px}}
</style>
<section class="workspace-hero">
 <div><div class="dashboard-eyebrow">SYSTEM &amp; STORAGE / PRIVATE FILES</div><h1>File Workspace</h1><p>A private, text-only workspace for operational notes and snippets. It does not expose application source, environment files, uploads, or the public document root.</p></div>
 <div class="workspace-note">Private storage · 512 KB per file · 0600 file permissions</div>
</section>
<?php if ($message !== ''): ?><div class="notice error" role="alert"><?= $escape($message) ?></div><?php endif; ?>
<div class="workspace-grid">
 <section class="workspace-panel">
  <h2>Workspace files <span class="workspace-note">(<?= count($files) ?>)</span></h2>
  <?php if ($files === []): ?><div class="workspace-empty">No workspace files yet. Create a text note to get started.</div><?php endif; ?>
  <?php foreach ($files as $file): ?>
   <a class="workspace-file <?= $selectedName === $file['name'] ? 'active' : '' ?>" href="<?= $escape($workspaceHref('/admin/file-workspace?file=' . rawurlencode($file['name']))) ?>">
    <span><strong><?= $escape($file['name']) ?></strong><small><?= number_format($file['size']) ?> bytes · <?= gmdate('Y-m-d H:i', $file['modified']) ?> UTC</small></span><span aria-hidden="true">›</span>
   </a>
  <?php endforeach; ?>
 </section>
 <section class="workspace-panel workspace-editor">
  <h2><?= $selectedName !== '' ? 'Edit workspace file' : 'Create workspace file' ?></h2>
  <form method="post" action="<?= $escape($workspaceHref('/admin/file-workspace/save')) ?>">
   <input type="hidden" name="_csrf" value="<?= $csrf ?>">
   <label for="workspace-name">Filename</label>
   <input id="workspace-name" name="name" value="<?= $escape($selectedName) ?>" maxlength="84" pattern="[A-Za-z0-9][A-Za-z0-9._-]{0,79}" placeholder="operations-notes.md" required>
   <label for="workspace-content">Plain-text content</label>
   <textarea id="workspace-content" name="content" maxlength="524288" spellcheck="false" placeholder="Write a private operational note…"><?= $escape($content) ?></textarea>
   <div class="workspace-actions"><button class="button" type="submit">Save file</button>
    <?php if ($selectedName !== ''): ?><a class="button secondary" href="<?= $escape($workspaceHref('/admin/file-workspace/download?file=' . rawurlencode($selectedName))) ?>">Download</a><?php endif; ?>
   </div>
  </form>
  <?php if ($selectedName !== ''): ?>
   <form method="post" action="<?= $escape($workspaceHref('/admin/file-workspace/delete')) ?>" onsubmit="return confirm('Delete this workspace file?')">
    <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="name" value="<?= $escape($selectedName) ?>">
    <div class="workspace-actions"><button class="button danger" type="submit">Delete file</button></div>
   </form>
  <?php endif; ?>
  <p class="workspace-note">Allowed types: TXT, Markdown, CSV, JSON, LOG, INI, YAML and XML. Active web formats and executable files are not accepted.</p>
 </section>
</div>
