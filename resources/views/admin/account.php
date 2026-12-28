<section class="admin-page-heading">
    <div><p class="eyebrow">CONTROL CENTER / ACCOUNT</p><h1>Administrator Account</h1><p class="muted">Manage your profile, sign-in details and recent authentication activity.</p></div>
</section>
<?php if ($notice !== ''): ?><div class="notice success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="notice error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<style nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
.account-tabs{display:flex;gap:4px;border-bottom:1px solid var(--border);margin:0 0 18px;overflow-x:auto}
.account-tabs a{padding:12px 16px;color:var(--muted);text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap;font-size:13px}
.account-tabs a.active{color:var(--brand-hover);border-color:var(--brand);font-weight:700}
.account-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(260px,.8fr);gap:18px}
.account-card{background:var(--surface);border:1px solid var(--border-light);border-radius:12px;padding:20px;box-shadow:var(--shadow);min-width:0}
.account-profile{display:flex;align-items:center;gap:16px;margin-bottom:18px}
.account-avatar{width:92px;height:92px;border-radius:50%;object-fit:cover;background:var(--surface-2);border:3px solid var(--surface);box-shadow:0 0 0 1px var(--border)}
.account-fields{display:grid;grid-template-columns:150px minmax(0,1fr);gap:12px 18px;font-size:13px}
.account-fields dt{color:var(--muted)}.account-fields dd{margin:0;font-weight:600;overflow-wrap:anywhere}
.account-form{display:grid;gap:14px;max-width:680px}.account-form label{display:grid;gap:6px;font-weight:600;font-size:13px}
.account-form input{width:100%;min-height:40px;padding:9px 11px;border:1px solid var(--border);border-radius:8px;background:var(--surface);color:var(--text)}
.account-hint{font-size:12px;color:var(--muted);font-weight:400}
.account-table{width:100%;border-collapse:collapse;font-size:12.5px}.account-table th,.account-table td{padding:11px 10px;text-align:left;border-bottom:1px solid var(--border-light);white-space:nowrap}.account-table th{background:var(--surface-2);font-weight:700}.account-table-wrap{overflow-x:auto}
.account-pagination{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:14px;font-size:12px;color:var(--muted)}
.account-pagination a{padding:7px 12px;border:1px solid var(--border);border-radius:7px;text-decoration:none;color:var(--text)}
.account-pagination a[aria-disabled=true]{opacity:.4;pointer-events:none}
@media(max-width:760px){.account-grid{grid-template-columns:1fr}.account-card{padding:15px}.account-fields{grid-template-columns:115px minmax(0,1fr)}.account-table{min-width:620px}}
</style>
<nav class="account-tabs" aria-label="Administrator account sections">
    <a class="<?= $tab === 'overview' ? 'active' : '' ?>" href="<?= htmlspecialchars($adminPath("/admin/account"), ENT_QUOTES, "UTF-8") ?>">Overview</a>
    <a class="<?= $tab === 'credentials' ? 'active' : '' ?>" href="<?= htmlspecialchars($adminPath("/admin/account?tab=credentials"), ENT_QUOTES, "UTF-8") ?>">Change Username / Password</a>
    <a class="<?= $tab === 'avatar' ? 'active' : '' ?>" href="<?= htmlspecialchars($adminPath("/admin/account?tab=avatar"), ENT_QUOTES, "UTF-8") ?>">Avatar</a>
</nav>

<?php if ($tab === 'overview'): ?>
<div class="account-grid">
    <article class="account-card">
        <div class="account-profile">
            <?php if ($adminAvatarUrl !== ''): ?><img class="account-avatar" src="<?= htmlspecialchars($adminAvatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Administrator profile avatar"><?php else: ?><div class="account-avatar" aria-hidden="true" style="display:grid;place-items:center;font-size:28px;font-weight:800;color:var(--brand)"><?= htmlspecialchars(strtoupper(substr((string) $admin['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <div><h2 style="margin:0 0 4px"><?= htmlspecialchars((string) $admin['name'], ENT_QUOTES, 'UTF-8') ?></h2><p class="muted" style="margin:0"><?= htmlspecialchars((string) $admin['email'], ENT_QUOTES, 'UTF-8') ?></p></div>
        </div>
        <dl class="account-fields">
            <dt>Administrator ID</dt><dd>#<?= (int) $admin['id'] ?></dd>
            <dt>Admin Name</dt><dd><?= htmlspecialchars((string) $admin['name'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Admin Email</dt><dd><?= htmlspecialchars((string) $admin['email'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Registration Date</dt><dd><?= htmlspecialchars((string) ($admin['created_at'] ?? 'Not available'), ENT_QUOTES, 'UTF-8') ?> UTC</dd>
            <dt>Registration IP</dt><dd>Not retained for privacy</dd>
            <dt>Last Login</dt><dd><?= htmlspecialchars((string) $lastLoginAt, ENT_QUOTES, 'UTF-8') ?> UTC</dd>
            <dt>Last Login Source</dt><dd>Protected fingerprint (not a raw IP)</dd>
        </dl>
        <p style="margin:18px 0 0"><a class="button" href="<?= htmlspecialchars($adminPath("/admin/account?tab=credentials"), ENT_QUOTES, "UTF-8") ?>">Edit account details</a></p>
    </article>
    <article class="account-card">
        <h2 style="margin:0 0 12px;font-size:16px">Account Security</h2>
        <p class="muted" style="font-size:13px;line-height:1.65">Login history stores privacy-minimized authentication metadata. Raw IP addresses and full browser user-agent strings are not displayed on this page.</p>
        <p style="margin:14px 0 0"><a class="button secondary" href="<?= htmlspecialchars($adminPath("/admin/account?tab=avatar"), ENT_QUOTES, "UTF-8") ?>">Update profile avatar</a></p>
    </article>
</div>
<section class="account-card" style="margin-top:18px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px"><h2 style="font-size:16px;margin:0">Admin Login History</h2><span class="muted" style="font-size:12px"><?= number_format($historyTotal) ?> events</span></div>
    <div class="account-table-wrap"><table class="account-table"><thead><tr><th>Event</th><th>Authentication</th><th>Browser</th><th>Date / Time (UTC)</th></tr></thead><tbody>
    <?php if ($historyError): ?><tr><td colspan="4">Login history is temporarily unavailable.</td></tr>
    <?php elseif ($history === []): ?><tr><td colspan="4">No administrator login events recorded yet.</td></tr>
    <?php else: foreach ($history as $event): ?>
        <tr><td><?= htmlspecialchars(match ((string) $event['event_type']) {'login_success' => 'Successful sign-in','login_failure' => 'Failed sign-in','mfa_failure' => 'MFA verification failed','logout' => 'Signed out',default => 'Authentication event'}, ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) $event['auth_method'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) ($event['browser_family'] ?: 'Unknown'), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) $event['occurred_at'], ENT_QUOTES, 'UTF-8') ?></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
    <div class="account-pagination"><span>Page <?= $page ?> of <?= $pages ?></span><div><a href="<?= htmlspecialchars($adminPath("/admin/account?page=" . max(1, $page - 1)), ENT_QUOTES, "UTF-8") ?>" aria-disabled="<?= $page <= 1 ? 'true' : 'false' ?>">Previous</a> <a href="<?= htmlspecialchars($adminPath("/admin/account?page=" . min($pages, $page + 1)), ENT_QUOTES, "UTF-8") ?>" aria-disabled="<?= $page >= $pages ? 'true' : 'false' ?>">Next</a></div></div>
</section>
<?php elseif ($tab === 'credentials'): ?>
<section class="account-card">
    <h2 style="margin:0 0 16px;font-size:17px">Change Username / Password</h2>
    <form class="account-form" method="post" action="<?= htmlspecialchars($adminPath("/admin/account/credentials"), ENT_QUOTES, "UTF-8") ?>">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <label>Admin Email / Login ID<input type="email" name="email" maxlength="190" required autocomplete="username" value="<?= htmlspecialchars((string) $admin['email'], ENT_QUOTES, 'UTF-8') ?>"></label>
        <label>Admin Name<input type="text" name="name" maxlength="150" required autocomplete="name" value="<?= htmlspecialchars((string) $admin['name'], ENT_QUOTES, 'UTF-8') ?>"></label>
        <label>New Password <span class="account-hint">Leave blank to keep your current password.</span><input type="password" name="new_password" minlength="12" autocomplete="new-password"></label>
        <label>Retype New Password<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password"></label>
        <label>Current Password <span class="account-hint">Required to confirm account changes.</span><input type="password" name="current_password" required autocomplete="current-password"></label>
        <button class="primary" type="submit">Save Account Details</button>
    </form>
</section>
<?php else: ?>
<section class="account-card">
    <h2 style="margin:0 0 8px;font-size:17px">Profile Avatar</h2>
    <p class="muted" style="font-size:13px">Upload JPG, PNG, WebP or GIF. Images are re-encoded to WebP. Maximum upload size: 2 MB.</p>
    <div class="account-profile" style="margin:18px 0">
        <?php if (!empty($admin['avatar'])): ?><img class="account-avatar" src="<?= htmlspecialchars($adminAvatarUrl, ENT_QUOTES, "UTF-8") ?>" alt="Current administrator avatar"><?php else: ?><div class="account-avatar" aria-hidden="true" style="display:grid;place-items:center;font-size:28px;font-weight:800;color:var(--brand)"><?= htmlspecialchars(strtoupper(substr((string) $admin['name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <strong><?= htmlspecialchars((string) $admin['name'], ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
    <form class="account-form" method="post" action="<?= htmlspecialchars($adminPath("/admin/account/avatar"), ENT_QUOTES, "UTF-8") ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <label>Select image to upload<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
        <button class="primary" type="submit">Upload Avatar</button>
    </form>
</section>
<?php endif; ?>
