<?php
/** @var array $by @var array $crumbIds @var string $siteName */
$logo = (string) setting('logo', '');
$phone = (string) setting('phone', '');
$email = (string) setting('email', '');
$ext = setting_json('external_links');
$socHtml = social_html('sm');
$searchOn = search_enabled();
?>
<header class="site-header" data-header>
<?php if ($phone || $email || $ext || $socHtml): ?>
  <div class="topbar">
    <div class="container topbar-in">
      <div class="topbar-contact">
        <?php if ($phone): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= icon('phone') ?><span><?= e($phone) ?></span></a><?php endif; ?>
        <?php if ($email): ?><a href="mailto:<?= e($email) ?>"><?= icon('mail') ?><span><?= e($email) ?></span></a><?php endif; ?>
      </div>
      <div class="topbar-right">
      <?php if ($ext): ?>
      <nav class="topbar-links" aria-label="Useful links">
        <?php foreach (array_slice($ext, 0, 4) as $l): ?><a href="<?= e(media_url($l['url'])) ?>" target="_blank" rel="noopener noreferrer"><?= e($l['title']) ?></a><?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <?= $socHtml ?>
      </div>
    </div>
  </div>
<?php endif; ?>
  <div class="mast">
    <div class="container mast-in">
      <a class="brand" href="<?= e(url('')) ?>">
        <?php if ($logo): ?><img src="<?= e(media_url(thumb_of($logo))) ?>" alt="" class="brand-logo" width="64" height="64" decoding="async"><?php endif; ?>
        <span class="brand-text"><span class="brand-name"><?= ap_brand_html((string) setting('site_name', $siteName)) ?></span><?php if (setting('tagline')): ?><span class="brand-tag"><?= e(setting('tagline')) ?></span><?php endif; ?></span>
      </a>
      <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
        <span class="sr-only"><?= e(lbl('site.menu')) ?></span><?= icon('menu', 'ic-open') ?><?= icon('close', 'ic-close') ?>
      </button>
      <nav id="site-nav" class="site-nav" aria-label="Main">
        <?php if ($searchOn): ?><div class="nav-search"><?php view('partials/search_form', ['sid' => 'q-nav']); ?></div><?php endif; ?>
        <?= render_menu($by, 0, $crumbIds) ?>
      </nav>
      <?php if ($searchOn): ?>
      <a class="search-toggle" href="<?= e(url('search')) ?>" data-search-toggle aria-controls="site-search"><?= icon('search') ?><span class="sr-only"><?= e(lbl('search.open')) ?></span></a>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($searchOn): ?>
  <div class="search-panel" id="site-search" data-search-panel hidden>
    <div class="container"><?php view('partials/search_form', ['sid' => 'q-bar', 'sclose' => true]); ?></div>
  </div>
  <?php endif; ?>
</header>
