<?php
/** @var array $items */
$speed = max(20, min(200, (int) setting('ticker_speed', 60)));
$chars = 0;
foreach ($items as $t) {
    $chars += mb_strlen($t['text']) * 9 + 90;
}
$dur = max(20, (int) round($chars / $speed));
$render = function (array $items, bool $hidden) {
    echo '<ul class="ticker-list"' . ($hidden ? ' aria-hidden="true"' : '') . '>';
    foreach ($items as $t) {
        echo '<li>';
        if ($t['url']) {
            echo '<a href="' . e(media_url($t['url'])) . '"' . ($t['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '') . ($hidden ? ' tabindex="-1"' : '') . '>' . e($t['text']) . '</a>';
        } else {
            echo '<span>' . e($t['text']) . '</span>';
        }
        echo '</li>';
    }
    echo '</ul>';
};
?>
<section class="ticker" aria-label="Latest announcements" data-ticker data-speed="<?= $speed ?>" data-feed="<?= e(url('api/ticker')) ?>">
  <div class="ticker-label"><span class="pulse" aria-hidden="true"></span><?= e(setting('ticker_label', 'Latest')) ?></div>
  <div class="ticker-viewport">
    <div class="ticker-track" style="--dur:<?= $dur ?>s">
      <?php $render($items, false); $render($items, true); ?>
    </div>
  </div>
  <button type="button" class="ticker-toggle" aria-pressed="false" aria-label="Pause announcements" data-ticker-toggle>
    <?= icon('pause', 'ic-pause') ?><?= icon('play', 'ic-play') ?>
  </button>
</section>
