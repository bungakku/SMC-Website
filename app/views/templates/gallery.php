<?php
/** @var array $page @var array $albums @var string $galBase @var array $crumbs */
view('partials/page_head', ['heading' => $page['title'], 'crumbs' => $crumbs]);
?>
<section class="section">
  <div class="container">
    <?php if (trim(strip_tags((string) $page['body'])) !== ''): ?><div class="prose intro"><?= body_html($page["body"]) ?></div><?php endif; ?>
    <?php if ($albums): ?>
    <div class="cards albums">
      <?php foreach ($albums as $a): $cover = $a['cover'] ?: ($a['first_thumb'] ?: $a['first_img']); ?>
      <a class="card album-card" href="<?= e($galBase . '/' . $a['slug']) ?>" data-reveal>
        <span class="card-media"><?php if ($cover): ?><img src="<?= e(media_url(thumb_of($cover))) ?>" alt="" loading="lazy" width="640" height="420"><?php else: ?><span class="card-ph"><?= icon('image') ?></span><?php endif; ?></span>
        <span class="card-body"><strong><?= e($a['title']) ?></strong><small><?= (int) $a['n'] ?> photo<?= (int) $a['n'] === 1 ? '' : 's' ?></small></span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="empty">Photos will be added soon.</p><?php endif; ?>
  </div>
</section>
