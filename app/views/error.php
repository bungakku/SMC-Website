<?php /** @var int $code @var string $title @var string $msg */ ?>
<section class="section err-page">
  <div class="container narrow center">
    <p class="err-code"><?= (int) $code ?></p>
    <h1><?= e($title) ?></h1>
    <?php if ($msg): ?><p><?= e($msg) ?></p><?php endif; ?>
    <p><a class="btn" href="<?= e(url('')) ?>"><?= e(lbl('site.back_home')) ?></a></p>
  </div>
</section>
