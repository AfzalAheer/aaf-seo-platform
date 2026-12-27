<section class="panel">
    <header class="panel-header">
        <div>
            <h2>Add-on Marketplace</h2>
            <p>Browse verified extensions when the official catalog connection is configured.</p>
        </div>
        <a class="button secondary" href="/admin/addons">Manage installed add-ons</a>
    </header>
    <div class="panel-body">
        <div class="grid-2">
            <div>
                <strong>Catalog connection</strong>
                <p><?= !empty($marketplace['configured']) ? 'Provider settings detected' : 'Not connected' ?></p>
            </div>
            <div>
                <strong>Catalog status</strong>
                <p><?= htmlspecialchars((string) ($marketplace['source'] ?? 'unavailable'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <p><?= htmlspecialchars((string) ($marketplace['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <?php if (!empty($marketplace['updated_at'])): ?>
            <p>Catalog generated: <?= htmlspecialchars((string) $marketplace['updated_at'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="panel" style="margin-top:1rem">
    <header class="panel-header">
        <h2>Available extensions</h2>
        <span><?= count($marketplace['products'] ?? []) ?> listed</span>
    </header>
    <div class="panel-body">
        <?php if (($marketplace['products'] ?? []) === []): ?>
            <div class="empty-state">
                <h3>Marketplace catalog is waiting for provider setup</h3>
                <p>No sample or invented products are displayed. Once the official catalog API and signing trust root are supplied, verified listings can appear here.</p>
                <p>Package downloads, purchases and license activation remain disabled until the provider's distribution and purchase contracts are integrated.</p>
            </div>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($marketplace['products'] as $product): ?>
                    <article class="panel">
                        <div class="panel-body">
                            <p><strong><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                            <p><?= htmlspecialchars($product['summary'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p>Category: <?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p>Version: <?= htmlspecialchars($product['version'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><small>Package installation and checkout will be enabled after provider contract integration.</small></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="panel" style="margin-top:1rem">
    <header class="panel-header"><h2>Provider integration requirements</h2></header>
    <div class="panel-body">
        <ul>
            <li>Official HTTPS catalog endpoint and documented response schema.</li>
            <li>Publisher signing public key or trust root for catalog and package verification.</li>
            <li>Package distribution contract with immutable package hashes.</li>
            <li>Purchase and license verification API documentation.</li>
        </ul>
        <p>The marketplace page is ready for these provider details; it does not fetch arbitrary URLs or execute unverified packages.</p>
    </div>
</section>
