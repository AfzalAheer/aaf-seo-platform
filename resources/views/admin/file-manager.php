<?php
$e = static fn(mixed $v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$dir = (string)($directory ?? '');
$selectedPath = (string)($selected ?? '');
$joinPath = static fn(string $name): string => ($dir !== '' ? $dir . '/' : '') . $name;
?>
<style nonce="<?= $e($_SERVER['AAF_CSP_NONCE'] ?? '') ?>">
.fm-hero{position:relative;overflow:hidden;padding:25px 27px;border:1px solid #b7f0d5;border-radius:20px;background:radial-gradient(circle at 90% 0,rgba(16,185,129,.2),transparent 34%),linear-gradient(130deg,#fff,#effdf6);margin-bottom:17px}
.fm-hero h1{margin:0 0 7px;font-size:clamp(23px,3vw,31px);letter-spacing:-.8px}.fm-hero p{margin:0;color:#64748b;max-width:760px}.fm-kicker{font-size:11px;font-weight:800;letter-spacing:.1em;color:#047857;text-transform:uppercase;margin-bottom:9px}
.fm-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;margin:14px 0}.fm-stat{border:1px solid var(--border);border-radius:13px;padding:13px 15px;background:var(--surface);box-shadow:var(--shadow)}.fm-stat small{display:block;color:var(--muted);font-size:11px;text-transform:uppercase;font-weight:700}.fm-stat strong{display:block;font-size:21px;margin-top:3px}
.fm-layout{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:15px;align-items:start}.fm-panel{min-width:0;border:1px solid var(--border);border-radius:15px;background:var(--surface);box-shadow:var(--shadow);overflow:hidden}.fm-head{padding:15px 17px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.fm-head h2{font-size:15px;margin:0}.fm-body{padding:15px 17px}.fm-muted{font-size:11px;color:var(--muted);line-height:1.55}.fm-toolbar{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.fm-field{display:flex;flex-direction:column;gap:5px;min-width:0}.fm-field label{font-size:11px;font-weight:700;color:var(--muted)}.fm-field input,.fm-field textarea{width:100%;min-width:0;border:1px solid var(--border);border-radius:9px;padding:9px 10px;background:var(--surface);color:var(--text);font:inherit}.fm-field textarea{min-height:250px;resize:vertical;font:12px/1.6 ui-monospace,SFMono-Regular,Consolas,monospace}.fm-table-wrap{overflow:auto}.fm-table{width:100%;min-width:600px;border-collapse:collapse}.fm-table th{text-align:left;padding:10px 12px;background:var(--surface-2);font-size:10px;text-transform:uppercase;color:var(--muted);letter-spacing:.05em}.fm-table td{padding:10px 12px;border-top:1px solid var(--border-light);font-size:12px;vertical-align:middle}.fm-table tr:hover td{background:rgba(16,185,129,.035)}.fm-name{display:flex;align-items:center;gap:8px;font-weight:700}.fm-icon{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:8px;background:rgba(16,185,129,.1);color:#059669}.fm-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--border);border-radius:8px;padding:7px 9px;background:var(--surface);color:var(--text);font-size:11px;font-weight:700;text-decoration:none;cursor:pointer}.fm-btn.primary{background:#059669;border-color:#059669;color:white}.fm-btn.danger{color:#b91c1c;border-color:#fecaca}.fm-inline{display:inline-flex;gap:5px;flex-wrap:wrap}.fm-list{display:grid;gap:7px}.fm-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 11px;border:1px solid var(--border-light);border-radius:10px}.fm-item strong{font-size:12px;overflow-wrap:anywhere}.fm-item small{display:block;color:var(--muted);font-size:10px}.fm-pill{font-size:10px;font-weight:800;padding:4px 8px;border-radius:20px;color:#047857;background:rgba(16,185,129,.12)}.fm-warning{padding:11px 12px;border-radius:10px;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;font-size:11px;line-height:1.5;margin-bottom:12px}.fm-section{margin-top:14px}.fm-section h3{font-size:13px;margin:0 0 10px}.fm-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}.fm-editor-grid{display:grid;gap:11px}.fm-editor-grid .fm-field{min-width:0}
[data-theme="dark"] .fm-hero{background:radial-gradient(circle at 90% 0,rgba(16,185,129,.15),transparent 34%),linear-gradient(130deg,#172536,#142b28);border-color:#285746}[data-theme="dark"] .fm-hero p{color:#a8b7c8}[data-theme="dark"] .fm-warning{background:#352b16;color:#fcd98b;border-color:#71551d}
@media(max-width:980px){.fm-layout{grid-template-columns:1fr}.fm-editor-panel{order:-1}}
@media(max-width:620px){.fm-hero{padding:18px;border-radius:15px}.fm-stats{grid-template-columns:1fr;gap:7px}.fm-stat{padding:10px 12px}.fm-stat strong{font-size:18px}.fm-body,.fm-head{padding:12px}.fm-toolbar>*{flex:1 1 100%}}
</style>

<section class="fm-hero">
 <div class="fm-kicker">AAF secure operations · private storage</div>
 <h1>File Manager</h1>
 <p>Organize approved private files with snapshots, recoverable trash, controlled uploads and ZIP export. The application source, public document root, environment files and executable formats remain outside this workspace.</p>
</section>
<?php if (($error ?? '') !== ''): ?><div class="notice error" role="alert"><?= $e($error) ?></div><?php endif; ?>
<div class="fm-stats">
 <div class="fm-stat"><small>Folders in view</small><strong><?= count($folders ?? []) ?></strong></div>
 <div class="fm-stat"><small>Files in view</small><strong><?= count($files ?? []) ?></strong></div>
 <div class="fm-stat"><small>Recoverable items</small><strong><?= count($trashItems ?? []) ?></strong></div>
</div>
<div class="fm-layout">
<section class="fm-panel">
 <header class="fm-head"><div><h2>Private storage browser</h2><span class="fm-muted">/<?= $e($dir) ?></span></div><span class="fm-pill">Root confined</span></header>
 <div class="fm-body">
  <div class="fm-toolbar">
   <a class="fm-btn" href="<?= $e($basePath) ?>/admin/file-manager">Root</a>
   <?php if ($dir !== ''): $parent=dirname($dir)==='.'?'':dirname($dir); ?><a class="fm-btn" href="<?= $e($basePath) ?>/admin/file-manager<?= $parent!==''?'?dir='.rawurlencode($parent):'' ?>">Parent folder</a><?php endif; ?>
  </div>
  <div class="fm-section">
   <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/folder" class="fm-toolbar">
    <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>">
    <div class="fm-field" style="flex:1"><label for="fm-folder">New folder name</label><input id="fm-folder" name="path" maxlength="80" placeholder="reports" required></div>
    <button class="fm-btn primary" type="submit">Create folder</button>
   </form>
  </div>
 </div>
 <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/zip">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <div class="fm-table-wrap">
   <table class="fm-table">
    <thead><tr><th><input type="checkbox" aria-label="Select all files" onclick="document.querySelectorAll('[data-fm-zip]').forEach(x=>x.checked=this.checked)"></th><th>Name</th><th>Size</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach (($folders ?? []) as $folder): ?>
     <tr><td>—</td><td><a class="fm-name" href="<?= $e($basePath) ?>/admin/file-manager?dir=<?= rawurlencode($folder['path']) ?>"><span class="fm-icon">▰</span><?= $e($folder['name']) ?>/</a></td><td class="fm-muted">Folder</td><td><form method="post" action="<?= $e($basePath) ?>/admin/file-manager/folder/delete" onsubmit="return confirm('Delete this empty folder?')"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="path" value="<?= $e($folder['path']) ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>"><button class="fm-btn danger" type="submit">Delete empty</button></form></td></tr>
    <?php endforeach; ?>
    <?php foreach (($files ?? []) as $file): ?>
     <tr>
      <td><input type="checkbox" name="paths[]" value="<?= $e($file['path']) ?>" data-fm-zip aria-label="Include <?= $e($file['name']) ?> in ZIP"></td>
      <td><span class="fm-name"><span class="fm-icon">▤</span><span><?= $e($file['name']) ?><small><?= $e(strtoupper(pathinfo($file['name'], PATHINFO_EXTENSION))) ?></small></span></span></td>
      <td><?= number_format((int)$file['size']) ?> B</td>
      <td><div class="fm-inline">
       <?php if ($file['editable']): ?><a class="fm-btn" href="<?= $e($basePath) ?>/admin/file-manager?dir=<?= rawurlencode($dir) ?>&amp;file=<?= rawurlencode($file['path']) ?>">Edit</a><?php endif; ?>
       <a class="fm-btn" href="<?= $e($basePath) ?>/admin/file-manager/download?file=<?= rawurlencode($file['path']) ?>">Download</a>
       <details><summary class="fm-btn">More</summary>
        <div style="position:absolute;z-index:3;background:var(--surface);border:1px solid var(--border);padding:10px;border-radius:10px;box-shadow:var(--shadow);width:220px">
         <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/rename" class="fm-editor-grid">
          <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="path" value="<?= $e($file['path']) ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>">
          <div class="fm-field"><label>Rename file</label><input name="new_name" value="<?= $e($file['name']) ?>" required></div><button class="fm-btn" type="submit">Rename</button>
         </form>
         <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/move" class="fm-editor-grid" style="margin-top:8px">
          <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="path" value="<?= $e($file['path']) ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>">
          <div class="fm-field"><label>Move to path</label><input name="destination" placeholder="folder/file.txt" required></div><button class="fm-btn" type="submit">Move</button>
         </form>
         <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/delete" onsubmit="return confirm('Move this file to recoverable trash?')" style="margin-top:8px">
          <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="path" value="<?= $e($file['path']) ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>"><input type="hidden" name="confirm" value="DELETE"><button class="fm-btn danger" type="submit">Move to trash</button>
         </form>
        </div>
       </details>
      </div></td>
     </tr>
    <?php endforeach; ?>
    <?php if (empty($folders) && empty($files)): ?><tr><td colspan="4" style="text-align:center;padding:28px;color:var(--muted)">This folder is empty.</td></tr><?php endif; ?>
    </tbody>
   </table>
  </div>
  <div class="fm-body"><button class="fm-btn primary" type="submit">Export selected files as ZIP</button><span class="fm-muted">Up to 50 files · 10 MB source limit</span></div>
 </form>
</section>

<aside class="fm-panel fm-editor-panel">
 <header class="fm-head"><div><h2><?= $selectedPath !== '' ? 'Edit text file' : 'Create or upload file' ?></h2><span class="fm-muted">Text editor · uploads · snapshots</span></div></header>
 <div class="fm-body">
  <div class="fm-warning">Only TXT, Markdown, CSV, JSON, LOG, INI, YAML, XML, PNG, JPG, GIF, WebP and PDF files are accepted. Executable and active web formats are blocked.</div>
  <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/save" class="fm-editor-grid">
   <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>">
   <div class="fm-field"><label for="fm-path">Relative file path</label><input id="fm-path" name="path" value="<?= $e($selectedPath !== '' ? $selectedPath : (($dir !== '' ? $dir . '/' : '') . 'new-note.md')) ?>" maxlength="240" required></div>
   <div class="fm-field"><label for="fm-content">Text content (max 2 MB)</label><textarea id="fm-content" name="content" maxlength="2097152" spellcheck="false"><?= $e($content ?? '') ?></textarea></div>
   <button class="fm-btn primary" type="submit">Save text file</button>
  </form>
  <div class="fm-section">
   <h3>Upload a file</h3>
   <form method="post" enctype="multipart/form-data" action="<?= $e($basePath) ?>/admin/file-manager/upload" class="fm-editor-grid">
    <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="dir" value="<?= $e($dir) ?>">
    <div class="fm-field"><label for="fm-upload">Select file (max 5 MB)</label><input id="fm-upload" type="file" name="upload" required></div>
    <button class="fm-btn" type="submit">Upload safely</button>
   </form>
  </div>
  <div class="fm-section">
   <h3>Recoverable trash</h3>
   <?php if (empty($trashItems)): ?><p class="fm-muted">No deleted files are waiting for recovery.</p><?php endif; ?>
   <?php foreach (($trashItems ?? []) as $item): ?>
    <div class="fm-item"><span><strong><?= $e($item['path'] ?? '') ?></strong><small><?= $e($item['created_at'] ?? '') ?></small></span>
     <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/recover"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= $e($item['id'] ?? '') ?>"><button class="fm-btn" type="submit">Recover</button></form>
    </div>
   <?php endforeach; ?>
  </div>
  <div class="fm-section">
   <h3>Before-change snapshots</h3>
   <?php if (empty($snapshotItems)): ?><p class="fm-muted">No snapshots yet. Existing files are snapshotted automatically before overwrite, move, rename and deletion.</p><?php endif; ?>
   <?php foreach (($snapshotItems ?? []) as $item): ?>
    <div class="fm-item"><span><strong><?= $e($item['path'] ?? '') ?></strong><small><?= $e($item['created_at'] ?? '') ?> · <?= number_format((int)($item['bytes'] ?? 0)) ?> B</small></span>
     <form method="post" action="<?= $e($basePath) ?>/admin/file-manager/snapshot/restore" onsubmit="return confirm('Restore this verified snapshot? The current file will also be snapshotted first.')"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= $e($item['id'] ?? '') ?>"><button class="fm-btn" type="submit">Restore</button></form>
    </div>
   <?php endforeach; ?>
  </div>
 </div>
</aside>
</div>
