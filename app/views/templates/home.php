<?php
/** @var array $page @var array $banners @var array $feed @var array $videos @var array $photos @var array $docs */
$siteName = (string) setting('site_name', 'School');
$quick = setting_json('quick_links');
if (!$quick) {
    foreach (['news', 'results', 'gallery', 'contact'] as $t) {
        if ($p = template_page($t)) {
            $quick[] = ['title' => $p['title'], 'url' => page_url($p)];
        }
    }
}
$qIcons = ['news', 'award', 'image', 'phone', 'book', 'cal'];
$newsBase = template_url('news');
$hasNewsPage = (bool) template_page('news');
$galUrl = template_url('gallery');
$contact = template_page('contact');
$adm = null;
foreach (all_pages() as $p) {
    if ($p['slug'] === 'admissions') {
        $adm = $p;
    }
}
?>
<h1 class="sr-only"><?= e($siteName) ?></h1>

<section class="hero" aria-roledescription="carousel" aria-label="Featured" data-hero>
<?php if ($banners): ?>
  <div class="slides">
  <?php foreach ($banners as $i => $b): ?>
    <figure class="slide<?= $i === 0 ? ' is-active' : '' ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($banners) ?>">
      <img src="<?= e(media_url($b['image'])) ?>" alt="<?= e($b['title'] ?? '') ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> width="1920" height="900">
      <?php if ($b['title'] || $b['subtitle']): ?>
      <figcaption class="slide-cap">
        <div class="container">
          <?php if ($b['title']): ?><p class="slide-title"><?= e($b['title']) ?></p><?php endif; ?>
          <?php if ($b['subtitle']): ?><p class="slide-sub"><?= e($b['subtitle']) ?></p><?php endif; ?>
          <?php if ($b['link_url']): ?><a class="btn btn-accent" href="<?= e(media_url($b['link_url'])) ?>"><?= e($b['link_text'] ?: 'Learn more') ?> <?= icon('arrow') ?></a><?php endif; ?>
        </div>
      </figcaption>
      <?php endif; ?>
    </figure>
  <?php endforeach; ?>
  </div>
  <?php if (count($banners) > 1): ?>
  <div class="hero-ctrl">
    <button type="button" class="hero-btn" data-prev aria-label="Previous slide"><?= icon('chevron', 'rot-l') ?></button>
    <div class="dots" role="tablist" aria-label="Choose slide">
      <?php foreach ($banners as $i => $b): ?><button type="button" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Slide <?= $i + 1 ?>" data-dot="<?= $i ?>"></button><?php endforeach; ?>
    </div>
    <button type="button" class="hero-btn" data-next aria-label="Next slide"><?= icon('chevron', 'rot-r') ?></button>
    <button type="button" class="hero-btn" data-hero-toggle aria-pressed="false" aria-label="Pause slideshow"><?= icon('pause', 'ic-pause') ?><?= icon('play', 'ic-play') ?></button>
  </div>
  <?php endif; ?>
<?php else: ?>
  <div class="hero-fallback"><div class="container"><p class="slide-title"><?= e($siteName) ?></p><?php if (setting('tagline')): ?><p class="slide-sub"><?= e(setting('tagline')) ?></p><?php endif; ?></div></div>
<?php endif; ?>
  <div class="wave" aria-hidden="true">
    <svg class="w1" viewBox="0 0 2880 120" preserveAspectRatio="none"><path d="M0 62C240 22 480 22 720 62S1200 102 1440 62 1920 22 2160 62 2640 102 2880 62V120H0Z"/></svg>
    <svg class="w2" viewBox="0 0 2880 120" preserveAspectRatio="none"><path d="M0 88C240 58 480 58 720 88S1200 118 1440 88 1920 58 2160 88 2640 118 2880 88V120H0Z"/></svg>
  </div>
</section>

<?php if ($quick): ?>
<section class="quick container" aria-label="Quick links">
  <ul role="list">
    <?php foreach (array_slice($quick, 0, 6) as $i => $q): ?>
    <li data-reveal>
      <a href="<?= e(media_url($q['url'])) ?>">
        <span class="q-ic"><?= icon($qIcons[$i % count($qIcons)]) ?></span>
        <span class="q-t"><?= e($q['title']) ?></span>
        <?= icon('arrow', 'q-arrow') ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if (trim(strip_tags((string) $page['body'])) !== '' || !empty($page['image'])): ?>
<section class="section welcome">
  <div class="container split">
    <div class="welcome-text" data-reveal>
      <p class="eyebrow"><?= e(setting('home_eyebrow', 'Welcome')) ?></p>
      <h2><?= e(setting('home_welcome_title') ?: $page['title']) ?></h2>
      <div class="prose"><?= body_html($page["body"]) ?></div>
    </div>
    <?php if (!empty($page['image'])): ?>
    <div class="welcome-media" data-reveal><img src="<?= e(media_url($page['image'])) ?>" alt="" loading="lazy" width="800" height="600"></div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if (array_filter($feed, fn($c) => !empty($c['items']))): ?>
<?php view('partials/updates', ['feed' => $feed, 'newsBase' => $newsBase]); ?>
<?php endif; ?>

<?php if ($videos): $v0 = $videos[0]; ?>
<section class="section videos-sec" aria-labelledby="vid-h">
  <div class="container">
    <div class="vid-panel" data-reveal data-vids>
      <header class="vid-head">
        <div><p class="eyebrow"><?= e(setting('home_videos_eyebrow') ?: 'Watch') ?></p><h2 id="vid-h"><?= e(setting('home_videos_title') ?: 'School Videos') ?></h2></div>
        <?php if (preg_match('#^https?://#i', (string) setting('youtube', ''))): ?><a class="btn btn-accent" href="<?= e(setting('youtube')) ?>" target="_blank" rel="noopener noreferrer">YouTube channel <?= icon('arrow') ?></a><?php endif; ?>
      </header>
      <div class="vid-grid<?= count($videos) === 1 ? ' solo' : '' ?>">
        <div class="vid-main">
          <div class="vid-stage" data-vid-stage><?= youtube_facade($v0['yt_id'], $v0['title'], (string) $v0['poster']) ?></div>
          <h3 class="vid-title" data-vid-title><?= e($v0['title']) ?></h3>
          <p class="vid-cap" data-vid-cap<?= $v0['caption'] ? '' : ' hidden' ?>><?= e((string) $v0['caption']) ?></p>
        </div>
        <?php if (count($videos) > 1): ?>
        <ul class="vid-list" role="list" aria-label="More videos">
          <?php foreach ($videos as $i => $vd): ?>
          <li><a class="vid-item<?= $i === 0 ? ' is-on' : '' ?>" href="https://www.youtube.com/watch?v=<?= e($vd['yt_id']) ?>" target="_blank" rel="noopener noreferrer" data-yt="<?= e($vd['yt_id']) ?>" data-title="<?= e($vd['title']) ?>" data-cap="<?= e((string) $vd['caption']) ?>" data-poster="<?= e($vd['poster'] ? media_url($vd['poster']) : '') ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
            <span class="vi-thumb"><img src="<?= e($vd['poster'] ? media_url($vd['poster']) : 'https://i.ytimg.com/vi/' . $vd['yt_id'] . '/mqdefault.jpg') ?>" alt="" loading="lazy" decoding="async" width="320" height="180"><span class="vi-play"><?= icon('play') ?></span></span>
            <span class="vi-t"><?= e($vd['title']) ?></span>
          </a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($photos): ?>
<section class="section">
  <div class="container">
    <header class="sec-head" data-reveal>
      <div><p class="eyebrow">Moments</p><h2>Photo Gallery</h2></div>
      <?php if (template_page('gallery')): ?><a class="btn btn-ghost" href="<?= e($galUrl) ?>">Open gallery <?= icon('arrow') ?></a><?php endif; ?>
    </header>
    <div class="mosaic<?= count($photos) === 9 ? ' big' : '' ?>">
      <?php foreach ($photos as $i => $ph): ?>
      <a class="m-item m<?= $i ?>" href="<?= e($galUrl) ?>" data-reveal>
        <img src="<?= e(media_url($ph['thumb'] ?: $ph['image'])) ?>" alt="<?= e($ph['caption'] ?: $ph['album_title']) ?>" loading="lazy" width="600" height="400">
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($contact || $adm): ?>
<section class="cta">
  <div class="container cta-in" data-reveal>
    <div>
      <h2>Have a question?</h2>
      <p>Get in touch with the school office.</p>
    </div>
    <div class="cta-btns">
      <?php if ($adm): ?><a class="btn btn-accent" href="<?= e(page_url($adm)) ?>"><?= e($adm['title']) ?> <?= icon('arrow') ?></a><?php endif; ?>
      <?php if ($contact): ?><a class="btn btn-light" href="<?= e(page_url($contact)) ?>"><?= e($contact['title']) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
