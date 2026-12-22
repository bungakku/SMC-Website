<?php
/**
 * One-time web installer.  Upload the site, open  https://your-domain/install/ , fill the form.
 * After success DELETE the /install folder.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$BASE = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'))), '/');
header('X-Robots-Tag: noindex');
header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline'; img-src 'self' data:");

function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function slug(string $s): string { $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $s) ?? '', '-')); return $s ?: 'item'; }

/**
 * Remove the installer from the server once it has done its job (best effort).
 * Returns true when the folder is gone. Skipped on PHP's built-in development server so local test installs keep it.
 */
function installer_cleanup(string $dir): bool
{
    if (PHP_SAPI === 'cli-server') {
        return false;
    }
    foreach (glob($dir . '/*') ?: [] as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
    @unlink($dir . '/.htaccess');
    if (@rmdir($dir)) {
        return true;
    }
    @file_put_contents($dir . '/.htaccess', "Require all denied\n"); // could not remove everything: at least keep it closed
    return false;
}

$checks = [
    'PHP 8.1 or newer (found ' . PHP_VERSION . ')' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'PDO MySQL extension' => extension_loaded('pdo_mysql'),
    'GD image extension' => extension_loaded('gd'),
    'mbstring extension' => extension_loaded('mbstring'),
    'fileinfo extension' => extension_loaded('fileinfo'),
    'DOM extension' => extension_loaded('dom'),
    'uploads/ folder writable' => is_writable(ROOT . '/uploads'),
    'storage/ folder writable' => is_writable(ROOT . '/storage'),
];
$ok = !in_array(false, $checks, true);
$installed = is_file(ROOT . '/config.php');
if ($installed) {
    // Installed: say nothing about the site – just "not found". (The folder should be deleted; the admin dashboard keeps warning until it is.)
    http_response_code(404);
    header('Cache-Control: no-store');
    echo '<!doctype html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Not found</title><h1>404 – Not found</h1>';
    exit;
}
$errors = [];
$done = false;
$removed = false;
$manualConfig = '';
$v = ['db_host' => 'localhost', 'db_name' => '', 'db_user' => '', 'site_name' => "St. Mary's Cathedral Higher Secondary School", 'admin_name' => '', 'admin_user' => '', 'admin_email' => '', 'timezone' => 'Asia/Kolkata', 'demo' => '1'];

if (!$installed && $ok && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    foreach (array_keys($v) as $k) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $v['demo'] = isset($_POST['demo']) ? '1' : '0';
    $dbPass = (string) ($_POST['db_pass'] ?? '');
    $pw = (string) ($_POST['admin_pass'] ?? '');
    foreach (['db_host' => 'Database host', 'db_name' => 'Database name', 'db_user' => 'Database user', 'site_name' => 'School name', 'admin_name' => 'Admin name'] as $k => $l) {
        if ($v[$k] === '') { $errors[] = "$l is required."; }
    }
    if (!filter_var($v['admin_email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid admin email.'; }
    $v['admin_user'] = strtolower($v['admin_user']);
    if ($v['admin_user'] !== '' && !preg_match('/^[a-z0-9][a-z0-9._-]{2,39}$/', $v['admin_user'])) { $errors[] = 'User ID must be 3–40 characters: letters, numbers, dot, dash or underscore (no spaces or @).'; }
    if (strlen($pw) < 10 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) { $errors[] = 'Admin password needs at least 10 characters with letters and numbers.'; }
    if ($pw !== (string) ($_POST['admin_pass2'] ?? '')) { $errors[] = 'The two passwords do not match.'; }
    if (!in_array($v['timezone'], DateTimeZone::listIdentifiers(), true)) { $v['timezone'] = 'Asia/Kolkata'; }

    if (!$errors) {
        try {
            $pdo = new PDO('mysql:host=' . $v['db_host'] . ';dbname=' . $v['db_name'] . ';charset=utf8mb4', $v['db_user'], $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        } catch (PDOException $e) {
            $errors[] = 'Could not connect to the database: ' . $e->getMessage();
        }
    }
    if (!$errors) {
        try {
            $has = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
            if ($has && (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
                throw new RuntimeException('This database already contains a site. Use a new, empty database (or remove the existing tables first).');
            }
            date_default_timezone_set($v['timezone']);
            $pdo->exec("SET time_zone = '" . date('P') . "'");
            foreach (preg_split('/;\s*\n/', (string) file_get_contents(__DIR__ . '/schema.sql')) as $stmt) {
                if (trim($stmt) !== '') { $pdo->exec($stmt); }
            }
            require_once __DIR__ . '/lorem.php';
            $demo = $v['demo'] === '1';
            $now = date('Y-m-d H:i:s');
            $pdo->beginTransaction();

            // admin user
            $algo = in_array('argon2id', password_algos(), true) ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
            $pdo->prepare('INSERT INTO users (name, username, email, password_hash, role, active, created_at) VALUES (?,?,?,?,?,1,?)')
                ->execute([$v['admin_name'], $v['admin_user'] !== '' ? $v['admin_user'] : null, strtolower($v['admin_email']), password_hash($pw, $algo), 'admin', $now]);

            // settings
            $set = [
                'site_name' => $v['site_name'], 'tagline' => 'Lerie – Kohima', 'logo' => 'assets/img/logo.webp', 'hero_emblem' => '1', 'motto' => 'Truth, Love & Service',
                'ticker_label' => 'Latest', 'ticker_speed' => '60', 'home_items' => '4', 'db_version' => '6',
                'color_primary' => '#2c3b66', 'color_accent' => '#c8962e',
                'res_max_internal' => '10', 'res_max_external' => '70', 'res_max_practical' => '20', 'res_code_label' => 'Code', 'res_period_mode' => 'auto',
                'contact_to_email' => strtolower($v['admin_email']),
            ];
            if ($demo) {
                $set += [
                    'home_welcome_title' => 'Lorem ipsum dolor sit amet',
                    'meta_description' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore.',
                    'footer_about' => "Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.",
                    'address' => "Lorem ipsum dolor sit amet,\nLerie, Kohima, Nagaland",
                    'phone' => '+91 00000 00000', 'email' => 'info@example.com',
                    // placeholder profile links so the social icons are visible – replace in Settings → Links & footer
                    'facebook' => 'https://www.facebook.com/', 'instagram' => 'https://www.instagram.com/', 'youtube' => 'https://www.youtube.com/',
                    'office_hours' => "Lorem ipsum: 00:00 – 00:00\nDolor sit: 00:00 – 00:00",
                ];
            }
            $ins = $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?,?)');
            foreach ($set as $k => $val) { $ins->execute([$k, $val]); }

            // pages
            $placeholder = '<p>Content for this page will be added soon.</p>';
            $pg = $pdo->prepare('INSERT INTO pages (parent_id, title, slug, template, body, show_in_menu, show_in_footer, sort_order, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $add = function (int $parent, string $title, string $tpl, int $order, bool $footer = false, ?string $slug = null, ?string $body = null) use ($pg, $pdo, $now, $placeholder, $demo): int {
                $pg->execute([$parent, $title, $slug ?? slug($title), $tpl, $body ?? ($demo ? lorem_page($slug ?? slug($title)) : ($tpl === 'home' ? '' : $placeholder)), 1, $footer ? 1 : 0, $order, 'published', $now, $now]);
                return (int) $pdo->lastInsertId();
            };
            $homeId = $add(0, 'Home', 'home', 1, false, 'home');
            if ($demo) { $pdo->prepare('UPDATE pages SET image = ? WHERE id = ?')->execute(['assets/img/placeholder/photo-3.jpg', $homeId]); }
            $about = $add(0, 'About Us', 'default', 2);
            $add($about, 'Vision', 'default', 1);
            $add($about, 'Mission', 'default', 2);
            $add($about, 'Staff', 'default', 3);
            $add($about, 'NBSE Mandatory Public Disclosure', 'default', 4, true, 'nbse-mandatory-public-disclosure');
            $acad = $add(0, 'Academics', 'default', 3);
            $add($acad, 'Exam Results', 'results', 1, true, 'exam-results', $demo ? lorem_page('exam-results') : '');
            $fac = $add(0, 'Facilities', 'default', 4);
            $add($fac, 'Hostel & Transport', 'default', 1, false, 'hostel-transport');
            $adm = $add(0, 'Admissions', 'default', 5, true, 'admissions');
            $add($adm, 'Fee Structure', 'default', 1, true, 'fee-structure');
            $add(0, 'News & Events', 'news', 6, false, 'news', $demo ? lorem_page('news') : '');
            $add(0, 'Photo Gallery', 'gallery', 7, false, 'gallery', $demo ? lorem_page('gallery') : '');
            $add(0, 'Contact', 'contact', 8, true, 'contact', $demo ? lorem_page('contact') : '');

            // categories
            $cat = $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (?,?,?)');
            foreach (['News', 'Announcements', 'Events'] as $i => $c) { $cat->execute([$c, slug($c), $i + 1]); }

            // banners (temporary placeholder images – replace in Admin > Home banners)
            $bn = $pdo->prepare('INSERT INTO banners (title, subtitle, image, link_url, link_text, sort_order, status) VALUES (?,?,?,?,?,?,1)');
            if ($demo) {
                $bn->execute([trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('~<\s*br\s*/?\s*>~i', ' ', $v['site_name']))), 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 'assets/img/placeholder/hero-1.jpg', 'admissions', 'Lorem ipsum', 1]);
                $bn->execute(['Lorem ipsum dolor sit amet', 'Sed do eiusmod tempor incididunt ut labore.', 'assets/img/placeholder/hero-2.jpg', 'news', 'Read more', 2]);
                $bn->execute(['Consectetur adipiscing elit', 'Ut enim ad minim veniam, quis nostrud.', 'assets/img/placeholder/hero-3.jpg', 'gallery', 'View gallery', 3]);
            } else {
                $bn->execute([trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('~<\s*br\s*/?\s*>~i', ' ', $v['site_name']))), 'Lerie – Kohima', 'assets/img/placeholder/hero-1.jpg', null, null, 1]);
                $bn->execute(['News & Announcements', null, 'assets/img/placeholder/hero-2.jpg', 'news', 'Read latest news', 2]);
                $bn->execute(['Photo Gallery', null, 'assets/img/placeholder/hero-3.jpg', 'gallery', 'View photos', 3]);
            }

            if ($demo) {
                $tk = $pdo->prepare('INSERT INTO ticker_items (text, url, new_tab, sort_order, status, created_at, updated_at) VALUES (?,?,?,?,1,?,?)');
                foreach (['Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 'Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.', 'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.'] as $i => $t) {
                    $tk->execute([$t, null, 0, $i + 1, $now, $now]);
                }
                $po = $pdo->prepare("INSERT INTO posts (title, slug, excerpt, body, image, category_id, status, publish_at, event_date, pinned, created_at, updated_at) VALUES (?,?,?,?,?,?, 'published', ?,?,?,?,?)");
                $ago = fn(int $h) => date('Y-m-d H:i:s', time() - $h * 3600);
                $at = fn(int $d, string $t) => date('Y-m-d ' . $t, strtotime("+$d days"));
                $ex = ['Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor.', 'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi.', 'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum.', 'Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia.'];
                $body = lorem_p(0) . lorem_p(1);
                // [title, category (1 news, 2 notices, 3 events), hours ago, event datetime, pinned, image]
                $rows = [
                    ['Lorem ipsum dolor sit amet', 3, 30, $at(5, '09:30:00'), 0, null],
                    ['Consectetur adipiscing elit sed do', 3, 50, $at(12, '00:00:00'), 1, null],
                    ['Eiusmod tempor incididunt ut labore', 3, 20, $at(18, '17:00:00'), 0, null],
                    ['Ut enim ad minim veniam quis', 3, 60, $at(30, '10:00:00'), 0, null],
                    ['Duis aute irure dolor in reprehenderit', 1, 8, null, 0, 'assets/img/placeholder/photo-2.jpg'],
                    ['Excepteur sint occaecat cupidatat non', 1, 30, null, 0, 'assets/img/placeholder/photo-4.jpg'],
                    ['Sunt in culpa qui officia deserunt', 1, 72, null, 0, null],
                    ['Nemo enim ipsam voluptatem quia', 1, 120, null, 0, null],
                    ['Lorem ipsum notice dolor sit amet', 2, 12, null, 1, null],
                    ['Consectetur adipiscing elit sed do', 2, 36, null, 0, null],
                    ['Eiusmod tempor incididunt ut labore', 2, 96, null, 0, null],
                    ['Ut enim ad minim veniam quis nostrud', 2, 200, null, 0, null],
                ];
                foreach ($rows as $i => [$t, $c, $h, $ev, $pin, $img]) {
                    $po->execute([$t, slug($t) . '-' . ($i + 1), $ex[$i % 4], $body, $img, $c, $ago($h), $ev, $pin, $now, $now]);
                }
                $pdo->prepare('INSERT INTO albums (title, slug, description, sort_order, status, created_at) VALUES (?,?,?,?,1,?)')->execute(['Lorem ipsum album', 'lorem-ipsum-album', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 1, $now]);
                $aid = (int) $pdo->lastInsertId();
                $ph = $pdo->prepare('INSERT INTO album_photos (album_id, image, thumb, caption, sort_order) VALUES (?,?,?,?,?)');
                for ($i = 1; $i <= 6; $i++) { $ph->execute([$aid, "assets/img/placeholder/photo-$i.jpg", "assets/img/placeholder/photo-$i-t.jpg", null, $i]); }
            }
            $pdo->commit();

            // config.php
            $config = "<?php\n// Generated by the installer. Keep this file private.\nreturn " . var_export([
                'db_host' => $v['db_host'], 'db_name' => $v['db_name'], 'db_user' => $v['db_user'], 'db_pass' => $dbPass,
                'timezone' => $v['timezone'], 'secret' => bin2hex(random_bytes(32)), 'debug' => false,
            ], true) . ";\n";
            if (@file_put_contents(ROOT . '/config.php', $config, LOCK_EX) === false) {
                $manualConfig = $config;
            } else {
                @chmod(ROOT . '/config.php', 0640);
            }
            @mkdir(ROOT . '/storage/sessions', 0755, true);
            @file_put_contents(__DIR__ . '/.htaccess', "Require all denied\n");
            $done = true;
            $removed = $manualConfig === '' && installer_cleanup(__DIR__); // keep the folder if config.php still has to be created by hand
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
            $errors[] = 'Installation failed: ' . $e->getMessage();
        }
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Install – School Website</title>
<style>
body{margin:0;font:16px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif;background:#f5f2ed;color:#1f1a1d}
main{max-width:44rem;margin:2rem auto;padding:0 1rem 4rem}
h1{font:600 1.9rem Georgia,serif;margin:.2rem 0 .3rem;color:#2c3b66}h2{font:600 1.15rem Georgia,serif;margin:1.6rem 0 .6rem}
.card{background:#fff;border:1px solid #e6e0d8;border-radius:8px;padding:1.4rem 1.5rem;margin:1rem 0}
label{display:block;font-weight:600;font-size:.9rem;margin:.9rem 0 .25rem}input,select{width:100%;padding:.65rem .8rem;border:1.5px solid #d6cdc0;border-radius:6px;font:inherit}
.row{display:grid;grid-template-columns:1fr 1fr;gap:0 1rem}@media(max-width:600px){.row{grid-template-columns:1fr}}
button{margin-top:1.4rem;background:#2c3b66;color:#fff;border:0;border-radius:6px;padding:.8rem 1.6rem;font:600 1rem inherit;cursor:pointer}button:hover{background:#4f1219}
.ok{color:#14663a}.bad{color:#9b1c1c;font-weight:600}ul{list-style:none;padding:0;margin:0}li{padding:.2rem 0}
.err{background:#fdecec;border:1px solid #f0bcbc;color:#9b1c1c;border-radius:6px;padding:.8rem 1rem;margin:1rem 0}.err ul{list-style:disc;padding-left:1.2rem}
.hint{color:#6f656b;font-size:.85rem}.chk{display:flex;gap:.5rem;align-items:center;font-weight:500}.chk input{width:auto}
textarea{width:100%;min-height:12rem;font:13px/1.4 monospace}code{background:#efe9df;padding:.1rem .35rem;border-radius:5px}
a.btn{display:inline-block;margin-top:1rem;background:#2c3b66;color:#fff;padding:.8rem 1.6rem;border-radius:6px;text-decoration:none;font-weight:600}
</style></head><body><main>
<h1>School website installer</h1>
<?php if ($done): ?>
  <div class="card">
    <h2 class="ok" style="margin-top:0">Installation complete ✔</h2>
    <?php if ($manualConfig): ?>
      <p class="bad">Could not write <code>config.php</code> automatically. Create a file named <code>config.php</code> in the site root with this exact content, then continue:</p>
      <textarea readonly onclick="this.select()"><?= h($manualConfig) ?></textarea>
    <?php endif; ?>
    <ol><?php if ($removed): ?><li>The installer has <strong>removed itself</strong> from the server – nothing to delete.</li>
    <?php else: ?><li><strong>Delete the <code>/install</code> folder</strong> now (Hostinger File Manager).<?= PHP_SAPI === 'cli-server' ? ' <em>(Kept because this is a local development server.)</em>' : '' ?></li><?php endif; ?>
    <li>Sign in at <a href="<?= h($BASE) ?>/admin/login"><?= h($BASE) ?>/admin/login</a> with the email and password you just set.</li>
    <li>Open <em>Site settings</em> to add the logo, address, phone and email.</li></ol>
    <a class="btn" href="<?= h($BASE) ?>/admin/login">Go to admin sign in</a>
  </div>
<?php else: ?>
  <p class="hint">Requirements check &amp; one-time setup. Takes about a minute. Create an empty MySQL database in Hostinger hPanel first.</p>
  <div class="card"><h2 style="margin-top:0">1. Server check</h2><ul>
    <?php foreach ($checks as $l => $pass): ?><li class="<?= $pass ? 'ok' : 'bad' ?>"><?= $pass ? '✔' : '✘' ?> <?= h($l) ?></li><?php endforeach; ?></ul></div>
  <?php if ($ok): ?>
  <?php if ($errors): ?><div class="err" role="alert"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" class="card" autocomplete="off">
    <h2 style="margin-top:0">2. Database</h2>
    <div class="row"><div><label for="db_host">Host</label><input id="db_host" name="db_host" value="<?= h($v['db_host']) ?>" required></div><div><label for="db_name">Database name</label><input id="db_name" name="db_name" value="<?= h($v['db_name']) ?>" required></div>
    <div><label for="db_user">Database user</label><input id="db_user" name="db_user" value="<?= h($v['db_user']) ?>" required></div><div><label for="db_pass">Database password</label><input id="db_pass" type="password" name="db_pass" autocomplete="new-password"></div></div>
    <h2>3. School &amp; admin account</h2>
    <label for="site_name">School name</label><input id="site_name" name="site_name" value="<?= h($v['site_name']) ?>" required>
    <div class="row"><div><label for="admin_user">Admin user ID (optional)</label><input id="admin_user" name="admin_user" value="<?= h($v['admin_user']) ?>" maxlength="40" autocapitalize="none" spellcheck="false" placeholder="e.g. smcadmin"><span class="hint">Sign in with this or the email. Letters, numbers, . _ - only.</span></div><div></div></div>
    <div class="row"><div><label for="admin_name">Your name</label><input id="admin_name" name="admin_name" value="<?= h($v['admin_name']) ?>" required></div><div><label for="admin_email">Admin email (login)</label><input id="admin_email" type="email" name="admin_email" value="<?= h($v['admin_email']) ?>" required></div>
    <div><label for="admin_pass">Password</label><input id="admin_pass" type="password" name="admin_pass" required autocomplete="new-password"><span class="hint">10+ characters, letters and numbers</span></div><div><label for="admin_pass2">Repeat password</label><input id="admin_pass2" type="password" name="admin_pass2" required autocomplete="new-password"></div></div>
    <label for="timezone">Time zone</label><input id="timezone" name="timezone" value="<?= h($v['timezone']) ?>" required>
    <label class="chk"><input type="checkbox" name="demo" value="1" <?= $v['demo'] === '1' ? 'checked' : '' ?>> Add Lorem Ipsum sample content – page text, ticker, events, news, notices, photos (replace or delete later from the dashboard)</label>
    <button type="submit">Install website</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</main></body></html>
