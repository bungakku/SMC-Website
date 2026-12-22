<?php /** @var array $def @var array $rows */
$key = $def['key']; $cols = $def['list']; ?>
<div class="page-title"><h1><?= e($def['plural']) ?></h1><a class="btn" href="<?= e(url('admin/c/' . $key . '/new')) ?>">+ Add <?= e(mb_strtolower($def['label'])) ?></a></div>
<?php if (!empty($def['intro'])): ?><p class="intro"><?= e($def['intro']) ?></p><?php endif; ?>
<?php if ($key === 'posts'): ?><p class="intro home-count-note">The home page shows <strong><?= home_count('events') ?></strong> upcoming events, <strong><?= home_count('news') ?></strong> campus news and <strong><?= home_count('notices') ?></strong> notices.<?php if (can('settings')): ?> <a href="<?= e(url('admin/settings')) ?>#home-page">Change how many</a><?php endif; ?></p><?php endif; ?>
<?php if (!$rows): ?><p class="empty">Nothing here yet. Use “Add” to create the first one.</p><?php else: ?>
<div class="tbl-wrap"><table class="tbl">
<thead><tr><?php foreach ($cols as $c): ?><th><?= e($c[1]) ?></th><?php endforeach; ?><th class="r">Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): $id = (int) $r['id']; ?>
<tr>
  <?php foreach ($cols as $c): ?><td><?= cell_html($c, $r) ?></td><?php endforeach; ?>
  <td class="r actions-cell">
    <?php if (!empty($def['sortable'])): ?>
      <form method="post" action="<?= e(url("admin/c/$key/$id/move/up")) ?>"><?= csrf_field() ?><button class="icon-btn" title="Move up" aria-label="Move up">▲</button></form>
      <form method="post" action="<?= e(url("admin/c/$key/$id/move/down")) ?>"><?= csrf_field() ?><button class="icon-btn" title="Move down" aria-label="Move down">▼</button></form>
    <?php endif; ?>
    <a class="btn small" href="<?= e(url("admin/c/$key/$id")) ?>">Edit</a>
    <form method="post" action="<?= e(url("admin/c/$key/$id/delete")) ?>" data-confirm="Delete this <?= e(mb_strtolower($def['label'])) ?>? This cannot be undone."><?= csrf_field() ?><button class="btn small danger">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
