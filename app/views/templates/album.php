<?php
/** @var array $album @var array $photos @var array $parent @var string $galBase @var array $crumbs */
view('partials/page_head', ['heading' => $album['title'], 'crumbs' => $crumbs, 'crumbExtra' => $album['title'], 'lead' => (string) $album['description']]);
?>
<section class="section">
  <div class="container">
    <p><a class="more" href="<?= e($galBase) ?>"><?= e(lbl('gallery.all_albums')) ?></a></p>
    <?php if ($photos): ?>
    <ul class="grid-photos" role="list" data-lightbox>
      <?php foreach ($photos as $i => $ph): ?>
      <li data-reveal>
        <a href="<?= e(media_url($ph['image'])) ?>" data-caption="<?= e($ph['caption']) ?>">
          <img src="<?= e(media_url($ph['thumb'] ?: $ph['image'])) ?>" alt="<?= e($ph['caption'] ?: $album['title'] . ' photo ' . ($i + 1)) ?>" loading="lazy" width="640" height="420">
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?><p class="empty"><?= e(lbl('gallery.album_empty')) ?></p><?php endif; ?>
  </div>
</section>
<dialog class="lightbox" data-lightbox-dialog aria-label="Photo viewer">
  <button type="button" class="lb-close" data-lb-close aria-label="Close"><?= icon('close') ?></button>
  <button type="button" class="lb-nav lb-prev" data-lb-prev aria-label="Previous photo"><?= icon('chevron', 'rot-l') ?></button>
  <figure><img alt="" src=""><figcaption></figcaption></figure>
  <button type="button" class="lb-nav lb-next" data-lb-next aria-label="Next photo"><?= icon('chevron', 'rot-r') ?></button>
</dialog>
