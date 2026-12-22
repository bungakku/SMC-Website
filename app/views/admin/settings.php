<?php /** @var array $schema @var array $vals @var array $errors */ ?>
<div class="page-title"><h1>Site settings</h1></div>
<p class="help">Colours, fonts, logo size, header, menu and layout are in <a href="<?= e(url('admin/appearance')) ?>">Appearance</a>. Headings, button texts and other wording on the pages are in <a href="<?= e(url('admin/labels')) ?>">Texts &amp; labels</a>.</p>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form" novalidate>
  <?= csrf_field() ?>
  <div class="tabs" role="tablist" data-tabs>
    <?php $i = 0; foreach ($schema as $g => $_): ?><button type="button" role="tab" class="<?= $i === 0 ? 'on' : '' ?>" data-tab="t<?= $i ?>" data-key="<?= e(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($g)), '-')) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= e($g) ?></button><?php $i++; endforeach; ?>
  </div>
  <?php $i = 0; foreach ($schema as $g => $fields): ?>
  <fieldset class="tabpane" id="t<?= $i ?>" <?= $i === 0 ? '' : 'hidden' ?>>
    <legend class="sr-only"><?= e($g) ?></legend>
    <?php foreach ($fields as $f): ?><?= field_html($f, $vals[$f['name']] ?? ($f['default'] ?? '')) ?><?php endforeach; ?>
  </fieldset>
  <?php $i++; endforeach; ?>
  <div class="form-actions"><button class="btn" type="submit">Save settings</button></div>
</form>
