<?php /** @var array $groups @var bool $probed */
$count = ['bad' => 0, 'warn' => 0];
foreach ($groups as $rows) { foreach ($rows as $r) { if (isset($count[$r[0]])) { $count[$r[0]]++; } } }
$lbl = ['ok' => 'OK', 'warn' => 'Check', 'bad' => 'Fix', 'info' => 'Info'];
?>
<div class="page-title"><h1>System check</h1></div>
<p class="intro">Confirms the server is set up safely. The first table is instant; <strong>Run live security test</strong> also requests sensitive addresses from outside, to prove they are blocked on your hosting.</p>
<?php if ($probed): ?>
  <p class="flash <?= $count['bad'] ? 'err' : ($count['warn'] ? 'warn' : 'ok') ?>" role="status"><?= $count['bad'] ? $count['bad'] . ' item(s) need fixing' : ($count['warn'] ? $count['warn'] . ' item(s) to review' : 'All checks passed') ?>.</p>
<?php endif; ?>
<form method="post" style="margin:0 0 1.2rem"><?= csrf_field() ?><button class="btn" type="submit"><?= $probed ? 'Run again' : 'Run live security test' ?></button></form>
<?php foreach ($groups as $name => $rows): ?>
  <h2><?= e($name) ?></h2>
  <div class="tbl-wrap"><table class="tbl"><tbody>
  <?php foreach ($rows as [$st, $label, $detail]): ?>
    <tr><td style="width:6rem"><span class="badge <?= e($st) ?>"><?= e($lbl[$st] ?? $st) ?></span></td><td><strong><?= e($label) ?></strong></td><td class="muted"><?= e($detail) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endforeach; ?>
<p class="muted small">Tip: run this after every upload/upgrade and after changing hosting settings.</p>
