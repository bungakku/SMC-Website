<?php /** @var array $def @var ?array $row @var array $vals @var array $errors */
$key = $def['key']; ?>
<div class="page-title"><h1><?= $row ? 'Edit' : 'New' ?> <?= e(mb_strtolower($def['label'])) ?></h1><a class="btn ghost" href="<?= e(url('admin/c/' . $key)) ?>">&larr; Back to list</a></div>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?= !empty($def['sample']) ? sample_box_html($def['sample']) : '' ?>
<?= !empty($def['sample']['body']) ? docx_box_html($def['sample']) : '' ?>
<form method="post" enctype="multipart/form-data" class="form" novalidate>
  <?= csrf_field() ?>
  <?php foreach ($def['fields'] as $f): ?>
    <?= field_html($f, $f['type'] === 'password' ? '' : ($vals[$f['name']] ?? '')) ?>
  <?php endforeach; ?>
  <?= !empty($def['extra']) ? ($def['extra'])($row) : '' ?>
  <div class="form-actions"><button class="btn" type="submit">Save</button> <a class="btn ghost" href="<?= e(url('admin/c/' . $key)) ?>">Cancel</a></div>
</form>
