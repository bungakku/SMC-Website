<?php /* Home section: hero_split (headline beside an arched photo). Needs: $banners, $siteName. Uses the same slider hooks as the full-width hero. */ ?>
<section class="hero hs" aria-roledescription="carousel" aria-label="Featured" data-hero>
<?php if ($banners): ?>
  <div class="slides">
  <?php foreach ($banners as $i => $b): $hasText = $b['title'] || $b['subtitle'] || $b['link_url']; ?>
    <figure class="slide<?= $i === 0 ? ' is-active' : '' ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($banners) ?>">
      <div class="container hs-grid<?= $hasText ? '' : ' hs-solo' ?>">
        <?php if ($hasText): ?>
        <figcaption class="hs-text">
          <?php if ($b['title']): ?><p class="hs-title"><?= e($b['title']) ?></p><?php endif; ?>
          <?php if ($b['subtitle']): ?><p class="hs-sub"><?= e($b['subtitle']) ?></p><?php endif; ?>
          <?php if ($b['link_url']): ?><a class="btn btn-accent" href="<?= e(media_url($b['link_url'])) ?>"><?= e($b['link_text'] ?: lbl('home.slide_btn')) ?> <?= icon('arrow') ?></a><?php endif; ?>
        </figcaption>
        <?php endif; ?>
        <div class="hs-photo"><img src="<?= e(media_url($b['image'])) ?>" alt="<?= e($b['title'] ?? '') ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> width="1920" height="900"></div>
      </div>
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
  <div class="hs-fallback"><div class="container"><p class="hs-title"><?= e($siteName) ?></p><?php if (setting('tagline')): ?><p class="hs-sub"><?= e(setting('tagline')) ?></p><?php endif; ?></div></div>
<?php endif; ?>
</section>
