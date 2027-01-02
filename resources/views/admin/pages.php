<?php
$e = static fn(mixed $v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$editing = is_array($editing ?? null) ? $editing : null;
$menuPages = is_array($menuPages ?? null) ? $menuPages : [];
?>
<style nonce="<?= $e($_SERVER['AAF_CSP_NONCE'] ?? '') ?>">
.pg-hero{padding:24px 26px;border:1px solid #b7f0d5;border-radius:20px;background:radial-gradient(circle at 92% 0,rgba(16,185,129,.2),transparent 35%),linear-gradient(130deg,#fff,#effdf6);margin-bottom:16px}.pg-hero h1{margin:0 0 7px;font-size:clamp(23px,3vw,31px);letter-spacing:-.8px}.pg-hero p{margin:0;color:#64748b}.pg-kicker{font-size:11px;font-weight:800;color:#047857;letter-spacing:.1em;text-transform:uppercase;margin-bottom:8px}
.pg-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(330px,.9fr);gap:15px;align-items:start}.pg-panel{min-width:0;border:1px solid var(--border);border-radius:15px;background:var(--surface);box-shadow:var(--shadow);overflow:hidden}.pg-head{padding:15px 17px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.pg-head h2{font-size:15px;margin:0}.pg-body{padding:15px 17px}.pg-muted{font-size:11px;color:var(--muted);line-height:1.55}.pg-field{display:flex;flex-direction:column;gap:5px;min-width:0}.pg-field label{font-size:11px;font-weight:700;color:var(--muted)}.pg-field input,.pg-field textarea,.pg-field select{width:100%;min-width:0;border:1px solid var(--border);border-radius:9px;padding:9px 10px;background:var(--surface);color:var(--text);font:inherit}.pg-field textarea{min-height:230px;resize:vertical;font:12px/1.6 ui-monospace,SFMono-Regular,Consolas,monospace}.pg-form{display:grid;gap:11px}.pg-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}.pg-toolbar{display:flex;gap:8px;flex-wrap:wrap;align-items:end}.pg-btn{display:inline-flex;align-items:center;justify-content:center;padding:8px 11px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);font-size:11px;font-weight:700;text-decoration:none;cursor:pointer}.pg-btn.primary{background:#059669;border-color:#059669;color:#fff}.pg-btn.danger{color:#b91c1c;border-color:#fecaca}.pg-table-wrap{overflow:auto}.pg-table{width:100%;min-width:570px;border-collapse:collapse}.pg-table th{padding:10px 11px;text-align:left;background:var(--surface-2);font-size:10px;text-transform:uppercase;color:var(--muted)}.pg-table td{padding:10px 11px;border-top:1px solid var(--border-light);font-size:12px;vertical-align:middle}.pg-table tr:hover td{background:rgba(16,185,129,.035)}.pg-pill{display:inline-block;border-radius:20px;padding:4px 8px;font-size:10px;font-weight:800;background:rgba(16,185,129,.12);color:#047857}.pg-pill.scheduled{background:#fef3c7;color:#92400e}.pg-pill.archived,.pg-pill.trash{background:var(--surface-2);color:var(--muted)}.pg-actions{display:flex;gap:5px;flex-wrap:wrap}.pg-menu-row{display:flex;align-items:center;gap:10px;padding:9px 10px;border:1px solid var(--border-light);border-radius:9px;margin-bottom:7px;cursor:grab}.pg-menu-row.dragging{opacity:.45;border-color:#059669}.pg-handle{font-size:16px;color:var(--muted)}.pg-menu-row strong{font-size:12px}.pg-menu-row small{display:block;color:var(--muted);font-size:10px}.pg-section-title{font-size:13px;margin:16px 0 9px}.pg-check{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--text)}
[data-theme="dark"] .pg-hero{background:radial-gradient(circle at 92% 0,rgba(16,185,129,.14),transparent 35%),linear-gradient(130deg,#172536,#142b28);border-color:#285746}[data-theme="dark"] .pg-hero p{color:#a8b7c8}
@media(max-width:980px){.pg-grid{grid-template-columns:1fr}.pg-editor{order:-1}}@media(max-width:620px){.pg-hero{padding:18px;border-radius:15px}.pg-body,.pg-head{padding:12px}.pg-row{grid-template-columns:1fr}}
</style>
<section class="pg-hero"><div class="pg-kicker">Content management · independent from Blog</div><h1>Pages CMS</h1><p>Create, schedule, publish, archive and restore standalone website pages. Blog posts remain managed separately in Blog CMS.</p></section>
<div class="pg-grid">
<section class="pg-panel">
 <header class="pg-head"><div><h2>Page library</h2><span class="pg-muted"><?= (int)($total ?? 0) ?> pages · 25 per page</span></div><a class="pg-btn primary" href="/admin/pages">New page</a></header>
 <div class="pg-body">
  <form method="get" action="/admin/pages" class="pg-toolbar">
   <div class="pg-field" style="flex:1"><label for="pg-q">Search title or slug</label><input id="pg-q" name="q" value="<?= $e($query ?? '') ?>" placeholder="Search pages"></div>
   <div class="pg-field"><label for="pg-status">Status</label><select id="pg-status" name="status"><?php foreach (['all','draft','scheduled','published','archived','trash'] as $s): ?><option value="<?= $s ?>" <?= ($status ?? 'all')===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
   <button class="pg-btn" type="submit">Filter</button>
  </form>
 </div>
 <div class="pg-table-wrap"><table class="pg-table"><thead><tr><th>Page</th><th>Status</th><th>Menu</th><th>Actions</th></tr></thead><tbody>
 <?php foreach (($pages ?? []) as $page): ?>
 <tr><td><strong><?= $e($page['title']) ?></strong><small class="pg-muted" style="display:block">/page/<?= $e($page['slug']) ?></small></td><td><span class="pg-pill <?= $e($page['status']) ?>"><?= $e(ucfirst($page['status'])) ?></span></td><td><?= $e($page['menu_location']) ?></td><td><div class="pg-actions"><a class="pg-btn" href="/admin/pages?edit=<?= (int)$page['id'] ?>">Edit</a><?php if ($page['status']==='published'): ?><a class="pg-btn" href="/page/<?= rawurlencode($page['slug']) ?>" target="_blank" rel="noopener noreferrer">View</a><?php endif; ?>
 <?php if ($page['status']==='published' || $page['status']==='scheduled'): ?><form method="post" action="/admin/pages/archive"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$page['id'] ?>"><button class="pg-btn" type="submit">Archive</button></form><?php endif; ?>
 <?php if ($page['status']==='trash'): ?><form method="post" action="/admin/pages/restore"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$page['id'] ?>"><button class="pg-btn" type="submit">Restore</button></form><?php else: ?><form method="post" action="/admin/pages/trash" onsubmit="return confirm('Move this page to trash?')"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$page['id'] ?>"><button class="pg-btn danger" type="submit">Trash</button></form><?php endif; ?>
 </div></td></tr>
 <?php endforeach; ?>
 <?php if (empty($pages)): ?><tr><td colspan="4" style="text-align:center;padding:25px;color:var(--muted)">No pages match this filter.</td></tr><?php endif; ?>
 </tbody></table></div>
 <div class="pg-body pg-toolbar"><span class="pg-muted">Page <?= (int)($pageNum ?? 1) ?> of <?= (int)($totalPages ?? 1) ?></span><?php if (($pageNum ?? 1)>1): ?><a class="pg-btn" href="/admin/pages?status=<?= rawurlencode($status ?? 'all') ?>&amp;q=<?= rawurlencode($query ?? '') ?>&amp;page=<?= (int)$pageNum-1 ?>">Previous</a><?php endif; ?><?php if (($pageNum ?? 1)<($totalPages ?? 1)): ?><a class="pg-btn" href="/admin/pages?status=<?= rawurlencode($status ?? 'all') ?>&amp;q=<?= rawurlencode($query ?? '') ?>&amp;page=<?= (int)$pageNum+1 ?>">Next</a><?php endif; ?></div>
</section>

<section class="pg-panel pg-editor">
 <header class="pg-head"><div><h2><?= $editing ? 'Edit page' : 'Create page' ?></h2><span class="pg-muted">SEO fields · publishing · menu placement</span></div></header>
 <div class="pg-body">
  <form method="post" action="/admin/pages/save" class="pg-form">
   <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
   <div class="pg-field"><label for="pg-title">Page title</label><input id="pg-title" name="title" maxlength="255" required value="<?= $e($editing['title'] ?? '') ?>" placeholder="About us"></div>
   <div class="pg-field"><label for="pg-slug">URL slug</label><input id="pg-slug" name="slug" maxlength="190" value="<?= $e($editing['slug'] ?? '') ?>" placeholder="about-us"><small class="pg-muted">Lowercase letters, numbers and hyphens. Slug changes on published pages create a 301 redirect.</small></div>
   <div class="pg-field"><label for="pg-excerpt">Short description</label><input id="pg-excerpt" name="excerpt" maxlength="500" value="<?= $e($editing['excerpt'] ?? '') ?>"></div>
   <div class="pg-field"><label for="pg-content">Page content (HTML is sanitized on save)</label><textarea id="pg-content" name="content_html" maxlength="100000"><?= $e($editing['content_html'] ?? '') ?></textarea></div>
   <h3 class="pg-section-title">SEO settings</h3>
   <div class="pg-field"><label for="pg-meta-title">Meta title</label><input id="pg-meta-title" name="meta_title" maxlength="255" value="<?= $e($editing['meta_title'] ?? '') ?>"></div>
   <div class="pg-field"><label for="pg-meta-desc">Meta description</label><textarea id="pg-meta-desc" name="meta_description" maxlength="500" style="min-height:72px"><?= $e($editing['meta_description'] ?? '') ?></textarea></div>
   <div class="pg-field"><label for="pg-canonical">Canonical URL (optional)</label><input id="pg-canonical" type="url" name="canonical_url" value="<?= $e($editing['canonical_url'] ?? '') ?>" placeholder="https://example.com/page/about-us"></div>
   <label class="pg-check"><input type="checkbox" name="noindex" value="1" <?= !empty($editing['noindex'])?'checked':'' ?>> Noindex this page</label>
   <h3 class="pg-section-title">Header / footer menu placement</h3>
   <div class="pg-row"><div class="pg-field"><label for="pg-menu-location">Menu location</label><select id="pg-menu-location" name="menu_location"><option value="none" <?= ($editing['menu_location'] ?? 'none')==='none'?'selected':'' ?>>Not in menu</option><option value="header" <?= ($editing['menu_location'] ?? '')==='header'?'selected':'' ?>>Header</option><option value="footer" <?= ($editing['menu_location'] ?? '')==='footer'?'selected':'' ?>>Footer</option></select></div><div class="pg-field"><label for="pg-menu-order">Menu order</label><input id="pg-menu-order" type="number" name="menu_order" min="0" max="9999" value="<?= (int)($editing['menu_order'] ?? 0) ?>"></div></div>
   <button class="pg-btn primary" type="submit">Save page</button>
  </form>
  <?php if ($editing): ?>
   <div class="pg-section-title">Publish or schedule</div>
   <form method="post" action="/admin/pages/publish" class="pg-form"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><div class="pg-field"><label for="pg-publish-at">Publish now or schedule for UTC time</label><input id="pg-publish-at" type="datetime-local" name="published_at" value="<?= !empty($editing['published_at']) ? $e(str_replace(' ','T',substr($editing['published_at'],0,16))) : '' ?>"></div><button class="pg-btn primary" type="submit">Publish / schedule</button></form>
  <?php endif; ?>
 </div>
</section>
</div>

<section class="pg-panel" style="margin-top:15px">
 <header class="pg-head"><div><h2>Published menu ordering</h2><span class="pg-muted">Drag a page to reorder, then save. Header and footer placement are managed on each page.</span></div></header>
 <div class="pg-body">
  <form method="post" action="/admin/pages/menu-order" id="pg-menu-form"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><div id="pg-menu-sort">
   <?php foreach ($menuPages as $item): ?><div class="pg-menu-row" draggable="true" data-id="<?= (int)$item['id'] ?>"><span class="pg-handle">⠿</span><span><strong><?= $e($item['title']) ?></strong><small><?= $e(ucfirst($item['menu_location'])) ?> · /page/<?= $e($item['slug']) ?></small></span></div><?php endforeach; ?>
   <?php if (!$menuPages): ?><p class="pg-muted">No published pages are currently assigned to a header or footer menu.</p><?php endif; ?>
  </div><button class="pg-btn primary" type="submit" <?= !$menuPages?'disabled':'' ?>>Save menu order</button></form>
 </div>
</section>
<script nonce="<?= $e($_SERVER['AAF_CSP_NONCE'] ?? '') ?>">
(function(){const list=document.getElementById('pg-menu-sort');const form=document.getElementById('pg-menu-form');if(!list||!form)return;let dragging=null;list.querySelectorAll('[draggable="true"]').forEach(row=>{row.addEventListener('dragstart',()=>{dragging=row;row.classList.add('dragging')});row.addEventListener('dragend',()=>{row.classList.remove('dragging');dragging=null});row.addEventListener('dragover',event=>{event.preventDefault();if(!dragging||dragging===row)return;const rect=row.getBoundingClientRect();list.insertBefore(dragging,event.clientY<rect.top+rect.height/2?row:row.nextSibling)})});form.addEventListener('submit',()=>{form.querySelectorAll('input[name="ids[]"]').forEach(x=>x.remove());list.querySelectorAll('[data-id]').forEach(row=>{const input=document.createElement('input');input.type='hidden';input.name='ids[]';input.value=row.dataset.id;form.appendChild(input)})})})();
</script>
