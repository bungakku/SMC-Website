<?php
/** @var array $post @var array $att @var ?array $prev @var ?array $next @var array $parent @var string $newsBase @var array $crumbs */
view('partials/page_head', ['heading' => $post['title'], 'crumbs' => $crumbs, 'crumbExtra' => $post['title']]);
?>
<div class="container page-grid">
  <article class="page-main post">
    <p class="meta">
      <?php if ($post['cat_name']): ?><a class="chip" href="<?= e($newsBase . '?cat=' . urlencode($post['cat_slug'])) ?>"><?= e($post['cat_name']) ?></a><?php endif; ?>
      <time datetime="<?= e(date('c', strtotime($post['publish_at']))) ?>"><?= icon('cal') ?> <?= e(fmt_date($post['publish_at'], 'd F Y')) ?></time>
    </p>
    <?php if (!empty($post['event_date'])): $ed = strtotime($post['event_date']); ?>
    <p class="event-when"><?= icon('clock') ?> <strong><?= e(lbl('post.event')) ?></strong> <?= e(date('l, j F Y', $ed)) ?><?= date('H:i', $ed) !== '00:00' ? ' &middot; ' . e(date('g:i A', $ed)) : '' ?></p>
    <?php endif; ?>
    <?php $pv = post_video($post); if ($pv): ?><div class="yt-embed post-video"><?= video_facade($pv, $post['title'], (string) ($post['image'] ?? '')) ?></div>
    <?php elseif ($post['image']): ?><img class="page-hero-img" src="<?= e(media_url($post['image'])) ?>" alt="" width="1200" height="700"><?php endif; ?>
    <div class="prose"><?= body_html($post["body"]) ?></div>
    <?php if ($att): ?>
    <section class="docs" aria-labelledby="att-h">
      <h2 id="att-h"><?= e(lbl('post.attachments')) ?></h2>
      <ul role="list" class="doc-list">
        <?php foreach ($att as $a): $isFile = $a['kind'] === 'file'; ?>
        <li><a href="<?= e(media_url($a['url'])) ?>" target="_blank" rel="noopener noreferrer"><span class="doc-badge"><?= e($isFile ? file_ext_label($a['url']) : 'LINK') ?></span><span class="doc-title"><?= e($a['title']) ?></span><?= icon($isFile ? 'file' : 'link') ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
    <nav class="post-nav" aria-label="More posts">
      <?php if ($prev): ?><a href="<?= e($newsBase . '/' . $prev['slug']) ?>" rel="prev"><small><?= e(lbl('post.prev')) ?></small><span><?= e($prev['title']) ?></span></a><?php else: ?><span></span><?php endif; ?>
      <?php if ($next): ?><a href="<?= e($newsBase . '/' . $next['slug']) ?>" rel="next" class="right"><small><?= e(lbl('post.next')) ?></small><span><?= e($next['title']) ?></span></a><?php endif; ?>
    </nav>
  </article>
  <aside class="side">
    <div class="side-card"><h2><?= e(lbl('post.side_title')) ?></h2><ul role="list"><li><a href="<?= e($newsBase) ?>"><?= e(lbl('post.side_all')) ?></a></li></ul></div>
  </aside>
</div>
