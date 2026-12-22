<?php /** @var ?array $row @var array $subs @var array $errors @var array $mx */
$r = $row ?? []; $isEdit = !empty($r['id']);
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
$rowHtml = function (array $s = []) use ($fmt, $mx): string {
    return '<tr class="srow"><td><input name="s_code[]" value="' . e($s['code'] ?? '') . '" maxlength="30" aria-label="Code"></td><td><input name="s_name[]" value="' . e($s['name'] ?? '') . '" maxlength="150" aria-label="Subject"></td>'
        . '<td><input name="s_int[]" type="number" step="0.01" min="0" max="' . $mx['internal'] . '" value="' . e(isset($s['internal']) ? $fmt($s['internal']) : '') . '" placeholder="–" data-m="i" aria-label="Internal (empty = none)"></td>'
        . '<td><input name="s_ext[]" type="number" step="0.01" min="0" max="' . $mx['external'] . '" value="' . e(isset($s['external']) ? $fmt($s['external']) : '') . '" data-m="e" aria-label="External"></td>'
        . '<td><input name="s_prac[]" type="number" step="0.01" min="0" max="' . $mx['practical'] . '" value="' . e(isset($s['practical']) ? $fmt($s['practical']) : '') . '" placeholder="–" data-m="p" aria-label="Practical (empty = none)"></td>'
        . '<td class="tot" data-tot>0</td><td><button type="button" class="btn small ghost" data-remove-row aria-label="Remove subject">×</button></td></tr>';
};
?>
<div class="page-title"><h1><?= $isEdit ? 'Edit result' : 'Add result' ?></h1><a class="btn ghost" href="<?= e(url('admin/results')) ?>">&larr; Back</a></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form" data-result-form data-mi="<?= $mx['internal'] ?>" data-me="<?= $mx['external'] ?>" data-mp="<?= $mx['practical'] ?>">
  <?= csrf_field() ?>
  <div class="grid-2">
    <div class="field"><label for="rn">Roll No *</label><input id="rn" name="roll_no" value="<?= e($r['roll_no'] ?? '') ?>" required maxlength="40"></div>
    <div class="field"><label for="sn">Student name *</label><input id="sn" name="student_name" value="<?= e($r['student_name'] ?? '') ?>" required maxlength="150"></div>
    <div class="field"><label for="cl">Class *</label><input id="cl" name="class" value="<?= e($r['class'] ?? '') ?>" required maxlength="40"></div>
    <div class="field"><label for="se">Section</label><input id="se" name="section" value="<?= e($r['section'] ?? '') ?>" maxlength="20"></div>
    <div class="field"><label for="te">Semester / Term / Unit / Monthly *</label><input id="te" name="term" value="<?= e($r['term'] ?? '') ?>" required maxlength="60" placeholder="e.g. Term 1"></div>
    <div class="field"><label for="ye">Year *</label><input id="ye" name="year" value="<?= e($r['year'] ?? '') ?>" required maxlength="20" placeholder="e.g. 2026-2027"></div>
  </div>
  <div class="field field-check"><label><input type="checkbox" name="status" value="1" <?= (!$isEdit && !is_post()) || !empty($r['status']) ? 'checked' : '' ?>> Visible to the public</label></div>
  <h2>Subjects &amp; marks</h2>
  <p class="muted small">Maximum per subject: Internal <?= $fmt($mx['internal']) ?>, External <?= $fmt($mx['external']) ?>, Practical <?= $fmt($mx['practical']) ?>. Marks above the maximum are reduced automatically. Totals and grades are calculated on save.<br><strong>Leave Internal or Practical empty</strong> for a subject that has none (it shows a dash and is not counted in that subject&rsquo;s maximum). Type <strong>0</strong> only when the student really scored zero.</p>
  <div class="tbl-wrap"><table class="tbl marks-edit"><thead><tr><th>Code</th><th>Subject</th><th>Internal</th><th>External</th><th>Practical</th><th>Total</th><th><span class="sr-only">Remove</span></th></tr></thead>
    <tbody data-rows>
      <?php foreach ($subs ?: [[]] as $s) { echo $rowHtml($s); } ?>
    </tbody>
    <tfoot><tr><td colspan="5" class="r"><strong>Overall</strong></td><td colspan="2"><strong data-overall>0</strong> <span class="muted" data-pct></span></td></tr></tfoot></table></div>
  <template data-row-tpl><?= $rowHtml() ?></template>
  <p><button type="button" class="btn small" data-add-row>+ Add subject</button></p>
  <div class="form-actions"><button class="btn" type="submit">Save result</button> <a class="btn ghost" href="<?= e(url('admin/results')) ?>">Cancel</a></div>
</form>
<?php if ($isEdit): ?>
<form method="post" action="<?= e(url('admin/results/' . (int) $r['id'] . '/delete')) ?>" data-confirm="Delete this result?" class="danger-zone"><?= csrf_field() ?><button class="btn small danger">Delete this result</button></form>
<?php endif; ?>
