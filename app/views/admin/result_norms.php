<?php /** @var bool $on @var array $profiles */ ?>
<div class="page-title"><h1>NBSE norms by class</h1><div class="actions"><a class="btn ghost" href="<?= e(url('admin/results')) ?>">&larr; Exam results</a></div></div>
<p class="muted">Applies the Nagaland Board's wording and grading to the classes below. It only changes how results are <strong>shown and printed</strong> (card, marksheet): saved marks, totals and schemes are never recalculated. Switch it off to go back to the old look at any time.</p>
<form method="post" class="form" novalidate>
  <?= csrf_field() ?>
  <div class="field"><label><input type="checkbox" name="on" value="1"<?= $on ? ' checked' : '' ?>> Use the NBSE norms for the classes listed below</label></div>
  <div class="tbl-wrap" tabindex="0" role="region" aria-label="NBSE norm profiles">
  <table class="tbl">
    <thead><tr><th scope="col">Profile</th><th scope="col">Classes</th><th scope="col">Result words</th><th scope="col">A subject that does not meet the pass rule prints</th><th scope="col">Last column</th><th scope="col">Aggregate and division</th></tr></thead>
    <tbody>
<?php foreach ($profiles as $k => $p): $id = 'n-' . $k; ?>
      <tr>
        <th scope="row"><?= e($p['name']) ?><br><small class="muted"><?= e($p['src']) ?></small></th>
        <td><label class="sr-only" for="<?= e($id) ?>-c">Classes of <?= e($p['name']) ?></label><input id="<?= e($id) ?>-c" name="n[<?= e($k) ?>][classes]" value="<?= e($p['classes']) ?>" maxlength="80" size="10"></td>
        <td><label class="sr-only" for="<?= e($id) ?>-w">Result words of <?= e($p['name']) ?></label><select id="<?= e($id) ?>-w" name="n[<?= e($k) ?>][words]"><option value="qualified"<?= $p['words'] === 'qualified' ? ' selected' : '' ?>>Qualified / Needs improvement</option><option value="passfail"<?= $p['words'] === 'passfail' ? ' selected' : '' ?>>Pass / Fail</option></select></td>
        <td><label class="sr-only" for="<?= e($id) ?>-f">Failing subject of <?= e($p['name']) ?></label><select id="<?= e($id) ?>-f" name="n[<?= e($k) ?>][fail_print]"><option value="key"<?= $p['fail_print'] === 'key' ? ' selected' : '' ?>>Its grade by the key (E1 / E2)</option><option value="fail"<?= $p['fail_print'] === 'fail' ? ' selected' : '' ?>>The failing word</option><option value="scheme"<?= $p['fail_print'] === 'scheme' ? ' selected' : '' ?>>What the marking scheme says</option></select></td>
        <td><label class="sr-only" for="<?= e($id) ?>-g">Last column of <?= e($p['name']) ?></label><select id="<?= e($id) ?>-g" name="n[<?= e($k) ?>][grade]"><option value="grade"<?= $p['grade'] === 'grade' ? ' selected' : '' ?>>Grade (A1 … E2)</option><option value="passfail"<?= $p['grade'] === 'passfail' ? ' selected' : '' ?>>Pass / Fail (no grade)</option></select></td>
        <td>
          <label><input type="checkbox" name="n[<?= e($k) ?>][agg]" value="1"<?= !empty($p['agg']) ? ' checked' : '' ?>> on</label><br>
          <small>best <input type="number" name="n[<?= e($k) ?>][best]" value="<?= (int) $p['best'] ?>" min="1" max="12" style="width:3.4rem" aria-label="Best subjects counted"> · pass <input type="number" name="n[<?= e($k) ?>][pass]" value="<?= (int) $p['pass'] ?>" min="0" max="10000" style="width:4.6rem" aria-label="Aggregate needed to pass"> · 1st <input type="number" name="n[<?= e($k) ?>][d1]" value="<?= (int) $p['d1'] ?>" min="0" max="10000" style="width:4.6rem" aria-label="First division from"> · 2nd <input type="number" name="n[<?= e($k) ?>][d2]" value="<?= (int) $p['d2'] ?>" min="0" max="10000" style="width:4.6rem" aria-label="Second division from"></small>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="form-actions"><button class="btn" type="submit">Save</button> <button class="btn ghost" type="submit" name="reset" value="1" onclick="return confirm('Reset all profiles to the NBSE defaults?')">Reset to NBSE defaults</button></div>
</form>

<h2>What the Board's documents say</h2>
<ul>
  <li><strong>Pre-primary to Class VII:</strong> the rule book "Management of Examinations" has no rule. The state CCE record (2011) uses descriptive levels (Basic / Intermediate / Advanced) before Class I and the same 9-point grades up to Class VIII, with no pass / fail words. Nothing is changed for these classes.</li>
  <li><strong>Class VIII:</strong> no rule in the rule book; it follows Class IX here (assumption). Change the classes or switch the profile off if your circular says otherwise.</li>
  <li><strong>Class IX and X (HSLC):</strong> 9-point grades (A1 91–100 … E2 30 and below), qualifying grade D (40), the words "qualified" and "needs improvement" instead of pass / fail.</li>
  <li><strong>Classes XI and XII (HSSLC pattern):</strong> marks, "pass" / "fail", 33 marks in a 100-mark subject (Science practical subjects 21 theory + 12 practical), aggregate 165 out of 500, divisions 165–224 third, 225–299 second, 300 and above first.</li>
  <li><strong>Please confirm</strong> every figure against the Board's current circular: they were read from the Board's website by a summarising tool. Assumptions: the best five passed subjects form the aggregate (the optional sixth subject is not flagged in the entry form); a subject that fails only on a component minimum although its total earns D or better prints E1.</li>
</ul>
