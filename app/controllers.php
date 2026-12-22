<?php
declare(strict_types=1);

function find_page(array $segs): ?array
{
    $parent = 0;
    $found = null;
    foreach ($segs as $s) {
        $found = null;
        foreach (all_pages() as $p) {
            if ((int) $p['parent_id'] === $parent && $p['slug'] === $s) {
                $found = $p;
                break;
            }
        }
        if (!$found) {
            return null;
        }
        $parent = (int) $found['id'];
    }
    return $found;
}

function breadcrumbs(array $page): array
{
    $pages = all_pages();
    $trail = [$page];
    $guard = 0;
    while ((int) $page['parent_id'] > 0 && isset($pages[(int) $page['parent_id']]) && $guard++ < 8) {
        $page = $pages[(int) $page['parent_id']];
        array_unshift($trail, $page);
    }
    return $trail;
}

function section_nav(array $page): array
{
    $trail = breadcrumbs($page);
    $root = $trail[0];
    $kids = [];
    foreach (all_pages() as $p) {
        $kids[(int) $p['parent_id']][] = $p;
    }
    return ['root' => $root, 'kids' => $kids];
}

function page_meta(array $page): array
{
    return [
        'title' => ($page['meta_title'] ?: $page['title']),
        'description' => ($page['meta_desc'] ?: excerpt($page['body'] ?? '', 155)),
        'image' => $page['image'] ?? '',
        'canonical' => abs_url(page_path($page) === 'home' ? '' : page_path($page)),
    ];
}

function site_dispatch(string $method, string $path): void
{
    if ($path === '') {
        site_home();
        return;
    }
    $segs = explode('/', $path);
    $page = find_page($segs);
    if ($page) {
        site_page($page, $method);
        return;
    }
    if (count($segs) >= 2 && $method === 'GET') {
        $slug = array_pop($segs);
        $parent = find_page($segs);
        if ($parent && $parent['template'] === 'news') {
            news_show($parent, $slug);
            return;
        }
        if ($parent && $parent['template'] === 'gallery') {
            album_show($parent, $slug);
            return;
        }
    }
    abort(404, 'The page you are looking for does not exist.');
}

function site_page(array $page, string $method): void
{
    switch ($page['template']) {
        case 'home':
            redirect(url(''), 301);
        case 'news':
            site_news($page);
            return;
        case 'gallery':
            site_gallery($page);
            return;
        case 'results':
            site_results($page, $method);
            return;
        case 'contact':
            site_contact($page, $method);
            return;
    }
    if ($method !== 'GET') {
        abort(404);
    }
    $docs = DB::all('SELECT * FROM documents WHERE page_id = ? AND status = 1 ORDER BY sort_order, id', [$page['id']]);
    render_page('templates/default', ['page' => $page, 'docs' => $docs, 'nav' => section_nav($page), 'crumbs' => breadcrumbs($page)], page_meta($page));
}

function site_home(): void
{
    $page = template_page('home') ?? ['id' => 0, 'title' => school_name('Home'), 'body' => '', 'image' => '', 'meta_title' => '', 'meta_desc' => '', 'template' => 'home', 'slug' => 'home', 'parent_id' => 0];
    $banners = DB::all('SELECT * FROM banners WHERE status = 1 ORDER BY sort_order, id');
    $feed = home_feed();
    $videos = DB::all('SELECT * FROM videos WHERE status = 1 ORDER BY sort_order, id LIMIT 6');
    $photos = DB::all('SELECT ph.*, a.title AS album_title FROM album_photos ph JOIN albums a ON a.id = ph.album_id AND a.status = 1 ORDER BY ph.id DESC LIMIT 8');
    $docs = $page['id'] ? DB::all('SELECT * FROM documents WHERE page_id = ? AND status = 1 ORDER BY sort_order, id', [$page['id']]) : [];
    $meta = page_meta($page) + [];
    $meta['title'] = $page['meta_title'] ?: school_name((string) $page['title']);
    $meta['description'] = $page['meta_desc'] ?: (string) setting('meta_description', excerpt($page['body'], 155));
    $meta['canonical'] = abs_url('');
    if (home_design_preview() !== null) {
        @header('Cache-Control: no-store');
        @header('X-Robots-Tag: noindex, nofollow');
        $meta['noindex'] = true;
    }
    $meta['jsonld'] = [
        '@context' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => school_name(''),
        'url' => abs_url(''), 'logo' => media_url((string) setting('logo')) ? abs_url(ltrim(media_rel((string) setting('logo')), '/')) : null,
        'telephone' => setting('phone') ?: null, 'email' => setting('email') ?: null,
        'address' => setting('address') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('address')] : null,
    ];
    $meta['jsonld'] = array_filter($meta['jsonld'], fn($v) => $v !== null);
    render_page('templates/home', compact('page', 'banners', 'feed', 'videos', 'photos', 'docs'), $meta + ['is_home' => true]);
}

/** How many entries a home-page column shows (events | news | notices): own setting, else the old shared one, else 4; always 1-10. */
function home_count(string $col): int
{
    $v = setting('home_items_' . $col, '');
    if ($v === '' || !is_numeric($v)) {
        $v = setting('home_items', '4');
    }
    return max(1, min(10, is_numeric($v) ? (int) $v : 4));
}

/** Posts for the home-page "Events, Campus News & Notices" section. */
function home_feed(): array
{
    $cats = DB::all('SELECT id, name, slug FROM categories ORDER BY sort_order, id');
    $find = function (string $key, array $slugs) use ($cats) {
        $want = (int) setting($key, 0);
        foreach ($cats as $c) {
            if ($want && (int) $c['id'] === $want) {
                return $c;
            }
        }
        foreach ($slugs as $sl) {
            foreach ($cats as $c) {
                if ($c['slug'] === $sl) {
                    return $c;
                }
            }
        }
        return null;
    };
    $defs = [
        'events'  => ['home_cat_events', ['events', 'event']],
        'news'    => ['home_cat_news', ['news', 'campus-news']],
        'notices' => ['home_cat_notices', ['announcements', 'notices', 'notice', 'announcement']],
    ];
    $sql = 'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, (SELECT COUNT(*) FROM post_attachments a WHERE a.post_id = p.id) AS att_n '
        . 'FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . post_visible_sql() . ' AND p.category_id = ? ';
    $out = [];
    $today = strtotime('today');
    foreach ($defs as $k => [$key, $slugs]) {
        $n = home_count($k);
        $cat = $find($key, $slugs);
        $items = [];
        if ($cat) {
            $items = DB::all($sql . 'ORDER BY p.pinned DESC, p.publish_at DESC, p.id DESC LIMIT ' . ($k === 'events' ? 60 : $n), [now(), (int) $cat['id']]);
        }
        if ($k === 'events') {
            foreach ($items as &$it) {
                $it['_when'] = strtotime((string) ($it['event_date'] ?: $it['publish_at']));
                $it['_upcoming'] = !empty($it['event_date']) && $it['_when'] >= $today;
                $it['_today'] = !empty($it['event_date']) && date('Y-m-d', $it['_when']) === date('Y-m-d');
            }
            unset($it);
            usort($items, function ($a, $b) {
                if ($a['_upcoming'] !== $b['_upcoming']) {
                    return $a['_upcoming'] ? -1 : 1;
                }
                if ($a['_upcoming']) {
                    return [(int) !$a['pinned'], $a['_when']] <=> [(int) !$b['pinned'], $b['_when']];
                }
                return $b['_when'] <=> $a['_when'];
            });
            $items = array_slice($items, 0, $n);
        }
        $out[$k] = ['cat' => $cat, 'items' => $items, 'n' => $n];
    }
    return $out;
}

function post_card_data(): string
{
    return 'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM posts p LEFT JOIN categories c ON c.id = p.category_id';
}

function site_news(array $page): void
{
    $per = 9;
    $catSlug = clean_text($_GET['cat'] ?? '', 120);
    $cats = DB::all('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND ' . post_visible_sql() . ') AS n FROM categories c ORDER BY c.sort_order, c.name', [now()]);
    $cat = null;
    foreach ($cats as $c) {
        if ($c['slug'] === $catSlug) {
            $cat = $c;
        }
    }
    $where = post_visible_sql() . ($cat ? ' AND p.category_id = ?' : '');
    $params = $cat ? [now(), $cat['id']] : [now()];
    $total = (int) DB::val("SELECT COUNT(*) FROM posts p WHERE $where", $params);
    [$pg, $pages, $off] = paginate($total, $per, (int) ($_GET['page'] ?? 1));
    $posts = DB::all(post_card_data() . " WHERE $where ORDER BY p.publish_at DESC, p.id DESC LIMIT $per OFFSET $off", $params);
    $base = page_url($page);
    if (!empty($_GET['partial'])) {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Has-More: ' . ($pg < $pages ? '1' : '0'));
        view('partials/post_cards', ['posts' => $posts, 'newsBase' => $base]);
        return;
    }
    $meta = page_meta($page);
    if ($pg > 1) {
        $meta['title'] .= ' – Page ' . $pg;
    }
    render_page('templates/news', compact('page', 'posts', 'cats', 'cat', 'pg', 'pages', 'total') + ['newsBase' => $base, 'crumbs' => breadcrumbs($page), 'docs' => []], $meta);
}

function news_show(array $parent, string $slug): void
{
    $post = DB::one(post_card_data() . ' WHERE p.slug = ? AND ' . post_visible_sql(), [$slug, now()]);
    if (!$post) {
        abort(404, 'This post is not available.');
    }
    $att = DB::all('SELECT * FROM post_attachments WHERE post_id = ? ORDER BY sort_order, id', [$post['id']]);
    $prev = DB::one('SELECT slug, title FROM posts p WHERE ' . post_visible_sql() . ' AND (p.publish_at < ? OR (p.publish_at = ? AND p.id < ?)) ORDER BY p.publish_at DESC, p.id DESC LIMIT 1', [now(), $post['publish_at'], $post['publish_at'], $post['id']]);
    $next = DB::one('SELECT slug, title FROM posts p WHERE ' . post_visible_sql() . ' AND (p.publish_at > ? OR (p.publish_at = ? AND p.id > ?)) ORDER BY p.publish_at ASC, p.id ASC LIMIT 1', [now(), $post['publish_at'], $post['publish_at'], $post['id']]);
    $base = page_url($parent);
    $meta = [
        'title' => $post['title'], 'description' => $post['excerpt'] ?: excerpt($post['body'], 155), 'image' => $post['image'],
        'canonical' => abs_url(page_path($parent) . '/' . $post['slug']), 'type' => 'article',
        'jsonld' => ['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $post['title'], 'datePublished' => date('c', strtotime($post['publish_at'])),
            'image' => $post['image'] ? abs_url(ltrim(media_rel($post['image']), '/')) : null, 'publisher' => ['@type' => 'Organization', 'name' => school_name('')]],
    ];
    $meta['jsonld'] = array_filter($meta['jsonld'], fn($v) => $v !== null);
    render_page('templates/post', compact('post', 'att', 'prev', 'next', 'parent') + ['newsBase' => $base, 'crumbs' => breadcrumbs($parent)], $meta);
}

function site_gallery(array $page): void
{
    $albums = DB::all('SELECT a.*, (SELECT COUNT(*) FROM album_photos WHERE album_id = a.id) AS n, (SELECT thumb FROM album_photos WHERE album_id = a.id ORDER BY sort_order, id LIMIT 1) AS first_thumb, (SELECT image FROM album_photos WHERE album_id = a.id ORDER BY sort_order, id LIMIT 1) AS first_img FROM albums a WHERE a.status = 1 ORDER BY a.sort_order, a.id DESC');
    render_page('templates/gallery', ['page' => $page, 'albums' => $albums, 'galBase' => page_url($page), 'crumbs' => breadcrumbs($page), 'docs' => []], page_meta($page));
}

function album_show(array $parent, string $slug): void
{
    $album = DB::one('SELECT * FROM albums WHERE slug = ? AND status = 1', [$slug]);
    if (!$album) {
        abort(404, 'Album not found.');
    }
    $photos = DB::all('SELECT * FROM album_photos WHERE album_id = ? ORDER BY sort_order, id', [$album['id']]);
    $meta = ['title' => $album['title'], 'description' => excerpt($album['description'], 155) ?: 'Photo album: ' . $album['title'], 'image' => $album['cover'] ?: ($photos[0]['image'] ?? ''), 'canonical' => abs_url(page_path($parent) . '/' . $album['slug'])];
    render_page('templates/album', compact('album', 'photos', 'parent') + ['galBase' => page_url($parent), 'crumbs' => breadcrumbs($parent)], $meta);
}

function site_results(array $page, string $method): void
{
    $found = null;
    $error = '';
    $searched = false;
    $old = ['roll' => '', 'class' => '', 'term' => '', 'year' => ''];
    $rurl = page_url($page);

    if ($method === 'GET' && isset($_GET['marksheet'])) {
        $id = (int) $_GET['marksheet'];
        $k = (string) ($_GET['k'] ?? '');
        if (!hash_equals(res_sig($id), $k)) {
            abort(404);
        }
        $r = DB::one('SELECT * FROM results WHERE id = ? AND status = 1', [$id]);
        if (!$r) {
            abort(404);
        }
        $subs = DB::all('SELECT * FROM result_subjects WHERE result_id = ? ORDER BY sort_order', [$id]);
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: private, no-store');
        view('templates/marksheet', ['r' => $r, 'subs' => $subs, 'mx' => res_max()]);
        return;
    }

    if ($method === 'POST') {
        csrf_check();
        $searched = true;
        $old = ['roll' => clean_text($_POST['roll'] ?? '', 40), 'class' => clean_text($_POST['class'] ?? '', 40), 'term' => clean_text($_POST['term'] ?? '', 60), 'year' => clean_text($_POST['year'] ?? '', 20)];
        if (rate_limited('res:' . client_ip(), 15, 600)) {
            http_response_code(429);
            $error = 'Too many searches. Please wait a few minutes and try again.';
        } elseif (in_array('', $old, true)) {
            $error = 'Please fill in all the fields.';
        } else {
            $found = DB::one('SELECT * FROM results WHERE lookup_key = ? AND status = 1', [res_key($old['roll'], $old['class'], $old['term'], $old['year'])]);
            if (!$found) {
                $error = 'No result found for the details entered. Please check them and try again.';
            }
        }
    }
    if ($found) {
        header('Cache-Control: private, no-store');
    }
    $subs = $found ? DB::all('SELECT * FROM result_subjects WHERE result_id = ? ORDER BY sort_order', [$found['id']]) : [];
    $meta = page_meta($page);
    if ($searched) {
        $meta['noindex'] = true;
    }
    render_page('templates/results', ['page' => $page, 'found' => $found, 'subs' => $subs, 'error' => $error, 'old' => $old, 'opts' => res_options(), 'mx' => res_max(), 'rurl' => $rurl, 'crumbs' => breadcrumbs($page), 'docs' => DB::all('SELECT * FROM documents WHERE page_id = ? AND status = 1 ORDER BY sort_order, id', [$page['id']])], $meta);
}

function site_contact(array $page, string $method): void
{
    session_boot();
    $errors = [];
    $old = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
    $curl = page_url($page);
    if ($method === 'POST') {
        csrf_check();
        foreach ($old as $k => $_) {
            $in = $_POST[$k] ?? '';
            $old[$k] = $k === 'message' ? mb_substr(trim(is_scalar($in) ? (string) $in : ''), 0, 3000) : clean_text($in, $k === 'email' ? 190 : 200);
        }
        $tooFast = time() - (int) ($_SESSION['ct'] ?? 0) < 3;
        if (!empty($_POST['website']) || $tooFast) {
            flash(lbl('contact.thanks'));
            redirect($curl);
        }
        if ($old['name'] === '') {
            $errors[] = 'Please enter your name.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($old['message']) < 10) {
            $errors[] = 'Please write a message (at least 10 characters).';
        }
        if (!$errors && (rate_limited('contact:' . client_ip(), 5, 3600) || rate_limited('contact:all', 120, 3600))) {
            $errors[] = 'You have sent several messages recently. Please try again later.';
        }
        if (!$errors) {
            DB::insert('messages', $old + ['ip' => client_ip(), 'is_read' => 0, 'created_at' => now()]);
            $to = (string) setting('contact_to_email', '');
            if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $subject = '[' . school_name('') . '] ' . ($old['subject'] ?: 'New contact message');
                $body = "Name: {$old['name']}\nEmail: {$old['email']}\nPhone: {$old['phone']}\n\n{$old['message']}";
                $from = 'noreply@' . preg_replace('/^www\./', '', (string) preg_replace('/:\d+$/', '', (string) parse_url(site_origin(), PHP_URL_HOST)));
                @mail($to, preg_replace('/[\r\n]+/', ' ', mb_encode_mimeheader($subject)), $body, 'From: ' . $from . "\r\nReply-To: " . str_replace(["\r", "\n"], '', $old['email']) . "\r\nContent-Type: text/plain; charset=UTF-8");
            }
            flash(lbl('contact.thanks'));
            redirect($curl);
        }
    } else {
        $_SESSION['ct'] = time();
    }
    if ($method === 'POST') {
        $_SESSION['ct'] = time();
    }
    render_page('templates/contact', ['page' => $page, 'errors' => $errors, 'old' => $old, 'curl' => $curl, 'crumbs' => breadcrumbs($page), 'docs' => DB::all('SELECT * FROM documents WHERE page_id = ? AND status = 1 ORDER BY sort_order, id', [$page['id']])], page_meta($page));
}

function site_ticker_json(): void
{
    header('Cache-Control: no-store');
    json_out(array_map(fn($t) => ['text' => $t['text'], 'url' => $t['url'] ? media_url($t['url']) : '', 'new_tab' => (bool) $t['new_tab']], live_ticker()));
}

function site_favicon(): void
{
    $f = (string) (setting('favicon') ?: setting('logo'));
    if ($f !== '') {
        redirect(media_url($f), 302);
    }
    http_response_code(204);
}

function site_search(): void
{
    if (!search_enabled()) {
        abort(404, 'The page you are looking for does not exist.');
    }
    $q = clean_text((string) ($_GET['q'] ?? ''), 80);
    $terms = search_terms($q);
    $short = $q !== '' && !$terms;
    $results = null;
    $pg = 1;
    $pages = 1;
    $total = 0;
    if ($terms) {
        if (rate_limited('search:' . client_ip(), 40, 60)) {
            abort(429, 'Too many searches in a short time. Please wait a minute and try again.');
        }
        $all = search_run($terms);
        $total = count($all);
        $pages = max(1, (int) ceil($total / SEARCH_PER_PAGE));
        $pg = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $results = array_slice($all, ($pg - 1) * SEARCH_PER_PAGE, SEARCH_PER_PAGE);
    }
    $quick = [];
    foreach (all_pages() as $p) {
        if ((int) $p['parent_id'] === 0 && (int) $p['show_in_menu'] === 1 && $p['template'] !== 'home') {
            $quick[] = ['title' => (string) $p['title'], 'url' => page_url($p)];
        }
        if (count($quick) >= 8) {
            break;
        }
    }
    $title = lbl('search.title') . ($terms ? ': ' . $q : '');
    render_page('templates/search', compact('q', 'terms', 'short', 'results', 'pg', 'pages', 'total', 'quick'), ['title' => $title, 'noindex' => true]);
}

function site_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin/\nDisallow: /install/\nDisallow: /storage/\nDisallow: /search\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
}

function site_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $u = [];
    foreach (all_pages() as $p) {
        if (empty($p['link_url'])) {
            $u[] = [$p['template'] === 'home' ? abs_url('') : abs_url(page_path($p)), $p['updated_at']];
        }
    }
    $np = template_page('news');
    if ($np) {
        foreach (DB::all('SELECT slug, updated_at FROM posts p WHERE ' . post_visible_sql() . ' ORDER BY publish_at DESC LIMIT 1000', [now()]) as $r) {
            $u[] = [abs_url(page_path($np) . '/' . $r['slug']), $r['updated_at']];
        }
    }
    $gp = template_page('gallery');
    if ($gp) {
        foreach (DB::all('SELECT slug FROM albums WHERE status = 1') as $r) {
            $u[] = [abs_url(page_path($gp) . '/' . $r['slug']), null];
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($u as [$loc, $mod]) {
        echo '<url><loc>' . e($loc) . '</loc>' . ($mod ? '<lastmod>' . e(date('c', strtotime($mod))) . '</lastmod>' : '') . "</url>\n";
    }
    echo '</urlset>';
}
