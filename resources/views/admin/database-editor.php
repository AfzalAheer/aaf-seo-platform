<?php
$e = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$activeTable = (string)($table ?? 'tools');
$editId = is_array($editing ?? null) ? (int)($editing['id'] ?? 0) : 0;
$writableColumns = array_values(array_filter($columnMeta ?? [], static function(array $column): bool {
    $name = (string)($column['Field'] ?? '');
    return $name !== 'id' && !in_array(strtolower($name), ['created_at','updated_at'], true)
        && stripos((string)($column['Extra'] ?? ''), 'auto_increment') === false;
}));
?>
<style nonce="<?= $e($cspNonce ?? '') ?>">
.db-hero{position:relative;overflow:hidden;border:1px solid #b7f0d5;border-radius:20px;padding:26px;background:radial-gradient(circle at 90% 0,rgba(16,185,129,.18),transparent 34%),linear-gradient(135deg,#fff 0%,#f0fdf7 100%);margin-bottom:18px}
.db-hero:after{content:"";position:absolute;width:190px;height:190px;border:1px solid rgba(16,185,129,.14);border-radius:50%;right:-65px;top:-85px;box-shadow:0 0 0 24px rgba(16,185,129,.04),0 0 0 48px rgba(16,185,129,.025);pointer-events:none}
.db-hero h1{margin:0 0 7px;font-size:clamp(23px,3vw,31px);letter-spacing:-.8px}.db-hero p{margin:0;color:#64748b;max-width:760px}
.db-hero-kicker{display:inline-flex;align-items:center;gap:7px;color:#047857;font-size:11px;font-weight:800;letter-spacing:.11em;text-transform:uppercase;margin-bottom:10px}
.db-dot{width:8px;height:8px;border-radius:50%;background:#10b981;box-shadow:0 0 0 4px rgba(16,185,129,.13)}
.db-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:16px 0}
.db-stat{border:1px solid var(--border);border-radius:14px;background:var(--surface);padding:14px 16px;box-shadow:var(--shadow)}
.db-stat small{display:block;color:var(--muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em}.db-stat strong{display:block;font-size:22px;margin-top:4px;letter-spacing:-.5px}
.db-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(290px,360px);gap:16px;align-items:start}
.db-panel{background:var(--surface);border:1px solid var(--border);border-radius:15px;box-shadow:var(--shadow);overflow:hidden;min-width:0}
.db-panel-head{padding:16px 18px;border-bottom:1px solid var(--border-light);display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
.db-panel-head h2{font-size:15px;margin:0}.db-panel-body{padding:16px 18px}
.db-toolbar{display:flex;gap:9px;align-items:end;flex-wrap:wrap}.db-field{display:flex;flex-direction:column;gap:5px;min-width:0}.db-field label{font-size:12px;font-weight:700;color:var(--muted)}.db-field input,.db-field select,.db-field textarea{width:100%;min-width:0;border:1px solid var(--border);border-radius:9px;padding:9px 10px;background:var(--surface);color:var(--text);font:inherit}.db-field input:focus,.db-field select:focus,.db-field textarea:focus{outline:2px solid rgba(16,185,129,.25);border-color:#10b981}.db-field textarea{min-height:88px;resize:vertical}
.db-table-wrap{overflow:auto;max-width:100%}.db-table{width:100%;border-collapse:collapse;min-width:620px}.db-table th{text-align:left;background:var(--surface-2);font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);padding:11px 12px;white-space:nowrap}.db-table td{padding:11px 12px;border-top:1px solid var(--border-light);font-size:12px;max-width:240px;overflow-wrap:anywhere;vertical-align:top}.db-table tr:hover td{background:rgba(16,185,129,.035)}
.db-pill{display:inline-flex;align-items:center;border-radius:99px;padding:4px 8px;background:rgba(16,185,129,.11);color:#047857;font-size:10px;font-weight:800}
.db-action{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--border);border-radius:8px;padding:7px 10px;background:var(--surface);color:var(--text);text-decoration:none;font-size:12px;font-weight:700;cursor:pointer}.db-action.primary{background:#059669;border-color:#059669;color:white}.db-action.danger{color:#b91c1c;border-color:#fecaca}
.db-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.db-form-grid .wide{grid-column:1/-1}.db-hint{font-size:11px;color:var(--muted);line-height:1.5}.db-warning{border:1px solid #fcd34d;background:#fffbeb;color:#92400e;border-radius:10px;padding:11px 12px;font-size:12px;line-height:1.5;margin-bottom:14px}.db-safe{display:flex;gap:8px;align-items:flex-start;border:1px solid rgba(16,185,129,.22);background:rgba(16,185,129,.06);padding:11px;border-radius:10px;color:var(--text);font-size:11px;line-height:1.5;margin-top:12px}.db-pager{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:13px 16px;border-top:1px solid var(--border-light);font-size:12px;color:var(--muted)}
[data-theme="dark"] .db-hero{background:radial-gradient(circle at 90% 0,rgba(16,185,129,.13),transparent 34%),linear-gradient(135deg,#172536,#142b28);border-color:#285746}[data-theme="dark"] .db-hero p{color:#a8b7c8}[data-theme="dark"] .db-warning{background:#352b16;color:#fcd98b;border-color:#71551d}[data-theme="dark"] .db-pill{color:#6ee7b7}
@media(max-width:980px){.db-layout{grid-template-columns:1fr}.db-form-panel{order:-1}}
@media(max-width:600px){.db-hero{padding:19px;border-radius:15px}.db-stats{grid-template-columns:1fr;gap:8px}.db-stat{padding:11px 13px}.db-stat strong{font-size:19px}.db-form-grid{grid-template-columns:1fr}.db-form-grid .wide{grid-column:auto}.db-panel-head,.db-panel-body{padding:13px}.db-toolbar>*{flex:1 1 100%}}
</style>

<section class="db-hero">
    <div class="db-hero-kicker"><span class="db-dot"></span> AAF controlled database operations</div>
    <h1>Database Editor</h1>
    <p>Manage approved application records with table-scoped access, prepared statements and a protected workflow. Sensitive credentials and unrestricted SQL execution are deliberately excluded.</p>
</section>

<div class="db-stats">
    <div class="db-stat"><small>Approved tables</small><strong><?= count($tableLabels ?? []) ?></strong></div>
    <div class="db-stat"><small>Rows in this table</small><strong><?= number_format((int)($total ?? 0)) ?></strong></div>
    <div class="db-stat"><small>Page size</small><strong>25 <span style="font-size:11px;color:var(--muted);font-weight:600">rows</span></strong></div>
</div>

<div class="db-layout">
<section class="db-panel">
    <header class="db-panel-head">
        <div><h2>Data browser</h2><span class="db-hint"><?= $e($tableLabels[$activeTable] ?? $activeTable) ?> · Read, filter and inspect records</span></div>
        <span class="db-pill">Allowlist protected</span>
    </header>
    <div class="db-panel-body">
        <form class="db-toolbar" method="get" action="/admin/database-editor">
            <div class="db-field" style="flex:1 1 190px">
                <label for="db-table">Approved table</label>
                <select id="db-table" name="table" onchange="this.form.submit()">
                    <?php foreach (($tableLabels ?? []) as $name => $label): ?>
                    <option value="<?= $e($name) ?>" <?= $activeTable === $name ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="db-field" style="flex:2 1 220px">
                <label for="db-search">Search visible text fields</label>
                <input id="db-search" type="search" name="q" maxlength="100" value="<?= $e($query ?? '') ?>" placeholder="Search this table">
            </div>
            <button class="db-action primary" type="submit">Search records</button>
        </form>
        <div class="db-safe"><strong>✓</strong><span>Only approved tables and visible columns are available. Queries use prepared values; table and column identifiers are validated against live schema metadata.</span></div>
    </div>
    <div class="db-table-wrap">
        <table class="db-table">
            <thead><tr>
                <?php foreach (($columnMeta ?? []) as $column): ?><th><?= $e($column['Field']) ?></th><?php endforeach; ?>
                <th>Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach (($rows ?? []) as $row): ?>
                <tr>
                    <?php foreach (($columnMeta ?? []) as $column): $field=(string)$column['Field']; $value=$row[$field] ?? null; ?>
                    <td><?= $value === null ? '<span class="db-hint">NULL</span>' : $e(mb_strimwidth((string)$value,0,90,'…')) ?></td>
                    <?php endforeach; ?>
                    <td><a class="db-action" href="/admin/database-editor?table=<?= rawurlencode($activeTable) ?>&amp;edit=<?= (int)$row['id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?><tr><td colspan="<?= count($columnMeta ?? []) + 1 ?>" style="padding:28px;text-align:center;color:var(--muted)">No records found for this selection.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <footer class="db-pager">
        <span><?= number_format((int)($total ?? 0)) ?> records · Page <?= (int)($page ?? 1) ?> of <?= (int)($pages ?? 1) ?></span>
        <span>
            <?php if ((int)($page ?? 1) > 1): ?><a class="db-action" href="?table=<?= rawurlencode($activeTable) ?>&amp;q=<?= rawurlencode((string)($query ?? '')) ?>&amp;page=<?= (int)$page-1 ?>">Previous</a><?php endif; ?>
            <?php if ((int)($page ?? 1) < (int)($pages ?? 1)): ?><a class="db-action" href="?table=<?= rawurlencode($activeTable) ?>&amp;q=<?= rawurlencode((string)($query ?? '')) ?>&amp;page=<?= (int)$page+1 ?>">Next</a><?php endif; ?>
        </span>
    </footer>
</section>

<aside class="db-panel db-form-panel">
    <header class="db-panel-head"><div><h2><?= $editId ? 'Edit record' : 'Create record' ?></h2><span class="db-hint"><?= $editId ? 'Update selected row' : 'Add a new approved record' ?></span></div></header>
    <div class="db-panel-body">
        <?php if ($editId): ?>
        <div class="db-warning">You are editing record #<?= $editId ?>. Only allowlisted non-secret columns are editable.</div>
        <?php endif; ?>
        <form method="post" action="/admin/database-editor/save">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <input type="hidden" name="table" value="<?= $e($activeTable) ?>">
            <input type="hidden" name="mode" value="<?= $editId ? 'update' : 'create' ?>">
            <?php if ($editId): ?><input type="hidden" name="id" value="<?= $editId ?>"><?php endif; ?>
            <div class="db-form-grid">
            <?php foreach ($writableColumns as $column):
                $field=(string)$column['Field']; $type=strtolower((string)$column['Type']);
                $value=$editing[$field] ?? ($column['Default'] ?? '');
                $isLong=(bool)preg_match('/text|blob|json/i',$type);
                $isBool=(bool)preg_match('/^(tinyint\(1\)|boolean|bool)/',$type);
                $wide=$isLong || strlen((string)$value)>65;
            ?>
                <div class="db-field <?= $wide ? 'wide' : '' ?>">
                    <label for="dbf-<?= $e($field) ?>"><?= $e(ucwords(str_replace('_',' ',$field))) ?> <span class="db-hint">(<?= $e($type) ?>)</span></label>
                    <?php if ($isLong): ?>
                    <textarea id="dbf-<?= $e($field) ?>" name="values[<?= $e($field) ?>]" maxlength="100000"><?= $e($value) ?></textarea>
                    <?php elseif ($isBool): ?>
                    <select id="dbf-<?= $e($field) ?>" name="values[<?= $e($field) ?>]"><option value="0" <?= (string)$value === '0' ? 'selected' : '' ?>>Disabled / No</option><option value="1" <?= (string)$value === '1' ? 'selected' : '' ?>>Enabled / Yes</option></select>
                    <?php else: ?>
                    <input id="dbf-<?= $e($field) ?>" name="values[<?= $e($field) ?>]" value="<?= $e($value) ?>" maxlength="100000" <?= preg_match('/int|decimal|float|double/i',$type) ? 'inputmode="decimal"' : '' ?>>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
            <p class="db-hint">Required fields and unique constraints are enforced by the database. Values are submitted with prepared statements. Record ID and timestamps are system-managed.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">
                <button class="db-action primary" type="submit"><?= $editId ? 'Save changes' : 'Create record' ?></button>
                <?php if ($editId): ?><a class="db-action" href="/admin/database-editor?table=<?= rawurlencode($activeTable) ?>">Cancel edit</a><?php endif; ?>
            </div>
        </form>
        <?php if ($editId): ?>
        <hr style="border:0;border-top:1px solid var(--border-light);margin:18px 0">
        <form method="post" action="/admin/database-editor/delete" onsubmit="return confirm('Delete this record? A signed safety backup is required first. This cannot be undone automatically.');">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <input type="hidden" name="table" value="<?= $e($activeTable) ?>">
            <input type="hidden" name="id" value="<?= $editId ?>">
            <input type="hidden" name="confirm" value="DELETE">
            <button class="db-action danger" type="submit">Delete record with safety backup</button>
        </form>
        <?php endif; ?>
    </div>
</aside>
</div>
