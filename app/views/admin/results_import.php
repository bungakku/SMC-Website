<?php /** @var ?array $report @var ?array $sheet @var array $sheetOld */ ?>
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
<?php if (res_schemes_on() || $sheet): ?>
<?php if ($sheet): ?>
<div class="flash <?= $sheet['skipped'] || $sheet['warnings'] ? 'warn' : 'ok' ?>" role="status">
  <strong>Subject sheet import finished:</strong> <?= (int) $sheet['updated'] ?> updated, <?= (int) $sheet['created'] ?> new students, <?= (int) $sheet['skipped'] ?> skipped.
  <?php if ($sheet['errors']): ?><ul><?php foreach (array_slice($sheet['errors'], 0, 30) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <?php if ($sheet['warnings']): ?><p><strong>Please check:</strong></p><ul><?php foreach (array_slice($sheet['warnings'], 0, 30) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>
<div class="panel">
  <h2>Subject sheet import (one subject, whole class)</h2>
  <p>For two-phase subjects (Classes 8 and 9) and any other subject on a marking scheme. One row per student: <code>Roll No</code>, optional <code>Name</code> (needed only to add a student who has no result yet), then <code>P-I Ext, P-I Int, P-II Ext, P-II Int</code> for a two-phase subject, or <code>Internal, External, Practical</code> otherwise. Type <code>AB</code> in an External cell for an absent student.</p>
  <p><strong>Only filled cells are saved.</strong> An empty cell never replaces a saved mark and is never counted as zero, so you can load Phase I now and Phase II later from the same sheet. A student&rsquo;s other subjects are not touched. Columns named <code>Tot</code>, <code>IN</code>, <code>G.T</code> and <code>Grade</code> are only compared with the calculation (differences are listed) and never saved.</p>
  <form method="post" action="<?= e(url('admin/results/import-sheet')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="grid-2">
      <div class="field"><label for="sh-c">Class *</label><input id="sh-c" name="class" value="<?= e($sheetOld['class']) ?>" required maxlength="40" placeholder="as saved on the results, e.g. 8"></div>
      <div class="field"><label for="sh-s">Subject *</label><input id="sh-s" name="subject" value="<?= e($sheetOld['subject']) ?>" required maxlength="150" placeholder="e.g. English"></div>
      <div class="field"><label for="sh-t">Term *</label><input id="sh-t" name="term" value="<?= e($sheetOld['term']) ?>" required maxlength="60"></div>
      <div class="field"><label for="sh-y">Year *</label><input id="sh-y" name="year" value="<?= e($sheetOld['year']) ?>" required maxlength="20"></div>
      <div class="field"><label for="sh-k">Subject code (optional)</label><input id="sh-k" name="code" value="<?= e($sheetOld['code']) ?>" maxlength="30"></div>
    </div>
    <div class="field"><label for="sh-f">CSV file</label><input id="sh-f" type="file" name="csv" accept=".csv,text/csv" required></div>
    <button class="btn" type="submit">Import subject sheet</button> <a class="btn ghost" href="<?= e(url('admin/results/sheet-template?kind=phased')) ?>">Template: two-phase</a> <a class="btn ghost" href="<?= e(url('admin/results/sheet-template?kind=simple')) ?>">Template: other</a>
  </form>
</div>
<?php endif; ?>
