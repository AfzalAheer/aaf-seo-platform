<section class="panel">
<h2>
<?= $edit?'Edit post':'Create post' ?></h2>

<form method="post" action="/admin/blog/post/save" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="id" value="<?= $edit?(int)$edit['id']:0 ?>">

<label>
Title<input name="title" value="<?= htmlspecialchars((string)($edit['title']??''),ENT_QUOTES,'UTF-8') ?>" required>
</label>
<label>
Slug<input name="slug" value="<?= htmlspecialchars((string)($edit['slug']??''),ENT_QUOTES,'UTF-8') ?>" required>
</label>

<label>
Status<select name="status">
<option value="draft" <?= ($edit['status']??'draft')==='draft'?'selected':'' ?>>
Draft</option>
<option value="published" <?= ($edit['status']??'')==='published'?'selected':'' ?>>
Published</option>
<option value="scheduled" <?= ($edit['status']??'')==='scheduled'?'selected':'' ?>>
Scheduled</option>
</select>
</label>

<label>
Category<select name="category_id">
<option value="">
None</option>
<?php foreach($categories as$c):?><option value="<?= (int)$c['id'] ?>" <?= $edit&& (int)$edit['category_id']===(int)$c['id']?'selected':'' ?>>
<?= htmlspecialchars((string)$c['name'],ENT_QUOTES,'UTF-8') ?></option>
<?php endforeach;?></select>
</label>

<label style="grid-column:1/-1">
Excerpt<input name="excerpt" value="<?= htmlspecialchars((string)($edit['excerpt']??''),ENT_QUOTES,'UTF-8') ?>">
</label>
<div style="grid-column:1/-1">
<label for="blogPostContent">Content</label>
<?php
$editorId = 'blogPostContent';
$editorName = 'content_html';
$editorValue = (string) ($edit['content_html'] ?? '');
$editorUploadPath = '/admin/blog/upload-image';
$csrf = $token;
include __DIR__ . '/partials/rich-text-editor.php';
?>
</div>

<label>
Meta title<input name="meta_title" value="<?= htmlspecialchars((string)($edit['meta_title']??''),ENT_QUOTES,'UTF-8') ?>">
</label>
<label>
Meta description<textarea name="meta_description">
<?= htmlspecialchars((string)($edit['meta_description']??''),ENT_QUOTES,'UTF-8') ?></textarea>
</label>
<label>
Canonical URL<input name="canonical_url" value="<?= htmlspecialchars((string)($edit['canonical_url']??''),ENT_QUOTES,'UTF-8') ?>">
</label>
<label>
Published at<input type="datetime-local" name="published_at" value="<?= htmlspecialchars((string)($edit['published_at']??''),ENT_QUOTES,'UTF-8') ?>">
</label>
<label>
<input type="checkbox" name="noindex" value="1" <?= !empty($edit['noindex'])?'checked':'' ?>>
 Noindex</label>
<button style="grid-column:1/-1">
Save post</button>
</form>

</section>

<section class="panel" style="margin-top:1rem">
<h2>
Posts</h2>
<table>
<thead>
<tr>
<th>
Title</th>
<th>
Status</th>
<th>
Category</th>
<th>
Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($posts as$p):?><tr>
<td>
<?= htmlspecialchars((string)$p['title'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)$p['status'],ENT_QUOTES,'UTF-8') ?></td>
<td>
<?= htmlspecialchars((string)($p['category_name']??''),ENT_QUOTES,'UTF-8') ?></td>
<td>
<a class="btn" href="/admin/blog?edit=<?= (int)$p['id'] ?>">
Edit</a>
<form method="post" action="/admin/blog/post/delete" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<button class="secondary">
Delete</button>
</form>
</td>
</tr>
<?php endforeach;?></tbody>
</table>
</section>

<div class="grid" style="margin-top:1rem">
<section class="panel">
<h2>
Categories</h2>
<form method="post" action="/admin/blog/category/save" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<label>
Name<input name="name" required>
</label>
<label>
Slug<input name="slug" required>
</label>
<button>
Add category</button>
</form>
<ul>
<?php foreach($categories as$c):?><li>
<?= htmlspecialchars((string)$c['name'],ENT_QUOTES,'UTF-8') ?><form method="post" action="/admin/blog/category/delete" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
<button class="secondary">
Delete</button>
</form>
</li>
<?php endforeach;?></ul>
</section>

<section class="panel">
<h2>
Tags</h2>
<form method="post" action="/admin/blog/tag/save" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<label>
Name<input name="name" required>
</label>
<label>
Slug<input name="slug" required>
</label>
<button>
Add tag</button>
</form>
<ul>
<?php foreach($tags as$t):?><li>
<?= htmlspecialchars((string)$t['name'],ENT_QUOTES,'UTF-8') ?><form method="post" action="/admin/blog/tag/delete" class="inline">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
<button class="secondary">
Delete</button>
</form>
</li>
<?php endforeach;?></ul>
</section>
</div>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Editorial workflow</h2>
</header>

    <div class="panel-body">

        <div class="grid-2">

            <div>

                <h3>
Draft to publication</h3>

                <ol>

                    <li>
Create a draft and assign an owner.</li>

                    <li>
Complete structure and factual review.</li>

                    <li>
Review SEO, accessibility, and canonical fields.</li>

                    <li>
Schedule or publish through an approved change.</li>

                </ol>

            </div>

            <div>

                <h3>
Post-publication review</h3>

                <ol>

                    <li>
Verify public rendering and sharing metadata.</li>

                    <li>
Confirm sitemap and internal navigation.</li>

                    <li>
Monitor comments or support impact if enabled.</li>

                    <li>
Record corrections and editorial history.</li>

                </ol>

            </div>

        </div>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Content quality checklist</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Area</th>
<th>
Required result</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
Headings</td>
<td>
Logical hierarchy and meaningful section names</td>
</tr>

                <tr>
<td>
Images</td>
<td>
Appropriate alternative text and optimized dimensions</td>
</tr>

                <tr>
<td>
Links</td>
<td>
Descriptive text and validated destinations</td>
</tr>

                <tr>
<td>
Metadata</td>
<td>
Unique title and description for indexed posts</td>
</tr>

                <tr>
<td>
Canonical URL</td>
<td>
One preferred URL for syndicated or duplicate content</td>
</tr>

            </tbody>

        </table>

    </div>

</section>


<section class="panel" id="community-comments" style="margin-top:1rem">
 <header class="panel-header"><h2>Community comments</h2><p>New comments remain pending until approved.</p></header>
 <?php if (empty($comments)): ?>
  <p>No community comments have been submitted.</p>
 <?php else: ?>
  <div class="table-wrap"><table><thead><tr><th>Visitor</th><th>Page</th><th>Comment</th><th>Status</th><th>Moderation</th></tr></thead><tbody>
  <?php foreach ($comments as $comment): ?>
   <tr>
    <td><strong><?= htmlspecialchars((string)$comment['author_name'],ENT_QUOTES,'UTF-8') ?></strong><br><small><?= htmlspecialchars((string)($comment['author_email']??''),ENT_QUOTES,'UTF-8') ?></small><br><small><?= htmlspecialchars((string)$comment['created_at'],ENT_QUOTES,'UTF-8') ?></small></td>
    <td><?= htmlspecialchars((string)$comment['content_type'],ENT_QUOTES,'UTF-8') ?><br><?= htmlspecialchars((string)$comment['content_key'],ENT_QUOTES,'UTF-8') ?></td>
    <td><?= nl2br(htmlspecialchars((string)$comment['body'],ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'),false) ?></td>
    <td><strong><?= htmlspecialchars((string)$comment['status'],ENT_QUOTES,'UTF-8') ?></strong></td>
    <td>
     <form method="post" action="/admin/blog/comment/status" class="inline">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
      <input type="hidden" name="id" value="<?= (int)$comment['id'] ?>">
      <select name="status" aria-label="Comment status">
       <option value="pending" <?= $comment['status']==='pending'?'selected':'' ?>>Pending</option>
       <option value="approved" <?= $comment['status']==='approved'?'selected':'' ?>>Approve</option>
       <option value="rejected" <?= $comment['status']==='rejected'?'selected':'' ?>>Reject</option>
      </select><button type="submit">Save</button>
     </form>
     <form method="post" action="/admin/blog/comment/delete" class="inline">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
      <input type="hidden" name="id" value="<?= (int)$comment['id'] ?>"><button class="secondary" type="submit">Delete</button>
     </form>
    </td>
   </tr>
  <?php endforeach; ?>
  </tbody></table></div>
 <?php endif; ?>
</section>
