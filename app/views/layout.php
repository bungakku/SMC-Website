<?php
/** @var string $content @var array $meta */
$siteName = school_name('School');
$title = $meta['title'] ?? $siteName;
$fullTitle = !empty($meta['is_home']) || $title === $siteName ? $title : $title . ' | ' . $siteName;
$desc = $meta['description'] ?? (string) setting('meta_description', '');
$logoSet = (string) setting('logo', '');
$img = (empty($meta['is_home']) ? ($meta['image'] ?? '') : '') ?: (string) setting('og_image', '') ?: ($logoSet === 'assets/img/logo.webp' ? 'assets/img/og-default.jpg' : $logoSet);
$imgAbs = $img ? (preg_match('#^https?://#i', $img) ? $img : abs_url(ltrim(media_rel($img), '/'))) : '';
$apv = ap_values();
$apPreview = ap_is_preview();
if ($apPreview) {
    @header('Cache-Control: no-store');
    @header('X-Robots-Tag: noindex, nofollow');
}
$primary = $apv['primary'] ?? '#2c3b66';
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
$hdId = !empty($meta['is_home']) ? home_design_id() : '';
$hdClass = $hdId !== '' && $hdId !== HOME_DEFAULT_DESIGN ? ' hd-' . $hdId : '';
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
<?php foreach (ap_preload_fonts($apv) as $pf): ?><link rel="preload" href="<?= e(url('assets/fonts/' . $pf . '.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<?php if (!empty($meta['is_home'])): ?><link rel="stylesheet" href="<?= e(asset('css/home.css')) ?>">
<?php if (($hdCss = home_design_css()) !== ''): ?><link rel="stylesheet" href="<?= e(asset($hdCss)) ?>">
<?php endif; endif; ?>
<?php if ($emblemPath !== ''): ?><style>:root{--emblem:url("<?= $emblemPath ?>")}</style><?php endif; ?>
<style id="ap-css"><?= ap_css($apv) ?></style>
<?php if ($apPreview): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<?php if (!empty($meta['jsonld'])): ?><script type="application/ld+json"><?= json_encode($meta['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script><?php endif; ?>
<script nonce="<?= CSP_NONCE ?>">document.documentElement.className='js'</script>
</head>
<body class="<?= e(trim(($emblemOn ? 'has-emblem ' : '') . implode(' ', ap_classes($apv)) . $hdClass)) ?>"<?= $apPreview ? ' data-ap-preview="1" data-ap-skip="' . e((string) parse_url(url('admin'), PHP_URL_PATH) . '|' . (string) parse_url(url('uploads'), PHP_URL_PATH)) . '"' : '' ?>>
<?php view('partials/sprite'); ?>
<?php if (!empty($meta['is_home']) && home_design_preview() !== null) { view('partials/design_preview', ['id' => home_design_preview()]); } ?>
<a class="skip" href="#main"><?= e(lbl('site.skip')) ?></a>
<?php view('partials/header', ['by' => $by, 'crumbIds' => $crumbIds, 'siteName' => $siteName]); ?>
<?php if ($ticker) { view('partials/ticker', ['items' => $ticker]); } ?>
<main id="main" tabindex="-1">
<?php foreach ($flashList as [$t, $m]): ?><div class="container"><p class="notice <?= $t === 'err' ? 'err' : 'ok' ?>" role="status"><?= e($m) ?></p></div><?php endforeach; ?>
<?= $content ?>
</main>
<?php view('partials/footer', ['siteName' => $siteName, 'footerPages' => $footerPages, 'year' => $year]); ?>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?php if ($hdId !== '' && ($hdJs = home_design_js()) !== ''): ?><script src="<?= e(asset($hdJs)) ?>" defer></script>
<?php endif; ?>
<?php if ($apPreview): ?><script src="<?= e(asset('js/ap-preview.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
