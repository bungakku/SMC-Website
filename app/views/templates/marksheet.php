<?php
/** @var array $r @var array $subs @var array $mx */
$logo = (string) setting('logo', '');
$inst = plain_name((string) setting('res_institute', '')) ?: school_name('');
$tag = (string) setting('res_tagline', '');
$primary = safe_color((string) setting('color_primary', ''), '#2c3b66');
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e(lbl('results.marksheet')) ?> – <?= e($r['student_name']) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/marksheet.css')) ?>">
<style>:root{--c:<?= e($primary) ?>}</style></head>
<body>
<div class="noprint bar"><button type="button" data-print><?= e(lbl('results.print_pdf')) ?></button></div>
<main class="sheet">
  <header class="mh<?= $logo ? '' : ' no-logo' ?>">
    <?php if ($logo): ?><img src="<?= e(media_url($logo)) ?>" alt="" width="96" height="96" decoding="sync" fetchpriority="high"><?php endif; ?>
    <div><h1><?= e($inst) ?></h1><?php if ($tag): ?><p><?= e($tag) ?></p><?php endif; ?></div>
  </header>
  <h2 class="mt"><?= e(lbl('results.marksheet')) ?> &ndash; <?= e(res_period_label($r['term'])) ?>, <?= e($r['year']) ?></h2>
  <table class="info"><tr><th><?= e(lbl('results.name')) ?></th><td><?= e($r['student_name']) ?></td><th><?= e(lbl('results.roll')) ?></th><td><?= e($r['roll_no']) ?></td></tr>
  <tr><th><?= e(lbl('results.class')) ?></th><td><?= e($r['class']) ?></td><th><?= e(lbl('results.section')) ?></th><td><?= e($r['section'] ?: '—') ?></td></tr></table>
<?php $groups = res_group_layouts($subs); if (count($groups) === 1 && $groups[0]['kind'] === 'classic' && !rn_for((string) $r['class'])): ?>
  <table class="marks">
    <thead><tr><th><?= e(setting('res_code_label', 'Code')) ?></th><th class="l"><?= e(lbl('results.subject')) ?></th><th><?= res_hd(lbl('results.internal'), res_head_max('internal') ?: $fmt($mx['internal'])) ?></th><th><?= res_hd(lbl('results.external'), res_head_max('external') ?: $fmt($mx['external'])) ?></th><th><?= res_hd(lbl('results.practical'), res_head_max('practical') ?: $fmt($mx['practical'])) ?></th><th><?= res_hd(lbl('results.total'), res_head_max('total')) ?></th><th><?= e(lbl('results.grade')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($subs as $s): ?>
      <tr><td><?= e($s['code']) ?></td><td class="l"><?= e($s['name']) ?></td><td><?= res_cell($s['internal']) ?></td><td><?= $fmt($s['external']) ?></td><td><?= res_cell($s['practical']) ?></td><td><?= $fmt($s['total']) ?></td><td><?= e($s['grade']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="5" class="l"><?= e(lbl('results.overall')) ?> (<?= $fmt($r['percentage']) ?>%)</td><td><?= $fmt($r['total']) ?> / <?= $fmt($r['max_total']) ?></td><td><?= e($r['grade']) ?></td></tr></tfoot>
  </table>
<?php else: view('partials/result_groups', ['groups' => $groups, 'r' => $r, 'mode' => 'sheet']); endif; ?>
<?php /* bottom of the sheet, in this order: counter-sign area, grading scheme, maximum-mark notes */ ?>
<?php if (setting('res_sign_on', '1') !== '0'): ?>
  <div class="sign"><div><span><?= e(lbl('results.sign_controller')) ?></span></div><div><span><?= e(lbl('results.sign_principal')) ?></span></div></div>
<?php endif; ?>
  <p class="foot grading"><?= implode('<br>', array_map('e', res_legend($groups, rn_for((string) $r['class'])))) ?></p>
<?php if ($mnotes = res_marksheet_notes($groups, $mx)): ?>
  <p class="foot mnotes"><strong><?= e(lbl('results.max_notes')) ?></strong><br><?= implode('<br>', array_map('e', $mnotes)) ?></p>
<?php endif; ?>
</main>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body></html>
