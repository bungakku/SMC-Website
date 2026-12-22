<?php /** @var array $fields @var array $vals @var array $errors @var array $mn */ ?>
<div class="page-title"><h1>Results settings</h1></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form narrow" novalidate>
  <?= csrf_field() ?>
  <?php $mnF = []; foreach ($fields as $f): if (($f['group'] ?? '') === 'mn') { $mnF[$f['name']] = $f; continue; } ?><?= field_html($f, $vals[$f['name']] ?? '') ?><?php endforeach; ?>
  <h2 id="mn-h">Maximum-mark notes under the grading scheme</h2>
  <p class="muted small">The small note at the bottom of the marksheet, for example <em>Internal: 50 – English, Alt. English</em>. Choose <strong>Print my list</strong> to type your own values; the boxes below are used only then. Up to three lines for each component (use more than one when subjects differ). Leave the <strong>Applicable subjects</strong> box empty for all subjects; separate names with commas.</p>
  <?= field_html($mnF['res_mn_mode'], $vals['res_mn_mode'] ?? 'auto') ?>
<?php foreach (RES_MN_COMPONENTS as $k => $lb): $name = lbl($lb); ?>
  <fieldset class="mn-set">
    <legend><?= e($name) ?></legend>
<?php for ($i = 0; $i < RES_MN_ROWS; $i++): $row = is_array($mn[$k][$i] ?? null) ? $mn[$k][$i] : []; $id = 'mn-' . $k . '-' . $i; ?>
    <div class="mn-row">
      <label class="sr-only" for="<?= e($id) ?>-m"><?= e($name) ?>, line <?= $i + 1 ?>: maximum marks</label><input type="text" id="<?= e($id) ?>-m" name="mn[<?= e($k) ?>][<?= $i ?>][max]" value="<?= e((string) ($row['max'] ?? '')) ?>" maxlength="12" inputmode="decimal" placeholder="Max">
      <label class="sr-only" for="<?= e($id) ?>-s"><?= e($name) ?>, line <?= $i + 1 ?>: applicable subjects</label><input type="text" id="<?= e($id) ?>-s" name="mn[<?= e($k) ?>][<?= $i ?>][sub]" value="<?= e((string) ($row['sub'] ?? '')) ?>" maxlength="240" placeholder="<?= $i === 0 ? 'Applicable subjects (empty = all subjects)' : 'Another maximum – applicable subjects' ?>">
    </div>
<?php endfor; ?>
  </fieldset>
<?php endforeach; ?>
  <?= field_html($mnF['res_mn_filter'], $vals['res_mn_filter'] ?? '0') ?>
  <p class="muted small">Grades follow the NBSE key on the percentage: A1 91–100, A2 81–90, B1 71–80, B2 61–70, C1 51–60, C2 41–50, D 40, E1 31–39, E2 30 and below. The logo and colours come from Site settings.</p>
  <div class="form-actions"><button class="btn" type="submit">Save</button></div>
</form>
