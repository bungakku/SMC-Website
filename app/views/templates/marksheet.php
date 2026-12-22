<?php
/** @var array $r @var array $subs @var array $mx */
$logo = (string) setting('logo', '');
$inst = (string) setting('res_institute', '') ?: (string) setting('site_name', '');
$tag = (string) setting('res_tagline', '');
$primary = safe_color((string) setting('color_primary', ''), '#2c3b66');
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Marksheet – <?= e($r['student_name']) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/marksheet.css')) ?>">
<style>:root{--c:<?= e($primary) ?>}</style></head>
<body>
<div class="noprint bar"><button type="button" data-print>Print / Save as PDF</button></div>
<main class="sheet">
  <header class="mh">
    <?php if ($logo): ?><img src="<?= e(media_url($logo)) ?>" alt="" width="72" height="72"><?php endif; ?>
    <div><h1><?= e($inst) ?></h1><?php if ($tag): ?><p><?= e($tag) ?></p><?php endif; ?></div>
  </header>
  <h2 class="mt">Marksheet &ndash; <?= e(res_period_label($r['term'])) ?>, <?= e($r['year']) ?></h2>
  <table class="info"><tr><th>Name</th><td><?= e($r['student_name']) ?></td><th>Roll No</th><td><?= e($r['roll_no']) ?></td></tr>
  <tr><th>Class</th><td><?= e($r['class']) ?></td><th>Section</th><td><?= e($r['section'] ?: '—') ?></td></tr></table>
  <table class="marks">
    <thead><tr><th><?= e(setting('res_code_label', 'Code')) ?></th><th class="l">Subject</th><th>Internal<br><small>(<?= $fmt($mx['internal']) ?>)</small></th><th>External<br><small>(<?= $fmt($mx['external']) ?>)</small></th><th>Practical<br><small>(<?= $fmt($mx['practical']) ?>)</small></th><th>Total</th><th>Grade</th></tr></thead>
    <tbody>
    <?php foreach ($subs as $s): ?>
      <tr><td><?= e($s['code']) ?></td><td class="l"><?= e($s['name']) ?></td><td><?= $fmt($s['internal']) ?></td><td><?= $fmt($s['external']) ?></td><td><?= $fmt($s['practical']) ?></td><td><?= $fmt($s['total']) ?></td><td><?= e($s['grade']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="5" class="l">Overall (<?= $fmt($r['percentage']) ?>%)</td><td><?= $fmt($r['total']) ?> / <?= $fmt($r['max_total']) ?></td><td><?= e($r['grade']) ?></td></tr></tfoot>
  </table>
  <p class="foot">Grades: A+ ≥ 90 &middot; A ≥ 80 &middot; B+ ≥ 70 &middot; B ≥ 60 &middot; C ≥ 50 &middot; D ≥ 40 &middot; F &lt; 40 (percentage)</p>
</main>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body></html>
