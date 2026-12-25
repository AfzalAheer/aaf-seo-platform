<div class="page-header">
    <div>
        <h1>User management</h1>
        <p>Search, filter, create, edit, and manage platform access.</p>
    </div>
</div>

<section class="panel">
    <form class="toolbar" method="get" action="/admin/users">
        <div class="search-field">
            <label for="userSearch">Search users</label>
            <input id="userSearch" name="q" type="search" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Name or email">
        </div>
        <div>
            <label for="roleFilter">Role</label>
            <select id="roleFilter" name="role">
                <option value="">All roles</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= (int) $role['id'] ?>" <?= $roleFilter === (string) $role['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="statusFilter">Status</label>
            <select id="statusFilter" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </div>
        <button class="button" type="submit">Apply filters</button>
        <a class="button secondary" href="/admin/users">Reset</a>
    </form>
    <p class="muted"><?= number_format($total) ?> users · Page <?= $page ?> of <?= $totalPages ?></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Email verified</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= (int) $user['id'] ?></td>
                    <td><?= htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($user['role_name'] ?? 'Unassigned'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="status <?= htmlspecialchars((string) $user['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $user['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= empty($user['email_verified_at']) ? 'No' : 'Yes' ?></td>
                    <td><?= htmlspecialchars((string) ($user['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <details>
                            <summary class="button secondary">Edit</summary>
                            <form method="post" action="/admin/users/update">
                                <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <label>Name<input name="name" maxlength="150" value="<?= htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                                <label>Email<input name="email" type="email" maxlength="190" value="<?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                                <label>Role<select name="role_id"><option value="">Unassigned</option><?php foreach ($roles as $role): ?><option value="<?= (int) $role['id'] ?>" <?= (int) $user['role_id'] === (int) $role['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                                <label>New password<input name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current"></label>
                                <button class="button" type="submit">Save changes</button>
                            </form>
                            <form method="post" action="/admin/users/status">
                                <input type="hidden" name="_csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                <input type="hidden" name="status" value="<?= $user['status'] === 'suspended' ? 'active' : 'suspended' ?>">
                                <button class="button secondary" type="submit"><?= $user['status'] === 'suspended' ? 'Restore account' : 'Suspend account' ?></button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="8">No users match these filters.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <nav class="pagination" aria-label="User pages">
        <?php
        $queryParams = array_filter(['q' => $query, 'role' => $roleFilter, 'status' => $statusFilter], static fn($value) => $value !== '');
        $pageUrl = static fn(int $target): string => '/admin/users?' . http_build_query($queryParams + ['page' => $target]);
        ?>
        <?php if ($page > 1): ?><a class="button secondary" href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>">Previous</a><?php endif; ?>
        <?php if ($page < $totalPages): ?><a class="button secondary" href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>">Next</a><?php endif; ?>
    </nav>
</section>

<section class="panel" style="margin-top:20px">
    <header class="panel-header"><h2>Create user</h2></header>
    <form class="panel-body" method="post" action="/admin/users/create">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="grid-2">
            <label>Full name<input name="name" maxlength="150" required></label>
            <label>Email address<input name="email" type="email" maxlength="190" required></label>
            <label>Temporary password<input name="password" type="password" minlength="12" autocomplete="new-password" required></label>
            <label>Role<select name="role_id"><option value="">Unassigned</option><?php foreach ($roles as $role): ?><option value="<?= (int) $role['id'] ?>"><?= htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
        </div>
        <label><input type="checkbox" name="email_verified" value="1"> Mark email verified</label>
        <button class="button" type="submit">Create user</button>
    </form>
</section>
