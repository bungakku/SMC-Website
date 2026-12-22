<?php
/** @var array $feed @var string $newsBase */
$cols = [
    'events'  => [lbl('updates.events_h'), 'cal', lbl('updates.events_empty'), lbl('updates.events_tab')],
    'news'    => [lbl('updates.news_h'), 'news', lbl('updates.news_empty'), lbl('updates.news_tab')],
    'notices' => [lbl('updates.notices_h'), 'bell', lbl('updates.notices_empty'), lbl('updates.notices_tab')],
];
$href = fn(array $p): string => rtrim($newsBase, '/') . '/' . $p['slug'];
$recent = time() - 7 * 86400;
$uneven = count(array_unique(array_map(fn($c) => (int) ($c['n'] ?? 0), $feed))) > 1; // columns set to different counts: let each card keep its own height
?>
<section class="section tint updates" id="updates" data-updates aria-labelledby="upd-h">
  <div class="container">
    <header class="sec-head" data-reveal>
      <div><p class="eyebrow"><?= e(lbl('updates.eyebrow')) ?></p><h2 id="upd-h"><?= e(lbl('updates.title')) ?></h2></div>
      <a class="btn btn-ghost" href="<?= e($newsBase) ?>"><?= e(lbl('updates.view_all')) ?> <?= icon('arrow') ?></a>
    </header>

    <div class="upd-tabs" role="group" aria-label="Choose a section">
      <?php foreach ($cols as $k => $c): ?><button type="button" data-tab="<?= $k ?>" aria-controls="upd-<?= $k ?>" aria-pressed="false"><?= icon($c[1]) ?><?= e($c[3]) ?></button><?php endforeach; ?>
    </div>

    <div class="upd-grid<?= $uneven ? ' upd-uneven' : '' ?>" data-reveal>
    <?php foreach ($cols as $k => $c):
        $items = $feed[$k]['items'];
        $cat = $feed[$k]['cat'];
        $allUrl = $cat ? $newsBase . '?cat=' . urlencode($cat['slug']) : $newsBase;
    ?>
      <section class="upd-col upd-<?= $k ?>" id="upd-<?= $k ?>" aria-labelledby="uh-<?= $k ?>">
        <header class="upd-head">
          <h3 id="uh-<?= $k ?>"><span class="upd-ic"><?= icon($c[1]) ?></span><?= e($c[0]) ?></h3>
          <?php if ($items): ?><a class="upd-all" href="<?= e($allUrl) ?>"><?= e(lbl('updates.view_all')) ?> <?= icon('arrow') ?></a><?php endif; ?>
        </header>

        <?php if (!$items): ?>
          <p class="upd-empty"><?= e($c[2]) ?></p>

        <?php elseif ($k === 'events'): ?>
          <ul class="ev-list" role="list">
          <?php foreach ($items as $p):
              $t = $p['_when'];
              $timed = !empty($p['event_date']) && date('H:i', $t) !== '00:00';
          ?>
            <li class="ev<?= $p['_upcoming'] || $p['_today'] ? '' : ' is-past' ?>">
              <a href="<?= e($href($p)) ?>">
                <time class="ev-date" datetime="<?= e(date('Y-m-d', $t)) ?>"><b><?= e(date('j', $t)) ?></b><span><?= e(date('M', $t)) ?></span></time>
                <span class="ev-body">
                  <span class="ev-title"><?= e($p['title']) ?></span>
                  <span class="ev-meta">
                    <?php if (!empty($p['_today'])): ?><span class="tag tag-today"><?= e(lbl('updates.tag_today')) ?></span><?php elseif (!$p['_upcoming']): ?><span class="tag tag-past"><?= e(lbl('updates.tag_past')) ?></span><?php endif; ?>
                    <?php if (!empty($p['pinned'])): ?><span class="tag tag-imp"><?= e(lbl('updates.tag_imp')) ?></span><?php endif; ?>
                    <?= e(date('D, j M Y', $t)) ?><?= $timed ? ' &middot; ' . e(date('g:i A', $t)) : '' ?>
                  </span>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
          </ul>

        <?php elseif ($k === 'news'): ?>
          <?php
          $fi = 0;
          foreach ($items as $i => $p) { if (!empty($p['image']) || post_video($p)) { $fi = $i; break; } }
          $first = $items[$fi]; unset($items[$fi]);
          $img = thumb_of($first['image'] ?? ''); $x = $first['excerpt'] ?: excerpt($first['body'], 120);
          $fv = post_video($first);
          ?>
          <article class="nw-feature<?= $fv ? ' has-video' : '' ?>">
            <?php if ($fv): /* the cover is a click-to-play video, so it sits outside the text link */ ?><div class="nw-vid"><?= video_facade($fv, $first['title'], $img) ?></div><?php endif; ?>
            <a href="<?= e($href($first)) ?>">
              <?php if ($img && !$fv): ?><span class="nw-img"><img src="<?= e(media_url($img)) ?>" alt="" loading="lazy" width="640" height="400"></span><?php endif; ?>
              <time class="nw-date<?= ($img || $fv) ? '' : ' no-img' ?>" datetime="<?= e(date('c', strtotime($first['publish_at']))) ?>"><?= e(fmt_date($first['publish_at'])) ?></time>
              <h4><span class="ln"><?= e($first['title']) ?></span></h4>
              <?php if ($x): ?><p><?= e($x) ?></p><?php endif; ?>
            </a>
          </article>
          <?php if ($items): ?>
          <ul class="nw-list" role="list">
            <?php foreach ($items as $p): $th = thumb_of($p['image'] ?? ''); $pv = post_video($p); ?>
            <li>
              <a href="<?= e($href($p)) ?>">
                <span class="th"><?php if ($th): ?><img src="<?= e(media_url($th)) ?>" alt="" loading="lazy" width="120" height="96"><?php else: ?><?= icon('news') ?><?php endif; ?><?php if ($pv): ?><span class="th-play" title="<?= e(lbl('updates.video')) ?>"><?= icon('play') ?><span class="sr-only"><?= e(lbl('updates.video')) ?>: </span></span><?php endif; ?></span>
                <span class="nw-body"><span class="ln"><?= e($p['title']) ?></span><time class="nw-date" datetime="<?= e(date('c', strtotime($p['publish_at']))) ?>"><?= e(fmt_date($p['publish_at'])) ?></time></span>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>

        <?php else: ?>
          <ul class="nt-list" role="list">
          <?php foreach ($items as $p): $isNew = strtotime($p['publish_at']) > $recent; ?>
            <li class="nt<?= !empty($p['pinned']) ? ' is-pinned' : '' ?>">
              <a href="<?= e($href($p)) ?>">
                <span class="nt-ic"><?= icon((int) $p['att_n'] > 0 ? 'clip' : 'file') ?></span>
                <span class="nt-body">
                  <span class="ln"><?= e($p['title']) ?></span>
                  <span class="nt-meta">
                    <?php if (!empty($p['pinned'])): ?><span class="tag tag-imp"><?= e(lbl('updates.tag_imp')) ?></span><?php endif; ?>
                    <?php if ($isNew): ?><span class="tag tag-new"><?= e(lbl('updates.tag_new')) ?></span><?php endif; ?>
                    <time datetime="<?= e(date('c', strtotime($p['publish_at']))) ?>"><?= e(fmt_date($p['publish_at'])) ?></time>
                    <?php if ((int) $p['att_n'] > 0): ?><span class="nt-att"><?= icon('clip') ?><?= e(lbl((int) $p['att_n'] > 1 ? 'updates.att_many' : 'updates.att_one', ['n' => (int) $p['att_n']])) ?></span><?php endif; ?>
                  </span>
                </span>
              </a>
            </li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
    </div>
  </div>
</section>
