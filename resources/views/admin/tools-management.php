<?php
$toolsScriptPath = parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH);
$toolsBasePath = '';
if (is_string($toolsScriptPath) && preg_match('~^(.*?)/index\.php$~D', $toolsScriptPath, $toolsScriptMatch) === 1) {
    $toolsBasePath = rtrim((string) $toolsScriptMatch[1], '/');
} else {
    $toolsBasePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
}
if ($toolsBasePath !== '' && preg_match('~^(?:/[A-Za-z0-9._~-]+)+$~D', $toolsBasePath) !== 1) {
    $toolsBasePath = '';
}
$toolsHref = static fn (string $path): string => $toolsBasePath . (str_starts_with($path, '/') ? $path : '/' . $path);
$toolsStatusLabel = static fn (array $tool): string => (int) $tool['is_active'] !== 1 ? 'Disabled' : ((string) $tool['access_level'] === 'premium' ? 'Pro-only' : ((int) $tool['is_featured'] === 1 ? 'Featured' : 'Active'));
?>
<style nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
.tools-toolbar{display:grid;grid-template-columns:minmax(220px,2fr) repeat(2,minmax(150px,1fr));gap:12px;align-items:end;margin:18px 0}
.tools-toolbar .field{min-width:0}.tools-toolbar input,.tools-toolbar select{width:100%;max-width:100%}
.tools-table{width:100%;min-width:980px;border-collapse:separate;border-spacing:0}
.tools-table th,.tools-table td{padding:12px 11px;border-bottom:1px solid var(--border-light,var(--border));text-align:left;vertical-align:middle}
.tools-table th{position:sticky;top:0;z-index:1;background:var(--surface-2);font-size:10px;text-transform:uppercase;letter-spacing:.07em;color:var(--muted)}
.tools-table tbody tr:hover{background:var(--surface-2)}
.tools-table code{overflow-wrap:anywhere;font-size:11px}.tools-table small{color:var(--muted)}
.tools-table-wrap{overflow:auto;max-width:100%;border:1px solid var(--border);border-radius:12px}
.tool-edit-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.tool-edit-grid .field{min-width:0}.tool-edit-grid .wide{grid-column:1/-1}
.tool-edit-grid input,.tool-edit-grid select,.tool-edit-grid textarea{width:100%;max-width:100%}
.tools-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:14px 0}
.tools-actions select{max-width:190px}.tools-summary{display:flex;gap:9px;flex-wrap:wrap}
.tools-summary span{padding:7px 11px;border:1px solid var(--border);border-radius:999px;font-size:11px;color:var(--muted);background:var(--surface-2)}
.tool-switches{display:flex;flex-direction:column;gap:5px;min-width:105px}
.tool-switches label{display:flex;align-items:center;gap:6px;font-size:10px;color:var(--muted);white-space:nowrap}
.tool-switches input{accent-color:#059669}
.tools-filter-empty{display:none}.tools-filter-empty.visible{display:table-row}
.tools-live-count{margin-inline-start:auto;color:var(--muted);font-size:11px}
.tool-pagination{display:flex;gap:10px;align-items:center;justify-content:flex-end;padding:16px 0}
.tool-pagination a{padding:7px 11px;border:1px solid var(--border);border-radius:8px;text-decoration:none}
.tools-toast{position:fixed;inset-inline-end:20px;bottom:20px;z-index:150;max-width:min(360px,calc(100vw - 40px));padding:11px 15px;border-radius:10px;background:#0f172a;color:#fff;box-shadow:0 10px 30px rgba(0,0,0,.2);font-size:12px}
@media(max-width:760px){.tools-toolbar{grid-template-columns:1fr}.tools-toolbar .field{min-width:100%}.tool-edit-grid{grid-template-columns:1fr}.tool-edit-grid .wide{grid-column:auto}.tools-actions>*{flex:1}.tools-actions select{max-width:none}.tools-live-count{margin-inline-start:0}}
</style>
<div class="page-header">
 <div><h1>Tools Management</h1><p>Manage availability, homepage visibility, CAPTCHA protection, categories and search metadata.</p></div>
 <div class="page-actions"><a class="button" href="<?= htmlspecialchars($toolsHref('/admin/categories'), ENT_QUOTES, 'UTF-8') ?>">Manage categories</a></div>
</div>
<section class="panel">
 <div class="panel-body">
  <?php if (($addonSyncReport['registered'] ?? 0) > 0): ?><p class="status active"><?= (int)$addonSyncReport['registered'] ?> add-on tool declaration(s) synchronized automatically.</p><?php endif; ?>
  <?php if (!empty($addonSyncReport['errors'])): ?><p class="status suspended">Some add-on tools could not be synchronized. Review the application log for details.</p><?php endif; ?>
  <div class="tools-summary"><span><?= (int)$total ?> registered tools</span><span><?= (int)array_sum(array_map(static fn($t)=>(int)$t['is_active'],$tools)) ?> enabled on this page</span><span>Page <?= (int)$page ?> / <?= (int)$pages ?></span></div>
  <form class="tools-toolbar" method="get" action="<?= htmlspecialchars($toolsHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>" data-tools-live-filters>
   <div class="field"><label for="toolQuery">Search tools</label><input id="toolQuery" name="q" type="search" value="<?= htmlspecialchars($query,ENT_QUOTES,'UTF-8') ?>" placeholder="Name, slug, category or implementation" data-tool-search></div>
   <div class="field"><label for="toolStatus">Status</label><select id="toolStatus" name="status" data-tool-status-filter><option value="">All statuses</option><option value="active" <?= $status==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $status==='inactive'?'selected':'' ?>>Disabled</option><option value="featured" <?= $status==='featured'?'selected':'' ?>>Featured</option><option value="pro-only" <?= $status==='pro-only'?'selected':'' ?>>Pro-only</option></select></div>
   <div class="field"><label for="toolCategory">Category</label><select id="toolCategory" name="category" data-tool-category-filter><option value="0">All categories</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= $category===(int)$cat['id']?'selected':'' ?>><?= htmlspecialchars((string)$cat['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select></div>
   <button class="button secondary" type="submit">Apply on server</button>
  </form>
 </div>
 <form id="bulkTools" method="post" action="<?= htmlspecialchars($toolsHref('/admin/tools/bulk'), ENT_QUOTES, 'UTF-8') ?>" data-tools-toggle-url="<?= htmlspecialchars($toolsHref('/admin/tools/toggle'), ENT_QUOTES, 'UTF-8') ?>">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo, ENT_QUOTES, 'UTF-8') ?>">
  <div class="panel-body tools-actions">
   <label for="bulkAction">Bulk action</label>
   <select id="bulkAction" name="action"><option value="enable">Enable selected</option><option value="disable">Disable selected</option><option value="category">Assign category</option></select>
   <select id="bulkCategory" name="category_id" aria-label="Bulk category" hidden><option value="">Choose category</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars((string)$cat['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select>
   <button class="button" type="submit">Apply to selected</button>
   <span class="muted">Select up to 100 tools.</span>
   <span class="tools-live-count" id="toolsLiveCount" aria-live="polite"><?= count($tools) ?> shown</span>
  </div>
  <div class="tools-table-wrap"><table class="tools-table">
   <thead><tr><th><input type="checkbox" aria-label="Select all visible tools" data-tools-select-all></th><th>Tool</th><th>Slug</th><th>Category</th><th>Order</th><th>Status &amp; controls</th><th>Access</th><th>Actions</th></tr></thead>
   <tbody>
   <?php foreach($tools as $tool): ?>
    <?php $searchBlob = strtolower((string)$tool['name'].' '.(string)$tool['slug'].' '.(string)$tool['class_name'].' '.(string)$tool['category_name']); ?>
    <tr data-tool-row data-tool-search="<?= htmlspecialchars($searchBlob,ENT_QUOTES,'UTF-8') ?>" data-tool-category="<?= (int)$tool['category_id'] ?>" data-tool-active="<?= (int)$tool['is_active'] ?>" data-tool-featured="<?= (int)$tool['is_featured'] ?>" data-tool-access="<?= htmlspecialchars((string)$tool['access_level'],ENT_QUOTES,'UTF-8') ?>">
     <td><input data-tool-select type="checkbox" name="tool_ids[]" value="<?= (int)$tool['id'] ?>" aria-label="Select <?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?>"></td>
     <td><strong><?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?></strong><br><small><?= htmlspecialchars((string)$tool['class_name'],ENT_QUOTES,'UTF-8') ?></small><?php if (!empty($tool['addon_slug'])): ?><br><small class="status active">Add-on: <?= htmlspecialchars((string)$tool['addon_slug'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?></td>
     <td><code>/tools/<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?></code></td>
     <td><?= htmlspecialchars((string)$tool['category_name'],ENT_QUOTES,'UTF-8') ?></td>
     <td><?= (int)$tool['sort_order'] ?></td>
     <td>
      <span class="status <?= (int)$tool['is_active']?'active':'suspended' ?>" data-tool-status><?= htmlspecialchars($toolsStatusLabel($tool),ENT_QUOTES,'UTF-8') ?></span>
      <div class="tool-switches">
       <label><input type="checkbox" data-tool-toggle data-tool-field="is_active" data-tool-id="<?= (int)$tool['id'] ?>" <?= (int)$tool['is_active']?'checked':'' ?>> Active</label>
       <label><input type="checkbox" data-tool-toggle data-tool-field="is_featured" data-tool-id="<?= (int)$tool['id'] ?>" <?= (int)$tool['is_featured']?'checked':'' ?>> Featured</label>
       <label><input type="checkbox" data-tool-toggle data-tool-field="captcha_enabled" data-tool-id="<?= (int)$tool['id'] ?>" <?= (int)$tool['captcha_enabled']?'checked':'' ?>> CAPTCHA</label>
      </div>
      <?php if ((int)$tool['maintenance_mode']===1): ?><small>Maintenance enabled</small><?php endif; ?>
     </td>
     <td><?= htmlspecialchars((string)$tool['access_level'],ENT_QUOTES,'UTF-8') ?></td>
     <td><a class="button secondary" href="<?= htmlspecialchars($toolsHref('/admin/tools/edit'),ENT_QUOTES,'UTF-8') ?>?id=<?= (int)$tool['id'] ?>&amp;return_to=<?= rawurlencode($returnTo) ?>">Edit</a></td>
    </tr>
   <?php endforeach; ?>
   <tr class="tools-filter-empty" data-tools-empty><td colspan="8">No tools match the live filters on this page.</td></tr>
   <?php if(!$tools): ?><tr><td colspan="8">No tools match these filters.</td></tr><?php endif; ?>
   </tbody>
  </table></div>
 </form>
 <nav class="tool-pagination" aria-label="Tool pages">
  <?php if($page>1): ?><a href="<?= htmlspecialchars($toolsHref('/admin/tools').'?'.http_build_query(['q'=>$query,'status'=>$status,'category'=>$category,'page'=>$page-1]),ENT_QUOTES,'UTF-8') ?>">Previous</a><?php endif; ?>
  <span>Page <?= (int)$page ?> of <?= (int)$pages ?> · <?= (int)$total ?> results</span>
  <?php if($page<$pages): ?><a href="<?= htmlspecialchars($toolsHref('/admin/tools').'?'.http_build_query(['q'=>$query,'status'=>$status,'category'=>$category,'page'=>$page+1]),ENT_QUOTES,'UTF-8') ?>">Next</a><?php endif; ?>
 </nav>
</section>
<?php $toolsAssetBasePath = $toolsBasePath; ?>
<script defer nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($toolsAssetBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tools-management.js"></script>