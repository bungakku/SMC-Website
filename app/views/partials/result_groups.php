<?php
/** Result tables for a result that uses marking schemes: one table per layout. @var array $groups @var array $r @var string $mode 'card'|'sheet' */
$sheet = $mode === 'sheet';
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
$gc = fn(string $g) => 'g-' . ($g === 'Awaited' ? 'wait' : strtolower(str_replace('+', 'p', $g)));
$word = fn(string $t) => match ($t) { 'Awaited' => lbl('results.awaited'), 'FAIL' => lbl('results.fail'), 'AB' => lbl('results.ab'), default => $t };
$mxl = function (string $text) use ($sheet): string { return $sheet ? '<br><small>(' . e($text) . ')</small>' : '<small>/' . e($text) . '</small>'; };
$th = fn(string $label, string $max = '', bool $num = true) => '<th scope="col"' . ($num ? ' class="num"' : ($sheet ? ' class="l"' : '')) . '>' . e($label) . ($max !== '' ? $mxl($max) : '') . '</th>';
$cell = function (array $c, bool $isGrade) use ($gc, $word, $sheet): string {
    $cls = (string) $c['c'];
    if (str_contains($cls, 'rs-na')) {
        return '<td class="num">' . res_cell(null) . '</td>';
    }
    if (str_contains($cls, 'rs-withheld')) {
        return '<td class="num rc-blank"><span aria-hidden="true">–</span><span class="sr-only">' . e(lbl('results.not_counted')) . '</span></td>';
    }
    if (str_contains($cls, 'rs-pending')) {
        return '<td class="num rc-blank"><span aria-hidden="true">…</span><span class="sr-only">' . e(lbl('results.not_entered')) . '</span></td>';
    }
    if ($isGrade) {
        return '<td class="num">' . ($sheet ? '<span class="' . ($c['t'] === 'FAIL' ? 'fail' : '') . '">' . e($word($c['t'])) . '</span>' : '<span class="grade ' . $gc((string) $c['t']) . '">' . e($word($c['t'])) . '</span>') . '</td>';
    }
    return '<td class="num' . (str_contains($cls, 'rs-low') ? ' rc-low' : '') . '">' . e($word($c['t'])) . '</td>';
};
$notes = [];
foreach ($groups as $g) {
    foreach ($g['rows'] as $x) {
        if ($x['view'] && ($x['view']['calc']['outcome'] ?? '') === 'AWAIT') {
            $notes['await'] = true;
        }
    }
    if ($g['kind'] === 'phased') {
        foreach ($g['rows'] as $x) {
            if ($x['view'] && !$x['view']['calc']['p2_counted'] && ($x['view']['calc']['s2'] === RC_ST_BELOW || $x['view']['calc']['s2'] === RC_ST_ABSENT)) {
                $notes['p2'] = true;
            }
        }
    }
}
foreach ($groups as $g):
    $cfg = $g['cfg'];
    $hasCode = false;
    foreach ($g['rows'] as $x) {
        if (trim((string) $x['row']['code']) !== '') {
            $hasCode = true;
        }
    }
    if ($sheet): ?>
  <table class="marks">
<?php else: ?>
  <div class="table-wrap"><table class="rc-table rc-scheme">
<?php endif; ?>
    <thead><tr><?php if ($hasCode): ?><th scope="col"><?= e(setting('res_code_label', 'Code')) ?></th><?php endif; ?><?= $th(lbl('results.subject'), '', false) ?>
<?php if ($g['kind'] === 'phased'): $m = rc_max($cfg); ?>
      <?= $th(lbl('results.p1'), rc_f($m['p1_ext'])) ?><?= $th(lbl('results.p2'), rc_f($m['p2_ext'])) ?><?= $th(lbl('results.tot'), rc_f($m['tot'])) ?><?php if ($cfg['int_on']): ?><?= $th(lbl('results.in'), rc_f($m['in'])) ?><?php endif; ?><?= $th(lbl('results.gt'), rc_f($m['gt'])) ?>
<?php elseif ($g['kind'] === 'simple'): foreach (res_simple_cols($cfg) as $col): ?>
      <?= $th($col['label'], rc_f($col['max'])) ?>
<?php endforeach; ?>
      <?= $th(lbl('results.total')) ?>
<?php else: $mx = res_max(); ?>
      <?= $th(lbl('results.internal'), $fmt($mx['internal'])) ?><?= $th(lbl('results.external'), $fmt($mx['external'])) ?><?= $th(lbl('results.practical'), $fmt($mx['practical'])) ?><?= $th(lbl('results.total')) ?>
<?php endif; ?>
      <?= $th(lbl('results.grade')) ?></tr></thead>
    <tbody>
<?php foreach ($g['rows'] as $x): $s = $x['row']; $cells = res_row_cells($g['kind'], $cfg, $s, $x['view']); $last = count($cells) - 1; ?>
      <tr><?= $hasCode ? '<td>' . e($s['code']) . '</td>' : '' ?><?= $sheet ? '<td class="l">' . e($s['name']) . '</td>' : '<th scope="row">' . e($s['name']) . '</th>' ?><?php foreach ($cells as $i => $c): ?><?= $cell($c, $i === $last) ?><?php endforeach; ?></tr>
<?php endforeach; ?>
    </tbody>
<?php if ($sheet): ?>
  </table>
<?php else: ?>
  </table></div>
<?php endif; endforeach;
$o = (string) $r['outcome'];
$og = (string) $r['grade'];
$ogl = $o === 'AWAIT' ? 'Awaited' : $og;
?>
<?php if (isset($notes['p2'])): ?><p class="<?= $sheet ? 'foot' : 'rc-note' ?>"><?= e(lbl('results.note_phase2')) ?></p><?php endif; ?>
<?php if (isset($notes['await'])): ?><p class="<?= $sheet ? 'foot' : 'rc-note' ?>"><?= e(lbl('results.note_await')) ?></p><?php endif; ?>
<p class="<?= $sheet ? 'ov' : 'rc-pct rc-ov' ?>"><?= e(lbl('results.overall')) ?>: <strong><?= $fmt($r['total']) ?> / <?= $fmt($r['max_total']) ?></strong> &middot; <?= e(lbl('results.percentage')) ?> <strong><?= $fmt($r['percentage']) ?>%</strong><?php if ($ogl !== ''): ?> &middot; <?= e(lbl('results.grade')) ?>: <?= $sheet ? '<strong class="' . ($og === 'FAIL' ? 'fail' : '') . '">' . e($word($ogl)) . '</strong>' : '<span class="grade ' . $gc($ogl) . '">' . e($word($ogl)) . '</span>' ?><?php endif; ?><?php if ($o !== ''): ?> &middot; <?= e(lbl('results.result')) ?> <strong class="<?= $o === 'FAIL' ? 'fail' : '' ?>"><?= e($o === 'PASS' ? lbl('results.pass') : ($o === 'FAIL' ? lbl('results.fail') : lbl('results.awaited'))) ?></strong><?php endif; ?></p>
