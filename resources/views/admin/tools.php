
<div class="page-header">


    
<div>


<h1>

Tool catalog
</h1>


<p>

Control availability, maintenance, SEO metadata, and canonical destinations.
</p>


</div>


    
<div class="page-actions">


<button class="button" type="button" data-modal-open="#bulkToolModal">

Bulk actions
</button>


</div>



</div>



<section class="panel">


    
<form class="toolbar" method="get" action="/admin/tools">


        
<div class="search-field">


<label for="toolSearch">

Search tools
</label>


<input id="toolSearch" name="q" type="search" value="<?= htmlspecialchars((string)($query ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Name or slug">


</div>


        
<div>


<label for="toolStatus">

Status
</label>


<select id="toolStatus" name="status">


<option value="">

All statuses
</option>


<option value="active">

Enabled
</option>


<option value="inactive">

Disabled
</option>


</select>


</div>


        
<button class="button" type="submit">

Apply
</button>


        
<a class="button secondary" href="/admin/tools">

Reset
</a>


    
</form>


    
<div class="table-wrap">


        
<table>


            
<thead>


<tr>


<th>


<input type="checkbox" aria-label="Select all tools">


</th>


<th>

Tool
</th>


<th>

Slug
</th>


<th>

Category
</th>


<th>

Status
</th>


<th>

Maintenance
</th>


<th>

Actions
</th>


</tr>


</thead>


            
<tbody>


            <?php foreach (($tools ?? []) as $tool): ?>
                
<tr>


                    
<td>


<input type="checkbox" name="tool_ids[]" value="<?= (int)$tool['id'] ?>">


</td>


                    
<td>


<strong>

<?= htmlspecialchars((string)$tool['name'], ENT_QUOTES, 'UTF-8') ?>
</strong>


</td>


                    
<td>


<code>

<?= htmlspecialchars((string)$tool['slug'], ENT_QUOTES, 'UTF-8') ?>
</code>


</td>


                    
<td>

<?= htmlspecialchars((string)($tool['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
</td>


                    
<td>


<span class="status <?= (int)$tool['is_active'] ? 'active' : 'suspended' ?>">

<?= (int)$tool['is_active'] ? 'Enabled' : 'Disabled' ?>
</span>


</td>


                    
<td>

<?= (int)($tool['maintenance_mode'] ?? 0) ? 'On' : 'Off' ?>
</td>


                    
<td>


<button class="button secondary" type="button" data-modal-open="#tool<?= (int)$tool['id'] ?>">

Configure
</button>


</td>


                
</tr>


            <?php endforeach; ?>

            
<section class="panel" style="margin-top:16px">


                
<header class="panel-header">


<h2>

Operational runbook
</h2>


</header>


                
<div class="panel-body">


                    
<div class="grid-2">


                        
<div>


                            
<h3>

Enabling a tool
</h3>


                            
<ol>


                                
<li>

Confirm database category and public route availability.
</li>


                                
<li>

Set the expected SEO title and description.
</li>


                                
<li>

Disable maintenance mode only after a successful test.
</li>


                                
<li>

Review usage and error logs after release.
</li>


                            
</ol>


                        
</div>


                        
<div>


                            
<h3>

Disabling a tool
</h3>


                            
<ol>


                                
<li>

Check dependent links and navigation.
</li>


                                
<li>

Prefer maintenance mode for temporary planned outages.
</li>


                                
<li>

Disable the catalog entry for long-term removal.
</li>


                                
<li>

Update sitemap and internal references if appropriate.
</li>


                            
</ol>


                        
</div>


                    
</div>


                
</div>


            
</section>



            
<section class="panel" style="margin-top:16px">


                
<header class="panel-header">


<h2>

Tool metadata checklist
</h2>


</header>


                
<div class="table-wrap">


                    
<table>


                        
<thead>


<tr>


<th>

Field
</th>


<th>

Purpose
</th>


<th>

Validation guidance
</th>


</tr>


</thead>


                        
<tbody>


                            
<tr>


<td>

Meta title
</td>


<td>

Search and browser title
</td>


<td>

Unique, concise, and descriptive.
</td>


</tr>


                            
<tr>


<td>

Meta description
</td>


<td>

Search result summary
</td>


<td>

Accurate and not duplicated across unrelated tools.
</td>


</tr>


                            
<tr>


<td>

Canonical URL
</td>


<td>

Preferred public destination
</td>


<td>

Must use an approved host or relative path.
</td>


</tr>


                            
<tr>


<td>

Maintenance mode
</td>


<td>

Temporary unavailable state
</td>


<td>

Use for planned outages and incident response.
</td>


</tr>


                        
</tbody>


                    
</table>


                
</div>


            
</section>


            <?php if (empty($tools)): ?>
<tr>


<td colspan="7">

No tools match the selected filters.
</td>


</tr>

<?php endif; ?>
            
</tbody>


        
</table>


    
</div>


    
<nav class="pagination" aria-label="Tool pagination">


<a href="?page=<?= max(1,(int)($page ?? 1)-1) ?>">

&lsaquo;
</a>


<span class="current">

<?= (int)($page ?? 1) ?>
</span>


<a href="?page=<?= (int)($page ?? 1)+1 ?>">

&rsaquo;
</a>


</nav>



</section>



<section class="grid-2" style="margin-top:16px">


    
<article class="panel">


<header class="panel-header">


<h2>

Catalog controls
</h2>


</header>


<div class="panel-body">


<p>

Enabled tools are exposed to the public tool directory. Maintenance mode prevents normal execution where the tool controller enforces it.
</p>


<ul>


<li>

Confirm category assignment.
</li>


<li>

Review canonical and title fields.
</li>


<li>

Test the public route after publishing.
</li>


</ul>


</div>


</article>


    
<article class="panel">


<header class="panel-header">


<h2>

SEO requirements
</h2>


</header>


<div class="panel-body">


<p>

Keep titles concise and descriptions unique. Canonical URLs should use absolute or approved relative URLs.
</p>


<ul>


<li>

Title: typically 50–60 characters.
</li>


<li>

Description: typically 120–160 characters.
</li>


<li>

Canonical: one primary page destination.
</li>


</ul>


</div>


</article>



</section>



<div class="modal" id="bulkToolModal" role="dialog" aria-modal="true">


<div class="modal-dialog">


<header class="modal-header">


<h2>

Bulk tool actions
</h2>


<button class="icon-button" type="button" data-modal-close>

×
</button>


</header>


<form method="post" action="/admin/tools/bulk">


<input type="hidden" name="_csrf" value="<?= $csrf ?>">


<div class="modal-body">


<div class="field">


<label>

Action
</label>


<select name="action">


<option value="enable">

Enable selected
</option>


<option value="disable">

Disable selected
</option>


</select>


</div>


<p>

Select tools in the table, then submit. This interface is wired to a server-side bulk endpoint.
</p>


</div>


<footer class="modal-footer">


<button class="button secondary" type="button" data-modal-close>

Cancel
</button>


<button class="button" type="submit">

Apply action
</button>


</footer>


</form>


</div>


</div>


<?php foreach (($tools ?? []) as $tool): ?>

<div class="modal" id="tool<?= (int)$tool['id'] ?>" role="dialog" aria-modal="true">


    
<div class="modal-dialog">


        
<header class="modal-header">


<h2>

<?= htmlspecialchars((string)$tool['name'], ENT_QUOTES, 'UTF-8') ?> settings
</h2>


<button class="icon-button" type="button" data-modal-close>

×
</button>


</header>


        
<form method="post" action="/admin/tools/update">


            
<input type="hidden" name="_csrf" value="<?= $csrf ?>">


<input type="hidden" name="id" value="<?= (int)$tool['id'] ?>">


            
<div class="modal-body">


                
<div class="grid-2">


                    
<div class="field">


<label>


<input type="checkbox" name="is_active" value="1" <?= (int)$tool['is_active'] ? 'checked' : '' ?>>

 Enabled
</label>


</div>


                    
<div class="field">


<label>


<input type="checkbox" name="maintenance_mode" value="1" <?= (int)($tool['maintenance_mode'] ?? 0) ? 'checked' : '' ?>>

 Maintenance mode
</label>


</div>


                
</div>


                
<div class="field">


<label>

Meta title
</label>


<input name="meta_title" maxlength="255" value="<?= htmlspecialchars((string)($tool['meta_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">


</div>


                
<div class="field">


<label>

Meta description
</label>


<textarea name="meta_description" maxlength="500">

<?= htmlspecialchars((string)($tool['meta_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
</textarea>


</div>


                
<div class="field">


<label>

Canonical URL
</label>


<input name="canonical_url" maxlength="500" value="<?= htmlspecialchars((string)($tool['canonical_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">


</div>


            
</div>


            
<footer class="modal-footer">


<button class="button secondary" type="button" data-modal-close>

Cancel
</button>


<button class="button" type="submit">

Save settings
</button>


</footer>


        
</form>


    
</div>



</div>


<?php endforeach; ?>
