<?php /** @var ?array $report */ ?>
<div class="page-title"><h1>Import / export results</h1><a class="btn ghost" href="<?= e(url('admin/results')) ?>">&larr; All results</a></div>
<?php if ($report): ?>
<div class="flash <?= $report['skipped'] ? 'warn' : 'ok' ?>" role="status">
  <strong>Import finished:</strong> <?= (int) $report['added'] ?> added, <?= (int) $report['updated'] ?> updated, <?= (int) $report['skipped'] ?> skipped.
  <?php if ($report['errors']): ?><ul><?php foreach (array_slice($report['errors'], 0, 30) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>
<div class="panel">
  <h2>Import from CSV</h2>
  <p>Columns (in this order): <code>Roll No, Name, Class, Section, Semester/Term/Unit/Monthly, Year</code>, then for each subject: <code>Code, Subject, Internal, External, Practical</code>. A result with the same Roll No + Class + Term + Year is <strong>updated</strong>.</p>
  <p>For a subject that has no Internal or Practical marks, leave that cell <strong>empty</strong> (or write <code>-</code> or <code>NA</code>): it is shown as a dash and left out of that subject's maximum. Write <code>0</code> only for a real zero. External is always counted.</p>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="field"><label for="csv">CSV file</label><input id="csv" type="file" name="csv" accept=".csv,text/csv" required></div>
    <button class="btn" type="submit">Import</button> <a class="btn ghost" href="<?= e(url('admin/results/template')) ?>">Download template</a>
  </form>
</div>
<div class="panel"><h2>Export / backup</h2><p>Download all results in the same CSV layout (can be re-imported).</p><a class="btn" href="<?= e(url('admin/results/export')) ?>">Export all results (CSV)</a></div>
