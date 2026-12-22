<?php /** @var array $schemes @var array $uses @var array $rules @var bool $on @var array $presets */
$sum = function (array $c): string {
    if ($c['kind'] === 'phased') {
        $m = rc_max($c);
        $mn = fn($p) => $c[$p]['min'] === null ? 'none' : rc_f(rc_c($c[$p]['min']));
        return 'P-I ' . rc_f($m['p1_ext']) . ($c['int_on'] ? ' + ' . rc_f($m['p1_int']) : '') . ' · P-II ' . rc_f($m['p2_ext']) . ($c['int_on'] ? ' + ' . rc_f($m['p2_int']) : '') . ' · Pass mark on External: ' . $mn('p1') . ' / ' . $mn('p2') . ' · Total ' . rc_f($m['gt']) . ($c['fail_grade'] !== '' ? ' · fail prints ' . $c['fail_grade'] : '');
    }
    $p = [];
    foreach (rc_components() as $k) {
        if ($c['c'][$k]['on']) {
            $p[] = $c['c'][$k]['label'] . ' ' . rc_f(rc_c($c['c'][$k]['max'])) . ($k === 'external' && !$c['c'][$k]['req'] ? ' (optional)' : '') . ($c['c'][$k]['show'] ? '' : ' (not printed)') . ($c['c'][$k]['min'] !== null ? ', pass ' . rc_f(rc_c($c['c'][$k]['min'])) : '');
        }
    }
    return implode(' + ', $p) . ' = ' . rc_f(rc_max($c)['gt']) . ($c['pass_pct'] !== null ? ' · overall pass ' . rc_f(rc_c($c['pass_pct'])) . '%' : '') . ($c['fail_grade'] !== '' ? ' · fail prints ' . $c['fail_grade'] : '');
};
?>
<div class="page-title"><h1>Marking schemes</h1><div class="actions"><a class="btn ghost" href="<?= e(url('admin/results')) ?>">&larr; Exam results</a></div></div>

<section class="card sw-card" aria-labelledby="sw-h">
  <h2 id="sw-h">Two-phase and subject-specific marking <span class="badge <?= $on ? 'ok' : 'off' ?>"><?= $on ? 'ON' : 'OFF' ?></span></h2>
  <p class="muted"><?php if ($on): ?>The rules below are applied when results are saved: Classes you have set up use their scheme, <strong>every other class keeps the classic marking</strong> (Internal, External, Practical with the maximums from Results settings).<?php else: ?>Every class uses the classic marking, whatever rules exist. Turn this on to use the schemes and rules below.<?php endif; ?> Results already saved are never recalculated when you change anything here.</p>
  <form method="post" action="<?= e(url('admin/results/schemes/switch')) ?>" class="inline-form"><?= csrf_field() ?>
    <input type="hidden" name="on" value="<?= $on ? '0' : '1' ?>">
    <button class="btn <?= $on ? 'ghost' : '' ?>" type="submit"><?= $on ? 'Turn OFF' : 'Turn ON' ?></button>
  </form>
</section>

<?php if (!$schemes): ?>
<section class="card" aria-labelledby="qs-h">
  <h2 id="qs-h">Quick setup for Classes 8 and 9</h2>
  <p>Creates the two-phase scheme (Phase I and II, each External 40 + Internal 10; pass needs 16 or more in each External), the ready-made 80 + 20 and 50 + 50 schemes, and rules for Class 8 and Class 9 (all subjects). Then turns marking schemes ON. Other classes and saved results are not touched. You can change every number afterwards.</p>
  <form method="post" action="<?= e(url('admin/results/schemes/setup')) ?>" data-confirm="Set up marking schemes for Classes 8 and 9 and turn them on? Other classes and saved results are not changed."><?= csrf_field() ?><button class="btn" type="submit">Set up Classes 8 &amp; 9 (two-phase)</button></form>
</section>
<?php endif; ?>

<?php $xiHave = 0; foreach (['xi_70_30', 'xi_50_50', 'xi_80_20'] as $xk) { $xiHave += in_array($presets[$xk]['name'], array_column($schemes, 'name'), true) ? 1 : 0; } if ($xiHave < 3): ?>
<section class="card" aria-labelledby="xi-h">
  <h2 id="xi-h">Classes XI and XII (Science and Arts)</h2>
  <p>Adds three ready-made schemes: External 70 + Practical 30 (pass 21 + 12), External 50 + Practical 50 for IP / ITeS (overall pass 33%) and External 80 + Internal 20 for Arts (overall pass 33%). A subject that does not pass prints <strong>E2</strong>, not “Fail”. These pass marks follow the Nagaland board booklet; check them against your latest circular and edit a scheme if they differ. No rules are added and nothing existing is changed: afterwards add the rules below (class 11, 12 with the subject names for 70 + 30 or 50 + 50; the Arts classes for all subjects).</p>
  <form method="post" action="<?= e(url('admin/results/schemes/setup-xi')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Add Classes XI–XII schemes</button></form>
</section>
<?php endif; ?>

<h2>Schemes</h2>
<?php if ($schemes): ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Name</th><th>Type</th><th>Settings</th><th>Used by</th><th>Status</th><th class="r">Actions</th></tr></thead><tbody>
<?php foreach ($schemes as $s): ?><tr>
  <td><strong><?= e($s['name']) ?></strong></td><td><?= $s['kind'] === 'phased' ? 'Two-phase' : 'Single exam' ?></td><td class="small"><?= e($sum($s['cfg'])) ?></td>
  <td><?= (int) ($uses[$s['id']] ?? 0) ?> subject row(s)</td><td><span class="badge <?= $s['active'] ? 'ok' : 'off' ?>"><?= $s['active'] ? 'Active' : 'Inactive' ?></span></td>
  <td class="r actions-cell"><a class="btn small" href="<?= e(url('admin/results/schemes/' . $s['id'])) ?>">Edit</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php else: ?><p class="empty">No schemes yet.</p><?php endif; ?>
<p class="muted small">Add: <a href="<?= e(url('admin/results/schemes/new?preset=phased')) ?>">Two-phase</a> · <a href="<?= e(url('admin/results/schemes/new?preset=ext_int_80_20')) ?>">External + Internal (80 + 20)</a> · <a href="<?= e(url('admin/results/schemes/new?preset=ext_pra_80_20')) ?>">External + Practical (80 + 20)</a> · <a href="<?= e(url('admin/results/schemes/new?preset=split_50_50')) ?>">External + Practical (50 + 50)</a> · Classes XI–XII: <a href="<?= e(url('admin/results/schemes/new?preset=xi_70_30')) ?>">Science 70 + 30</a>, <a href="<?= e(url('admin/results/schemes/new?preset=xi_50_50')) ?>">IP / ITeS 50 + 50</a>, <a href="<?= e(url('admin/results/schemes/new?preset=xi_80_20')) ?>">Arts 80 + 20</a></p>

<h2>Rules: which class and subject use which scheme</h2>
<p class="muted small">The most specific rule wins: a rule for a subject beats a rule for a whole class. No matching rule = classic marking. A rule always names a class.</p>
<?php if ($rules): ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Rule</th><th class="r">Actions</th></tr></thead><tbody>
<?php foreach ($rules as $r): $sid = (int) $r['scheme_id']; $broken = $sid > 0 && empty($schemes[$sid]); ?><tr>
  <td><?= e(res_rule_label($r, $schemes)) ?><?php if ($broken): ?> <span class="badge bad">scheme missing</span><?php elseif ($sid > 0 && !$schemes[$sid]['active']): ?> <span class="badge off">scheme inactive – rule skipped</span><?php endif; ?></td>
  <td class="r actions-cell"><form method="post" action="<?= e(url('admin/results/schemes/rule/' . (int) $r['id'] . '/delete')) ?>" data-confirm="Remove this rule?"><?= csrf_field() ?><button class="btn small danger" type="submit">Remove</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php else: ?><p class="empty">No rules yet.</p><?php endif; ?>

<?php if ($schemes): ?>
<form method="post" action="<?= e(url('admin/results/schemes/rule')) ?>" class="form card rule-form">
  <?= csrf_field() ?><h3>Add a rule</h3>
  <div class="grid-2">
    <div class="field"><label for="ru-s">Marking scheme</label><select id="ru-s" name="scheme"><option value="0">Classic marking</option><?php foreach ($schemes as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="ru-c">Class *</label><input id="ru-c" name="class" required maxlength="80" placeholder="e.g. 8, 9 or VIII, IX"><small class="help">Separate several classes with commas. 8, VIII and Class 8 mean the same.</small></div>
    <div class="field"><label for="ru-sub">Subject (optional)</label><input id="ru-sub" name="subject" maxlength="160" placeholder="e.g. IT, ITeS"><small class="help">Empty = all subjects of the class. Matches the subject name or code exactly (not case-sensitive). Separate several with commas.</small></div>
    <div class="field"><label for="ru-t">Term (optional)</label><input id="ru-t" name="term" maxlength="60"></div>
    <div class="field"><label for="ru-y">Year / session (optional)</label><input id="ru-y" name="year" maxlength="20" placeholder="e.g. 2026-2027"></div>
  </div>
  <div class="form-actions"><button class="btn" type="submit">Add rule</button></div>
</form>
<?php endif; ?>
