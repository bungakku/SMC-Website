<?php /* Home section: hero. Needs: $banners, $siteName. Optional: $wave (false = no wave edge) */ ?>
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
<?php if ($wave ?? true): ?>
  <div class="wave" aria-hidden="true">
    <svg class="w1" viewBox="0 0 2880 120" preserveAspectRatio="none"><path d="M0 62C240 22 480 22 720 62S1200 102 1440 62 1920 22 2160 62 2640 102 2880 62V120H0Z"/></svg>
    <svg class="w2" viewBox="0 0 2880 120" preserveAspectRatio="none"><path d="M0 88C240 58 480 58 720 88S1200 118 1440 88 1920 58 2160 88 2640 118 2880 88V120H0Z"/></svg>
  </div>
<?php endif; ?>
</section>
