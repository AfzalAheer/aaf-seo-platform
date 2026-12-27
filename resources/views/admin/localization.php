<div class="page-header">
    <div><h1>Language catalog</h1><p>Manage locale packs and translated message keys stored in the database.</p></div>
</div>
<section class="grid-2">
    <article class="panel">
        <header class="panel-header"><h2>Add or update a locale</h2></header>
        <form method="post" action="/admin/localization/locale/save" class="panel-body">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <div class="field"><label for="locale_code">Locale code</label><input id="locale_code" name="locale_code" required maxlength="35" placeholder="ur or ur-PK"></div>
            <div class="field"><label for="locale_name">Display name</label><input id="locale_name" name="name" required maxlength="80" placeholder="Urdu"></div>
            <button class="button" type="submit">Save locale</button>
        </form>
    </article>
    <article class="panel">
        <header class="panel-header"><h2>Available locales</h2></header>
        <div class="panel-body"><ul>
        <?php foreach (($locales ?? []) as $locale): ?>
            <li><a href="/admin/localization?locale_id=<?= (int)$locale['id'] ?>"><?= htmlspecialchars((string)$locale['name'], ENT_QUOTES, 'UTF-8') ?></a> <small><?= htmlspecialchars((string)$locale['locale_code'], ENT_QUOTES, 'UTF-8') ?><?= !empty($locale['is_default']) ? ' · Default' : '' ?></small></li>
        <?php endforeach; ?>
        </ul></div>
    </article>
</section>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Translation strings</h2><span class="status"><?= count($strings ?? []) ?> entries</span></header>
    <form method="post" action="/admin/localization/string/save" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="locale_id" value="<?= (int)($localeId ?? 0) ?>">
        <div class="grid-2">
            <div class="field"><label for="message_key">Message key</label><input id="message_key" name="message_key" maxlength="120" required placeholder="auth.sign_in.title"></div>
            <div class="field"><label for="translation">Translation</label><textarea id="translation" name="translation" maxlength="4000" rows="3" required></textarea></div>
        </div>
        <button class="button" type="submit">Save translation</button>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Key</th><th>Translation</th><th>Updated</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach (($strings ?? []) as $string): ?>
            <tr><td><code><?= htmlspecialchars((string)$string['message_key'], ENT_QUOTES, 'UTF-8') ?></code></td><td><?= htmlspecialchars((string)$string['translation'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)($string['updated_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td><td><form method="post" action="/admin/localization/string/remove"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="locale_id" value="<?= (int)$localeId ?>"><input type="hidden" name="id" value="<?= (int)$string['id'] ?>"><button class="button button-secondary" type="submit">Remove</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (empty($strings)): ?><tr><td colspan="4">No translation strings have been added for this locale.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
