<?php
/** Home design: Immersive (Classic's sections with depth: pointer and scroll parallax in the hero, tilting quick links and news cards, welcome photo that swings into place).
 *  Same data and section partials as the other designs; the look comes from assets/css/home-immersive.css and the optional assets/js/home-immersive.js under body.hd-immersive.
 *  Everything works without the script and with motion switched off.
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
