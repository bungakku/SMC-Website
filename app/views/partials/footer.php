<?php
/** @var string $siteName @var array $footerPages @var string $year */
$logo = (string) setting('logo', '');
$ext = setting_json('external_links');
$soc = ['facebook' => 'fb', 'instagram' => 'ig', 'youtube' => 'yt'];
?>
<footer class="site-footer">
  <div class="container foot-grid">
    <div class="foot-about">
      <a class="foot-brand" href="<?= e(url('')) ?>">
        <?php if ($logo): ?><span class="foot-logo"><img src="<?= e(media_url(thumb_of($logo))) ?>" alt="" width="72" height="72" loading="lazy" decoding="async"></span><?php endif; ?>
        <span class="foot-name"><?= e($siteName) ?><?php if (setting('motto')): ?><small><?= e(setting('motto')) ?></small><?php endif; ?></span>
      </a>
      <?php if (setting('footer_about')): ?><p><?= nl2br(e(setting('footer_about'))) ?></p><?php endif; ?>
      <div class="social">
        <?php foreach ($soc as $k => $ic): if (setting($k)): ?>
          <a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(ucfirst($k)) ?>"><?= icon($ic) ?></a>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <?php if ($footerPages): ?>
    <nav class="foot-col" aria-label="Footer">
      <h2>Explore</h2>
      <ul role="list"><?php foreach ($footerPages as $p): ?><li><a href="<?= e(page_url($p)) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
    </nav>
    <?php endif; ?>
    <?php if ($ext): ?>
    <nav class="foot-col" aria-label="Useful links">
      <h2>Useful links</h2>
      <ul role="list"><?php foreach ($ext as $l): ?><li><a href="<?= e(media_url($l['url'])) ?>" target="_blank" rel="noopener noreferrer"><?= e($l['title']) ?></a></li><?php endforeach; ?></ul>
    </nav>
    <?php endif; ?>
    <?php if (setting('address') || setting('phone') || setting('email')): ?>
    <div class="foot-col">
      <h2>Contact</h2>
      <ul role="list" class="foot-contact">
        <?php if (setting('address')): ?><li><?= icon('pin') ?><span><?= nl2br(e(setting('address'))) ?></span></li><?php endif; ?>
        <?php if (setting('phone')): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li><?php endif; ?>
        <?php if (setting('email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li><?php endif; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
  <div class="foot-bar">
    <div class="container foot-bar-in">
      <p>&copy; <?= e($year) ?> <?= e(setting('copyright_text') ?: $siteName . '. All rights reserved.') ?></p>
      <p class="credit">Designer:- <a href="https://biswazit.in" target="_blank" rel="noopener noreferrer">BungAku</a></p>
    </div>
  </div>
</footer>
