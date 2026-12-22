<?php
/** @var array $page @var array $docs @var array $nav @var array $crumbs */
view('partials/page_head', ['heading' => $page['title'], 'crumbs' => $crumbs, 'showTitle' => page_shows_title($page)]);
$root = $nav['root'];
$kids = $nav['kids'];
$hasSide = setting('section_menu', '0') === '1' && !empty($kids[(int) $root['id']]);
$cur = (int) $page['id'];
$curIds = array_map(fn($c) => (int) $c['id'], $crumbs);
$tree = function (int $parent, int $depth) use (&$tree, $kids, $cur, $curIds): string {
    if (empty($kids[$parent]) || $depth > 2) {
        return '';
    }
    $o = '<ul role="list">';
    foreach ($kids[$parent] as $k) {
        $o .= '<li class="' . ($k['id'] == $cur ? 'is-current' : (in_array((int) $k['id'], $curIds, true) ? 'is-trail' : '')) . '"><a href="' . e(page_url($k)) . '"' . ($k['id'] == $cur ? ' aria-current="page"' : '') . '>' . e($k['title']) . '</a>' . $tree((int) $k['id'], $depth + 1) . '</li>';
    }
    return $o . '</ul>';
};
?>
<div class="container page-grid<?= $hasSide ? ' has-side' : '' ?>">
  <article class="page-main">
    <?php if (!empty($page['image'])): ?><img class="page-hero-img" src="<?= e(media_url($page['image'])) ?>" alt="" width="1200" height="600"><?php endif; ?>
    <div class="prose"><?= body_html($page["body"]) ?></div>
    <?php view('partials/docs', ['docs' => $docs]); ?>
  </article>
  <?php if ($hasSide): ?>
  <aside class="side" aria-label="In this section">
    <div class="side-card">
      <h2><a href="<?= e(page_url($root)) ?>"><?= e($root['title']) ?></a></h2>
      <?= $tree((int) $root['id'], 0) ?>
    </div>
  </aside>
  <?php endif; ?>
</div>
