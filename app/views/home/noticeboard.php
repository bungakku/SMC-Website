<?php
/** Home design: Notice Board (slim hero, notices, events and news first, compact quick links, compact welcome, flat photo & video block).
 *  Same data and section partials as the other designs; the look and the section order come from this file and assets/css/home-noticeboard.css under body.hd-noticeboard.
 *  @var array $page @var array $banners @var array $feed @var array $videos @var array $photos @var array $docs
 *  plus the values from home_context(). */
?>
<h1 class="sr-only"><?= e($siteName) ?></h1>

<?php view('home/parts/hero', ['banners' => $banners, 'siteName' => $siteName, 'wave' => false]); ?>

<?php view('home/parts/updates', ['feed' => $feed, 'newsBase' => $newsBase]); ?>

<?php view('home/parts/quick', ['quick' => $quick, 'qIcons' => $qIcons]); ?>

<?php view('home/parts/welcome', ['page' => $page]); ?>

<?php view('home/parts/media', ['photos' => $photos, 'videos' => $videos, 'galUrl' => $galUrl]); ?>

<?php view('home/parts/cta', ['contact' => $contact, 'adm' => $adm]); ?>
