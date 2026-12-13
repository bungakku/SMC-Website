<?php /** @var array $fields @var array $vals @var array $errors */ ?>
<div class="page-title"><h1>Results settings</h1></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form narrow" novalidate>
  <?= csrf_field() ?>
  <?php foreach ($fields as $f): ?><?= field_html($f, $vals[$f['name']] ?? '') ?><?php endforeach; ?>
  <p class="muted small">Grades use fixed bands on the percentage: A+ ≥ 90, A ≥ 80, B+ ≥ 70, B ≥ 60, C ≥ 50, D ≥ 40, F below 40. The logo and colours come from Site settings.</p>
  <div class="form-actions"><button class="btn" type="submit">Save</button></div>
</form>
