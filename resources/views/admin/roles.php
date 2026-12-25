
<div class="page-header">


    
<div>


<h1>

Roles & permissions
</h1>


<p>

Manage role definitions and administrative policy assignments.
</p>


</div>


    
<div class="page-actions">


<button class="button" type="button" data-modal-open="#roleModal">

Create role
</button>


</div>



</div>



<section class="panel">


    
<form class="toolbar" method="get" action="/admin/roles">


        
<div class="search-field">


<label for="roleSearch">

Search roles
</label>


<input id="roleSearch" name="q" type="search" value="<?= htmlspecialchars((string)($query ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Role name or slug">


</div>


        
<button class="button" type="submit">

Search
</button>


        
<a class="button secondary" href="/admin/roles">

Reset
</a>


    
</form>


    
<div class="table-wrap">


        
<table>


            
<thead>


<tr>


<th>

Role
</th>


<th>

Slug
</th>


<th>

Users
</th>


<th>

Permissions
</th>


<th>

Updated
</th>


<th>

Actions
</th>


</tr>


</thead>


            
<tbody>


            <?php foreach (($roles ?? []) as $role): ?>
                
<tr>


                    
<td>


<strong>

<?= htmlspecialchars((string)$role['name'], ENT_QUOTES, 'UTF-8') ?>
</strong>


</td>


                    
<td>


<code>

<?= htmlspecialchars((string)$role['slug'], ENT_QUOTES, 'UTF-8') ?>
</code>


</td>


                    
<td>

<?= number_format((int)($role['user_count'] ?? 0)) ?>
</td>


                    
<td>

<?= htmlspecialchars((string)($role['permission_count'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
</td>


                    
<td>

<?= htmlspecialchars((string)($role['updated_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
</td>


                    
<td>


<button class="button secondary" type="button" data-modal-open="#editRole<?= (int)$role['id'] ?>">

Edit
</button>


</td>


                
</tr>


            <?php endforeach; ?>

            
<section class="panel" style="margin-top:16px">


                
<header class="panel-header">


<h2>

Role change review
</h2>


</header>


                
<div class="panel-body">


                    
<p>

Before activating a role change, document the business owner, expected
                    permissions, affected accounts, rollback procedure, and audit reference.
</p>


                    
<div class="grid-2">


                        
<div>


                            
<h3>

Change approval
</h3>


                            
<p>

High-risk role grants should require independent review and a time-limited
                            approval record in the organization's change management process.
</p>


                        
</div>


                        
<div>


                            
<h3>

Recurring review
</h3>


                            
<p>

Compare role assignments with active staff and remove permissions that are
                            no longer required. Investigate unexpected privilege additions.
</p>


                        
</div>


                    
</div>


                
</div>


            
</section>



            
<section class="panel" style="margin-top:16px">


                
<header class="panel-header">


<h2>

Built-in role considerations
</h2>


</header>


                
<div class="table-wrap">


                    
<table>


                        
<thead>


<tr>


<th>

Role
</th>


<th>

Typical use
</th>


<th>

Review note
</th>


</tr>


</thead>


                        
<tbody>


                            
<tr>


<td>

Super Admin
</td>


<td>

Platform ownership
</td>


<td>

Restrict to the smallest possible account set.
</td>


</tr>


                            
<tr>


<td>

Administrator
</td>


<td>

Day-to-day operations
</td>


<td>

Exclude irreversible account or database actions as appropriate.
</td>


</tr>


                            
<tr>


<td>

User
</td>


<td>

Standard platform access
</td>


<td>

Review feature entitlements independently.
</td>


</tr>


                        
</tbody>


                    
</table>


                
</div>


            
</section>



            
<section class="panel" style="margin-top:16px">


                
<header class="panel-header">


<h2>

Role administration checklist
</h2>


</header>


                
<div class="panel-body">


                    
<ol>


                        
<li>

Confirm the role's required responsibilities and named owner.
</li>


                        
<li>

Attach only permissions required for those responsibilities.
</li>


                        
<li>

Test the role with a non-production or supervised account.
</li>


                        
<li>

Review active user assignments and remove stale memberships.
</li>


                        
<li>

Record the change and review it in the audit trail.
</li>


                    
</ol>


                
</div>


            
</section>


            <?php if (empty($roles)): ?>
                
<tr>


<td colspan="6">

No roles match this view.
</td>


</tr>


            <?php endif; ?>
            
</tbody>


        
</table>


    
</div>


    
<nav class="pagination" aria-label="Roles pagination">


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

Role policy guidance
</h2>


</header>


        
<div class="panel-body">


            
<p>

Roles group permissions for efficient least-privilege administration.
</p>


            
<ul>


                
<li>

Reserve 
<strong>

Super Admin
</strong>

 for platform owners.
</li>


                
<li>

Review user assignments after role changes.
</li>


                
<li>

Use descriptive slugs and avoid deleting active roles.
</li>


                
<li>

Audit role privilege changes regularly.
</li>


            
</ul>


        
</div>


    
</article>


    
<article class="panel">


        
<header class="panel-header">


<h2>

Permission coverage
</h2>


</header>


        
<div class="panel-body">


            <?php foreach (($permissions ?? []) as $permission): ?>
                
<div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding:8px 0">


                    
<code>

<?= htmlspecialchars((string)$permission['slug'], ENT_QUOTES, 'UTF-8') ?>
</code>


                    
<span class="status active">

Available
</span>


                
</div>


            <?php endforeach; ?>
            <?php if (empty($permissions)): ?>
<p>

No permission records were found.
</p>

<?php endif; ?>
        
</div>


    
</article>



</section>



<div class="modal" id="roleModal" role="dialog" aria-modal="true" aria-labelledby="roleTitle">


    
<div class="modal-dialog">


        
<header class="modal-header">


<h2 id="roleTitle">

Create role
</h2>


<button class="icon-button" type="button" data-modal-close>

×
</button>


</header>


        
<form method="post" action="/admin/roles/save">


            
<input type="hidden" name="_csrf" value="<?= $csrf ?>">


            
<div class="modal-body">


                
<div class="grid-2">


                    
<div class="field">


<label for="roleName">

Display name
</label>


<input id="roleName" name="name" maxlength="100" required>


</div>


                    
<div class="field">


<label for="roleSlug">

Slug
</label>


<input id="roleSlug" name="slug" pattern="[a-z0-9-]+" maxlength="100" required>


</div>


                
</div>


                
<div class="field">


<label for="roleDescription">

Description
</label>


<textarea id="roleDescription" name="description" maxlength="1000">


</textarea>


</div>


                
<fieldset>


                    
<legend>

Permissions
</legend>


                    <?php foreach (($permissions ?? []) as $permission): ?>
                        
<label>


<input type="checkbox" name="permissions[]" value="<?= (int)$permission['id'] ?>">

 <?= htmlspecialchars((string)$permission['name'], ENT_QUOTES, 'UTF-8') ?>
</label>


                    <?php endforeach; ?>
                
</fieldset>


            
</div>


            
<footer class="modal-footer">


<button class="button secondary" type="button" data-modal-close>

Cancel
</button>


<button class="button" type="submit">

Create role
</button>


</footer>


        
</form>


    
</div>



</div>


<?php foreach (($roles ?? []) as $role): ?>

<div class="modal" id="editRole<?= (int)$role['id'] ?>" role="dialog" aria-modal="true">


    
<div class="modal-dialog">


        
<header class="modal-header">


<h2>

Edit role
</h2>


<button class="icon-button" type="button" data-modal-close>

×
</button>


</header>


        
<form method="post" action="/admin/roles/save">


            
<input type="hidden" name="_csrf" value="<?= $csrf ?>">


<input type="hidden" name="id" value="<?= (int)$role['id'] ?>">


            
<div class="modal-body">


                
<div class="field">


<label>

Name
</label>


<input name="name" value="<?= htmlspecialchars((string)$role['name'], ENT_QUOTES, 'UTF-8') ?>" required>


</div>


                
<div class="field">


<label>

Slug
</label>


<input name="slug" value="<?= htmlspecialchars((string)$role['slug'], ENT_QUOTES, 'UTF-8') ?>" required>

<div class="field">
<label>Description</label>
<textarea name="description" maxlength="1000"><?= htmlspecialchars((string)($role['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
</div>

<fieldset>
<legend>Permissions</legend>
<?php foreach (($permissions ?? []) as $permission): ?>
<label>
<input type="checkbox" name="permissions[]" value="<?= (int)$permission['id'] ?>" <?= in_array((int)$permission['id'], $rolePermissionMap[(int)$role['id']] ?? [], true) ? 'checked' : '' ?>>
<?= htmlspecialchars((string)$permission['name'], ENT_QUOTES, 'UTF-8') ?> <code><?= htmlspecialchars((string)$permission['slug'], ENT_QUOTES, 'UTF-8') ?></code>
</label>
<?php endforeach; ?>
</fieldset>


</div>


            
</div>


            
<footer class="modal-footer">


<button class="button secondary" type="button" data-modal-close>

Cancel
</button>


<button class="button" type="submit">

Save role
</button>


</footer>


        
</form>


    
</div>



</div>


<?php endforeach; ?>
