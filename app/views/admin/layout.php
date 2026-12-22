<?php
/** @var string $content @var string $title */
$u = auth_user();
$path = request_path();
$unread = can('content') ? (int) DB::val('SELECT COUNT(*) FROM messages WHERE is_read = 0') : 0;
$groups = [];
if (can('content')) {
    $groups['Website'] = [
        ['admin', 'Dashboard', 'home'], ['admin/c/pages', 'Pages & menu', 'file'], ['admin/c/ticker', 'News ticker', 'news'], ['admin/c/posts', 'News & posts', 'news'],
        ['admin/c/categories', 'Post categories', 'file'], ['admin/c/banners', 'Home banners', 'image'], ['admin/c/albums', 'Photo gallery', 'image'], ['admin/c/videos', 'YouTube videos', 'play'],
        ['admin/c/documents', 'Documents', 'file'], ['admin/media', 'Media library', 'image'], ['admin/messages', 'Messages', 'mail', $unread],
    ];
} else {
    $groups['Website'] = [['admin', 'Dashboard', 'home']];
}
if (can('results')) {
    $groups['Exam results'] = [['admin/results', 'All results', 'award'], ['admin/results/sheet', 'Class sheet', 'award'], ['admin/results/import', 'Import / export', 'file'], ['admin/results/schemes', 'Marking schemes', 'file'], ['admin/results/norms', 'NBSE norms by class', 'file'], ['admin/results/settings', 'Results settings', 'file']];
}
$site = [];
if (can('settings')) { $site[] = ['admin/appearance', 'Appearance', 'file']; }
if (can('settings')) { $site[] = ['admin/home-design', 'Home page design', 'file']; }
if (can('settings')) { $site[] = ['admin/settings', 'Site settings', 'file']; }
if (can('settings')) { $site[] = ['admin/labels', 'Texts & labels', 'file']; }
if (can('users')) { $site[] = ['admin/c/users', 'Users', 'file']; }
if (can('backup')) { $site[] = ['admin/backup', 'Backups', 'file']; }
if (can('settings')) { $site[] = ['admin/system', 'System check', 'file']; }
$site[] = ['admin/account', 'My account', 'file'];
$groups['Site'] = $site;
$siteName = school_name('School');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> – Admin</title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<?php if (setting('favicon') ?: setting('logo')): ?><link rel="icon" href="<?= e(media_url((string) (setting('favicon') ?: setting('logo')))) ?>"><?php endif; ?>
</head>
<body data-base="<?= e(BASE) ?>" data-assets="<?= e(url('assets')) ?>" data-v="<?= e(APP_VERSION) ?>" data-csrf="<?= e(csrf_token()) ?>">
<a class="skip" href="#main">Skip to content</a>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <a class="logo" href="<?= e(url('admin')) ?>"><?php if (setting('logo')): ?><img src="<?= e(media_url((string) setting('logo'))) ?>" alt="" width="36" height="36"><?php endif; ?><span><?= e($siteName) ?><small>Admin panel</small></span></a>
    <nav aria-label="Admin">
      <?php foreach ($groups as $g => $items): ?>
        <p class="grp"><?= e($g) ?></p>
        <ul>
        <?php foreach ($items as $it):
            $active = $it[0] === 'admin' ? $path === 'admin' : (str_starts_with($path, $it[0]) && ($it[0] !== 'admin/results' || $path === 'admin/results' || preg_match('#^admin/results/\d+|admin/results/new#', $path))); ?>
          <li><a href="<?= e(url($it[0])) ?>"<?= $active ? ' class="on" aria-current="page"' : '' ?>><?= e($it[1]) ?><?php if (!empty($it[3])): ?><span class="count"><?= (int) $it[3] ?></span><?php endif; ?></a></li>
        <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="main-col">
    <header class="topbar">
      <button type="button" class="menu-btn" data-side-toggle aria-controls="sidebar" aria-expanded="false">☰ <span>Menu</span></button>
      <div class="top-actions">
        <a href="<?= e(url('')) ?>" target="_blank" rel="noopener">View website ↗</a>
        <span class="who"><?= e($u['name'] ?? '') ?></span>
        <form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?><button class="btn small ghost" type="submit">Log out</button></form>
      </div>
    </header>
    <main id="main" class="content<?= !empty($wide) ? ' wide' : '' ?>" tabindex="-1">
      <?php foreach (flashes() as [$t, $m]): ?><p class="flash <?= $t === 'err' ? 'err' : 'ok' ?>" role="status"><?= $t === 'err' ? $m : e($m) ?></p><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
