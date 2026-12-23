<div class="page-header">
<div>
<h1>
Tool categories</h1>
<p>
Organize the public tool catalog and control category availability.</p>
</div>
<div class="page-actions">
<button class="button" type="button" data-modal-open="#categoryModal">
Create category</button>
</div>
</div>

<section class="panel">

<form class="toolbar" method="get" action="/admin/categories">
<div class="search-field">
<label>
Search categories</label>
<input name="q" type="search" value="<?= htmlspecialchars((string)($query ?? ''),ENT_QUOTES,'UTF-8') ?>" placeholder="Name or slug">
</div>
<button class="button" type="submit">
Search</button>
<a class="button secondary" href="/admin/categories">
Reset</a>
</form>

<div class="table-wrap">
<table>
<thead>
<tr>
<th>
Name</th>
<th>
Slug</th>
<th>
Sort</th>
<th>
Tools</th>
<th>
Status</th>
<th>
Actions</th>
</tr>
</thead>
<tbody>

<?php foreach (($categories ?? []) as $category): ?>
<tr>
<td>
<strong>
<?= htmlspecialchars((string)$category['name'],ENT_QUOTES,'UTF-8') ?></strong>
</td>
<td>
<code>
<?= htmlspecialchars((string)$category['slug'],ENT_QUOTES,'UTF-8') ?></code>
</td>
<td>
<?= (int)($category['sort_order'] ?? 0) ?></td>
<td>
<?= (int)($category['tool_count'] ?? 0) ?></td>
<td>
<span class="status <?= (int)$category['is_active']?'active':'suspended' ?>">
<?= (int)$category['is_active']?'Active':'Inactive' ?></span>
</td>
<td>
<button class="button secondary" type="button" data-modal-open="#category<?= (int)$category['id'] ?>">
Edit</button>
</td>
</tr>

<?php endforeach; ?>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Category governance</h2>
</header>

    <div class="panel-body">

        <p>
Categories are public navigation and discovery metadata. Keep changes intentional
        and coordinated with tool route availability.</p>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Category lifecycle</h2>
</header>

    <div class="panel-body">

        <h3>
Create</h3>

        <p>
Verify that the name and slug are unique and that at least one current tool belongs
        to the proposed category.</p>

        <h3>
Activate</h3>

        <p>
Publish only when public navigation and empty-state behavior have been reviewed.</p>

        <h3>
Reorder</h3>

        <p>
Use sort values that leave room for future categories and review mobile navigation.</p>

        <h3>
Deactivate</h3>

        <p>
Prefer deactivation while tools remain assigned; redirect or relabel public links.</p>

        <h3>
Delete</h3>

        <p>
Confirm foreign-key behavior and tool reassignment before destructive deletion.</p>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Naming standards</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Rule</th>
<th>
Guidance</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
Concise</td>
<td>
Use terms users recognize.</td>
</tr>

                <tr>
<td>
Distinct</td>
<td>
Avoid overlapping categories.</td>
</tr>

                <tr>
<td>
Stable</td>
<td>
Changing slugs can affect links.</td>
</tr>

                <tr>
<td>
Localized</td>
<td>
Plan for translated display labels.</td>
</tr>

            </tbody>

        </table>

    </div>

</section>

<?php if(empty($categories)): ?><tr>
<td colspan="6">
No categories found.</td>
</tr>
<?php endif; ?>
</tbody>
</table>
</div>

<nav class="pagination">
<a href="?page=<?= max(1,(int)($page ?? 1)-1) ?>">
&lsaquo;</a>
<span class="current">
<?= (int)($page ?? 1) ?></span>
<a href="?page=<?= (int)($page ?? 1)+1 ?>">
&rsaquo;</a>
</nav>

</section>

<section class="grid-2" style="margin-top:16px">

<article class="panel">
<header class="panel-header">
<h2>
Catalog organization</h2>
</header>
<div class="panel-body">
<p>
Categories provide navigation and filtering structure for tool discovery.</p>
<p>
Keep names short, distinct, and aligned with user intent. Deactivate categories rather than deleting them when historical tools depend on them.</p>
</div>
</article>

<article class="panel">
<header class="panel-header">
<h2>
Sort order guidance</h2>
</header>
<div class="panel-body">
<p>
Lower sort values should appear earlier in public navigation. Use increments of ten to allow future categories to be inserted cleanly.</p>
</div>
</article>

</section>

<div class="modal" id="categoryModal">
<div class="modal-dialog">
<header class="modal-header">
<h2>
Create category</h2>
<button class="icon-button" type="button" data-modal-close>
×</button>
</header>
<form method="post" action="/admin/categories/save">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">
<div class="modal-body">
<div class="grid-2">
<div class="field">
<label>
Name</label>
<input name="name" maxlength="150" required>
</div>
<div class="field">
<label>
Slug</label>
<input name="slug" pattern="[a-z0-9-]+" required>
</div>
</div>
<div class="grid-2">
<div class="field">
<label>
Sort order</label>
<input name="sort_order" type="number" value="0">
</div>
<div class="field">
<label>
<input type="checkbox" name="is_active" value="1" checked>
 Active</label>
</div>
</div>
</div>
<footer class="modal-footer">
<button class="button secondary" type="button" data-modal-close>
Cancel</button>
<button class="button" type="submit">
Create category</button>
</footer>
</form>
</div>
</div>

<?php foreach (($categories ?? []) as $category): ?>
<div class="modal" id="category<?= (int)$category['id'] ?>">
<div class="modal-dialog">
<header class="modal-header">
<h2>
Edit category</h2>
<button class="icon-button" type="button" data-modal-close>
×</button>
</header>
<form method="post" action="/admin/categories/save">
<input type="hidden" name="_csrf" value="<?= $csrf ?>">
<input type="hidden" name="id" value="<?= (int)$category['id'] ?>">
<div class="modal-body">
<div class="grid-2">
<div class="field">
<label>
Name</label>
<input name="name" value="<?= htmlspecialchars((string)$category['name'],ENT_QUOTES,'UTF-8') ?>" required>
</div>
<div class="field">
<label>
Slug</label>
<input name="slug" value="<?= htmlspecialchars((string)$category['slug'],ENT_QUOTES,'UTF-8') ?>" required>
</div>
</div>
<div class="grid-2">
<div class="field">
<label>
Sort order</label>
<input name="sort_order" type="number" value="<?= (int)($category['sort_order'] ?? 0) ?>">
</div>
<div class="field">
<label>
<input type="checkbox" name="is_active" value="1" <?= (int)$category['is_active']?'checked':'' ?>>
 Active</label>
</div>
</div>
</div>
<footer class="modal-footer">
<button class="button secondary" type="button" data-modal-close>
Cancel</button>
<button class="button" type="submit">
Save category</button>
</footer>
</form>
</div>
</div>

<?php endforeach; ?>
