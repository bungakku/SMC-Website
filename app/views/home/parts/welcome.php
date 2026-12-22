<?php /* Home section: welcome. Needs: $page */ ?>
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
