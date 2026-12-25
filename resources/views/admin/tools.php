<style>
.tools-toolbar{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.tools-toolbar .field{min-width:180px;flex:1}.tools-table{width:100%;border-collapse:collapse}.tools-table th,.tools-table td{padding:13px 12px;border-bottom:1px solid var(--border,#e5e7eb);text-align:left;vertical-align:middle}.tools-table th{font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted,#64748b)}.tools-table code{overflow-wrap:anywhere}.tool-edit-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.tool-edit-grid .field{min-width:0}.tool-edit-grid .wide{grid-column:1/-1}.tool-edit-grid input,.tool-edit-grid select,.tool-edit-grid textarea{width:100%;max-width:100%}.tool-edit-grid textarea{min-height:100px}.tool-edit-grid .about-editor{min-height:190px}.tools-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.tools-summary{display:flex;gap:10px;flex-wrap:wrap}.tools-summary span{padding:7px 11px;border:1px solid var(--border,#e5e7eb);border-radius:999px;font-size:.82rem}.tool-pagination{display:flex;gap:10px;align-items:center;justify-content:flex-end;padding:16px 0}.tool-pagination a{padding:7px 11px;border:1px solid var(--border,#e5e7eb);border-radius:8px;text-decoration:none}@media(max-width:700px){.tool-edit-grid{grid-template-columns:1fr}.tool-edit-grid .wide{grid-column:auto}.tools-table{min-width:760px}.tools-table-wrap{overflow-x:auto}.tools-toolbar .field{min-width:100%}}
</style>
<div class="page-header">
 <div><h1>Tools Management</h1><p>Manage public URLs, availability, access rules, ordering and search metadata.</p></div>
 <div class="page-actions"><button class="button" type="submit" form="bulkTools">Apply bulk action</button></div>
</div>
<section class="panel">
 <div class="panel-body">
  <div class="tools-summary"><span><?= (int)$total ?> registered tools</span><span><?= (int)array_sum(array_map(static fn($t)=>(int)$t['is_active'],$tools)) ?> enabled on this page</span><span>25 tools per page</span></div>
  <form class="tools-toolbar" method="get" action="/admin/tools" style="margin:18px 0">
   <div class="field"><label for="toolQuery">Search</label><input id="toolQuery" name="q" type="search" value="<?= htmlspecialchars($query,ENT_QUOTES,'UTF-8') ?>" placeholder="Tool name, slug or implementation"></div>
   <div class="field"><label for="toolStatus">Status</label><select id="toolStatus" name="status"><option value="">All statuses</option><option value="active" <?= $status==='active'?'selected':'' ?>>Enabled</option><option value="inactive" <?= $status==='inactive'?'selected':'' ?>>Disabled</option></select></div>
   <div class="field"><label for="toolCategory">Category</label><select id="toolCategory" name="category"><option value="0">All categories</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= $category===(int)$cat['id']?'selected':'' ?>><?= htmlspecialchars((string)$cat['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select></div>
   <button class="button" type="submit">Filter</button><a class="button secondary" href="/admin/tools">Reset</a>
  </form>
 </div>
 <form id="bulkTools" method="post" action="/admin/tools/bulk">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo,ENT_QUOTES,'UTF-8') ?>">
  <div class="panel-body tools-actions"><label for="bulkAction">Selected tools:</label><select id="bulkAction" name="action"><option value="enable">Enable</option><option value="disable">Disable</option></select><span class="muted">Select rows below, then apply.</span></div>
  <div class="tools-table-wrap"><table class="tools-table">
   <thead><tr><th><input type="checkbox" aria-label="Select all tools" onclick="document.querySelectorAll('[data-tool-select]').forEach(e=>e.checked=this.checked)"></th><th>Tool</th><th>Public slug</th><th>Category</th><th>Order</th><th>Status</th><th>Access</th><th>Actions</th></tr></thead>
   <tbody>
   <?php foreach($tools as $tool): ?><tr>
    <td><input data-tool-select type="checkbox" name="tool_ids[]" value="<?= (int)$tool['id'] ?>" aria-label="Select <?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?>"></td>
    <td><strong><?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?></strong><br><small><?= htmlspecialchars((string)$tool['class_name'],ENT_QUOTES,'UTF-8') ?></small></td>
    <td><code>/tools/<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?></code></td>
    <td><?= htmlspecialchars((string)$tool['category_name'],ENT_QUOTES,'UTF-8') ?></td>
    <td><?= (int)$tool['sort_order'] ?></td>
    <td><span class="status <?= (int)$tool['is_active']?'active':'suspended' ?>"><?= (int)$tool['is_active']?'Enabled':'Disabled' ?></span><?= (int)$tool['maintenance_mode']?'<br><small>Maintenance</small>':'' ?></td>
    <td><?= htmlspecialchars((string)$tool['access_level'],ENT_QUOTES,'UTF-8') ?></td>
    <td><button class="button secondary" type="button" data-modal-open="#editTool<?= (int)$tool['id'] ?>">Edit settings</button></td>
   </tr><?php endforeach; ?>
   <?php if(!$tools): ?><tr><td colspan="8">No tools match these filters.</td></tr><?php endif; ?>
   </tbody>
  </table></div>
 </form>
 <nav class="tool-pagination" aria-label="Tool pages">
  <?php if($page>1): ?><a href="?<?= http_build_query(['q'=>$query,'status'=>$status,'category'=>$category,'page'=>$page-1]) ?>">Previous</a><?php endif; ?>
  <span>Page <?= (int)$page ?> of <?= (int)$pages ?> · <?= (int)$total ?> results</span>
  <?php if($page<$pages): ?><a href="?<?= http_build_query(['q'=>$query,'status'=>$status,'category'=>$category,'page'=>$page+1]) ?>">Next</a><?php endif; ?>
 </nav>
</section>
<?php foreach($tools as $tool): ?>
<div class="modal" id="editTool<?= (int)$tool['id'] ?>" role="dialog" aria-modal="true" aria-labelledby="editToolTitle<?= (int)$tool['id'] ?>">
 <div class="modal-dialog"><header class="modal-header"><div><h2 id="editToolTitle<?= (int)$tool['id'] ?>">Configure <?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?></h2><p>Implementation: <code><?= htmlspecialchars((string)$tool['class_name'],ENT_QUOTES,'UTF-8') ?></code> (protected)</p></div><button class="icon-button" type="button" data-modal-close aria-label="Close">×</button></header>
 <form method="post" action="/admin/tools/update"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo,ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="id" value="<?= (int)$tool['id'] ?>">
  <div class="modal-body"><div class="tool-edit-grid">
   <div class="field"><label>Tool name</label><input name="name" maxlength="150" required value="<?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?>"></div>
   <div class="field"><label>Public URL slug</label><input name="slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" maxlength="150" required value="<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?>"><small>Lowercase words separated by hyphens.</small></div>
   <div class="field"><label>Icon identifier</label><input name="icon" maxlength="100" value="<?= htmlspecialchars((string)($tool['icon']??''),ENT_QUOTES,'UTF-8') ?>"></div>
   <div class="field"><label>Sort order</label><input type="number" name="sort_order" min="0" max="1000000" value="<?= (int)$tool['sort_order'] ?>"></div>
   <div class="field"><label>Access level</label><select name="access_level"><?php foreach(['public'=>'Public','login'=>'Login required','premium'=>'Premium'] as $value=>$label): ?><option value="<?= $value ?>" <?= $tool['access_level']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
   <div class="field"><label><input type="checkbox" name="is_active" value="1" <?= (int)$tool['is_active']?'checked':'' ?>> Enabled / visible</label><label><input type="checkbox" name="is_featured" value="1" <?= (int)$tool['is_featured']?'checked':'' ?>> Featured tool</label><label><input type="checkbox" name="maintenance_mode" value="1" <?= (int)$tool['maintenance_mode']?'checked':'' ?>> Maintenance mode</label><label><input type="checkbox" name="captcha_enabled" value="1" <?= (int)($tool['captcha_enabled']??0)?'checked':'' ?>> Require Cloudflare Turnstile</label><small>Set TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY in the server environment before enabling.</small></div>
   <div class="field wide"><label>SEO title</label><input name="meta_title" maxlength="255" value="<?= htmlspecialchars((string)($tool['meta_title']??''),ENT_QUOTES,'UTF-8') ?>"></div>
   <div class="field wide"><label>SEO description</label><textarea name="meta_description" maxlength="500"><?= htmlspecialchars((string)($tool['meta_description']??''),ENT_QUOTES,'UTF-8') ?></textarea></div>
   <div class="field wide"><label>SEO keywords</label><input name="meta_keywords" maxlength="500" value="<?= htmlspecialchars((string)($tool['meta_keywords']??''),ENT_QUOTES,'UTF-8') ?>"><small>Comma-separated, relevant terms only. Avoid keyword stuffing.</small></div>
   <div class="field wide"><label>Canonical path</label><input name="canonical_url" maxlength="500" placeholder="/tools/<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?>" value="<?= htmlspecialchars((string)($tool['canonical_url']??''),ENT_QUOTES,'UTF-8') ?>"><small>Use a site-relative path; external canonical hosts are not accepted.</small></div>
   <div class="field wide"><label>About this tool (safe HTML)</label><textarea class="about-editor" name="long_article_html" maxlength="100000"><?= htmlspecialchars((string)($tool['long_article_html']??''),ENT_QUOTES,'UTF-8') ?></textarea><small>Allowed tags are limited to basic headings, paragraphs, lists, links and code. Scripts and event handlers are stripped.</small></div>
  </div></div>
  <footer class="modal-footer"><button class="button secondary" type="button" data-modal-close>Cancel</button><button class="button" type="submit">Save tool settings</button></footer>
 </form></div>
</div>
<?php endforeach; ?>
