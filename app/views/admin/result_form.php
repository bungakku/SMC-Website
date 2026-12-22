<?php /** @var ?array $row @var array $subs @var array $errors @var array $mx @var array $rcjs */
$r = $row ?? []; $isEdit = !empty($r['id']);
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
$rowHtml = function (array $s = []) use ($fmt, $mx): string {
    return '<tr class="srow"><td><input name="s_code[]" value="' . e($s['code'] ?? '') . '" maxlength="30" aria-label="Code"></td><td><input name="s_name[]" value="' . e($s['name'] ?? '') . '" maxlength="150" aria-label="Subject"></td>'
        . '<td><input name="s_int[]" type="number" step="0.01" min="0" max="' . $mx['internal'] . '" value="' . e(isset($s['internal']) ? $fmt($s['internal']) : '') . '" placeholder="–" data-m="i" aria-label="Internal (empty = none)"></td>'
        . '<td><input name="s_ext[]" type="number" step="0.01" min="0" max="' . $mx['external'] . '" value="' . e(isset($s['external']) ? $fmt($s['external']) : '') . '" data-m="e" aria-label="External"></td>'
        . '<td><input name="s_prac[]" type="number" step="0.01" min="0" max="' . $mx['practical'] . '" value="' . e(isset($s['practical']) ? $fmt($s['practical']) : '') . '" placeholder="–" data-m="p" aria-label="Practical (empty = none)"></td>'
        . '<td class="tot" data-tot>0</td><td><button type="button" class="btn small ghost" data-remove-row aria-label="Remove subject">×</button></td></tr>';
};
// Marking schemes: the richer form is used only while schemes are switched on or the result already has a scheme row.
$enh = !empty($rcjs['on']) || (bool) array_filter($subs, fn($s) => !empty($s['cfg']));
$rowEnh = function (array $s = []) use ($fmt, $rcjs): string {
    $isDb = isset($s['id']);
    $rsid = $isDb ? (int) $s['id'] : (int) ($s['rs_id'] ?? 0);
    $cfg = res_cfg($s['cfg'] ?? null);
    $sel = (string) ($s['scheme'] ?? ($rsid > 0 ? 'keep' : 'auto'));
    $val = function (string $k) use ($s, $isDb, $cfg, $fmt): string {
        $v = $s[$k] ?? null;
        if ($isDb) {
            if ($cfg && $cfg['kind'] === 'phased' && in_array($k, ['internal', 'external', 'practical'], true)) {
                return '';
            }
            $ab = (int) ($s['absent'] ?? 0);
            if ($v === null && $ab && ((in_array($k, ['p1_ext', 'external'], true) && ($ab & 1)) || ($k === 'p2_ext' && ($ab & 2)))) {
                return 'AB';
            }
            return $v === null ? '' : $fmt($v);
        }
        return $v === null ? '' : (string) $v;
    };
    $o = '<option value="auto"' . ($sel === 'auto' ? ' selected' : '') . '>Automatic (by class and subject)</option>';
    if ($rsid > 0) {
        $o = '<option value="keep"' . ($sel === 'keep' ? ' selected' : '') . '>Keep as saved (' . e($cfg ? $cfg['name'] : 'Classic') . ')</option>' . $o;
    }
    $o .= '<option value="0"' . ($sel === '0' ? ' selected' : '') . '>Classic (Internal, External, Practical)</option>';
    foreach ($rcjs['schemes'] as $id => $sc) {
        $o .= '<option value="' . (int) $id . '"' . ($sel === (string) $id ? ' selected' : '') . '>' . e($sc['name']) . '</option>';
    }
    $in = fn(string $name, string $k, string $l, string $slot) => '<label class="mk-l"><span data-l="' . $slot . '">' . e($l) . '</span><input name="' . $name . '[]" type="text" inputmode="decimal" autocomplete="off" value="' . e($val($k)) . '" data-m="' . $slot . '"></label>';
    return '<tr class="srow"' . ($cfg ? ' data-cfg="' . e(json_encode($cfg)) . '"' : '') . '><td><input name="s_code[]" value="' . e($s['code'] ?? '') . '" maxlength="30" aria-label="Code" placeholder="Code"></td>'
        . '<td class="subj-cell"><input name="s_name[]" value="' . e($s['name'] ?? '') . '" maxlength="150" aria-label="Subject" placeholder="Subject">'
        . '<select name="s_scheme[]" aria-label="Marking scheme">' . $o . '</select><input type="hidden" name="s_rsid[]" value="' . $rsid . '"></td>'
        . '<td class="marks-cell"><div class="mk" data-set="phased">' . $in('s_p1e', 'p1_ext', 'P-I Ext', 'p1e') . $in('s_p1i', 'p1_int', 'P-I Int', 'p1i') . $in('s_p2e', 'p2_ext', 'P-II Ext', 'p2e') . $in('s_p2i', 'p2_int', 'P-II Int', 'p2i') . '</div>'
        . '<div class="mk" data-set="simple">' . $in('s_int', 'internal', 'Internal', 'int') . $in('s_ext', 'external', 'External', 'ext') . $in('s_prac', 'practical', 'Practical', 'prac') . '</div></td>'
        . '<td class="tot"><span data-tot>0</span> <span class="badge" data-out hidden></span><div class="muted small" data-detail></div></td><td><button type="button" class="btn small ghost" data-remove-row aria-label="Remove subject">×</button></td></tr>';
};
?>
<div class="page-title"><h1><?= $isEdit ? 'Edit result' : 'Add result' ?></h1><a class="btn ghost" href="<?= e(url('admin/results')) ?>">&larr; Back</a></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form<?= $enh ? ' form-wide' : '' ?>" data-result-form data-mi="<?= $mx['internal'] ?>" data-me="<?= $mx['external'] ?>" data-mp="<?= $mx['practical'] ?>"<?= $enh ? ' data-rc="' . e(json_encode($rcjs)) . '"' : '' ?>>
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
<?php if ($enh): ?>
  <h2>Subjects &amp; marks</h2>
  <p class="muted small"><strong>Scheme</strong> decides which boxes a subject uses. <em>Automatic</em> follows the rules in Marking schemes (by class and subject); other classes use the classic Internal / External / Practical marking. <em>Keep as saved</em> leaves a saved subject on the settings it was saved with.<br>Leave a box <strong>empty</strong> if the mark is not entered yet (it is never counted as zero) and type <strong>0</strong> only for a real zero. Type <strong>AB</strong> in an External box for an absent student. Marks above a box&rsquo;s maximum are refused. Phase I and Phase II can be saved at different times.</p>
  <div class="tbl-wrap"><table class="tbl marks-edit marks-enh"><thead><tr><th>Code</th><th>Subject and scheme</th><th>Marks</th><th>Total</th><th><span class="sr-only">Remove</span></th></tr></thead>
    <tbody data-rows>
      <?php foreach ($subs ?: [[]] as $s) { echo $rowEnh($s); } ?>
    </tbody>
    <tfoot><tr><td colspan="2" class="r"><strong>Overall</strong></td><td colspan="3"><strong data-overall>0</strong> <span class="muted" data-pct></span> <span class="badge" data-overall-out hidden></span></td></tr></tfoot></table></div>
  <template data-row-tpl><?= $rowEnh() ?></template>
<?php else: ?>
  <h2>Subjects &amp; marks</h2>
  <p class="muted small">Maximum per subject: Internal <?= $fmt($mx['internal']) ?>, External <?= $fmt($mx['external']) ?>, Practical <?= $fmt($mx['practical']) ?>. Marks above the maximum are reduced automatically. Totals and grades are calculated on save.<br><strong>Leave Internal or Practical empty</strong> for a subject that has none (it shows a dash and is not counted in that subject&rsquo;s maximum). Type <strong>0</strong> only when the student really scored zero.</p>
  <div class="tbl-wrap"><table class="tbl marks-edit"><thead><tr><th>Code</th><th>Subject</th><th>Internal</th><th>External</th><th>Practical</th><th>Total</th><th><span class="sr-only">Remove</span></th></tr></thead>
    <tbody data-rows>
      <?php foreach ($subs ?: [[]] as $s) { echo $rowHtml($s); } ?>
    </tbody>
    <tfoot><tr><td colspan="5" class="r"><strong>Overall</strong></td><td colspan="2"><strong data-overall>0</strong> <span class="muted" data-pct></span></td></tr></tfoot></table></div>
  <template data-row-tpl><?= $rowHtml() ?></template>
<?php endif; ?>
  <p><button type="button" class="btn small" data-add-row>+ Add subject</button></p>
  <div class="form-actions"><button class="btn" type="submit">Save result</button> <a class="btn ghost" href="<?= e(url('admin/results')) ?>">Cancel</a></div>
</form>
<?php if ($isEdit): ?>
<form method="post" action="<?= e(url('admin/results/' . (int) $r['id'] . '/delete')) ?>" data-confirm="Delete this result?" class="danger-zone"><?= csrf_field() ?><button class="btn small danger">Delete this result</button></form>
<?php endif; ?>
