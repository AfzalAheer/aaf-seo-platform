<section class="section">
    <div class="container">
        <div class="section-heading"><p class="eyebrow">Site search</p><h1>Search the website</h1><p>Find public pages and resources.</p></div>
        <form method="get" action="/search" class="search-form">
            <label for="q">Search phrase</label>
            <div class="search-row"><input id="q" name="q" type="search" minlength="3" maxlength="100" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Enter a topic or tool name"><button type="submit">Search</button></div>
        </form>
        <?php if ($searchError !== ''): ?><p class="notice" role="status"><?= htmlspecialchars($searchError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($query !== '' && $searchError === ''): ?>
            <p class="search-meta"><?= htmlspecialchars($totalResults, ENT_QUOTES, 'UTF-8') ?> results reported</p>
            <?php foreach ($results as $result): ?>
                <article class="search-result">
                    <h2><a href="<?= htmlspecialchars($result['link'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($result['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></h2>
                    <p><?= htmlspecialchars($result['snippet'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <small><?= htmlspecialchars($result['link'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small>
                </article>
            <?php endforeach; ?>
            <?php if ($results === []): ?><p>No results found for this phrase.</p><?php endif; ?>
        <?php endif; ?>
    </div>
</section>
