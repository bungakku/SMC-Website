<?php
/** @var string $q @var array $terms @var bool $short @var ?array $results @var int $pg @var int $pages @var int $total @var array $quick */
view('partials/page_head', ['heading' => lbl('search.title'), 'crumbs' => [], 'showTitle' => true]);
$href = fn(int $n) => url('search') . '?' . http_build_query(['q' => $q, 'page' => $n]);
?>
<section class="section search-page">
  <div class="container">
    <?php view('partials/search_form', ['sid' => 'q-page', 'sclass' => 'search-form-lg', 'sval' => $q]); ?>

    <?php if ($short): ?>
      <p class="search-note" role="status"><?= e(lbl('search.short')) ?></p>
    <?php elseif ($results === null): ?>
      <p class="search-note"><?= e(lbl('search.hint')) ?></p>
    <?php elseif (!$results): ?>
      <p class="search-note" role="status"><strong><?= e(lbl('search.none', ['q' => $q])) ?></strong> <?= e(lbl('search.none_help')) ?></p>
    <?php else: ?>
      <p class="search-count" role="status"><?= e($total === 1 ? lbl('search.found_one', ['q' => $q]) : lbl('search.found_many', ['n' => $total, 'q' => $q])) ?></p>
      <ol class="search-results">
        <?php foreach ($results as $r): ?>
        <li class="sr-item sr-<?= e($r['type']) ?>">
          <div class="sr-meta">
            <span class="sr-tag"><?= e($r['label']) ?><?php if ($r['ext']): ?> · <?= e($r['ext']) ?><?php endif; ?></span>
            <?php if ($r['where'] !== ''): ?><span class="sr-where"><?= $r['type'] === 'doc' ? e(lbl('search.on_page')) . ' ' : '' ?><?= e($r['where']) ?></span><?php endif; ?>
          </div>
          <h2 class="sr-title"><a href="<?= e($r['url']) ?>"<?= $r['type'] === 'doc' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= search_mark($r['title'], $terms) ?></a></h2>
          <?php if ($r['snippet'] !== ''): ?><p class="sr-snippet"><?= search_mark($r['snippet'], $terms) ?></p><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="<?= e(lbl('search.title')) ?>">
        <?php if ($pg > 1): ?><a class="btn btn-ghost" href="<?= e($href($pg - 1)) ?>" rel="prev"><?= e(lbl('news.newer')) ?></a><?php endif; ?>
        <span class="pager-info"><?= e(lbl('news.page_of', ['page' => $pg, 'pages' => $pages])) ?></span>
        <?php if ($pg < $pages): ?><a class="btn" href="<?= e($href($pg + 1)) ?>" rel="next"><?= e(lbl('news.older')) ?></a><?php endif; ?>
      </nav>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($quick && ($results === null || !$results)): ?>
    <div class="search-quick">
      <h2><?= e(lbl('search.quick')) ?></h2>
      <ul><?php foreach ($quick as $l): ?><li><a href="<?= e($l['url']) ?>"><?= e($l['title']) ?></a></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
  </div>
</section>
