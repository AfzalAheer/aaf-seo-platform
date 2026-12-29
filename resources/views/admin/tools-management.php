<?php
$toolsBasePath = rtrim((string) (parse_url((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), PHP_URL_PATH) ?: ''), '/');
if ($toolsBasePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $toolsBasePath) !== 1) {
    $toolsBasePath = '';
}
if ($toolsBasePath === '') {
    // APP_URL may describe the canonical root URL while this request is served
    // through a subdirectory. SCRIPT_NAME reflects the executing front controller.
    $toolsScriptName = (string) (parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH) ?: '');
    if (str_ends_with($toolsScriptName, '/index.php')) {
        $toolsScriptBasePath = rtrim(dirname($toolsScriptName), '/.');
        if ($toolsScriptBasePath !== '' && preg_match('#^(?:/[A-Za-z0-9._~-]+)+$#D', $toolsScriptBasePath) === 1) {
            $toolsBasePath = $toolsScriptBasePath;
        }
    }
}
$toolsHref = static fn (string $path): string => $toolsBasePath . (str_starts_with($path, '/') ? $path : '/' . $path);
?>
<style nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
.tools-toolbar{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.tools-toolbar .field{min-width:180px;flex:1}.tools-table{width:100%;border-collapse:collapse}.tools-table th,.tools-table td{padding:13px 12px;border-bottom:1px solid var(--border,#e5e7eb);text-align:left;vertical-align:middle}.tools-table th{font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:var(--muted,#64748b)}.tools-table code{overflow-wrap:anywhere}.tool-edit-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.tool-edit-grid .field{min-width:0}.tool-edit-grid .wide{grid-column:1/-1}.tool-edit-grid input,.tool-edit-grid select,.tool-edit-grid textarea{width:100%;max-width:100%}.tool-edit-grid textarea{min-height:100px}.tool-edit-grid .about-editor{min-height:190px}.tools-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.tools-summary{display:flex;gap:10px;flex-wrap:wrap}.tools-summary span{padding:7px 11px;border:1px solid var(--border,#e5e7eb);border-radius:999px;font-size:.82rem}.tool-availability-toggle{display:inline-flex;align-items:center;gap:5px;margin-top:6px;font-size:11px;color:var(--muted,#64748b)}.tool-availability-toggle input{accent-color:#059669}.tool-availability-toggle input:disabled{opacity:.55}.tool-pagination{display:flex;gap:10px;align-items:center;justify-content:flex-end;padding:16px 0}.tool-pagination a{padding:7px 11px;border:1px solid var(--border,#e5e7eb);border-radius:8px;text-decoration:none}@media(max-width:700px){.tool-edit-grid{grid-template-columns:1fr}.tool-edit-grid .wide{grid-column:auto}.tools-table{min-width:760px}.tools-table-wrap{overflow-x:auto}.tools-toolbar .field{min-width:100%}}
</style>
<div class="page-header">
 <div><h1>Tools Management</h1><p>Manage public URLs, availability, access rules, ordering and search metadata.</p></div>
 <div class="page-actions"><button class="button" type="submit" form="bulkTools">Apply bulk action</button></div>
</div>
<section class="panel">
 <div class="panel-body">
  <?php if (($addonSyncReport['registered'] ?? 0) > 0): ?><p class="status active"><?= (int)$addonSyncReport['registered'] ?> add-on tool declaration(s) synchronized automatically.</p><?php endif; ?>
  <?php if (!empty($addonSyncReport['errors'])): ?><p class="status suspended">Some add-on tools could not be synchronized. Review the application log for details.</p><?php endif; ?>
  <div class="tools-summary"><span><?= (int)$total ?> registered tools</span><span><?= (int)array_sum(array_map(static fn($t)=>(int)$t['is_active'],$tools)) ?> enabled on this page</span><span>25 tools per page</span></div>
  <form class="tools-toolbar" method="get" action="<?= htmlspecialchars($toolsHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>" style="margin:18px 0">
   <div class="field"><label for="toolQuery">Search</label><input id="toolQuery" name="q" type="search" value="<?= htmlspecialchars($query,ENT_QUOTES,'UTF-8') ?>" placeholder="Tool name, slug or implementation"></div>
   <div class="field"><label for="toolStatus">Status</label><select id="toolStatus" name="status"><option value="">All statuses</option><option value="active" <?= $status==='active'?'selected':'' ?>>Enabled</option><option value="inactive" <?= $status==='inactive'?'selected':'' ?>>Disabled</option></select></div>
   <div class="field"><label for="toolCategory">Category</label><select id="toolCategory" name="category"><option value="0">All categories</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= $category===(int)$cat['id']?'selected':'' ?>><?= htmlspecialchars((string)$cat['name'],ENT_QUOTES,'UTF-8') ?></option><?php endforeach; ?></select></div>
   <button class="button" type="submit">Filter</button><a class="button secondary" href="<?= htmlspecialchars($toolsHref('/admin/tools'), ENT_QUOTES, 'UTF-8') ?>">Reset</a>
  </form>
 </div>
 <form id="bulkTools" method="post" action="<?= htmlspecialchars($toolsHref('/admin/tools/bulk'), ENT_QUOTES, 'UTF-8') ?>" data-tools-toggle-url="<?= htmlspecialchars($toolsHref('/admin/tools/toggle'), ENT_QUOTES, 'UTF-8') ?>">
  <input type="hidden" name="_csrf" value="<?= $csrf ?>">
  <input type="hidden" name="return_to" value="<?= htmlspecialchars($returnTo,ENT_QUOTES,'UTF-8') ?>">
  <div class="panel-body tools-actions"><label for="bulkAction">Selected tools:</label><select id="bulkAction" name="action"><option value="enable">Enable</option><option value="disable">Disable</option></select><span class="muted">Select rows below, then apply.</span></div>
  <div class="tools-table-wrap"><table class="tools-table">
   <thead><tr><th><input type="checkbox" aria-label="Select all tools" data-tools-select-all></th><th>Tool</th><th>Public slug</th><th>Category</th><th>Order</th><th>Status</th><th>Access</th><th>Actions</th></tr></thead>
   <tbody>
   <?php foreach($tools as $tool): ?><tr>
    <td><input data-tool-select type="checkbox" name="tool_ids[]" value="<?= (int)$tool['id'] ?>" aria-label="Select <?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?>"></td>
    <td><strong><?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?></strong><br><small><?= htmlspecialchars((string)$tool['class_name'],ENT_QUOTES,'UTF-8') ?></small><?php if (!empty($tool['addon_slug'])): ?><br><small class="status active">Add-on: <?= htmlspecialchars((string)$tool['addon_slug'],ENT_QUOTES,'UTF-8') ?></small><?php endif; ?></td>
    <td><code>/tools/<?= htmlspecialchars((string)$tool['slug'],ENT_QUOTES,'UTF-8') ?></code></td>
    <td><?= htmlspecialchars((string)$tool['category_name'],ENT_QUOTES,'UTF-8') ?></td>
    <td><?= (int)$tool['sort_order'] ?></td>
    <td><span class="status <?= (int)$tool['is_active']?'active':'suspended' ?>" data-tool-status><?= (int)$tool['is_active']?'Enabled':'Disabled' ?></span><label class="tool-availability-toggle"><input type="checkbox" data-tool-toggle data-tool-field="is_active" data-tool-id="<?= (int)$tool['id'] ?>" <?= (int)$tool['is_active']?'checked':'' ?> aria-label="Enable <?= htmlspecialchars((string)$tool['name'],ENT_QUOTES,'UTF-8') ?>"><span>Enabled</span></label><?= (int)$tool['maintenance_mode']?'<br><small>Maintenance</small>':'' ?></td>
    <td><?= htmlspecialchars((string)$tool['access_level'],ENT_QUOTES,'UTF-8') ?></td>
    <td><a class="button secondary" href="<?= htmlspecialchars($toolsHref('/admin/tools/edit'), ENT_QUOTES, 'UTF-8') ?>?id=<?= (int)$tool['id'] ?>&amp;return_to=<?= rawurlencode($returnTo) ?>">Edit settings</a></td>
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
<?php $toolsAssetBasePath = $toolsBasePath; ?>
<script defer nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($toolsAssetBasePath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tools-management.js"></script>
