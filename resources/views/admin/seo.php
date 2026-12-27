<section class="panel">
<h2>
robots.txt</h2>
<form method="post" action="/admin/seo/robots">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<textarea name="content" style="min-height:12rem">
<?= htmlspecialchars($robots,ENT_QUOTES,'UTF-8') ?></textarea>
<button style="margin-top:.75rem">
Save robots.txt</button>
</form>
</section>

<section class="panel" style="margin-top:1rem">
<h2>
Sitemap</h2>
<p><?= !empty($sitemapStatus['exists']) ? 'Last generated: '.htmlspecialchars((string)$sitemapStatus['updated_at'],ENT_QUOTES,'UTF-8').' · '.(int)$sitemapStatus['url_count'].' URLs' : 'No sitemap has been generated yet.' ?> · <a href="/sitemap.xml" target="_blank" rel="noopener">Open sitemap</a></p>
<form method="post" action="/admin/seo/sitemap">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<button>
Regenerate sitemap.xml</button>
</form>
</section>

<section class="panel" style="margin-top:1rem">
<h2>
Redirects</h2>

<form method="post" action="/admin/seo/redirect/save" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<label>
Source path<input name="source_path" placeholder="/old-page" required>
</label>
<label>
Target URL<input name="target_url" placeholder="/new-page" required>
</label>
<label>
Status<select name="status_code">
<option value="301">
301 Permanent</option>
<option value="302">
302 Temporary</option>
</select>
</label>
<button>
Save redirect</button>
</form>

<table style="margin-top:1rem">
<thead>
<tr>
<th>
Source</th>
<th>
Target</th>
<th>
Status</th>
<th>
</th>
</tr>
</thead>
<tbody>
<?php foreach($redirects as$r):?><tr>
<td>
<?= htmlspecialchars((string)$r['source_path'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)$r['target_url'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= (int)$r['status_code'] ?></td>
<td>
<form method="post" action="/admin/seo/redirect/delete" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button class="secondary">
Delete</button>
</form>
</td>
</tr>
<?php endforeach;?></tbody>
</table>

</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
SEO operations guide</h2>
</header>

    <div class="panel-body">

        <div class="grid-2">

            <div>

                <h3>
robots.txt</h3>

                <p>
Keep robots.txt concise and test syntax before publishing. Crawlers can only act
                on declarations; it is not an authorization or security boundary.</p>

            </div>

            <div>

                <h3>
Sitemap</h3>

                <p>
Regenerate after major content publication or removal and submit the canonical
                sitemap to search providers.</p>

            </div>

        </div>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Redirect governance</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Status</th>
<th>
Use when</th>
<th>
Caution</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
301</td>
<td>
A destination permanently replaces a source.</td>
<td>
Old and new URL intent should remain closely aligned.</td>
</tr>

                <tr>
<td>
302</td>
<td>
A move is temporary or subject to rollback.</td>
<td>
Search engines may retain the original URL longer.</td>
</tr>

            </tbody>

        </table>

    </div>

</section>
