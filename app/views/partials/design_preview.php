<?php
/** Shown to a signed-in administrator who is previewing a home design with ?design=id. @var string $id */
$designs = home_designs();
$saved = isset($designs[(string) setting('home_design', HOME_DEFAULT_DESIGN)]) ? (string) setting('home_design', HOME_DEFAULT_DESIGN) : HOME_DEFAULT_DESIGN;
?>
<div class="hd-preview" role="status">
  <style>.hd-preview{position:relative;z-index:99999;display:flex;flex-wrap:wrap;gap:.4rem 1rem;align-items:center;justify-content:center;padding:.55rem 1rem;background:#111827;color:#fff;font:600 .9rem/1.3 system-ui,sans-serif;text-align:center}.hd-preview a{color:#fde68a;text-decoration:underline}</style>
  <span>Preview: <strong><?= e($designs[$id]['label']) ?></strong> design<?= $id === $saved ? ' (this is what visitors see now)' : ' &ndash; visitors still see ' . e($designs[$saved]['label']) ?>.</span>
  <a href="<?= e(url('admin/home-design')) ?>">Back to Home page design</a>
</div>
