<?php /** @var array $u @var array $stats @var array $recent @var array $warn */ ?>
<div class="page-title"><h1>Welcome, <?= e(explode(' ', (string) $u['name'])[0]) ?></h1></div>
<?php foreach ($warn as $w): ?><p class="flash warn" role="status"><?= e($w) ?></p><?php endforeach; ?>
<div class="stats">
  <?php foreach ($stats as [$label, $n, $href]): ?><a class="stat" href="<?= e(url($href)) ?>"><strong><?= $n ?></strong><span><?= e($label) ?></span></a><?php endforeach; ?>
</div>
<?php if (can('content')): ?>
<h2>Quick actions</h2>
<p class="actions">
  <a class="btn" href="<?= e(url('admin/c/posts/new')) ?>">+ New post</a>
  <a class="btn" href="<?= e(url('admin/c/ticker/new')) ?>">+ Ticker item</a>
  <a class="btn" href="<?= e(url('admin/c/pages/new')) ?>">+ New page</a>
  <a class="btn" href="<?= e(url('admin/c/albums/new')) ?>">+ Photo album</a>
  <a class="btn" href="<?= e(url('admin/c/documents/new')) ?>">+ Upload document</a>
</p>
<?php if ($recent): ?>
<h2>Recently edited posts</h2>
<table class="tbl"><thead><tr><th>Title</th><th>Date</th><th>Status</th></tr></thead><tbody>
<?php foreach ($recent as $r): ?><tr><td><a href="<?= e(url('admin/c/posts/' . $r['id'])) ?>"><?= e($r['title']) ?></a></td><td><?= e(fmt_date($r['publish_at'], 'd M Y, H:i')) ?></td><td><?= cell_html(['status', '', 'status'], $r) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; endif; ?>
<?php if (can('results')): ?><p class="actions"><a class="btn ghost" href="<?= e(url('admin/results/new')) ?>">+ Add exam result</a> <a class="btn ghost" href="<?= e(url('admin/results/import')) ?>">Import results (CSV)</a></p><?php endif; ?>
