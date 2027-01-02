<?php
$builderNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$builderSections = is_array($sections ?? null) ? $sections : [];
?>
<div class="page-header theme-builder-header">
    <div>
        <p class="eyebrow">AAF Theme Studio</p>
        <h1>Visual Theme Builder</h1>
        <p>Editing <strong><?= htmlspecialchars((string)($editingThemeSlug ?? 'aaf-default'), ENT_QUOTES, 'UTF-8') ?></strong>. Changes are saved to this theme only.</p>
    </div>
    <a class="button secondary" href="<?= htmlspecialchars($themePreviewUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Open live storefront preview</a>
</div>
<?php if ((string)($_GET['saved'] ?? '') === '1'): ?><div class="panel-body"><p class="status active">Theme sections saved.</p></div><?php endif; ?>

<section class="panel theme-builder-presets">
    <header class="panel-header"><div><h2>Start from a layout preset</h2><p>Presets replace this theme's homepage section list; you can edit every section afterward.</p></div><span class="status">Validated presets</span></header>
    <form method="post" action="/admin/themes/builder/preset" class="panel-body theme-preset-form">
        <input type="hidden" name="_csrf" value="<?= $csrf ?>">
        <input type="hidden" name="theme_slug" value="<?= htmlspecialchars((string)($editingThemeSlug ?? 'aaf-default'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="field"><label for="preset">Homepage layout</label><select id="preset" name="preset" required>
            <?php foreach (($presets ?? []) as $key => $preset): ?>
                <option value="<?= htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$preset['label'], ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars((string)$preset['description'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select></div>
        <button class="button secondary" type="submit">Apply preset</button>
    </form>
</section>

<form id="visual-theme-builder-form" method="post" action="/admin/themes/builder/save">
    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
    <input type="hidden" name="theme_slug" value="<?= htmlspecialchars((string)($editingThemeSlug ?? 'aaf-default'), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" id="sections_json" name="sections_json" value="<?= htmlspecialchars((string)$sectionsJson, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <div class="theme-builder-workspace">
        <section class="panel theme-builder-editor">
            <header class="panel-header">
                <div><h2>Homepage sections</h2><p>Arrange up to 12 sections. Each section supports up to 8 text items.</p></div>
                <span class="status" id="section-count">0 / 12</span>
            </header>
            <div class="panel-body">
                <div id="theme-builder-section-list" class="theme-builder-section-list" aria-live="polite"></div>
                <div class="theme-builder-add-row">
                    <button type="button" class="button secondary" id="add-theme-section">＋ Add section</button>
                    <span class="muted">Use the arrows to reorder sections.</span>
                </div>
                <button class="button" type="submit">Save this theme's layout</button>
            </div>
        </section>
        <aside class="panel theme-builder-preview-panel">
            <header class="panel-header"><div><h2>Live section preview</h2><p>Updates as you edit. Text is rendered safely.</p></div><span class="status">Live</span></header>
            <div class="panel-body">
                <div id="theme-builder-live-preview" class="theme-builder-live-preview"></div>
            </div>
        </aside>
    </div>
</form>

<section class="panel theme-builder-reference">
    <div class="panel-body">
        <h2>Available section types</h2>
        <div class="theme-builder-type-grid">
            <article><strong>Notice</strong><p>A highlighted message with a title and supporting text.</p></article>
            <article><strong>Feature grid</strong><p>A feature heading, description and up to eight feature items.</p></article>
            <article><strong>Bullet list</strong><p>A structured list for benefits, steps or key information.</p></article>
            <article><strong>Call to action</strong><p>A heading, description and one safe internal or HTTPS link.</p></article>
        </div>
        <p>Maximum 12 sections. HTML, scripts, CSS, PHP, iframes and event handlers are not accepted. All text is escaped when rendered on the storefront.</p>
    </div>
</section>

<style nonce="<?= $builderNonce ?>">
.theme-builder-header{align-items:center;gap:18px;flex-wrap:wrap}.theme-builder-header .eyebrow{margin:0 0 5px;color:#059669;font-weight:800;letter-spacing:.12em;text-transform:uppercase;font-size:11px}.theme-builder-presets{margin:16px 0}.theme-preset-form{display:flex;align-items:end;gap:14px;flex-wrap:wrap}.theme-preset-form .field{flex:1;min-width:260px;margin:0}.theme-builder-workspace{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:18px;align-items:start}.theme-builder-editor,.theme-builder-preview-panel{min-width:0}.theme-builder-section-list{display:grid;gap:14px;min-height:100px}.theme-builder-section-list .theme-builder-empty{min-height:100px;display:grid;place-items:center;text-align:center;padding:20px;border:1px dashed var(--border,#dbe5e1);border-radius:14px;color:var(--muted,#64748b);font-size:12px}.theme-builder-section-card{border:1px solid var(--border,#dbe5e1);border-radius:18px;background:var(--surface,#fff);overflow:hidden}.theme-builder-section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;background:var(--surface-alt,#f4f8f6);border-bottom:1px solid var(--border,#dbe5e1)}.theme-builder-section-head strong{font-size:13px}.theme-builder-section-actions{display:flex;gap:6px}.theme-builder-section-actions button{min-width:34px;height:34px;border:1px solid var(--border,#dbe5e1);border-radius:10px;background:var(--surface,#fff);color:var(--text,#173b35);font-weight:800;cursor:pointer}.theme-builder-section-actions button.danger{color:#b42318}.theme-builder-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:14px}.theme-builder-fields label{display:grid;gap:6px;font-size:12px;font-weight:700;color:var(--text,#173b35)}.theme-builder-fields label.wide{grid-column:1/-1}.theme-builder-fields input,.theme-builder-fields textarea,.theme-builder-fields select{width:100%;min-width:0;border:1px solid var(--border,#dbe5e1);border-radius:12px;background:var(--surface,#fff);color:var(--text,#173b35);padding:10px 12px;font:500 13px/1.5 system-ui,sans-serif}.theme-builder-fields textarea{min-height:82px;resize:vertical}.theme-builder-add-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:16px 0}.theme-builder-live-preview{display:grid;gap:12px}.theme-builder-preview-section{padding:18px;border:1px solid var(--border,#dbe5e1);border-radius:16px;background:var(--surface,#fff);box-shadow:0 8px 22px rgba(15,23,42,.05)}.theme-builder-preview-section h3{margin:0 0 8px;font-size:17px}.theme-builder-preview-section p{margin:0 0 10px;color:var(--muted,#64748b);font-size:13px;line-height:1.6;white-space:pre-wrap}.theme-builder-preview-section ul{margin:10px 0 0;padding-left:20px}.theme-builder-preview-section li{margin:5px 0;font-size:13px}.theme-builder-preview-section a{display:inline-flex;margin-top:8px;padding:9px 13px;border-radius:11px;background:#10b981;color:#fff;text-decoration:none;font-weight:700;font-size:12px}.theme-builder-empty{padding:24px;border:1px dashed var(--border,#dbe5e1);border-radius:14px;color:var(--muted,#64748b);text-align:center;font-size:13px}.theme-builder-type-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.theme-builder-type-grid article{padding:14px;border:1px solid var(--border,#dbe5e1);border-radius:14px;background:var(--surface-alt,#f8faf9)}.theme-builder-type-grid strong{font-size:13px}.theme-builder-type-grid p{margin:5px 0 0;color:var(--muted,#64748b);font-size:12px;line-height:1.5}@media(max-width:1000px){.theme-builder-workspace{grid-template-columns:1fr}.theme-builder-preview-panel{order:2}}@media(max-width:600px){.theme-builder-fields{grid-template-columns:1fr}.theme-builder-fields label.wide{grid-column:auto}.theme-builder-type-grid{grid-template-columns:1fr}.theme-builder-section-head{align-items:flex-start}.theme-builder-header .button{width:100%;justify-content:center}}
</style>

<script nonce="<?= $builderNonce ?>">
(function () {
    'use strict';
    const form = document.getElementById('visual-theme-builder-form');
    const list = document.getElementById('theme-builder-section-list');
    const preview = document.getElementById('theme-builder-live-preview');
    const jsonField = document.getElementById('sections_json');
    const countLabel = document.getElementById('section-count');
    const addButton = document.getElementById('add-theme-section');
    if (!form || !list || !preview || !jsonField || !addButton) return;

    let sections = <?= json_encode($builderSections, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    if (!Array.isArray(sections)) sections = [];
    const sectionTypes = [
        ['notice', 'Notice'],
        ['feature_grid', 'Feature grid'],
        ['bullet_list', 'Bullet list'],
        ['call_to_action', 'Call to action']
    ];

    function safeUrl(value) {
        const url = String(value || '').trim();
        return (url.startsWith('/') && !url.startsWith('//')) || /^https:\/\/[^\s]+$/i.test(url);
    }

    function makeField(labelText, key, value, options) {
        const config = options || {};
        const label = document.createElement('label');
        if (config.wide) label.className = 'wide';
        const caption = document.createElement('span');
        caption.textContent = labelText;
        label.appendChild(caption);
        const control = document.createElement(config.multiline ? 'textarea' : (config.select ? 'select' : 'input'));
        if (config.select) {
            sectionTypes.forEach(function (entry) {
                const option = document.createElement('option');
                option.value = entry[0];
                option.textContent = entry[1];
                control.appendChild(option);
            });
        } else if (!config.multiline) {
            control.type = config.url ? 'url' : 'text';
            if (config.maxLength) control.maxLength = config.maxLength;
        }
        control.value = config.items ? (Array.isArray(value) ? value.join('\n') : '') : String(value || '');
        control.addEventListener('input', function () {
            sections[config.index][key] = config.items
                ? control.value.split(/\r?\n/).map(function (item) { return item.trim(); }).filter(Boolean).slice(0, 8)
                : control.value;
            renderPreview();
            syncJson();
        });
        if (config.select) {
            control.value = String(value || 'feature_grid');
            control.addEventListener('change', function () {
                sections[config.index][key] = control.value;
                renderAll();
            });
        }
        label.appendChild(control);
        return label;
    }

    function renderPreview() {
        preview.replaceChildren();
        if (!sections.length) {
            const empty = document.createElement('div');
            empty.className = 'theme-builder-empty';
            empty.textContent = 'Add a section to see its storefront preview here.';
            preview.appendChild(empty);
            return;
        }
        sections.forEach(function (section) {
            const card = document.createElement('section');
            card.className = 'theme-builder-preview-section';
            const heading = document.createElement('h3');
            heading.textContent = section.title || 'Untitled section';
            card.appendChild(heading);
            if (section.body) {
                const body = document.createElement('p');
                body.textContent = section.body;
                card.appendChild(body);
            }
            if (Array.isArray(section.items) && section.items.length) {
                const ul = document.createElement('ul');
                section.items.slice(0, 8).forEach(function (item) {
                    const li = document.createElement('li');
                    li.textContent = item;
                    ul.appendChild(li);
                });
                card.appendChild(ul);
            }
            if (section.type === 'call_to_action' && section.cta_label && safeUrl(section.cta_url)) {
                const link = document.createElement('a');
                link.href = section.cta_url;
                link.textContent = section.cta_label;
                link.rel = 'noopener noreferrer';
                card.appendChild(link);
            }
            preview.appendChild(card);
        });
    }

    function syncJson() {
        jsonField.value = JSON.stringify(sections, null, 2);
        countLabel.textContent = sections.length + ' / 12';
        addButton.disabled = sections.length >= 12;
    }

    function renderAll() {
        list.replaceChildren();
        if (!sections.length) {
            const empty = document.createElement('div');
            empty.className = 'theme-builder-empty';
            empty.textContent = 'No sections yet. Add a section to start building your homepage.';
            list.appendChild(empty);
        }
        sections.forEach(function (section, index) {
            const card = document.createElement('article');
            card.className = 'theme-builder-section-card';
            const head = document.createElement('div');
            head.className = 'theme-builder-section-head';
            const title = document.createElement('strong');
            title.textContent = 'Section ' + (index + 1);
            head.appendChild(title);
            const actions = document.createElement('div');
            actions.className = 'theme-builder-section-actions';
            [['↑', -1, 'Move section up'], ['↓', 1, 'Move section down']].forEach(function (entry) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = entry[0];
                button.setAttribute('aria-label', entry[2]);
                button.disabled = index + entry[1] < 0 || index + entry[1] >= sections.length;
                button.addEventListener('click', function () {
                    const moved = sections.splice(index, 1)[0];
                    sections.splice(index + entry[1], 0, moved);
                    renderAll();
                });
                actions.appendChild(button);
            });
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.className = 'danger';
            remove.setAttribute('aria-label', 'Remove section');
            remove.addEventListener('click', function () {
                sections.splice(index, 1);
                renderAll();
            });
            actions.appendChild(remove);
            head.appendChild(actions);
            card.appendChild(head);

            const fields = document.createElement('div');
            fields.className = 'theme-builder-fields';
            fields.appendChild(makeField('Section type', 'type', section.type, {select: true, index: index}));
            fields.appendChild(makeField('Heading', 'title', section.title, {maxLength: 120, index: index}));
            fields.appendChild(makeField('Supporting text', 'body', section.body, {multiline: true, wide: true, index: index}));
            fields.appendChild(makeField('List items (one per line, up to 8)', 'items', section.items, {multiline: true, items: true, wide: true, index: index}));
            if (section.type === 'call_to_action') {
                fields.appendChild(makeField('Button label', 'cta_label', section.cta_label, {maxLength: 60, index: index}));
                fields.appendChild(makeField('Button URL (internal path or HTTPS)', 'cta_url', section.cta_url, {url: true, index: index}));
            }
            card.appendChild(fields);
            list.appendChild(card);
        });
        syncJson();
        renderPreview();
    }

    addButton.addEventListener('click', function () {
        if (sections.length >= 12) return;
        sections.push({type: 'feature_grid', title: 'New section', body: '', items: [], cta_label: '', cta_url: ''});
        renderAll();
    });
    form.addEventListener('submit', function () {
        syncJson();
    });
    renderAll();
})();
</script>
