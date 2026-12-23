<div class="page-header">
    <div>
        <h1>User management</h1>
        <p>Create, inspect, edit, suspend, restore, and assign platform access.</p>
    </div>
    <div class="page-actions">
        <button class="button" type="button" data-modal-open="#createUserModal">Add user</button>
    </div>
</div>

<section class="panel">
    <form class="toolbar" method="get" action="/admin/users">
        <div class="search-field">
            <label for="userSearch">Search users</label>
            <input id="userSearch" name="q" type="search" value="<?= htmlspecialchars((string)($query ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Name, email, or status">
        </div>
        <div>
            <label for="roleFilter">Role</label>
            <select id="roleFilter" name="role">
                <option value="">All roles</option>
                <?php foreach (($roles ?? []) as $role): ?>
                    <option value="<?= (int)$role['id'] ?>" <?= (string)($roleFilter ?? '') === (string)$role['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$role['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>

                <section class="panel" style="margin-top:16px">
                    <header class="panel-header"><h2>User account operations</h2></header>
                    <div class="panel-body">
                        <div class="grid-2">
                            <div>
                                <h3>Account lifecycle</h3>
                                <p>Use suspension for temporary access removal and restore the account when the
                                risk has been reviewed. Password changes should be communicated through an approved
                                secure channel.</p>
                            </div>
                            <div>
                                <h3>Administrative safeguards</h3>
                                <p>All create, edit, and status operations require a valid session CSRF token.
                                Role assignments should follow least privilege and be reviewed in the audit trail.</p>
                            </div>
                        </div>
                    </div>
                </section>
            </select>
        </div>
        <div>
            <label for="statusFilter">Status</label>
            <select id="statusFilter" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= ($statusFilter ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <button class="button" type="submit">Apply filters</button>
        <a class="button secondary" href="/admin/users">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" aria-label="Select all users"></th>
                    <th>ID</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($users ?? []) as $user): ?>
                    <tr>
                        <td><input type="checkbox" aria-label="Select user <?= (int)$user['id'] ?>"></td>
                        <td><?= (int)$user['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </td>
                        <td><?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)($user['role_name'] ?? 'Unassigned'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="status <?= htmlspecialchars((string)$user['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$user['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars((string)($user['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <button class="button secondary" type="button" data-modal-open="#editUser<?= (int)$user['id'] ?>">Edit</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8">No users match the current filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <nav class="pagination" aria-label="Users pagination">
        <?php $page = max(1, (int)($page ?? 1)); ?>
        <a href="?page=<?= max(1, $page - 1) ?>">&lsaquo;</a>
        <span class="current"><?= $page ?></span>
        <a href="?page=<?= $page + 1 ?>">&rsaquo;</a>
    </nav>
</section>

<div class="modal" id="createUserModal" role="dialog" aria-modal="true" aria-labelledby="createUserTitle">
    <div class="modal-dialog">
        <header class="modal-header"><h2 id="createUserTitle">Create user</h2><button class="icon-button" type="button" data-modal-close>×</button></header>
        <form method="post" action="/admin/users/create">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="field"><label for="newName">Full name</label><input id="newName" name="name" maxlength="150" required></div>
                    <div class="field"><label for="newEmail">Email address</label><input id="newEmail" name="email" type="email" maxlength="190" required></div>
                    <div class="field"><label for="newPassword">Temporary password</label><input id="newPassword" name="password" type="password" minlength="12" required></div>
                    <div class="field"><label for="newRole">Role</label><select id="newRole" name="role_id"><option value="">Unassigned</option><?php foreach (($roles ?? []) as $role): ?><option value="<?= (int)$role['id'] ?>"><?= htmlspecialchars((string)$role['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="field"><label><input type="checkbox" name="email_verified" value="1"> Mark email verified</label></div>
            </div>
            <footer class="modal-footer"><button class="button secondary" type="button" data-modal-close>Cancel</button><button class="button" type="submit">Create user</button></footer>
        </form>
    </div>
</div>

<?php foreach (($users ?? []) as $user): ?>
<div class="modal" id="editUser<?= (int)$user['id'] ?>" role="dialog" aria-modal="true" aria-labelledby="editUserTitle<?= (int)$user['id'] ?>">
    <div class="modal-dialog">
        <header class="modal-header"><h2 id="editUserTitle<?= (int)$user['id'] ?>">Edit <?= htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') ?></h2><button class="icon-button" type="button" data-modal-close>×</button></header>
        <form method="post" action="/admin/users/update">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="field"><label>Name</label><input name="name" value="<?= htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="field"><label>Email</label><input name="email" type="email" value="<?= htmlspecialchars((string)$user['email'], ENT_QUOTES, 'UTF-8') ?>" required></div>
                    <div class="field"><label>Role</label><select name="role_id"><option value="">Unassigned</option><?php foreach (($roles ?? []) as $role): ?><option value="<?= (int)$role['id'] ?>" <?= (int)$user['role_id'] === (int)$role['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string)$role['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label>New password</label><input name="password" type="password" minlength="12" placeholder="Leave blank to keep current"></div>
                </div>
            </div>
            <footer class="modal-footer">
                <form method="post" action="/admin/users/status" style="margin-right:auto">
                    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                    <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                    <input type="hidden" name="status" value="<?= (string)$user['status'] === 'suspended' ? 'active' : 'suspended' ?>">
                    <button class="button danger" type="submit"><?= (string)$user['status'] === 'suspended' ? 'Restore user' : 'Suspend user' ?></button>
                </form>
                <button class="button secondary" type="button" data-modal-close>Cancel</button>
                <button class="button" type="submit">Save changes</button>
            </footer>
        </form>
    </div>
</div>
<?php endforeach; ?>
