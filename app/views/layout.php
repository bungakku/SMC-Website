<?php
/** @var string $content @var array $meta */
$siteName = (string) setting('site_name', 'School');
$title = $meta['title'] ?? $siteName;
$fullTitle = !empty($meta['is_home']) || $title === $siteName ? $title : $title . ' | ' . $siteName;
$desc = $meta['description'] ?? (string) setting('meta_description', '');
$logoSet = (string) setting('logo', '');
$img = (empty($meta['is_home']) ? ($meta['image'] ?? '') : '') ?: (string) setting('og_image', '') ?: ($logoSet === 'assets/img/logo.webp' ? 'assets/img/og-default.jpg' : $logoSet);
$imgAbs = $img ? (preg_match('#^https?://#i', $img) ? $img : abs_url(ltrim(media_rel($img), '/'))) : '';
$primary = safe_color((string) setting('color_primary', ''), '#2c3b66');
$accent = safe_color((string) setting('color_accent', ''), '#c8962e');
$fav = (string) setting('favicon', '') ?: 'assets/img/favicon-32.png';
$touch = (string) setting('favicon', '') ?: 'assets/img/apple-touch-icon.png';
$emblemPath = preg_replace('/[^A-Za-z0-9_\-.\/:%]/', '', media_url($logoSet));
$emblemOn = $logoSet !== '' && setting('hero_emblem', '1') === '1';
$crumbIds = array_map(fn($p) => (int) $p['id'], $crumbs ?? []);
$by = menu_tree('show_in_menu');
$ticker = live_ticker();
$footerPages = array_values(array_filter(all_pages(), fn($p) => !empty($p['show_in_footer'])));
$year = date('Y');
$flashList = flashes();
?><!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<?php if ($desc): ?><meta name="description" content="<?= e($desc) ?>"><?php endif; ?>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<link rel="canonical" href="<?= e($meta['canonical'] ?? abs_url(request_path())) ?>">
<meta name="theme-color" content="<?= e($primary) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:url" content="<?= e($meta['canonical'] ?? abs_url(request_path())) ?>">
<?php if ($desc): ?><meta property="og:description" content="<?= e($desc) ?>"><?php endif; ?>
<?php if ($imgAbs): ?><meta property="og:image" content="<?= e($imgAbs) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<link rel="icon" href="<?= e(media_url($fav)) ?>"><link rel="apple-touch-icon" href="<?= e(media_url($touch)) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/inter.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('assets/fonts/fraunces.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<style>:root{--primary:<?= e($primary) ?>;--primary-d:<?= e(shade($primary, -0.35)) ?>;--primary-l:<?= e(shade($primary, 0.9)) ?>;--accent:<?= e($accent) ?>;--accent-d:<?= e(shade($accent, -0.3)) ?><?= $emblemPath !== '' ? ';--emblem:url("' . $emblemPath . '")' : '' ?>}</style>
<?php if (!empty($meta['jsonld'])): ?><script type="application/ld+json"><?= json_encode($meta['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><?php endif; ?>
<script nonce="<?= CSP_NONCE ?>">document.documentElement.className='js'</script>
</head>
<body class="<?= $emblemOn ? 'has-emblem' : '' ?>">
<?php view('partials/sprite'); ?>
<a class="skip" href="#main">Skip to main content</a>
<?php view('partials/header', ['by' => $by, 'crumbIds' => $crumbIds, 'siteName' => $siteName]); ?>
<?php if ($ticker) { view('partials/ticker', ['items' => $ticker]); } ?>
<main id="main" tabindex="-1">
<?php foreach ($flashList as [$t, $m]): ?><div class="container"><p class="notice <?= $t === 'err' ? 'err' : 'ok' ?>" role="status"><?= e($m) ?></p></div><?php endforeach; ?>
<?= $content ?>
</main>
<?php view('partials/footer', ['siteName' => $siteName, 'footerPages' => $footerPages, 'year' => $year]); ?>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
