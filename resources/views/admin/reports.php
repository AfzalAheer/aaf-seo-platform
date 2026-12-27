<div class="page-header">
    <div><h1>Analytics reports</h1><p>Review privacy-preserving traffic aggregates for a UTC date range of up to 90 days.</p></div>
</div>
<section class="panel">
    <form method="get" action="/admin/reports" class="panel-body grid-2">
        <div class="field"><label for="from">From (UTC)</label><input id="from" type="date" name="from" value="<?= htmlspecialchars($from, ENT_QUOTES, 'UTF-8') ?>" required></div>
        <div class="field"><label for="to">To (UTC)</label><input id="to" type="date" name="to" value="<?= htmlspecialchars($to, ENT_QUOTES, 'UTF-8') ?>" required></div>
        <div><button class="button" type="submit">Run report</button> <a class="button secondary" href="/admin/reports/export?<?= http_build_query(['from' => $from, 'to' => $to]) ?>">Export CSV</a></div>
    </form>
</section>
<section class="grid-2" style="margin-top:16px">
    <article class="panel"><div class="panel-body"><small>Pageviews</small><h2><?= (int)$report['views'] ?></h2></div></article>
    <article class="panel"><div class="panel-body"><small>Unique visitors</small><h2><?= (int)$report['unique_visitors'] ?></h2></div></article>
</section>
<?php foreach (['top_pages' => 'Top pages', 'top_tools' => 'Top tools', 'countries' => 'Countries', 'devices' => 'Devices', 'referrers' => 'Referrers'] as $key => $heading): ?>
<section class="panel" style="margin-top:16px">
    <header class="panel-header"><h2><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h2></header>
    <div class="table-wrap"><table><thead><tr><th>Value</th><th>Events</th></tr></thead><tbody>
    <?php foreach (($report[$key] ?? []) as $row): ?>
        <tr><td><?= htmlspecialchars((string)$row['label'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int)$row['total'] ?></td></tr>
    <?php endforeach; ?>
    <?php if (empty($report[$key])): ?><tr><td colspan="2">No data for this range.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php endforeach; ?>
<section class="panel" style="margin-top:16px"><div class="panel-body"><p>Exports are capped at 10,000 events and exclude visitor hashes, IP addresses, full user agents, and query strings.</p></div></section>
