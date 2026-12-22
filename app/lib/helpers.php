<?php
declare(strict_types=1);

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE . '/' . ltrim($path, '/');
}

function asset(string $p): string
{
    $f = ROOT . '/assets/' . $p;
    return url('assets/' . $p) . '?v=' . (is_file($f) ? filemtime($f) : 1);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Site origin (scheme://host). Uses config 'site_url' when set, which prevents Host-header poisoning of canonical URLs. */
function site_origin(): string
{
    global $CONFIG;
    $fixed = rtrim((string) ($CONFIG['site_url'] ?? ''), '/');
    if ($fixed !== '' && preg_match('#^https?://[a-z0-9.\-]+(:\d+)?$#i', $fixed)) {
        return $fixed;
    }
    $host = preg_replace('/[^a-z0-9.\-:\[\]]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (is_https() ? 'https' : 'http') . '://' . $host;
}

function abs_url(string $path = ''): string
{
    return site_origin() . url($path);
}

function media_url(?string $p): string
{
    $p = (string) $p;
    if ($p === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $p) || $p[0] === '/') {
        return $p;
    }
    return url($p);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function fmt_date($dt, string $f = 'd M Y'): string
{
    if (!$dt) {
        return '';
    }
    $t = strtotime((string) $dt);
    return $t ? date($f, $t) : '';
}

function redirect(string $to, int $code = 302): never
{
    if (!preg_match('#^https?://#i', $to)) {
        $already = BASE !== '' && ($to === BASE || str_starts_with($to, BASE . '/'));
        $to = $already ? $to : url($to);
    }
    if (function_exists('ap_is_preview') && ap_is_preview() && !preg_match('#^https?://#i', $to) && !str_contains($to, 'ap_preview=')) {
        $frag = '';
        if (($h = strpos($to, '#')) !== false) {
            $frag = substr($to, $h);
            $to = substr($to, 0, $h);
        }
        $to .= (str_contains($to, '?') ? '&' : '?') . 'ap_preview=1' . $frag;
    }
    header('Location: ' . $to, true, $code);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $k, $d = '')
{
    return $_POST[$k] ?? $d;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function client_ip(): string
{
    global $CONFIG;
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    // Only behind a CDN/proxy you control: set 'trusted_proxy' => true in config.php.
    if (!empty($CONFIG['trusted_proxy'])) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR'] as $h) {
            $v = trim(explode(',', (string) ($_SERVER[$h] ?? ''))[0]);
            if ($v !== '' && filter_var($v, FILTER_VALIDATE_IP)) {
                $ip = $v;
                break;
            }
        }
    }
    return substr($ip, 0, 45);
}

// ---- settings -------------------------------------------------------------
function settings_all(bool $reload = false): array
{
    static $s = null;
    if ($s === null || $reload) {
        $s = [];
        foreach (DB::all('SELECT skey, svalue FROM settings') as $r) {
            $s[$r['skey']] = $r['svalue'];
        }
    }
    return $s;
}

function setting(string $k, $d = '')
{
    $s = settings_all();
    return isset($s[$k]) && $s[$k] !== '' ? $s[$k] : $d;
}

function set_setting(string $k, string $v): void
{
    DB::exec('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$k, $v]);
    settings_all(true);
}

/** Line-break markers typed into a name (<br>, <br/>, <BR />) turned into real newlines. */
function name_breaks(string $s): string
{
    return (string) preg_replace('~<\s*br\s*/?\s*>~i', "\n", $s);
}

/** A name as plain text: every typed line break becomes one space (page titles, e-mails, search engines, copyright line, marksheet). */
function plain_name(string $s): string
{
    return trim((string) preg_replace('/\s+/u', ' ', name_breaks($s)));
}

/** The school name for text uses: breaks typed into Site settings → School name never show as "<br>". */
function school_name(string $default = 'School'): string
{
    $n = plain_name((string) setting('site_name', ''));
    return $n !== '' ? $n : $default;
}

/** The school name as safe HTML where a line break is welcome (footer): breaks become <br>, everything else is escaped. */
function school_name_html(string $default = 'School'): string
{
    $parts = array_values(array_filter(array_map(fn($l) => trim((string) preg_replace('/[ \t]+/u', ' ', $l)), explode("\n", name_breaks((string) setting('site_name', '')))), fn($l) => $l !== ''));
    return $parts ? implode('<br>', array_map('e', $parts)) : e($default);
}

function setting_json(string $k): array
{
    $v = json_decode((string) setting($k, '[]'), true);
    return is_array($v) ? $v : [];
}

// ---- session / flash / csrf ------------------------------------------------
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('smcsid');
    session_set_cookie_params(['lifetime' => 0, 'path' => BASE ?: '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '7200');   // matches the 2-hour admin idle timeout
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_only_cookies', '1');
    session_save_path(is_writable(STORAGE . '/sessions') ? STORAGE . '/sessions' : (string) session_save_path());
    session_start();
}

function flash(string $msg, string $type = 'ok'): void
{
    session_boot();
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE && empty($_COOKIE['smcsid'])) {
        return [];
    }
    session_boot();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    session_boot();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    session_boot();
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        abort(419, 'Your session expired. Please go back, refresh the page and try again.');
    }
}

function rate_limited(string $key, int $max, int $window): bool
{
    $k = hash('sha256', $key);
    $t = time();
    if (random_int(1, 200) === 1) {   // occasional clean-up of expired counters
        DB::exec('DELETE FROM rate_limits WHERE reset_at < ?', [$t - 86400]);
    }
    $row = DB::one('SELECT hits, reset_at FROM rate_limits WHERE rkey = ?', [$k]);
    if (!$row || (int) $row['reset_at'] < $t) {
        DB::exec('REPLACE INTO rate_limits (rkey, hits, reset_at) VALUES (?, 1, ?)', [$k, $t + $window]);
        return false;
    }
    if ((int) $row['hits'] >= $max) {
        return true;
    }
    DB::exec('UPDATE rate_limits SET hits = hits + 1 WHERE rkey = ?', [$k]);
    return false;
}

// ---- text utils -------------------------------------------------------------
function slugify(string $s): string
{
    $s = trim($s);
    if (function_exists('transliterator_transliterate')) {
        $s = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
    } else {
        $s = mb_strtolower($s);
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim(substr($s, 0, 100), '-') ?: 'item';
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null, string $extraWhere = '', array $extraParams = []): string
{
    $base = $slug;
    $i = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE slug = ?" . ($ignoreId ? ' AND id <> ?' : '') . ($extraWhere ? " AND $extraWhere" : '');
        $p = array_merge([$slug], $ignoreId ? [$ignoreId] : [], $extraParams);
        if ((int) DB::val($sql, $p) === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

function excerpt(?string $html, int $len = 160): string
{
    $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8')) ?? '');
    return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len - 1)) . '…' : $t;
}

function paginate(int $total, int $per, int $page): array
{
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}

// ---- views --------------------------------------------------------------------
function view(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP . '/views/' . $name . '.php';
}

function capture(string $name, array $vars = []): string
{
    ob_start();
    view($name, $vars);
    return (string) ob_get_clean();
}

function abort(int $code, string $msg = ''): never
{
    http_response_code($code);
    $titles = [404 => 'Page not found', 403 => 'Access denied', 419 => 'Session expired', 429 => 'Too many requests'];
    $title = $titles[$code] ?? 'Error';
    if (str_starts_with(request_path(), 'admin')) {
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title>'
            . '<body style="font-family:system-ui;max-width:34rem;margin:15vh auto;padding:0 1rem"><h1>' . e($title) . '</h1><p>' . e($msg) . '</p><p><a href="' . e(url('admin')) . '">Back to dashboard</a></p></body>';
        exit;
    }
    render_page('error', ['code' => $code, 'title' => $title, 'msg' => $msg], ['title' => $title, 'noindex' => true]);
    exit;
}

function render_page(string $tpl, array $vars = [], array $meta = []): void
{
    $content = capture($tpl, $vars);
    view('layout', ['content' => $content, 'meta' => $meta] + $vars);
}

function request_path(): string
{
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $p = rawurldecode($p);
    if (BASE !== '' && str_starts_with($p, BASE)) {
        $p = substr($p, strlen(BASE));
    }
    return trim($p, '/');
}

function audit(string $action, string $detail = ''): void
{
    try {
        DB::insert('audit_log', ['user_id' => $_SESSION['uid'] ?? null, 'action' => $action, 'detail' => mb_substr($detail, 0, 500), 'ip' => client_ip(), 'at' => now()]);
    } catch (Throwable $e) {
    }
}

// ---- site structure ------------------------------------------------------------
function all_pages(): array
{
    static $pages = null;
    if ($pages === null) {
        $pages = [];
        foreach (DB::all("SELECT * FROM pages WHERE status = 'published' ORDER BY sort_order, id") as $p) {
            $pages[(int) $p['id']] = $p;
        }
    }
    return $pages;
}

/** Whether a page's own title heading is displayed (default yes; older rows without the column too). */
function page_shows_title(array $p): bool
{
    return !array_key_exists('show_title', $p) || (int) $p['show_title'] === 1;
}

function page_path(array $p): string
{
    $pages = all_pages();
    $parts = [$p['slug']];
    $guard = 0;
    while ((int) $p['parent_id'] > 0 && isset($pages[(int) $p['parent_id']]) && $guard++ < 8) {
        $p = $pages[(int) $p['parent_id']];
        array_unshift($parts, $p['slug']);
    }
    return implode('/', $parts);
}

function page_url(array $p): string
{
    if (!empty($p['link_url'])) {
        return media_url($p['link_url']);
    }
    if ($p['template'] === 'home') {
        return url('');
    }
    return url(page_path($p));
}

function template_page(string $tpl): ?array
{
    foreach (all_pages() as $p) {
        if ($p['template'] === $tpl) {
            return $p;
        }
    }
    return null;
}

function template_url(string $tpl): string
{
    $p = template_page($tpl);
    return $p ? page_url($p) : url('');
}

function menu_tree(string $flag = 'show_in_menu'): array
{
    $by = [];
    foreach (all_pages() as $p) {
        if (!empty($p[$flag])) {
            $by[(int) $p['parent_id']][] = $p;
        }
    }
    return $by;
}

function live_ticker(): array
{
    $n = now();
    return DB::all(
        'SELECT id, text, url, new_tab FROM ticker_items WHERE status = 1 AND (start_at IS NULL OR start_at <= ?) AND (expiry_at IS NULL OR expiry_at > ?) ORDER BY sort_order, id',
        [$n, $n]
    );
}

function post_visible_sql(string $alias = 'p'): string
{
    return "$alias.status IN ('published','scheduled') AND $alias.publish_at <= ?";
}

function thumb_of(?string $p): string
{
    $p = (string) $p;
    if ($p === '' || !(str_starts_with($p, 'uploads/') || str_starts_with($p, 'assets/img/'))) {
        return $p;
    }
    $t = preg_replace('/(\.[a-z0-9]+)$/i', '-t$1', $p);
    return $t && is_file(ROOT . '/' . $t) ? $t : $p;
}

function icon(string $n, string $cls = ''): string
{
    return '<svg class="i ' . e($cls) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($n) . '"/></svg>';
}

function safe_color(string $c, string $d): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? $c : $d;
}

/** Darken/lighten a #rrggbb colour by a factor (-1..1). */
function shade(string $hex, float $f): string
{
    $hex = ltrim($hex, '#');
    $o = '#';
    foreach ([0, 2, 4] as $i) {
        $c = hexdec(substr($hex, $i, 2));
        $c = $f < 0 ? (int) round($c * (1 + $f)) : (int) round($c + (255 - $c) * $f);
        $o .= str_pad(dechex(max(0, min(255, $c))), 2, '0', STR_PAD_LEFT);
    }
    return $o;
}

function file_ext_label(string $url): string
{
    $e = strtoupper(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    return $e !== '' && strlen($e) <= 5 ? $e : 'LINK';
}

function render_menu(array $by, int $parent, array $active, int $depth = 0): string
{
    if (empty($by[$parent]) || $depth > 2) {
        return '';
    }
    $o = '<ul class="' . ($depth ? 'sub' : 'menu') . '"' . ($depth ? '' : ' role="list"') . '>';
    foreach ($by[$parent] as $p) {
        $sub = render_menu($by, (int) $p['id'], $active, $depth + 1);
        $cur = in_array((int) $p['id'], $active, true);
        $ext = !empty($p['link_url']) && preg_match('#^https?://#i', $p['link_url']);
        $o .= '<li class="' . ($sub ? 'has-sub ' : '') . ($cur ? 'is-active' : '') . '">'
            . '<a href="' . e(page_url($p)) . '"' . ($cur ? ' aria-current="page"' : '') . ($ext ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . e($p['title']) . '</a>'
            . ($sub ? '<button type="button" class="sub-toggle" aria-expanded="false" aria-label="Toggle ' . e($p['title']) . ' submenu"><span class="pm" aria-hidden="true"></span></button>' . $sub : '')
            . '</li>';
    }
    return $o . '</ul>';
}

/** Social profile links that are filled in under Settings → Links & footer. */
function social_links(): array
{
    $defs = [
        'facebook' => ['Facebook', 'fb'], 'instagram' => ['Instagram', 'ig'], 'youtube' => ['YouTube', 'yt'],
        'twitter' => ['X (Twitter)', 'x'], 'whatsapp' => ['WhatsApp', 'wa'], 'linkedin' => ['LinkedIn', 'in'],
    ];
    $out = [];
    foreach ($defs as $k => [$label, $ic]) {
        $u = trim((string) setting($k, ''));
        if (preg_match('#^https?://#i', $u)) {
            $out[] = ['key' => $k, 'label' => $label, 'icon' => $ic, 'url' => $u];
        }
    }
    return $out;
}

/** Icon-only social links (HTML). $cls: extra class on the wrapper. */
function social_html(string $cls = ''): string
{
    $links = social_links();
    if (!$links) {
        return '';
    }
    $h = '<div class="social ' . e($cls) . '">';
    foreach ($links as $l) {
        $h .= '<a href="' . e($l['url']) . '" target="_blank" rel="noopener noreferrer" aria-label="' . e($l['label']) . '" title="' . e($l['label']) . '">' . icon($l['icon']) . '</a>';
    }
    return $h . '</div>';
}

/** 11-character YouTube video id from a watch / youtu.be / shorts / embed / live link (or a bare id). */
function youtube_id(string $url): ?string
{
    $url = trim($url);
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) {
        return $url;
    }
    $p = parse_url($url);
    if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }
    $host = strtolower(preg_replace('/^(www|m|music)\./i', '', $p['host']));
    $id = null;
    if ($host === 'youtu.be') {
        $id = trim((string) ($p['path'] ?? ''), '/');
    } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
        $path = (string) ($p['path'] ?? '');
        if (preg_match('#^/(?:embed|shorts|live|v)/([^/?]+)#', $path, $m)) {
            $id = $m[1];
        } elseif ($path === '/watch') {
            parse_str((string) ($p['query'] ?? ''), $q);
            $id = (string) ($q['v'] ?? '');
        }
    }
    return $id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
}

/** Click-to-load YouTube poster. The player (youtube-nocookie) loads only after a click, via assets/js/site.js. */
function youtube_facade(string $id, string $title = 'Video', string $poster = ''): string
{
    $fb = '';
    if ($poster !== '') {
        $img = media_url($poster);
    } else {
        $img = 'https://i.ytimg.com/vi/' . $id . '/hq720.jpg';
        $fb = ' data-fb="https://i.ytimg.com/vi/' . e($id) . '/hqdefault.jpg"';
    }
    return '<a class="vid-play" href="https://www.youtube.com/watch?v=' . e($id) . '" target="_blank" rel="noopener noreferrer" data-yt="' . e($id) . '" data-title="' . e($title) . '">'
        . '<img src="' . e($img) . '"' . $fb . ' alt="" loading="lazy" decoding="async" width="1280" height="720">'
        . '<span class="vid-btn">' . icon('play') . '</span><span class="sr-only">Play video: ' . e($title) . '</span></a>';
}

/**
 * Recognises a YouTube or Vimeo video from a web address (watch, youtu.be, shorts, embed, player.vimeo.com, unlisted-hash links)
 * or from the whole <iframe> embed code. Returns ['p' => 'yt'|'vimeo', 'id' => …, 'h' => unlisted hash or '', 'url' => canonical link] or null.
 */
function video_parse(string $raw): ?array
{
    $raw = trim($raw);
    if ($raw === '' || strlen($raw) > 1200) {
        return null;
    }
    if (stripos($raw, '<iframe') !== false) {
        if (!preg_match('~\ssrc\s*=\s*(["\'])(.*?)\1~is', $raw, $m)) {
            return null;
        }
        $raw = trim(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5));
    }
    if (strpos($raw, '//') === 0) {
        $raw = 'https:' . $raw;
    }
    if (preg_match('/^\d{6,12}$/', $raw)) {
        return ['p' => 'vimeo', 'id' => $raw, 'h' => '', 'url' => 'https://vimeo.com/' . $raw];
    }
    $yt = youtube_id($raw);
    if ($yt !== null) {
        return ['p' => 'yt', 'id' => $yt, 'h' => '', 'url' => 'https://www.youtube.com/watch?v=' . $yt];
    }
    $p = parse_url($raw);
    if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }
    $host = strtolower(preg_replace('/^www\./i', '', $p['host']));
    $path = (string) ($p['path'] ?? '');
    parse_str((string) ($p['query'] ?? ''), $q);
    $id = '';
    $h = '';
    if ($host === 'player.vimeo.com' && preg_match('~^/video/(\d{6,12})(?:/|$)~', $path, $m)) {
        $id = $m[1];
        $h = (string) ($q['h'] ?? '');
    } elseif ($host === 'vimeo.com' && preg_match('~(?:^|/)(\d{6,12})(?:/([0-9a-f]{8,16}))?/?$~i', $path, $m)) {
        $id = $m[1];
        $h = (string) ($m[2] ?? ($q['h'] ?? ''));
    }
    if ($id === '') {
        return null;
    }
    $h = preg_match('/^[0-9a-f]{8,16}$/i', $h) ? strtolower($h) : '';
    return ['p' => 'vimeo', 'id' => $id, 'h' => $h, 'url' => 'https://vimeo.com/' . $id . ($h !== '' ? '/' . $h : '')];
}

/** Click-to-load poster for a parsed video (YouTube or Vimeo). $poster = a media path used as the cover picture (Vimeo has no cover without one). */
function video_facade(array $v, string $title = 'Video', string $poster = ''): string
{
    if (($v['p'] ?? '') === 'yt') {
        return youtube_facade($v['id'], $title, $poster);
    }
    $cover = $poster !== ''
        ? '<img src="' . e(media_url($poster)) . '" alt="" loading="lazy" decoding="async" width="1280" height="720">'
        : '<span class="vid-ph" aria-hidden="true"></span>';
    return '<a class="vid-play vid-vimeo" href="' . e($v['url']) . '" target="_blank" rel="noopener noreferrer" data-vimeo="' . e($v['id']) . '"'
        . ($v['h'] !== '' ? ' data-h="' . e($v['h']) . '"' : '') . ' data-title="' . e($title) . '">'
        . $cover . '<span class="vid-btn">' . icon('play') . '</span><span class="sr-only">Play video: ' . e($title) . '</span></a>';
}

/** The video attached to a post (parsed), or null. */
function post_video(array $post): ?array
{
    $u = trim((string) ($post['video_url'] ?? ''));
    return $u !== '' ? video_parse($u) : null;
}

/** Page/post body with [youtube LINK], [vimeo LINK] and [video LINK] shortcodes turned into click-to-load players. */
function body_html(?string $html): string
{
    $html = (string) $html;
    if (!preg_match('/\[(?:youtube|vimeo|video)\b/i', $html)) {
        return $html;
    }
    return (string) preg_replace_callback('#(?:<p[^>]*>\s*)?\[(?:youtube|vimeo|video)\s+([^\]\s<]+)\s*\](?:\s*</p>)?#i', function (array $m): string {
        $v = video_parse(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));
        return $v ? '<div class="yt-embed">' . video_facade($v, 'Video') . '</div>' : $m[0];
    }, $html);
}
