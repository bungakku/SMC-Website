<?php /** @var array $f @var array $opts @var array $tables @var bool $ready @var bool $names @var array $stat */
$q = http_build_query($f + ($names ? ['names' => 1] : []));
?>
<div class="page-title"><h1>Class sheet</h1><div class="actions"><a class="btn ghost" href="<?= e(url('admin/results')) ?>">&larr; Exam results</a><?php if ($ready && $stat['n']): ?> <a class="btn" href="<?= e(url('admin/results/sheet/csv') . '?' . $q) ?>">Download CSV</a> <a class="btn ghost" href="<?= e(url('admin/results/sheet/marks') . '?' . $q) ?>">Marks CSV (for import)</a> <button class="btn ghost" type="button" data-print>Print</button><?php endif; ?></div></div>
<form method="get" class="filter-bar" data-sheet-filter>
  <?php foreach (['class' => 'Class', 'term' => 'Term', 'year' => 'Year'] as $k => $l): ?>
    <select name="<?= $k ?>" aria-label="<?= $l ?>"><option value=""><?= $l ?>…</option><?php foreach ($opts[$k] as $v): ?><option value="<?= e($v) ?>"<?= $f[$k] === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <?php endforeach; ?>
  <select name="subject" aria-label="Subject"><option value="">Subject…</option><?php foreach ($opts['subject'] as $v): ?><option value="<?= e($v) ?>"<?= $f['subject'] === $v ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <label class="chk"><input type="checkbox" name="names" value="1" <?= $names ? 'checked' : '' ?>> Show names</label>
  <button class="btn small" type="submit">Show</button>
</form>
<?php if (!$ready): ?>
  <p class="empty"><?= $f['class'] !== '' && $f['term'] !== '' && $f['year'] !== '' ? 'Choose the subject and press Show.' : 'Choose the class, term and year, press Show, then choose the subject.' ?></p>
<?php elseif (!$stat['n']): ?><p class="empty">No marks found for this subject.</p>
<?php else: ?>
  <p class="muted small"><strong><?= (int) $stat['n'] ?></strong> student(s) · Pass <strong><?= (int) $stat['PASS'] ?></strong> · <span class="rs-fail-t">Fail <strong><?= (int) $stat['FAIL'] ?></strong></span> · Awaited <strong><?= (int) $stat['AWAIT'] ?></strong><?= $stat['none'] ? ' · No pass rule ' . (int) $stat['none'] : '' ?></p>
  <?php foreach ($tables as $tb): $g = $tb['g']; $t = $tb['t']; ?>
    <?php if (count($tables) > 1): ?><h2><?= $g['kind'] === 'phased' ? 'Two-phase marking' : ($g['kind'] === 'simple' ? 'Single-exam marking' : 'Classic marking') ?></h2><?php endif; ?>
    <div class="tbl-wrap" tabindex="0" role="region" aria-label="<?= e($f['subject']) ?>, class <?= e($f['class']) ?>, scrolls sideways on small screens"><table class="tbl sheet-tbl"><caption class="sr-only"><?= e($f['subject']) ?>, class <?= e($f['class']) ?>, <?= e($f['term']) ?> <?= e($f['year']) ?></caption>
      <thead><tr><?php foreach ($t['head'] as $h): ?><th scope="col"><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach ($t['rows'] as $row): ?><tr><?php foreach ($row as $c): $cls = (string) ($c['c'] ?? ''); $blank = str_contains($cls, 'rs-withheld') || str_contains($cls, 'rs-pending'); ?><td class="<?= e(trim('num ' . $cls)) ?>"><?php if ($blank): ?><span aria-hidden="true">–</span><span class="sr-only"><?= e($c['n'] ?? '') ?></span><?php else: ?><?= e($c['t']) ?><?php endif; ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php if ($g['kind'] === 'phased'): ?><p class="muted small">A blank Phase II (–) means it is not counted: its External is below the pass mark or the student was absent, so only Phase I is carried forward and the Remarks say why. “Not entered yet” is shown as awaited and is never treated as zero.</p><?php endif; ?>
  <?php endforeach; ?>
<?php endif; ?>
