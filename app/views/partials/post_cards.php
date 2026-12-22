<?php
/** @var array $posts @var string $newsBase */
foreach ($posts as $p):
    $href = rtrim($newsBase, '/') . '/' . $p['slug'];
    $img = thumb_of($p['image'] ?? '');
    $pv = post_video($p);
?>
<article class="card post-card" data-reveal>
  <a class="card-media" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($img): ?><img src="<?= e(media_url($img)) ?>" alt="" loading="lazy" width="640" height="400"><?php else: ?><span class="card-ph"><?= icon('news') ?></span><?php endif; ?>
    <?php if ($pv): ?><span class="card-play" title="<?= e(lbl('updates.video')) ?>"><?= icon('play') ?></span><?php endif; ?>
  </a>
  <div class="card-body">
    <p class="meta"><?php if (!empty($p['cat_name'])): ?><span class="chip"><?= e($p['cat_name']) ?></span><?php endif; ?><time datetime="<?= e(date('c', strtotime($p['publish_at']))) ?>"><?= e(fmt_date($p['publish_at'])) ?></time></p>
    <h2><a href="<?= e($href) ?>"><?= e($p['title']) ?></a></h2>
    <?php $x = $p['excerpt'] ?: excerpt($p['body'], (int) (ap('news_len') ?: 130)); if ($x): ?><p class="card-text"><?= e($x) ?></p><?php endif; ?>
    <a class="more" href="<?= e($href) ?>"><?= e(lbl('news.read_more')) ?> <?= icon('arrow') ?></a>
  </div>
</article>
<?php endforeach; ?>
