<section class="panel">
<h2>
Ad placements (7)</h2>

<?php foreach($zones as$z):$zone=(string)$z['zone']; ?>
<form method="post" action="/admin/ads/placement" class="grid" style="border-top:1px solid #e5e7eb;padding-top:.75rem;margin-top:.75rem">

<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="zone" value="<?= htmlspecialchars($zone,ENT_QUOTES,'UTF-8') ?>">

<strong>
<?= htmlspecialchars($zone,ENT_QUOTES,'UTF-8') ?></strong>

<label>
Name<input name="name" value="<?= htmlspecialchars((string)($z['name']??$zone),ENT_QUOTES,'UTF-8') ?>">
</label>

<label>
Provider<select name="provider">
<option <?= ($z['provider']??'')==='adsense'?'selected':'' ?>>
adsense</option>
<option <?= ($z['provider']??'')==='custom'?'selected':'' ?>>
custom</option>
</select>
</label>

<label>
Device<select name="device_rule">
<option>
all</option>
<option <?= ($z['device_rule']??'')==='desktop'?'selected':'' ?>>
desktop</option>
<option <?= ($z['device_rule']??'')==='mobile'?'selected':'' ?>>
mobile</option>
</select>
</label>

<label>
Role<select name="role_rule">
<option>
all</option>
<option <?= ($z['role_rule']??'')==='guest'?'selected':'' ?>>
guest</option>
<option <?= ($z['role_rule']??'')==='user'?'selected':'' ?>>
user</option>
</select>
</label>

<label>
Ad code<textarea name="code">
<?= htmlspecialchars((string)($z['code']??''),ENT_QUOTES,'UTF-8') ?></textarea>
</label>

<label>
<input type="checkbox" name="is_active" value="1" <?= !empty($z['is_active'])?'checked':'' ?>>
 Active</label>
<button>
Save <?= htmlspecialchars($zone,ENT_QUOTES,'UTF-8') ?></button>

</form>
<?php endforeach;?>
</section>

<section class="panel" style="margin-top:1rem">
<h2>
ads.txt</h2>
<form method="post" action="/admin/ads/ads-txt">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<textarea name="content" style="min-height:12rem">
<?= htmlspecialchars($adsTxt,ENT_QUOTES,'UTF-8') ?></textarea>
<button style="margin-top:.75rem">
Save ads.txt</button>
</form>
</section>

<section class="panel" style="margin-top:1rem">
<h2>
GDPR banner</h2>
<form method="post" action="/admin/ads/gdpr" class="grid">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token,ENT_QUOTES,'UTF-8') ?>">
<label>
<input type="checkbox" name="enabled" value="1" <?= !empty($settings['enabled'])?'checked':'' ?>>
 Enabled</label>
<label>
Message<textarea name="message">
<?= htmlspecialchars((string)($settings['message']??'Please disable your ad blocker to support this site.'),ENT_QUOTES,'UTF-8') ?></textarea>
</label>
<label>
Categories<input name="categories" value="<?= htmlspecialchars((string)($settings['categories']??'essential,analytics,advertising'),ENT_QUOTES,'UTF-8') ?>">
</label>
<button>
Save GDPR settings</button>
</form>
</section>


<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Placement policy</h2>
</header>

    <div class="panel-body">

        <div class="grid-2">

            <div>

                <h3>
Seven placement model</h3>

                <p>
Each placement should have a clear page and device purpose. Avoid stacking too many
                advertisements in a limited viewport or in front of primary actions.</p>

            </div>

            <div>

                <h3>
Targeting review</h3>

                <p>
Device and role rules are only one layer of access control. Consent and regional
                requirements must be enforced independently by the ad and privacy systems.</p>

            </div>

        </div>

    </div>

</section>

<section class="panel" style="margin-top:16px">

    <header class="panel-header">
<h2>
Advertising release checklist</h2>
</header>

    <div class="table-wrap">

        <table>

            <thead>
<tr>
<th>
Check</th>
<th>
Owner</th>
<th>
Required evidence</th>
</tr>
</thead>

            <tbody>

                <tr>
<td>
Consent configured</td>
<td>
Privacy owner</td>
<td>
Banner behavior reviewed</td>
</tr>

                <tr>
<td>
Ads.txt current</td>
<td>
Operations</td>
<td>
Authorized sellers verified</td>
</tr>

                <tr>
<td>
Placement code reviewed</td>
<td>
Engineering</td>
<td>
Script origin and CSP approved</td>
</tr>

                <tr>
<td>
Mobile layout tested</td>
<td>
Design</td>
<td>
Viewport screenshots captured</td>
</tr>

                <tr>
<td>
Revenue account verified</td>
<td>
Business</td>
<td>
Provider and property ownership confirmed</td>
</tr>

            </tbody>

        </table>

    </div>

</section>
