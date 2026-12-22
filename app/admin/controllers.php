<?php
declare(strict_types=1);

// ============================ auth ============================
function admin_login(): void
{
    if (auth_user()) {
        redirect('admin');
    }
    $err = '';
    $email = '';
    if (is_post()) {
        csrf_check();
        $email = clean_text($_POST['login'] ?? ($_POST['email'] ?? ''), 190);
        if (auth_login($email, (string) ($_POST['password'] ?? ''), $err)) {
            redirect('admin');
        }
        http_response_code(401);
    }
    header('Cache-Control: no-store');
    view('admin/login', ['err' => $err, 'email' => $email]);
}

function admin_logout(): void
{
    csrf_check();
    auth_logout();
    redirect('admin/login');
}

function admin_account(): void
{
    $u = require_login();
    $errors = [];
    if (is_post()) {
        csrf_check();
        $row = DB::one('SELECT * FROM users WHERE id = ?', [$u['id']]);
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify($cur, $row['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } elseif ($m = password_problem($new)) {
            $errors[] = $m;
        } elseif ($new !== (string) ($_POST['confirm'] ?? '')) {
            $errors[] = 'The new passwords do not match.';
        } else {
            DB::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash_new($new), $u['id']]);
            session_regenerate_id(true);
            audit('password change');
            flash('Password updated.');
            redirect('admin/account');
        }
    }
    admin_page('admin/account', ['errors' => $errors, 'u' => $u], 'My account');
}

// ============================ dashboard ============================
function admin_dashboard(): void
{
    $u = require_login();
    $n = now();
    $stats = [];
    if (can('content')) {
        $stats[] = ['Pages', (int) DB::val('SELECT COUNT(*) FROM pages'), 'admin/c/pages', 'pages'];
        $stats[] = ['Live posts', (int) DB::val("SELECT COUNT(*) FROM posts WHERE status IN ('published','scheduled') AND publish_at <= ?", [$n]), 'admin/c/posts', 'posts'];
        $stats[] = ['Scheduled posts', (int) DB::val("SELECT COUNT(*) FROM posts WHERE status IN ('published','scheduled') AND publish_at > ?", [$n]), 'admin/c/posts', 'cal'];
        $stats[] = ['Live ticker items', (int) DB::val('SELECT COUNT(*) FROM ticker_items WHERE status = 1 AND (start_at IS NULL OR start_at <= ?) AND (expiry_at IS NULL OR expiry_at > ?)', [$n, $n]), 'admin/c/ticker', 'ticker'];
        $stats[] = ['Unread messages', (int) DB::val('SELECT COUNT(*) FROM messages WHERE is_read = 0'), 'admin/messages', 'mail'];
    }
    if (can('results')) {
        $stats[] = ['Exam results', (int) DB::val('SELECT COUNT(*) FROM results'), 'admin/results', 'results'];
    }
    $recent = can('content') ? DB::all('SELECT id, title, status, publish_at FROM posts ORDER BY updated_at DESC LIMIT 5') : [];
    $warn = [];
    if (is_dir(ROOT . '/install') && is_file(ROOT . '/config.php')) {
        $warn[] = 'The /install folder is still on the server. Delete it now for security.';
    }
    if (can('settings') && !setting('logo')) {
        $warn[] = 'No logo is set yet. Add it in Settings → General.';
    }
    if (can('backup')) {
        $b = backup_list();
        if (!$b || $b[0]['time'] < time() - 14 * 86400) {
            $warn[] = 'No database backup in the last 14 days. Create one in Backups.';
        }
    }
    admin_page('admin/dashboard', compact('u', 'stats', 'recent', 'warn'), 'Dashboard');
}

// ============================ settings ============================
function settings_schema(): array
{
    $catOpts = ['' => 'Automatic (by category name)'];
    foreach (DB::all('SELECT id, name FROM categories ORDER BY sort_order, name') as $c) {
        $catOpts[(string) $c['id']] = $c['name'];
    }
    return [
        'General' => [
            F('site_name', 'School name', 'text', ['required' => 1, 'max' => 150, 'help' => 'You can type <br> where the name should start a new line (shown in the header and footer; everywhere else it becomes a space). More header options: Appearance → Header & logo.']),
            F('tagline', 'Tagline (optional)', 'text', ['max' => 150]),
            F('motto', 'Motto (optional)', 'text', ['max' => 100, 'help' => 'Shown in the footer under the school name.']),
            F('logo', 'Logo', 'image', ['help' => 'Transparent PNG/WebP, square or round, works best.']),
            F('favicon', 'Browser icon (optional)', 'image', ['help' => 'Leave empty to use the built-in school emblem icon.']),
            F('meta_description', 'Default site description (SEO)', 'textarea', ['max' => 320, 'rows' => 2]),
            F('og_image', 'Default share image (optional)', 'image'),
        ],
        'Inner pages' => [
            F('page_banner', 'Heading of inner pages', 'select', ['options' => ['plain' => 'Plain heading (no banner)', 'banner' => 'Coloured title banner with breadcrumb'], 'help' => 'Plain = the page title sits directly above the content. The per-page "Show the title on the page" switch still applies.']),
            F('section_menu', '"In this section" menu beside a page', 'select', ['options' => ['0' => 'Hide', '1' => 'Show when the page has related pages'], 'help' => 'The list of sibling and child pages shown beside the text (above it on phones). The same pages stay in the main menu drop-downs.']),
        ],
        'Search' => [
            F('search_enabled', 'Website search', 'select', ['options' => ['1' => 'On – search button in the header and a search page', '0' => 'Off'], 'help' => 'Searches pages, news / notices / events, documents and photo albums. Exam results are never searched. Wording: Texts & labels → Search.']),
        ],
        'Home page' => [
            F('home_cat_events', 'Upcoming Events column shows category', 'select', ['options' => $catOpts]),
            F('home_items_events', 'Upcoming Events – how many to show', 'number', ['min' => 1, 'max' => 10, 'help' => '1 to 10 (default 4). Upcoming events come first, then the most recent past ones.']),
            F('home_cat_news', 'Campus News column shows category', 'select', ['options' => $catOpts]),
            F('home_items_news', 'Campus News – how many to show', 'number', ['min' => 1, 'max' => 10, 'help' => '1 to 10 (default 4). The first one is shown large, the rest as a list.']),
            F('home_cat_notices', 'Notices column shows category', 'select', ['options' => $catOpts]),
            F('home_items_notices', 'Notices – how many to show', 'number', ['min' => 1, 'max' => 10, 'help' => '1 to 10 (default 4). Each column has its own number.']),
            F('hero_emblem', 'Soft emblem watermark on the home banner, inner-page title banners (when used) and footer band', 'select', ['options' => ['1' => 'Show', '0' => 'Hide'], 'help' => 'Uses the logo above. Hide it if your banner photos are busy.']),
            F('home_eyebrow', 'Welcome section – small heading', 'text', ['max' => 40, 'help' => 'Default: Welcome']),
            F('home_welcome_title', 'Welcome section – heading', 'text', ['max' => 150, 'help' => 'Default: the Home page title. The text itself is edited in Pages → Home.']),
            F('home_media_eyebrow', 'Media block – small heading', 'text', ['max' => 40, 'help' => 'Default: Moments']),
            F('home_media_title', 'Media block – heading', 'text', ['max' => 100, 'help' => 'Default: Photos & Videos. The block shows the latest 8 photos (Photo gallery) beside your YouTube videos.']),
            F('quick_links', 'Quick-link cards under the banner', 'pairs', ['help' => 'Up to 6. If empty, News, Results, Gallery and Contact are used.']),
        ],
        'Ticker' => [
            F('ticker_label', 'Ticker label', 'text', ['max' => 24, 'help' => 'Default: Latest']),
            F('ticker_speed', 'Scroll speed (pixels per second)', 'number', ['min' => 20, 'max' => 200, 'help' => 'Default 60. Lower is slower.']),
        ],
        'Contact' => [
            F('address', 'Address', 'textarea', ['rows' => 3, 'max' => 400]),
            F('phone', 'Phone', 'text', ['max' => 60]),
            F('email', 'Public email', 'email'),
            F('office_hours', 'Office hours', 'textarea', ['rows' => 2, 'max' => 300]),
            F('contact_to_email', 'Send contact-form messages to', 'email', ['help' => 'Messages are always saved in the admin; this also emails a copy.']),
            F('map_url', 'Google Map', 'map', ['help' => 'Google Maps → find the school → Share → Embed a map → COPY HTML → paste the whole code here (the link inside it is picked out automatically). Empty = no map. A normal place link from the address bar also works; short links (maps.app.goo.gl) do not.']),
        ],
        'Links & footer' => [
            // Social icons appear in the top bar, footer and Contact page – only for the links filled in below.
            F('facebook', 'Facebook page', 'url'),
            F('instagram', 'Instagram page', 'url'),
            F('youtube', 'YouTube channel', 'url'),
            F('twitter', 'X (Twitter) profile', 'url'),
            F('whatsapp', 'WhatsApp link', 'url', ['help' => 'e.g. https://wa.me/91XXXXXXXXXX (country code + number, no spaces or +).']),
            F('linkedin', 'LinkedIn page', 'url'),
            F('external_links', 'Useful / external links', 'pairs', ['help' => 'Shown in the top bar and footer (e.g. NBSE, state portals).']),
            F('footer_about', 'Footer description', 'textarea', ['rows' => 3, 'max' => 400]),
            F('copyright_text', 'Copyright text (after the year)', 'text', ['max' => 200, 'help' => 'Default: "<School name>. All rights reserved."']),
        ],
    ];
}

function admin_settings(): void
{
    require_perm('settings');
    $schema = settings_schema();
    $flat = array_merge(...array_values($schema));
    $errors = [];
    if (is_post()) {
        csrf_check();
        [$data, $errors] = crud_collect($flat, $_POST);
        foreach (['events', 'news', 'notices'] as $c) { // how many entries each home-page column shows: whole number 1-10, blank = default
            $k = 'home_items_' . $c;
            if (isset($data[$k]) && $data[$k] !== '') {
                $data[$k] = max(1, min(10, (int) $data[$k]));
            }
        }
        if (!$errors) {
            foreach ($data as $k => $v) {
                set_setting($k, (string) ($v ?? ''));
            }
            audit('settings');
            flash('Settings saved.');
            redirect('admin/settings');
        }
    }
    $vals = settings_all(true);
    foreach (['events', 'news', 'notices'] as $c) { // sites upgraded from before 1.9.0 still hold one shared number: show it in all three boxes
        if (($vals['home_items_' . $c] ?? '') === '') {
            $vals['home_items_' . $c] = (string) home_count($c);
        }
    }
    admin_page('admin/settings', ['schema' => $schema, 'vals' => $vals, 'errors' => $errors], 'Settings');
}

// ============================ messages ============================
function admin_messages(): void
{
    require_perm('content');
    admin_page('admin/messages', ['rows' => DB::all('SELECT * FROM messages ORDER BY id DESC LIMIT 300')], 'Contact messages');
}

function admin_message_view(string $id): void
{
    require_perm('content');
    $m = DB::one('SELECT * FROM messages WHERE id = ?', [(int) $id]) ?? abort(404);
    DB::exec('UPDATE messages SET is_read = 1 WHERE id = ?', [$m['id']]);
    admin_page('admin/message', ['m' => $m], 'Message');
}

function admin_message_delete(string $id): void
{
    require_perm('content');
    csrf_check();
    DB::exec('DELETE FROM messages WHERE id = ?', [(int) $id]);
    flash('Message deleted.');
    redirect('admin/messages');
}

// ============================ backups ============================
function admin_appearance(): void
{
    require_perm('settings');
    if (is_post()) {
        csrf_check();
        if (isset($_POST['reset_all'])) {
            ap_save([]);
            ap_draft_clear();
            audit('appearance reset');
            flash('Appearance reset to the defaults.');
        } else {
            ap_save(ap_sanitize($_POST['ap'] ?? []));
            ap_draft_clear();
            audit('appearance');
            flash('Appearance saved.');
        }
        redirect('admin/appearance');
    }
    ap_draft_clear();
    $pages = [];
    foreach (all_pages() as $p) {
        if (empty($p['link_url'])) {
            $pages[] = [$p['title'], page_url($p)];
        }
    }
    admin_page('admin/appearance', ['vals' => ap_values(true), 'pages' => $pages], 'Appearance', true);
}

/** Admin → Home page design: pick which bundled home-page design visitors see. Changes one setting only; content and Appearance are untouched. */
function admin_home_design(): void
{
    require_perm('settings');
    if (is_post()) {
        csrf_check();
        $id = (string) ($_POST['design'] ?? '');
        if (home_design_save($id)) {
            audit('home design', $id);
            flash('The home page now uses the ' . home_designs()[$id]['label'] . ' design. You can switch back at any time.');
        } else {
            flash('That design is not available.', 'err');
        }
        redirect('admin/home-design');
    }
    $cur = (string) setting('home_design', HOME_DEFAULT_DESIGN);
    admin_page('admin/home_design', ['designs' => home_designs(), 'current' => isset(home_designs()[$cur]) ? $cur : HOME_DEFAULT_DESIGN, 'presets' => ap_presets()], 'Home page design');
}

/** Live preview: remember the unsaved values for this admin session and return the CSS they produce. */
function admin_appearance_draft(): void
{
    require_perm('settings');
    csrf_check();
    $clean = ap_sanitize($_POST['ap'] ?? []);
    ap_draft_set($clean);
    json_out(['css' => ap_css($clean), 'classes' => ap_classes($clean), 'accent' => $clean['accent_text'] ?? '', 'brand' => name_breaks((string) ($clean['title_text'] ?? setting('site_name', 'School')))]);
}

/** Admin → Texts & labels: every public heading, button and short message with its default. */
function admin_labels(): void
{
    require_perm('settings');
    if (is_post()) {
        csrf_check();
        if (isset($_POST['reset_all'])) {
            labels_reset_all();
            audit('labels reset');
            flash('All texts and labels are back to their defaults.');
        } else {
            $n = labels_save(is_array($_POST['lb'] ?? null) ? $_POST['lb'] : []);
            audit('labels');
            flash($n ? 'Texts saved. ' . $n . ' changed from the default.' : 'Texts saved. Everything uses the default wording.');
        }
        redirect('admin/labels');
    }
    admin_page('admin/labels', ['groups' => label_groups(), 'defs' => label_defs()], 'Texts & labels');
}

function admin_system(): void
{
    require_perm('settings');
    $probe = false;
    if (is_post()) {
        csrf_check();
        $probe = true;
        @set_time_limit(90);
        audit('system check');
    }
    $groups = syscheck_run($probe);
    admin_page('admin/system', ['groups' => $groups, 'probed' => $probe], 'System check');
}

function admin_backup(): void
{
    require_perm('backup');
    if (is_post()) {
        csrf_check();
        try {
            $p = backup_create();
            audit('backup', basename($p));
            flash('Backup created: ' . basename($p));
        } catch (Throwable $e) {
            error_log($e->getMessage());
            flash('Backup failed. Check storage/backups is writable.', 'err');
        }
        redirect('admin/backup');
    }
    admin_page('admin/backup', ['files' => backup_list()], 'Database backups');
}

function admin_backup_download(string $file): void
{
    require_perm('backup');
    if (!preg_match('/^backup-\d{8}-\d{6}(-[a-f0-9]{8})?\.sql(\.gz)?$/', $file) || !is_file(STORAGE . '/backups/' . $file)) {
        abort(404);
    }
    audit('backup download', $file);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Content-Length: ' . filesize(STORAGE . '/backups/' . $file));
    readfile(STORAGE . '/backups/' . $file);
    exit;
}

// ============================ media ============================
function admin_media(): void
{
    require_perm('content');
    $kind = ($_GET['kind'] ?? 'image') === 'doc' ? 'doc' : 'image';
    $items = DB::all('SELECT * FROM media WHERE kind = ? ORDER BY id DESC LIMIT 200', [$kind]);
    admin_page('admin/media', ['items' => $items, 'kind' => $kind], 'Media library');
}

function media_item_json(array $m): array
{
    return ['id' => (int) $m['id'], 'title' => $m['title'], 'url' => url($m['path']), 'thumb' => url($m['thumb'] ?: $m['path']), 'size' => (int) $m['size']];
}

function admin_media_list(): void
{
    require_perm('content');
    $per = 24;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $rows = DB::all('SELECT * FROM media WHERE kind = ? ORDER BY id DESC LIMIT ' . ($per + 1) . ' OFFSET ' . (($page - 1) * $per), [($_GET['kind'] ?? 'image') === 'doc' ? 'doc' : 'image']);
    $more = count($rows) > $per;
    json_out(['ok' => true, 'more' => $more, 'items' => array_map('media_item_json', array_slice($rows, 0, $per))]);
}

function admin_media_upload(): void
{
    require_perm('content');
    csrf_check();
    try {
        $f = $_FILES['file'] ?? null;
        if (!$f) {
            throw new RuntimeException('No file received.');
        }
        $isImg = str_starts_with((string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'] ?: '/dev/null'), 'image/');
        $m = $isImg ? Upload::image($f) : Upload::document($f);
        audit('upload', $m['path']);
        json_out(['ok' => true] + media_item_json($m) + ['kind' => $m['kind']]);
    } catch (RuntimeException $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 422);
    }
}

function admin_media_upload_doc(): void
{
    require_perm('content');
    csrf_check();
    try {
        $m = Upload::document($_FILES['file'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        audit('upload', $m['path']);
        json_out(['ok' => true] + media_item_json($m));
    } catch (RuntimeException $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 422);
    }
}

function admin_media_delete(string $id): void
{
    require_perm('content');
    csrf_check();
    Upload::delete((int) $id);
    audit('media delete', '#' . $id);
    flash('File deleted.');
    redirect('admin/media');
}

// ============================ exam results ============================
function admin_results(): void
{
    require_perm('results');
    $q = clean_text($_GET['q'] ?? '', 80);
    $f = ['class' => clean_text($_GET['class'] ?? '', 40), 'term' => clean_text($_GET['term'] ?? '', 60), 'year' => clean_text($_GET['year'] ?? '', 20)];
    $where = ['1=1'];
    $p = [];
    if ($q !== '') {
        $where[] = '(roll_no LIKE ? OR student_name LIKE ?)';
        $p[] = '%' . $q . '%';
        $p[] = '%' . $q . '%';
    }
    foreach ($f as $k => $v) {
        if ($v !== '') {
            $where[] = "`$k` = ?";
            $p[] = $v;
        }
    }
    $w = implode(' AND ', $where);
    $total = (int) DB::val("SELECT COUNT(*) FROM results WHERE $w", $p);
    [$pg, $pages, $off] = paginate($total, 25, (int) ($_GET['page'] ?? 1));
    $rows = DB::all("SELECT * FROM results WHERE $w ORDER BY class, year DESC, term, roll_no LIMIT 25 OFFSET $off", $p);
    $opts = [];
    foreach (['class', 'term', 'year'] as $c) {
        $opts[$c] = array_column(DB::all("SELECT DISTINCT `$c` v FROM results ORDER BY `$c`"), 'v');
    }
    admin_page('admin/results', compact('rows', 'q', 'f', 'opts', 'pg', 'pages', 'total'), 'Exam results');
}

function admin_result_form(?string $id = null): void
{
    require_perm('results');
    $row = null;
    $subs = [];
    if ($id !== null) {
        $row = DB::one('SELECT * FROM results WHERE id = ?', [(int) $id]) ?? abort(404);
        $subs = DB::all('SELECT * FROM result_subjects WHERE result_id = ? ORDER BY sort_order', [$row['id']]);
    }
    $errors = [];
    if (is_post()) {
        csrf_check();
        $subs = [];
        foreach ((array) ($_POST['s_name'] ?? []) as $i => $name) {
            $subs[] = ['code' => $_POST['s_code'][$i] ?? '', 'name' => $name, 'internal' => $_POST['s_int'][$i] ?? '', 'external' => $_POST['s_ext'][$i] ?? 0, 'practical' => $_POST['s_prac'][$i] ?? '',
                'scheme' => (string) ($_POST['s_scheme'][$i] ?? 'auto'), 'rs_id' => (int) ($_POST['s_rsid'][$i] ?? 0),
                'p1_ext' => (string) ($_POST['s_p1e'][$i] ?? ''), 'p1_int' => (string) ($_POST['s_p1i'][$i] ?? ''), 'p2_ext' => (string) ($_POST['s_p2e'][$i] ?? ''), 'p2_int' => (string) ($_POST['s_p2i'][$i] ?? '')];
        }
        $head = ['roll_no' => $_POST['roll_no'] ?? '', 'student_name' => $_POST['student_name'] ?? '', 'class' => $_POST['class'] ?? '', 'section' => $_POST['section'] ?? '', 'term' => $_POST['term'] ?? '', 'year' => $_POST['year'] ?? '', 'status' => $_POST['status'] ?? 0];
        try {
            $r = res_save($head, $subs, $row ? (int) $row['id'] : null);
            audit('result save', '#' . $r['id']);
            flash('Result saved.');
            redirect('admin/results');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
            $row = ($row ?? []) + $head;
            $row = array_merge($row, $head);
            foreach ($subs as $i => $s) {   // rows kept "as saved": show them with their saved scheme again
                if ($s['rs_id'] > 0 && !empty($row['id'])) {
                    $st = DB::one('SELECT scheme_id, cfg FROM result_subjects WHERE id = ? AND result_id = ?', [$s['rs_id'], (int) $row['id']]);
                    if ($st) {
                        $subs[$i]['cfg'] = $st['cfg'];
                    }
                }
            }
        }
    }
    admin_page('admin/result_form', ['row' => $row, 'subs' => $subs, 'errors' => $errors, 'mx' => res_max(), 'rcjs' => res_form_js()], $row && !empty($row['id']) ? 'Edit result' : 'Add result');
}

function admin_result_delete(string $id): void
{
    require_perm('results');
    csrf_check();
    DB::tx(function () use ($id) {
        DB::exec('DELETE FROM result_subjects WHERE result_id = ?', [(int) $id]);
        DB::exec('DELETE FROM results WHERE id = ?', [(int) $id]);
    });
    audit('result delete', '#' . $id);
    flash('Result deleted.');
    redirect('admin/results');
}

function admin_results_bulk_delete(): void
{
    require_perm('results');
    csrf_check();
    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        DB::tx(function () use ($in, $ids) {
            DB::exec("DELETE FROM result_subjects WHERE result_id IN ($in)", $ids);
            DB::exec("DELETE FROM results WHERE id IN ($in)", $ids);
        });
        audit('result bulk delete', count($ids) . ' rows');
        flash(count($ids) . ' result(s) deleted.');
    }
    redirect('admin/results');
}

function admin_results_import(): void
{
    require_perm('results');
    $report = null;
    if (is_post()) {
        csrf_check();
        $f = $_FILES['csv'] ?? null;
        try {
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a CSV file.');
            }
            if ($f['size'] > 5 * 1048576) {
                throw new RuntimeException('File is too large (max 5 MB).');
            }
            if (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'csv') {
                throw new RuntimeException('Only .csv files are accepted.');
            }
            @set_time_limit(180);
            $report = res_import($f['tmp_name']);
            audit('result import', "+{$report['added']} ~{$report['updated']} !{$report['skipped']}");
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'err');
        }
    }
    admin_page('admin/results_import', ['report' => $report, 'sheet' => null, 'sheetOld' => ['class' => '', 'term' => '', 'year' => '', 'subject' => '', 'code' => '']], 'Import results');
}

function admin_results_export(): void
{
    require_perm('results');
    audit('result export');
    res_export_csv();
}

function admin_results_template(): void
{
    require_perm('results');
    res_template_csv();
}

function admin_results_settings(): void
{
    require_perm('results');
    $fields = [
        F('res_institute', 'Institute name on marksheets', 'text', ['max' => 150, 'help' => 'Default: the school name from Settings.']),
        F('res_tagline', 'Tagline / address line (optional)', 'text', ['max' => 200]),
        F('res_code_label', 'Subject column label', 'select', ['options' => ['Code' => 'Subject Code', 'Sl. No.' => 'Sl. No.']]),
        F('res_period_mode', 'Term wording', 'select', ['options' => ['auto' => 'Auto (adds "Semester" to bare numbers like 1st)', 'asis' => 'Print exactly as entered'], 'help' => '']),
        F('res_max_internal', 'Maximum Internal marks (per subject)', 'number', ['min' => 0, 'max' => 1000, 'required' => 1]),
        F('res_max_external', 'Maximum External marks (per subject)', 'number', ['min' => 0, 'max' => 1000, 'required' => 1]),
        F('res_max_practical', 'Maximum Practical marks (per subject)', 'number', ['min' => 0, 'max' => 1000, 'required' => 1]),
        F('res_hd_on', 'Maximum marks in the column headings', 'select', ['options' => ['1' => 'Print the list below (for example Internal 10/20)', '0' => 'Automatic – only the maximums the subjects of each result really use'], 'help' => 'Presentation only: marks, totals and grades are not affected. With the list, the applicable maximum can be ticked by hand on the printout.']),
        F('res_hd_internal', 'Internal heading: maximum marks', 'text', ['max' => 24, 'help' => 'For example 10/20']),
        F('res_hd_external', 'External heading: maximum marks', 'text', ['max' => 24, 'help' => 'For example 40/70/80']),
        F('res_hd_practical', 'Practical heading: maximum marks', 'text', ['max' => 24, 'help' => 'For example 30/50']),
        F('res_hd_total', 'Total heading: maximum marks', 'text', ['max' => 24, 'help' => 'For example 100']),
        F('res_sign_on', 'Signature lines on the printed marksheet', 'select', ['options' => ['1' => 'Show (Principal and Controller of Examinations)', '0' => 'Hide'], 'help' => 'The two titles can be reworded under Texts & labels (Results).']),
        F('res_mn_mode', 'Maximum-mark notes at the bottom of the marksheet', 'select', ['group' => 'mn', 'options' => ['auto' => 'Automatic – worked out from the subjects of each student (as before)', 'list' => 'Print my list below (the same on every marksheet)', 'off' => 'Do not print'], 'help' => 'Presentation only: marks, totals and grades are not affected. The notes sit under the grading scheme.']),
        F('res_mn_filter', 'With my list: subjects a student does not have', 'select', ['group' => 'mn', 'options' => ['0' => 'Print the list exactly as typed', '1' => 'Leave them out (a line with no subject left is not printed)'], 'help' => 'Names must match the subject names on the marksheets (capital letters do not matter).']),
        F('res_na_display', 'Subject has no Internal / Practical marks', 'select', ['options' => ['dash' => 'Show a dash ( – )', 'blank' => 'Leave the cell blank'], 'help' => 'Applies to a subject whose Internal or Practical box was left empty (or “-”). A real zero is always shown as 0. Subjects are judged one by one, and a missing part is not counted in that subject’s maximum.']),
    ];
    $errors = [];
    if (is_post()) {
        csrf_check();
        [$data, $errors] = crud_collect($fields, $_POST);
        [$mnClean, $mnErr] = res_mn_clean($_POST['mn'] ?? []);
        $errors = array_merge($errors, $mnErr);
        if (!$errors) {
            foreach ($data as $k => $v) {
                set_setting($k, (string) $v);
            }
            set_setting('res_mnotes', (string) json_encode($mnClean, JSON_UNESCAPED_UNICODE));
            flash('Results settings saved. New and imported results use the updated maximum marks; re-save older results to recalculate them.');
            redirect('admin/results/settings');
        }
    }
    $vals = settings_all(true) + ['res_max_internal' => 10, 'res_max_external' => 70, 'res_max_practical' => 20, 'res_na_display' => 'dash', 'res_sign_on' => '1', 'res_hd_on' => '1', 'res_hd_internal' => '10/20', 'res_hd_external' => '40/70/80', 'res_hd_practical' => '30/50', 'res_hd_total' => '100', 'res_mn_mode' => 'auto', 'res_mn_filter' => '0'];
    admin_page('admin/results_settings', ['fields' => $fields, 'vals' => $vals, 'errors' => $errors, 'mn' => is_post() && $errors ? ($_POST['mn'] ?? []) : res_mn_load()], 'Results settings');
}
