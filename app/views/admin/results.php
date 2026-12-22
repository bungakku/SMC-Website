<?php /** @var array $rows @var string $q @var array $f @var array $opts @var int $pg @var int $pages @var int $total */
$qs = fn(array $o) => '?' . http_build_query(array_filter(['q' => $q] + $f + $o, fn($v) => $v !== '' && $v !== null)); ?>
<div class="page-title"><h1>Exam results <small>(<?= (int) $total ?>)</small></h1>
  <div class="actions"><a class="btn" href="<?= e(url('admin/results/new')) ?>">+ Add result</a> <a class="btn ghost" href="<?= e(url('admin/results/import')) ?>">Import / export</a></div></div>
<form method="get" class="filter-bar">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search roll no or name" aria-label="Search">
  <?php foreach (['class' => 'Class', 'term' => 'Term', 'year' => 'Year'] as $k => $l): ?>
    <select name="<?= $k ?>" aria-label="<?= $l ?>"><option value="">All <?= strtolower($l) ?>es</option><?php foreach ($opts[$k] as $v): ?><option value="<?= e($v) ?>"<?= $f[$k] === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <?php endforeach; ?>
  <button class="btn small" type="submit">Filter</button>
</form>
<?php if (!$rows): ?><p class="empty">No results found.</p><?php else: ?>
<form method="post" action="<?= e(url('admin/results/bulk-delete')) ?>" data-confirm="Delete all selected results?">
<?= csrf_field() ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th><input type="checkbox" data-check-all aria-label="Select all"></th><th>Roll</th><th>Name</th><th>Class</th><th>Term</th><th>Year</th><th>%</th><th>Grade</th><th>Visible</th><th class="r">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" aria-label="Select <?= e($r['student_name']) ?>"></td>
  <td><?= e($r['roll_no']) ?></td><td><?= e($r['student_name']) ?></td><td><?= e($r['class']) ?><?= $r['section'] ? ' ' . e($r['section']) : '' ?></td><td><?= e($r['term']) ?></td><td><?= e($r['year']) ?></td>
  <td><?= e(rtrim(rtrim(number_format((float) $r['percentage'], 2), '0'), '.')) ?></td><td><?= e($r['grade'] !== '' ? $r['grade'] : (($r['outcome'] ?? '') === 'AWAIT' ? lbl('results.awaited') : '')) ?></td><td><?= cell_html(['status', '', 'bool'], $r) ?></td>
  <td class="r actions-cell"><a class="btn small" href="<?= e(url('admin/results/' . $r['id'])) ?>">Edit</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<p><button class="btn small danger" type="submit">Delete selected</button></p>
</form>
<?php if ($pages > 1): ?><nav class="pager-admin"><?php if ($pg > 1): ?><a class="btn small ghost" href="<?= e(url('admin/results') . $qs(['page' => $pg - 1])) ?>">&larr; Prev</a><?php endif; ?> Page <?= $pg ?> of <?= $pages ?> <?php if ($pg < $pages): ?><a class="btn small ghost" href="<?= e(url('admin/results') . $qs(['page' => $pg + 1])) ?>">Next &rarr;</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
