<?php
/** @var string $sid input id  @var string $sclass extra class  @var string $sval current words  @var bool $sclose show the close button */
$sid = $sid ?? 'q';
$sclass = $sclass ?? '';
$sval = $sval ?? '';
$sclose = !empty($sclose);
?>
<form class="search-form <?= e($sclass) ?>" role="search" action="<?= e(url('search')) ?>" method="get" aria-label="<?= e(lbl('search.open')) ?>">
  <label class="sr-only" for="<?= e($sid) ?>"><?= e(lbl('search.open')) ?></label>
  <span class="search-field">
    <?= icon('search') ?>
    <input type="search" id="<?= e($sid) ?>" name="q" value="<?= e($sval) ?>" placeholder="<?= e(lbl('search.placeholder')) ?>" maxlength="80" autocomplete="off" enterkeyhint="search" required>
  </span>
  <button class="btn search-go" type="submit"><?= e(lbl('search.button')) ?></button>
  <?php if ($sclose): ?><button class="search-close" type="button" data-search-close aria-label="<?= e(lbl('search.close')) ?>"><?= icon('close') ?></button><?php endif; ?>
</form>
