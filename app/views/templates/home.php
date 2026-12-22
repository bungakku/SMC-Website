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
          <?php if ($b['link_url']): ?><a class="btn btn-accent" href="<?= e(media_url($b['link_url'])) ?>"><?= e($b['link_text'] ?: lbl('home.slide_btn')) ?> <?= icon('arrow') ?></a><?php endif; ?>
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
      <p class="eyebrow"><?= e(lbl('home.eyebrow')) ?></p>
      <?php $welcomeTitle = lbl('home.welcome_title') !== '' ? lbl('home.welcome_title') : (page_shows_title($page) ? (string) $page['title'] : ''); ?>
      <?php if ($welcomeTitle !== ''): ?><h2><?= e($welcomeTitle) ?></h2><?php endif; ?>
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

<?php
$hasP = !empty($photos);
$hasV = !empty($videos);
$nP = count($photos);
$nV = count($videos);
if ($hasP || $hasV):
    $ytUrl = (string) setting('youtube', '');
    $ytOk = preg_match('#^https?://#i', $ytUrl) === 1;
?>
<section class="section media-sec" aria-labelledby="media-h">
  <div class="container">
    <div class="media-panel" data-reveal>
      <header class="media-head">
        <div><p class="eyebrow"><?= e(lbl('home.media_eyebrow')) ?></p><h2 id="media-h"><?= e(lbl('home.media_title')) ?></h2></div>
        <div class="media-links">
          <?php if ($hasP && template_page('gallery')): ?><a class="btn btn-accent" href="<?= e($galUrl) ?>"><?= e(lbl('home.open_gallery')) ?> <?= icon('arrow') ?></a><?php endif; ?>
          <?php if ($hasV && $ytOk): ?><a class="btn btn-light" href="<?= e($ytUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e(lbl('home.youtube')) ?> <?= icon('arrow') ?></a><?php endif; ?>
        </div>
      </header>
      <div class="media-grid<?= $hasP && $hasV ? '' : ' solo' ?>">
        <?php if ($hasP): $p0 = $photos[0]; ?>
        <div class="media-col media-photos" data-mcar role="group" aria-roledescription="carousel" aria-label="Photos" tabindex="0">
          <div class="media-frame">
            <?php foreach ($photos as $i => $ph): $pc = trim((string) $ph['caption']) !== '' ? (string) $ph['caption'] : (string) $ph['album_title']; ?>
            <figure class="mslide<?= $i === 0 ? ' is-active' : '' ?>" data-cap="<?= e($pc) ?>" data-album="<?= e(trim((string) $ph['caption']) !== '' ? (string) $ph['album_title'] : '') ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= $nP ?>"<?= $i ? ' aria-hidden="true"' : '' ?>>
              <img <?= $i === 0 ? 'src' : 'data-src' ?>="<?= e(media_url($ph['image'])) ?>" alt="<?= e($pc) ?>" width="1280" height="720" decoding="async"<?= $i === 0 ? ' fetchpriority="low"' : '' ?>>
            </figure>
            <?php endforeach; ?>
          </div>
          <div class="media-meta">
            <div class="media-meta-text" aria-live="polite">
              <h3 data-mcap><?= e(trim((string) $p0['caption']) !== '' ? (string) $p0['caption'] : (string) $p0['album_title']) ?></h3>
              <p data-malbum<?= trim((string) $p0['caption']) !== '' ? '' : ' hidden' ?>><?= e(trim((string) $p0['caption']) !== '' ? (string) $p0['album_title'] : '') ?></p>
            </div>
            <?php if ($nP > 1): ?>
            <div class="media-ctrl">
              <button type="button" class="media-btn" data-mprev aria-label="Previous photo"><?= icon('chevron', 'rot-l') ?></button>
              <span class="media-count"><span data-mcount>1</span> / <?= $nP ?></span>
              <button type="button" class="media-btn" data-mnext aria-label="Next photo"><?= icon('chevron', 'rot-r') ?></button>
              <button type="button" class="media-btn" data-mtoggle aria-pressed="false" aria-label="Pause slideshow"><?= icon('pause', 'ic-pause') ?><?= icon('play', 'ic-play') ?></button>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($hasV): $v0 = $videos[0]; ?>
        <div class="media-col media-video" data-mvid>
          <div class="media-frame">
            <?php foreach ($videos as $i => $vd): ?>
            <div class="vid-stage" data-vslide data-title="<?= e($vd['title']) ?>" data-cap="<?= e((string) $vd['caption']) ?>"<?= $i ? ' hidden' : '' ?>><?= youtube_facade($vd['yt_id'], $vd['title'], (string) $vd['poster']) ?></div>
            <?php endforeach; ?>
          </div>
          <div class="media-meta">
            <div class="media-meta-text" aria-live="polite">
              <h3 data-vtitle><?= e($v0['title']) ?></h3>
              <p data-vcap<?= $v0['caption'] ? '' : ' hidden' ?>><?= e((string) $v0['caption']) ?></p>
            </div>
            <?php if ($nV > 1): ?>
            <div class="media-ctrl">
              <button type="button" class="media-btn" data-vprev aria-label="Previous video"><?= icon('chevron', 'rot-l') ?></button>
              <span class="media-count"><span data-vcount>1</span> / <?= $nV ?></span>
              <button type="button" class="media-btn" data-vnext aria-label="Next video"><?= icon('chevron', 'rot-r') ?></button>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($contact || $adm): ?>
<section class="cta">
  <div class="container cta-in" data-reveal>
    <div>
      <h2><?= e(lbl('home.cta_title')) ?></h2>
      <p><?= e(lbl('home.cta_text')) ?></p>
    </div>
    <div class="cta-btns">
      <?php if ($adm): ?><a class="btn btn-accent" href="<?= e(page_url($adm)) ?>"><?= e($adm['title']) ?> <?= icon('arrow') ?></a><?php endif; ?>
      <?php if ($contact): ?><a class="btn btn-light" href="<?= e(page_url($contact)) ?>"><?= e($contact['title']) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
