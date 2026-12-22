<?php
/** @var string $heading @var array $crumbs @var bool|null $showTitle */
$showTitle = $showTitle ?? true;
// Site settings → Pages: "plain" (default) = just the heading; "banner" = coloured title band with breadcrumb.
if (setting('page_banner', 'plain') !== 'banner'):
    if ($showTitle): ?>
<div class="page-title">
  <div class="container">
    <h1><?= e($heading) ?></h1>
    <?php if (!empty($lead)): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?>
  </div>
</div>
<?php else: ?>
<h1 class="sr-only"><?= e($heading) ?></h1>
<?php endif;
    return;
endif;
?>
<section class="page-head<?= $showTitle ? '' : ' is-slim' ?>">
  <div class="container">
    <?php if (!empty($crumbs)): ?>
    <nav class="crumbs" aria-label="Breadcrumb">
      <ol>
        <li><a href="<?= e(url('')) ?>"><?= e(lbl('site.home')) ?></a></li>
        <?php foreach ($crumbs as $i => $c): ?>
          <li<?= $i === count($crumbs) - 1 && empty($crumbExtra) ? ' aria-current="page"' : '' ?>><?php if ($i < count($crumbs) - 1 || !empty($crumbExtra)): ?><a href="<?= e(page_url($c)) ?>"><?= e($c['title']) ?></a><?php else: echo e($c['title']); endif; ?></li>
        <?php endforeach; ?>
        <?php if (!empty($crumbExtra)): ?><li aria-current="page"><?= e(mb_strimwidth($crumbExtra, 0, 48, '…')) ?></li><?php endif; ?>
      </ol>
    </nav>
    <?php endif; ?>
    <h1<?= $showTitle ? '' : ' class="sr-only"' ?>><?= e($heading) ?></h1>
    <?php if (!empty($lead)): ?><p class="lead"><?= e($lead) ?></p><?php endif; ?>
  </div>
</section>
