<?php
/** Result table for a result that uses marking schemes: ONE table for all subjects (res_table_model). @var array $groups @var array $r @var string $mode 'card'|'sheet' */
$sheet = $mode === 'sheet';
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
$gc = fn(string $g) => 'g-' . ($g === 'Awaited' ? 'wait' : strtolower(str_replace('+', 'p', $g)));
$word = fn(string $t) => match ($t) { 'Awaited' => lbl('results.awaited'), 'FAIL' => lbl('results.fail'), 'AB' => lbl('results.ab'), default => $t };
$mxl = function (string $text, bool $multi) use ($sheet): string { return $sheet ? '<br><small>(' . e($text) . ')</small>' : '<small>' . ($multi ? '(' . e($text) . ')' : '/' . e($text)) . '</small>'; };
$th = fn(string $label, string $max = '', bool $num = true, bool $multi = false) => '<th scope="col"' . ($num ? ' class="num"' : ($sheet ? ' class="l"' : '')) . '>' . e($label) . ($max !== '' ? $mxl($max, $multi) : '') . '</th>';
$cell = function (array $c, bool $isGrade, ?string $max = null) use ($gc, $word, $sheet): string {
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
    return '<td class="num' . (str_contains($cls, 'rs-low') ? ' rc-low' : '') . '">' . e($word($c['t'])) . ($max !== null && $c['t'] !== 'AB' ? ' <small class="rc-mx">/' . e($max) . '</small>' : '') . '</td>';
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
$model = res_table_model($groups);
$hasCode = false;
foreach ($model['rows'] as $x) {
    if (trim((string) $x['row']['code']) !== '') {
        $hasCode = true;
    }
}
if ($sheet): ?>
<?php if ($model['wide']): ?>  <div class="mwrap" tabindex="0" role="region" aria-label="<?= e(lbl('results.marksheet')) ?>"><?php endif; ?>
  <table class="marks">
<?php else: ?>
  <div class="table-wrap<?= $model['wide'] ? ' rc-wide' : '' ?>" tabindex="0" role="region" aria-label="<?= e(lbl('results.marksheet')) ?>"><table class="rc-table rc-scheme<?= $hasCode ? ' rc-code' : '' ?>">
<?php endif; ?>
    <thead><tr><?php if ($hasCode): ?><th scope="col"><?= e(setting('res_code_label', 'Code')) ?></th><?php endif; ?><?= $th(lbl('results.subject'), '', false) ?>
<?php foreach ($model['cols'] as $col): ?>
      <?= $th($col['label'], $col['max'], true, $col['multi']) ?>
<?php endforeach; ?>
    </tr></thead>
    <tbody>
<?php foreach ($model['rows'] as $x): $s = $x['row']; ?>
      <tr><?= $hasCode ? '<td>' . e($s['code']) . '</td>' : '' ?><?= $sheet ? '<td class="l">' . e($s['name']) . '</td>' : '<th scope="row">' . e($s['name']) . '</th>' ?><?php foreach ($model['cols'] as $col): ?><?= $cell($x['cells'][$col['key']] ?? ['t' => '', 'c' => 'rs-na'], $col['grade'], $col['cell_max'] ? ($x['max'][$col['key']] ?? null) : null) ?><?php endforeach; ?></tr>
<?php endforeach; ?>
    </tbody>
<?php if ($sheet): ?>
  </table><?= $model['wide'] ? '</div>' : '' ?>

<?php else: ?>
  </table></div>
<?php endif;
$o = (string) $r['outcome'];
$og = (string) $r['grade'];
$ogl = $o === 'AWAIT' ? 'Awaited' : $og;
?>
<?php if (isset($notes['p2'])): ?><p class="<?= $sheet ? 'foot' : 'rc-note' ?>"><?= e(lbl('results.note_phase2')) ?></p><?php endif; ?>
<?php if (isset($notes['await'])): ?><p class="<?= $sheet ? 'foot' : 'rc-note' ?>"><?= e(lbl('results.note_await')) ?></p><?php endif; ?>
<p class="<?= $sheet ? 'ov' : 'rc-pct rc-ov' ?>"><?= e(lbl('results.overall')) ?>: <strong><?= $fmt($r['total']) ?> / <?= $fmt($r['max_total']) ?></strong> &middot; <?= e(lbl('results.percentage')) ?> <strong><?= $fmt($r['percentage']) ?>%</strong><?php if ($ogl !== ''): ?> &middot; <?= e(lbl('results.grade')) ?>: <?= $sheet ? '<strong class="' . ($og === 'FAIL' ? 'fail' : '') . '">' . e($word($ogl)) . '</strong>' : '<span class="grade ' . $gc($ogl) . '">' . e($word($ogl)) . '</span>' ?><?php endif; ?><?php if ($o !== ''): ?> &middot; <?= e(lbl('results.result')) ?> <strong class="<?= $o === 'FAIL' ? 'fail' : '' ?>"><?= e($o === 'PASS' ? lbl('results.pass') : ($o === 'FAIL' ? lbl('results.fail') : lbl('results.awaited'))) ?></strong><?php endif; ?></p>
