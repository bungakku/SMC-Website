<?php
/** Home design: Classic (full-width slider with wave edge, quick links, welcome, three-column updates, media block, call to action).
 *  @var array $page @var array $banners @var array $feed @var array $videos @var array $photos @var array $docs
 *  plus the values from home_context(). */
?>
<h1 class="sr-only"><?= e($siteName) ?></h1>

<?php view('home/parts/hero', ['banners' => $banners, 'siteName' => $siteName]); ?>

<?php view('home/parts/quick', ['quick' => $quick, 'qIcons' => $qIcons]); ?>

<?php view('home/parts/welcome', ['page' => $page]); ?>

<?php view('home/parts/updates', ['feed' => $feed, 'newsBase' => $newsBase]); ?>

<?php view('home/parts/media', ['photos' => $photos, 'videos' => $videos, 'galUrl' => $galUrl]); ?>

<?php view('home/parts/cta', ['contact' => $contact, 'adm' => $adm]); ?>
