<style>
.backup-studio{display:grid;gap:18px;color:var(--text,#173b35)}
.backup-hero{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:22px;border:1px solid var(--border,#dce8e2);border-radius:20px;background:linear-gradient(135deg,rgba(16,185,129,.12),rgba(255,255,255,.72));}
.backup-hero h1{margin:0 0 6px;font-size:clamp(22px,3vw,30px);letter-spacing:-.03em}
.backup-hero p{margin:0;color:var(--muted,#64748b);max-width:680px}
.backup-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(260px,.8fr);gap:16px}
.backup-card{min-width:0;padding:18px;border:1px solid var(--border,#dce8e2);border-radius:17px;background:var(--surface,#fff);box-shadow:0 8px 24px rgba(15,23,42,.045)}
.backup-card h2{margin:0 0 8px;font-size:17px}
.backup-muted{color:var(--muted,#64748b);font-size:13px;line-height:1.6}
.backup-table-wrap{overflow:auto}
.backup-table{width:100%;border-collapse:collapse;min-width:680px}
.backup-table th,.backup-table td{padding:12px 10px;border-bottom:1px solid var(--border,#e5ece8);text-align:left;font-size:13px;vertical-align:middle}
.backup-table th{color:var(--muted,#64748b);font-size:11px;text-transform:uppercase;letter-spacing:.06em}
.backup-file{font-family:ui-monospace,monospace;font-size:12px;overflow-wrap:anywhere}
.backup-status{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:99px;font-size:11px;font-weight:700}
.backup-status.ok{color:#047857;background:#d1fae5}.backup-status.bad{color:#b91c1c;background:#fee2e2}
.backup-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.backup-button{display:inline-flex;justify-content:center;align-items:center;min-height:40px;padding:0 14px;border:0;border-radius:11px;background:#059669;color:#fff;font-weight:700;text-decoration:none;cursor:pointer}
.backup-button.secondary{background:var(--surface-alt,#eef4f1);color:var(--text,#173b35);border:1px solid var(--border,#dce8e2)}
.backup-button.danger{background:#b91c1c}
.backup-note{padding:12px 14px;border-radius:12px;background:var(--surface-alt,#f3f7f5);font-size:12px;line-height:1.6;color:var(--muted,#52645d)}
.backup-warning{background:#fff7ed;color:#9a3412;border:1px solid #fed7aa}
.backup-check{display:flex;gap:9px;align-items:flex-start;margin:12px 0;font-size:12px;line-height:1.5}
.backup-check input{margin-top:3px}
@media(max-width:760px){.backup-hero{align-items:flex-start;flex-direction:column}.backup-grid{grid-template-columns:1fr}.backup-card{padding:14px}}
@media(prefers-reduced-motion:no-preference){.backup-card{transition:transform .18s ease,box-shadow .18s ease}.backup-card:hover{transform:translateY(-2px);box-shadow:0 12px 30px rgba(15,23,42,.07)}}
</style>

<div class="backup-studio">
  <header class="backup-hero">
    <div>
      <h1>Database Backups</h1>
      <p>Protected local snapshots with SHA-256 integrity checks and an application-key HMAC signature.</p>
    </div>
    <form method="post" action="/admin/backup/create">
      <input type="hidden" name="_csrf" value="<?= $csrf ?>">
      <button class="backup-button" type="submit">＋ Create secure backup</button>
    </form>
  </header>

  <?php if (isset($_GET['created'])): ?>
    <div class="backup-note">Backup created and signed: <strong><?= htmlspecialchars((string)$_GET['created'],ENT_QUOTES,'UTF-8') ?></strong></div>
  <?php endif; ?>
  <?php if (isset($_GET['restored'])): ?>
    <div class="backup-note">Restore request completed. A pre-restore safety snapshot was created: <strong><?= htmlspecialchars((string)($_GET['safety'] ?? ''),ENT_QUOTES,'UTF-8') ?></strong>. Verify application data before returning to normal traffic.</div>
  <?php endif; ?>

  <section class="backup-card">
    <div class="backup-actions" style="justify-content:space-between;margin-bottom:12px">
      <div><h2>Backup inventory</h2><div class="backup-muted">Only signed, unchanged backups are downloadable and eligible for restore.</div></div>
      <span class="backup-status ok">Private server storage</span>
    </div>
    <div class="backup-table-wrap">
      <table class="backup-table">
        <thead><tr><th>Backup file</th><th>Size</th><th>Created (UTC)</th><th>Integrity</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach (($backups ?? []) as $backup): ?>
          <tr>
            <td><span class="backup-file"><?= htmlspecialchars((string)$backup['name'],ENT_QUOTES,'UTF-8') ?></span></td>
            <td><?= htmlspecialchars((string)$backup['size'],ENT_QUOTES,'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$backup['created'],ENT_QUOTES,'UTF-8') ?></td>
            <td>
              <?php if (!empty($backup['verified'])): ?>
                <span class="backup-status ok">✓ Verified</span>
              <?php else: ?>
                <span class="backup-status bad">! Unverified</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($backup['verified'])): ?>
                <a class="backup-button secondary" href="/admin/backup/download?file=<?= rawurlencode((string)$backup['name']) ?>">Download</a>
              <?php else: ?>
                <span class="backup-muted">Unavailable</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($backups)): ?><tr><td colspan="5" class="backup-muted">No local backups yet. Create the first signed snapshot to begin.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <div class="backup-grid">
    <section class="backup-card">
      <h2>Restore a local backup</h2>
      <p class="backup-muted">Restore accepts only an unchanged backup previously created and signed by this server. Arbitrary SQL uploads are rejected.</p>
      <form method="post" action="/admin/backup/restore" enctype="multipart/form-data" onsubmit="return confirm('Restore this server-created backup? A safety snapshot will be created first. Database changes may not be transactionally reversible.');">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <label for="backup-file" style="display:block;font-size:12px;font-weight:700;margin:12px 0 7px">Select previously downloaded backup</label>
        <input id="backup-file" name="backup" type="file" accept=".sql,text/sql" required style="width:100%;max-width:100%">
        <label class="backup-check"><input type="checkbox" required><span>I understand this replaces database objects and data, and I have verified the target environment.</span></label>
        <button class="backup-button danger" type="submit">Restore selected backup</button>
      </form>
      <div class="backup-note backup-warning" style="margin-top:14px">DDL can auto-commit. A failed restore is not guaranteed to roll back automatically. The controller creates a safety snapshot first, but recovery still requires verification.</div>
    </section>

    <section class="backup-card">
      <h2>Protection details</h2>
      <ul class="backup-muted" style="padding-left:18px;line-height:1.8">
        <li>20 MB initial archive limit.</li>
        <li>SHA-256 digest plus HMAC-SHA-256 manifest.</li>
        <li>Manifest signing key derived from APP_KEY using HKDF.</li>
        <li>Atomic temporary-file publication and private file permissions.</li>
        <li>Integrity verification before download and restore.</li>
        <li>Safety snapshot before restore operations.</li>
      </ul>
      <div class="backup-note">Scope: base tables and their data. Views, triggers, routines and scheduled events are not included. Large-database streaming and off-server encrypted copies remain follow-up work.</div>
    </section>
  </div>
</div>
