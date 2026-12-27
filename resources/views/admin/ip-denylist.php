<div class="page-header">
    <div>
        <h1>IP access rules</h1>
        <p>Restrict exact IP addresses from public application routes. Administrator routes remain available for recovery.</p>
    </div>
</div>

<section class="panel">
    <header class="panel-header"><h2>Add restricted address</h2><span class="status">Privacy-preserving storage</span></header>
    <form method="post" action="/admin/ip-access/add" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="grid-2">
            <div class="field"><label for="ip_address">IP address</label><input id="ip_address" name="ip_address" inputmode="decimal" autocomplete="off" required placeholder="IPv4 or IPv6"></div>
            <div class="field"><label for="label">Label</label><input id="label" name="label" maxlength="100" placeholder="Abuse pattern or incident reference"></div>
            <div class="field"><label for="reason">Reason</label><input id="reason" name="reason" maxlength="255"></div>
            <div class="field"><label for="expires_at">Expiry (optional)</label><input id="expires_at" name="expires_at" type="datetime-local"></div>
        </div>
        <button class="button" type="submit">Add access rule</button>
    </form>
</section>

<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Restricted addresses</h2><span class="status"><?= count($entries ?? []) ?> entries</span></header>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Label</th><th>Reason</th><th>Expiry</th><th>Added</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach (($entries ?? []) as $entry): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$entry['label'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string)($entry['reason'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string)($entry['expires_at'] ?? 'No expiry'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string)$entry['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><form method="post" action="/admin/ip-access/remove"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="id" value="<?= (int)$entry['id'] ?>"><button class="button button-secondary" type="submit">Remove</button></form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($entries)): ?><tr><td colspan="5">No restricted addresses.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body"><p>Raw IP addresses are not stored or shown. A keyed fingerprint is used for matching. The rule applies to the exact address only; it does not create a CIDR range.</p></div>
</section>
