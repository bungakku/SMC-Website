<?php /** @var ?array $row @var array $cfg @var bool $active @var array $errors @var int $uses @var array $presets */
$isEdit = $row !== null; $kind = $cfg['kind'];
$n = fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
$pv = fn(string $k, string $f) => $_POST[$k . '_' . $f] ?? $n($kind === 'phased' ? ($cfg[$k][$f] ?? null) : null);
?>
<div class="page-title"><h1><?= $isEdit ? 'Edit marking scheme' : 'Add marking scheme' ?></h1><a class="btn ghost" href="<?= e(url('admin/results/schemes')) ?>">&larr; Back</a></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($isEdit && $uses): ?><p class="flash warn">Saved results using this scheme (<?= (int) $uses ?> subject row(s)) keep the settings they were saved with. To apply new settings to a result, open it and choose “Automatic” for the subject, then save.</p><?php endif; ?>
<form method="post" class="form form-scheme" data-scheme-form>
  <?= csrf_field() ?>
  <div class="field"><label for="sc-n">Name *</label><input id="sc-n" name="name" required maxlength="80" value="<?= e($cfg['name'] ?? '') ?>"></div>
  <?php if (!$isEdit): ?>
  <fieldset class="field"><legend>Type</legend>
    <label><input type="radio" name="kind" value="phased" <?= $kind === 'phased' ? 'checked' : '' ?>> Two-phase (Phase I and Phase II, each with External and Internal)</label><br>
    <label><input type="radio" name="kind" value="simple" <?= $kind === 'simple' ? 'checked' : '' ?>> Single exam (External, Practical and/or Internal, for example 80 + 20 or 50 + 50)</label>
  </fieldset>
  <?php else: ?><p class="muted">Type: <strong><?= $kind === 'phased' ? 'Two-phase' : 'Single exam' ?></strong> (cannot be changed; add a new scheme instead).</p><?php endif; ?>

  <div data-set="phased" <?= $kind === 'phased' ? '' : 'hidden' ?>>
    <h2>Phases</h2>
    <p class="muted small">The pass mark applies to the <strong>External</strong> marks of each phase (Internal marks are not used for pass or fail). A student below the pass mark in either phase fails whatever the Internal marks or the total. Phase II marks are counted only when its External reaches the pass mark; otherwise Phase II stays blank in the final report and only Phase I is carried forward. Leave a pass mark empty for no pass rule on that phase.</p>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Phase</th><th>External max</th><th>Internal max</th><th>Pass mark (External)</th></tr></thead><tbody>
    <?php foreach (['p1' => 'Phase I', 'p2' => 'Phase II'] as $k => $l): ?><tr><th scope="row"><?= $l ?></th>
      <td><input type="number" step="0.01" min="0.01" max="1000" name="<?= $k ?>_ext" value="<?= e($pv($k, 'ext')) ?>" aria-label="<?= $l ?> External maximum"></td>
      <td><input type="number" step="0.01" min="0" max="1000" name="<?= $k ?>_int" value="<?= e($pv($k, 'int')) ?>" aria-label="<?= $l ?> Internal maximum"></td>
      <td><input type="number" step="0.01" min="0" max="1000" name="<?= $k ?>_min" value="<?= e($pv($k, 'min')) ?>" aria-label="<?= $l ?> pass mark"></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="field field-check"><label><input type="checkbox" name="int_on" value="1" <?= (isset($_POST['kind']) ? !empty($_POST['int_on']) : ($cfg['int_on'] ?? true)) ? 'checked' : '' ?>> The subject has Internal marks</label></div>
    <p class="muted small">The final report shows: P-I and P-II (External), Tot = their sum, IN = Internal marks of the counted phases, G.T = Tot + IN, and the grade from G.T. Only a missing <strong>External</strong> mark keeps a subject “Awaited”. An Internal mark that is left empty is a dash: it is not counted and not part of the maximum (a typed 0 is counted).</p>
  </div>

  <div data-set="simple" <?= $kind === 'simple' ? '' : 'hidden' ?>>
    <h2>Components</h2>
    <p class="muted small">Switch on the parts this exam has. A switched-off part is not shown and not counted. Only the <strong>External</strong> part can be compulsory (the result stays “Awaited” until it is entered). <strong>Internal</strong> and <strong>Practical</strong> are counted when they are entered; left empty they are a dash, are not part of the maximum and never make a result “Awaited” (a typed 0 is counted). “Print” shows or hides the column on the public result and marksheet (the marks still count).</p>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>On</th><th>Part</th><th>Label</th><th>Maximum</th><th>Must be entered</th><th>Print</th><th>Pass mark (optional)</th></tr></thead><tbody>
    <?php foreach (rc_components() as $k): $c = $cfg['c'][$k] ?? ['on' => false, 'label' => ucfirst($k), 'max' => 0, 'req' => true, 'show' => true, 'min' => null]; $p = fn($f) => $_POST["c_{$k}_$f"] ?? null; $posted = isset($_POST['kind']); ?><tr>
      <td><input type="checkbox" name="c_<?= $k ?>_on" value="1" <?= ($posted ? $p('on') : $c['on']) ? 'checked' : '' ?> aria-label="<?= ucfirst($k) ?> on"></td>
      <th scope="row"><?= ucfirst($k) ?></th>
      <td><input name="c_<?= $k ?>_label" maxlength="40" value="<?= e($p('label') ?? $c['label']) ?>" aria-label="<?= ucfirst($k) ?> label"></td>
      <td><input type="number" step="0.01" min="0" max="1000" name="c_<?= $k ?>_max" value="<?= e($p('max') ?? $n($c['max'] ?: null)) ?>" aria-label="<?= ucfirst($k) ?> maximum"></td>
      <td><?php if ($k === 'external'): ?><input type="checkbox" name="c_<?= $k ?>_req" value="1" <?= ($posted ? $p('req') : $c['req']) ? 'checked' : '' ?> aria-label="External compulsory"><?php else: ?><span class="muted small">when entered</span><?php endif; ?></td>
      <td><input type="checkbox" name="c_<?= $k ?>_show" value="1" <?= ($posted ? $p('show') : $c['show']) ? 'checked' : '' ?> aria-label="<?= ucfirst($k) ?> printed"></td>
      <td><input type="number" step="0.01" min="0" max="1000" name="c_<?= $k ?>_min" value="<?= e($p('min') ?? $n($c['min'])) ?>" aria-label="<?= ucfirst($k) ?> pass mark"></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="field"><label for="sc-pp">Overall pass mark, % of the subject total (optional)</label><input id="sc-pp" type="number" step="0.01" min="0" max="100" name="pass_pct" value="<?= e($_POST['pass_pct'] ?? $n($cfg['pass_pct'] ?? null)) ?>"><small class="help">Leave both this and the pass marks empty and the subject has no pass/fail rule (it is only graded). Nothing is assumed for you.</small></div>
  </div>

  <div class="field"><label for="sc-fg">When a subject does not meet the pass rule, print</label><select id="sc-fg" name="fail_grade">
    <?php $fgv = (string) ($_POST['fail_grade'] ?? ($cfg['fail_grade'] ?? '')); ?>
    <option value="" <?= $fgv === '' ? 'selected' : '' ?>>FAIL</option>
    <option value="E2" <?= $fgv === 'E2' ? 'selected' : '' ?>>E2 (Nagaland board: no “Fail” for a subject)</option>
    <option value="E1" <?= $fgv === 'E1' ? 'selected' : '' ?>>E1</option>
  </select><small class="help">Only the printed word changes. The pass rule itself is set above.</small></div>

  <div class="field field-check"><label><input type="checkbox" name="active" value="1" <?= $active ? 'checked' : '' ?>> Active (inactive schemes are ignored by the rules)</label></div>
  <p class="muted small">Grades come from the total out of the subject maximum on the fixed scale: A1 91 and above, A2 81, B1 71, B2 61, C1 51, C2 41, D 40, E1 31, E2 below 31. A subject that does not meet the pass rule shows the grade chosen above (FAIL by default).</p>
  <div class="form-actions"><button class="btn" type="submit">Save scheme</button> <a class="btn ghost" href="<?= e(url('admin/results/schemes')) ?>">Cancel</a></div>
</form>
<?php if ($isEdit): ?>
<form method="post" action="<?= e(url('admin/results/schemes/' . (int) $row['id'] . '/delete')) ?>" data-confirm="Delete this scheme and its rules? Saved results keep their marks and totals." class="danger-zone"><?= csrf_field() ?><button class="btn small danger">Delete this scheme</button></form>
<?php endif; ?>
