<?php
/** @var array $page @var array $posts @var array $cats @var ?array $cat @var int $pg @var int $pages @var int $total @var string $newsBase @var array $crumbs */
view('partials/page_head', ['heading' => $page['title'], 'crumbs' => $crumbs, 'lead' => '', 'showTitle' => page_shows_title($page)]);
$qs = fn(array $a) => '?' . http_build_query(array_filter($a, fn($v) => $v !== null && $v !== '' && $v !== 1));
?>
<section class="section">
  <div class="container">
    <?php if (trim(strip_tags((string) $page['body'])) !== ''): ?><div class="prose intro"><?= body_html($page["body"]) ?></div><?php endif; ?>
    <?php if ($cats): ?>
    <nav class="filters" aria-label="Filter by category">
      <a href="<?= e($newsBase) ?>" class="<?= !$cat ? 'is-on' : '' ?>"><?= e(lbl('news.all')) ?></a>
      <?php foreach ($cats as $c): if ((int) $c['n'] === 0 && !$cat) { continue; } ?>
        <a href="<?= e($newsBase . '?cat=' . urlencode($c['slug'])) ?>" class="<?= $cat && $cat['id'] === $c['id'] ? 'is-on' : '' ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php if ($posts): ?>
      <div class="cards news-cards" data-loadmore-list><?php view('partials/post_cards', ['posts' => $posts, 'newsBase' => $newsBase]); ?></div>
      <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pagination" data-pager data-next="<?= $pg < $pages ? $pg + 1 : 0 ?>" data-url="<?= e($newsBase . $qs(['cat' => $cat['slug'] ?? null, 'partial' => '1'])) ?>">
        <?php if ($pg > 1): ?><a class="btn btn-ghost" href="<?= e($newsBase . $qs(['cat' => $cat['slug'] ?? null, 'page' => $pg - 1])) ?>" rel="prev"><?= e(lbl('news.newer')) ?></a><?php endif; ?>
        <span class="pager-info"><?= e(lbl('news.page_of', ['page' => $pg, 'pages' => $pages])) ?></span>
        <?php if ($pg < $pages): ?><a class="btn" href="<?= e($newsBase . $qs(['cat' => $cat['slug'] ?? null, 'page' => $pg + 1])) ?>" rel="next" data-more><?= e(lbl('news.older')) ?></a><?php endif; ?>
      </nav>
      <?php endif; ?>
    <?php else: ?>
      <p class="empty"><?= e(lbl('news.empty')) ?></p>
    <?php endif; ?>
  </div>
</section>
