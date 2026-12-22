<?php /* Home section: media. Needs: $photos, $videos, $galUrl */ ?>
<?php
$hasP = !empty($photos);
$hasV = !empty($videos);
$nP = count($photos);
$nV = count($videos);
if ($hasP || $hasV):
    $ytUrl = (string) setting('youtube', '');
    $ytOk = preg_match('#^https?://#i', $ytUrl) === 1;
?>
<section class="section media-sec" aria-labelledby="media-h">
  <div class="container">
    <div class="media-panel" data-reveal>
      <header class="media-head">
        <div><p class="eyebrow"><?= e(lbl('home.media_eyebrow')) ?></p><h2 id="media-h"><?= e(lbl('home.media_title')) ?></h2></div>
        <div class="media-links">
          <?php if ($hasP && template_page('gallery')): ?><a class="btn btn-accent" href="<?= e($galUrl) ?>"><?= e(lbl('home.open_gallery')) ?> <?= icon('arrow') ?></a><?php endif; ?>
          <?php if ($hasV && $ytOk): ?><a class="btn btn-light" href="<?= e($ytUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e(lbl('home.youtube')) ?> <?= icon('arrow') ?></a><?php endif; ?>
        </div>
      </header>
      <div class="media-grid<?= $hasP && $hasV ? '' : ' solo' ?>">
        <?php if ($hasP): $p0 = $photos[0]; ?>
        <div class="media-col media-photos" data-mcar role="group" aria-roledescription="carousel" aria-label="Photos" tabindex="0">
          <div class="media-frame">
            <?php foreach ($photos as $i => $ph): $pc = trim((string) $ph['caption']) !== '' ? (string) $ph['caption'] : (string) $ph['album_title']; ?>
            <figure class="mslide<?= $i === 0 ? ' is-active' : '' ?>" data-cap="<?= e($pc) ?>" data-album="<?= e(trim((string) $ph['caption']) !== '' ? (string) $ph['album_title'] : '') ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= $nP ?>"<?= $i ? ' aria-hidden="true"' : '' ?>>
              <img <?= $i === 0 ? 'src' : 'data-src' ?>="<?= e(media_url($ph['image'])) ?>" alt="<?= e($pc) ?>" width="1280" height="720" decoding="async"<?= $i === 0 ? ' fetchpriority="low"' : '' ?>>
            </figure>
            <?php endforeach; ?>
          </div>
          <div class="media-meta">
            <div class="media-meta-text" aria-live="polite">
              <h3 data-mcap><?= e(trim((string) $p0['caption']) !== '' ? (string) $p0['caption'] : (string) $p0['album_title']) ?></h3>
              <p data-malbum<?= trim((string) $p0['caption']) !== '' ? '' : ' hidden' ?>><?= e(trim((string) $p0['caption']) !== '' ? (string) $p0['album_title'] : '') ?></p>
            </div>
            <?php if ($nP > 1): ?>
            <div class="media-ctrl">
              <button type="button" class="media-btn" data-mprev aria-label="Previous photo"><?= icon('chevron', 'rot-l') ?></button>
              <span class="media-count"><span data-mcount>1</span> / <?= $nP ?></span>
              <button type="button" class="media-btn" data-mnext aria-label="Next photo"><?= icon('chevron', 'rot-r') ?></button>
              <button type="button" class="media-btn" data-mtoggle aria-pressed="false" aria-label="Pause slideshow"><?= icon('pause', 'ic-pause') ?><?= icon('play', 'ic-play') ?></button>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($hasV): $v0 = $videos[0]; ?>
        <div class="media-col media-video" data-mvid>
          <div class="media-frame">
            <?php foreach ($videos as $i => $vd): ?>
            <div class="vid-stage" data-vslide data-title="<?= e($vd['title']) ?>" data-cap="<?= e((string) $vd['caption']) ?>"<?= $i ? ' hidden' : '' ?>><?= youtube_facade($vd['yt_id'], $vd['title'], (string) $vd['poster']) ?></div>
            <?php endforeach; ?>
          </div>
          <div class="media-meta">
            <div class="media-meta-text" aria-live="polite">
              <h3 data-vtitle><?= e($v0['title']) ?></h3>
              <p data-vcap<?= $v0['caption'] ? '' : ' hidden' ?>><?= e((string) $v0['caption']) ?></p>
            </div>
            <?php if ($nV > 1): ?>
            <div class="media-ctrl">
              <button type="button" class="media-btn" data-vprev aria-label="Previous video"><?= icon('chevron', 'rot-l') ?></button>
              <span class="media-count"><span data-vcount>1</span> / <?= $nV ?></span>
              <button type="button" class="media-btn" data-vnext aria-label="Next video"><?= icon('chevron', 'rot-r') ?></button>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
