<div class="page-header">
    <div><h1>Safe theme builder</h1><p>Build homepage sections from a validated content schema. Templates, PHP, JavaScript, and raw HTML are never accepted.</p></div>
    <a class="button secondary" href="/">Preview homepage</a>
</div>
<?php if ((string)($_GET['saved'] ?? '') === '1'): ?><div class="panel-body"><p class="status active">Theme sections saved.</p></div><?php endif; ?>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2>Safe layout presets</h2><span class="status">Validated content</span></header>
    <form method="post" action="/admin/themes/builder/preset" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="field"><label for="preset">Choose a homepage preset</label><select id="preset" name="preset" required>
            <?php foreach (($presets ?? []) as $key => $preset): ?>
                <option value="<?= htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$preset['label'], ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars((string)$preset['description'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select></div>
        <button class="button secondary" type="submit">Apply preset</button>
        <p>Applying a preset replaces the current homepage section list. You can review and edit the resulting JSON below before saving changes.</p>
    </form>
</section>

<section class="panel">
    <header class="panel-header"><h2>Homepage sections</h2><span class="status">Schema validated</span></header>
    <form method="post" action="/admin/themes/builder/save" class="panel-body">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <div class="field">
            <label for="sections_json">Section JSON</label>
            <textarea id="sections_json" name="sections_json" rows="18" maxlength="30000" spellcheck="false"><?= htmlspecialchars((string)$sectionsJson, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
        </div>
        <button class="button" type="submit">Save homepage sections</button>
    </form>
</section>
<section class="panel" style="margin-top:16px">
    <div class="panel-body">
        <h2>Supported section types</h2>
        <ul>
            <li><code>notice</code> — a heading and short paragraph.</li>
            <li><code>feature_grid</code> — a heading, paragraph, and up to eight text items.</li>
            <li><code>bullet_list</code> — a heading, paragraph, and up to eight text items.</li>
            <li><code>call_to_action</code> — a heading, paragraph, and one safe internal or HTTPS link.</li>
        </ul>
        <p>Maximum 12 sections. Text is escaped at render time. No HTML, script, CSS, PHP, iframe, or event-handler fields are allowed.</p>
        <h3>Example</h3>
        <pre><code>[
  {
    "type": "feature_grid",
    "title": "Why use these tools?",
    "body": "A simple workspace for everyday tasks.",
    "items": ["Fast workflows", "Accessible controls", "Clear results"]
  }
]</code></pre>
    </div>
</section>
