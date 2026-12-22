<?php /** @var array $fields @var array $vals @var array $errors */ ?>
<div class="page-title"><h1>Results settings</h1></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form narrow" novalidate>
  <?= csrf_field() ?>
  <?php foreach ($fields as $f): ?><?= field_html($f, $vals[$f['name']] ?? '') ?><?php endforeach; ?>
  <p class="muted small">Grades follow the NBSE key on the percentage: A1 91–100, A2 81–90, B1 71–80, B2 61–70, C1 51–60, C2 41–50, D 40, E1 31–39, E2 30 and below. The logo and colours come from Site settings.</p>
  <div class="form-actions"><button class="btn" type="submit">Save</button></div>
</form>
