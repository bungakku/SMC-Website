<?php
declare(strict_types=1);

/** Admin entity definitions consumed by the generic CRUD engine (app/lib/crud.php). */

$statusOpts = ['published' => 'Published', 'draft' => 'Draft'];
$RESERVED = ['admin', 'install', 'assets', 'uploads', 'app', 'storage', 'api', 'sitemap.xml', 'robots.txt', 'index.php', 'search'];

$excludeId = preg_match('#^admin/c/pages/(\d+)#', request_path(), $m) ? (int) $m[1] : 0;

/** Flattened page tree (depth-annotated) for lists and parent selectors. */
$pageTree = function (int $exclude = 0): array {
    $by = [];
    foreach (DB::all('SELECT * FROM pages ORDER BY sort_order, id') as $p) {
        $by[(int) $p['parent_id']][] = $p;
    }
    $out = [];
    $walk = function (int $parent, int $depth) use (&$walk, $by, &$out, $exclude) {
        foreach ($by[$parent] ?? [] as $p) {
            if ($exclude && (int) $p['id'] === $exclude) {
                continue; // also skips its whole subtree
            }
            $p['_depth'] = $depth;
            $out[] = $p;
            $walk((int) $p['id'], $depth + 1);
        }
    };
    $walk(0, 0);
    return $out;
};

$pageOptions = function (int $exclude = 0, string $none = '— Top level —') use ($pageTree): array {
    $o = ['0' => $none];
    foreach ($pageTree($exclude) as $p) {
        $o[(string) $p['id']] = str_repeat('— ', $p['_depth']) . $p['title'];
    }
    return $o;
};

$descendants = function (int $id): array {
    $ids = [];
    $queue = [$id];
    while ($queue) {
        $cur = array_shift($queue);
        foreach (DB::all('SELECT id FROM pages WHERE parent_id = ?', [$cur]) as $r) {
            $ids[] = (int) $r['id'];
            $queue[] = (int) $r['id'];
        }
    }
    return $ids;
};

$catOptions = function (): array {
    $o = ['0' => '— No category —'];
    foreach (DB::all('SELECT id, name FROM categories ORDER BY sort_order, name') as $c) {
        $o[(string) $c['id']] = $c['name'];
    }
    return $o;
};

$templateNames = ['default' => 'Standard page', 'home' => 'Home page', 'news' => 'News / Announcements / Events', 'gallery' => 'Photo gallery', 'results' => 'Exam results search', 'contact' => 'Contact page'];

return [

    'pages' => [
        'table' => 'pages', 'label' => 'Page', 'plural' => 'Pages', 'perm' => 'content', 'sortable' => true, 'scope' => 'parent_id',
        'timestamps' => true, 'order' => 'sort_order, id',
        'sample' => ['title' => 'title', 'summary' => 'meta_desc', 'body' => 'body'],
        'defaults' => ['template' => 'default', 'show_in_menu' => 1, 'show_title' => 1, 'status' => 'published', 'parent_id' => 0],
        'rows' => fn() => $pageTree(),
        'intro' => 'Pages form the website menu. Choose a parent to create a child page (drop-down menu). Use ▲ ▼ to reorder pages inside the same level.',
        'list' => [
            ['title', 'Title', function ($r) use ($templateNames) {
                return '<span style="padding-left:' . ((int) $r['_depth'] * 1.4) . 'rem">' . ($r['_depth'] ? '↳ ' : '') . '<strong>' . e($r['title']) . '</strong></span>'
                    . ($r['template'] !== 'default' ? ' <span class="badge info">' . e($templateNames[$r['template']] ?? $r['template']) . '</span>' : '')
                    . (isset($r['show_title']) && !(int) $r['show_title'] ? ' <span class="badge">title hidden</span>' : '');
            }],
            ['slug', 'URL', fn($r) => '<code>/' . e($r['template'] === 'home' ? '' : page_path_admin($r)) . '</code>'],
            ['show_in_menu', 'In menu', 'bool'],
            ['status', 'Status', 'status'],
        ],
        'fields' => [
            F('title', 'Page title', 'text', ['required' => 1, 'max' => 200]),
            F('show_title', 'Show the title on the page', 'checkbox', ['help' => 'Untick to hide the heading shown at the top of this page (on the home page: the heading under "Welcome"). The page keeps its name in the menu and for search engines; the content is not affected.']),
            F('slug', 'URL slug', 'text', ['max' => 120, 'help' => 'Part of the web address. Leave blank to create it from the title.']),
            F('parent_id', 'Parent page', 'select', ['options' => $pageOptions($excludeId), 'help' => 'Choose a parent to make this a child page in the menu.']),
            F('template', 'Page type', 'select', ['options' => $templateNames, 'help' => 'Special types (News, Gallery, Exam results, Contact, Home) can be used by only one page each.']),
            F('image', 'Featured image', 'image', ['nullable' => 1]),
            F('body', 'Content', 'richtext'),
            F('link_url', 'Menu link override (optional)', 'url', ['nullable' => 1, 'help' => 'If filled, this menu item opens this link instead (e.g. an external site or a PDF).']),
            F('show_in_menu', 'Show in the main menu', 'checkbox'),
            F('show_in_footer', 'Show in the footer', 'checkbox'),
            F('meta_title', 'SEO title (optional)', 'text', ['max' => 200, 'nullable' => 1]),
            F('meta_desc', 'SEO description (optional)', 'textarea', ['max' => 320, 'rows' => 2, 'nullable' => 1]),
            F('status', 'Status', 'select', ['options' => $statusOpts]),
        ],
        'before' => function (array &$d, ?array $old, ?int $id) use ($RESERVED, $descendants) {
            $d['parent_id'] = (int) $d['parent_id'];
            if ($id && ($d['parent_id'] === $id || in_array($d['parent_id'], $descendants($id), true))) {
                return 'A page cannot be placed under itself or one of its own child pages.';
            }
            if ($d['template'] === 'home') {
                $d['parent_id'] = 0;
                $d['slug'] = 'home';
            }
            $slug = slugify($d['slug'] !== '' ? $d['slug'] : $d['title']);
            if ($d['parent_id'] === 0 && in_array($slug, $RESERVED, true)) {
                $slug .= '-page';
            }
            $d['slug'] = unique_slug('pages', $slug, $id, 'parent_id = ?', [$d['parent_id']]);
            if ($d['template'] !== 'default') {
                $other = DB::val('SELECT id FROM pages WHERE template = ? AND id <> ?', [$d['template'], (int) $id]);
                if ($other) {
                    return 'Another page already uses this special page type. Change that page first.';
                }
            }
            return null;
        },
        'can_delete' => function (array $r) {
            if ($r['template'] === 'home') {
                return 'The home page cannot be deleted. Edit it instead.';
            }
            return DB::val('SELECT COUNT(*) FROM pages WHERE parent_id = ?', [$r['id']]) ? 'Delete or move this page\'s child pages first.' : null;
        },
        'on_delete' => fn(array $r) => DB::exec('UPDATE documents SET page_id = NULL WHERE page_id = ?', [$r['id']]),
    ],

    'ticker' => [
        'table' => 'ticker_items', 'label' => 'Ticker item', 'plural' => 'News Ticker', 'perm' => 'content', 'sortable' => true,
        'timestamps' => true, 'order' => 'sort_order, id', 'defaults' => ['status' => 1, 'new_tab' => 0],
        'intro' => 'Items scroll across the top of every page. Optional start/expiry dates show and hide items automatically. Use ▲ ▼ to set the order.',
        'list' => [
            ['text', 'Text'],
            ['live', 'Right now', function ($r) {
                $n = now();
                if (!$r['status']) {
                    return '<span class="badge off">Unpublished</span>';
                }
                if ($r['start_at'] && $r['start_at'] > $n) {
                    return '<span class="badge warn">Scheduled</span>';
                }
                if ($r['expiry_at'] && $r['expiry_at'] <= $n) {
                    return '<span class="badge off">Expired</span>';
                }
                return '<span class="badge ok">Live</span>';
            }],
            ['start_at', 'Starts', 'date'],
            ['expiry_at', 'Expires', 'date'],
        ],
        'fields' => [
            F('text', 'Ticker text', 'textarea', ['required' => 1, 'max' => 500, 'rows' => 2, 'help' => 'Keep it short – it scrolls across the screen.']),
            F('url', 'Link (optional)', 'url', ['nullable' => 1, 'help' => 'Page, document or external web address.']),
            F('new_tab', 'Open link in a new tab', 'checkbox'),
            F('start_at', 'Show from (optional)', 'datetime', ['help' => 'Leave blank to show immediately.']),
            F('expiry_at', 'Hide after (optional)', 'datetime', ['help' => 'Leave blank to keep showing until you unpublish it.']),
            F('status', 'Published', 'checkbox', ['help' => 'Untick to hide without deleting.']),
        ],
        'before' => function (array &$d) {
            if ($d['start_at'] && $d['expiry_at'] && $d['expiry_at'] <= $d['start_at']) {
                return 'The expiry date must be after the start date.';
            }
            return null;
        },
    ],

    'posts' => [
        'table' => 'posts', 'label' => 'Post', 'plural' => 'News & Posts', 'perm' => 'content', 'timestamps' => true,
        'order' => 'publish_at DESC, id DESC', 'stay' => false,
        'sample' => ['title' => 'title', 'summary' => 'excerpt', 'body' => 'body'],
        'defaults' => ['status' => 'draft', 'publish_at' => date('Y-m-d H:i:s')],
        'intro' => 'Events, campus news and notices share this list. Pick the category to decide where a post appears on the home page. Posts can be saved as Draft, Published, or Scheduled.',
        'list' => [
            ['title', 'Title', fn($r) => e($r['title']) . (!empty($r['pinned']) ? ' <span class="badge warn" title="Pinned to the top on the home page">Pinned</span>' : '') . (!empty($r['video_url']) ? ' <span class="badge info" title="Has a video">Video</span>' : '')],
            ['category_id', 'Category', fn($r) => e((string) DB::val('SELECT name FROM categories WHERE id = ?', [$r['category_id']]))],
            ['publish_at', 'Date', 'date'],
            ['event_date', 'Event on', fn($r) => $r['event_date'] ? e(fmt_date($r['event_date'], 'd M Y, h:i A')) : '<span class="muted">—</span>'],
            ['status', 'Status', function ($r) {
                $future = $r['publish_at'] > now();
                if ($r['status'] === 'draft') {
                    return '<span class="badge off">Draft</span>';
                }
                return $future ? '<span class="badge warn">Scheduled</span>' : '<span class="badge ok">Published</span>';
            }],
        ],
        'fields' => [
            F('title', 'Title', 'text', ['required' => 1, 'max' => 250]),
            F('slug', 'URL slug', 'text', ['max' => 190, 'help' => 'Leave blank to create it from the title.']),
            F('category_id', 'Category', 'select', ['options' => $catOptions()]),
            F('status', 'Status', 'select', ['options' => ['draft' => 'Draft (hidden)', 'published' => 'Published', 'scheduled' => 'Scheduled (publish at the date below)']]),
            F('publish_at', 'Publish date & time', 'datetime', ['required' => 1, 'help' => 'Shown as the post date. For Scheduled posts, the post appears automatically at this time.']),
            F('event_date', 'Event date & time (events only)', 'datetime', ['nullable' => 1, 'help' => 'Fill this for items in the Events category. The home page lists upcoming events by this date (oldest first). Leave blank for news and notices.']),
            F('pinned', 'Pin to the top of the home-page section', 'checkbox', ['help' => 'Use for important notices. Pinned items always appear first.']),
            F('image', 'Featured image', 'image', ['nullable' => 1]),
            F('video_url', 'Video (optional)', 'video', ['nullable' => 1, 'help' => 'Paste a YouTube or Vimeo link (or its embed code). The video plays on the post page above the text and, for Campus News, inside the home-page card. The Featured image above becomes its cover picture (recommended for Vimeo).']),
            F('excerpt', 'Short summary (optional)', 'textarea', ['max' => 400, 'rows' => 3, 'nullable' => 1, 'help' => 'Shown on cards. If blank, the start of the post is used.']),
            F('body', 'Description / full text', 'richtext'),
        ],
        'before' => function (array &$d, ?array $old, ?int $id) {
            $d['category_id'] = (int) $d['category_id'] ?: null;
            $d['slug'] = unique_slug('posts', slugify($d['slug'] !== '' ? $d['slug'] : $d['title']), $id);
            $now = now();
            if ($d['status'] === 'published' && $d['publish_at'] > $now) {
                $d['status'] = 'scheduled';
            } elseif ($d['status'] === 'scheduled' && $d['publish_at'] <= $now) {
                $d['status'] = 'published';
            }
            if (!$old) {
                $d['created_by'] = auth_user()['id'] ?? null;
            }
            return null;
        },
        'extra' => function (?array $row): string {
            $att = $row ? DB::all('SELECT * FROM post_attachments WHERE post_id = ? ORDER BY sort_order, id', [$row['id']]) : [];
            $tpl = function (array $a = []): string {
                $k = $a['kind'] ?? 'file';
                return '<div class="att-row"><select name="att_kind[]" aria-label="Type"><option value="file"' . ($k === 'file' ? ' selected' : '') . '>File</option><option value="link"' . ($k === 'link' ? ' selected' : '') . '>Link</option></select>'
                    . '<input type="text" name="att_title[]" value="' . e($a['title'] ?? '') . '" placeholder="Title (e.g. Notice PDF)" maxlength="200" aria-label="Title">'
                    . '<div class="filefield" data-filefield><input type="text" name="att_url[]" value="' . e($a['url'] ?? '') . '" placeholder="Upload a file or paste a link" maxlength="500" aria-label="File or link"><button type="button" class="btn small" data-upload>Upload</button><input type="file" hidden></div>'
                    . '<button type="button" class="btn small ghost" data-remove aria-label="Remove">×</button></div>';
            };
            $rows = '';
            foreach ($att as $a) {
                $rows .= $tpl($a);
            }
            return '<div class="field"><span class="lbl">Attachments &amp; external links</span><div class="pairs" data-pairs><div class="pair-rows">' . $rows . '</div><template>' . $tpl() . '</template><button type="button" class="btn small" data-add>+ Add attachment / link</button></div><small class="help">Upload PDF/Word/Excel files or add links to other websites.</small></div>';
        },
        'after' => function (int $id, array $d, ?array $old) {
            DB::exec('DELETE FROM post_attachments WHERE post_id = ?', [$id]);
            $kinds = $_POST['att_kind'] ?? [];
            $titles = $_POST['att_title'] ?? [];
            $urls = $_POST['att_url'] ?? [];
            $n = 0;
            foreach ((array) $urls as $i => $u) {
                $u = clean_url((string) $u, 500);
                $t = clean_text((string) ($titles[$i] ?? ''), 200);
                if ($u === '') {
                    continue;
                }
                DB::insert('post_attachments', ['post_id' => $id, 'kind' => ($kinds[$i] ?? 'file') === 'link' ? 'link' : 'file', 'title' => $t !== '' ? $t : basename((string) parse_url($u, PHP_URL_PATH)), 'url' => $u, 'sort_order' => ++$n]);
            }
        },
        'on_delete' => fn(array $r) => DB::exec('DELETE FROM post_attachments WHERE post_id = ?', [$r['id']]),
    ],

    'categories' => [
        'table' => 'categories', 'label' => 'Category', 'plural' => 'Post Categories', 'perm' => 'content', 'sortable' => true, 'order' => 'sort_order, name',
        'list' => [['name', 'Name'], ['slug', 'Slug']],
        'fields' => [F('name', 'Category name', 'text', ['required' => 1, 'max' => 100]), F('slug', 'URL slug', 'text', ['max' => 120, 'help' => 'Optional'])],
        'before' => function (array &$d, ?array $old, ?int $id) {
            $d['slug'] = unique_slug('categories', slugify($d['slug'] !== '' ? $d['slug'] : $d['name']), $id);
            return null;
        },
        'on_delete' => fn(array $r) => DB::exec('UPDATE posts SET category_id = NULL WHERE category_id = ?', [$r['id']]),
    ],

    'banners' => [
        'table' => 'banners', 'label' => 'Banner', 'plural' => 'Home Banners', 'perm' => 'content', 'sortable' => true, 'order' => 'sort_order, id',
        'defaults' => ['status' => 1],
        'intro' => 'Slides shown at the top of the home page. Use wide landscape photos (about 1920 × 900 px).',
        'list' => [['image', 'Image', 'image'], ['title', 'Heading'], ['status', 'Status', 'status']],
        'fields' => [
            F('image', 'Banner image', 'image', ['required' => 1]),
            F('title', 'Heading (optional)', 'text', ['max' => 200, 'nullable' => 1]),
            F('subtitle', 'Sub-heading (optional)', 'text', ['max' => 300, 'nullable' => 1]),
            F('link_url', 'Button link (optional)', 'url', ['nullable' => 1]),
            F('link_text', 'Button text', 'text', ['max' => 60, 'nullable' => 1]),
            F('status', 'Show on the site', 'checkbox'),
        ],
    ],

    'videos' => [
        'table' => 'videos', 'label' => 'Video', 'plural' => 'YouTube Videos', 'perm' => 'content', 'sortable' => true, 'order' => 'sort_order, id',
        'defaults' => ['status' => 1],
        'intro' => 'Paste a YouTube link. Videos appear in the home page Media Block, beside the photo carousel (up to 6; with several, visitors step through them with arrows). Drag to reorder. Videos load only when a visitor presses play. To place a video inside any page or post, type [youtube LINK] on its own line in the text.',
        'list' => [
            ['yt_id', 'Video', fn($r) => '<img class="thumb" src="https://i.ytimg.com/vi/' . e($r['yt_id']) . '/mqdefault.jpg" alt="" loading="lazy">'],
            ['title', 'Title'], ['status', 'Status', 'status'],
        ],
        'fields' => [
            F('title', 'Title', 'text', ['required' => 1, 'max' => 200]),
            F('url', 'YouTube link', 'url', ['required' => 1, 'max' => 300, 'help' => 'Any YouTube link: watch, youtu.be, shorts or embed. Example: https://www.youtube.com/watch?v=XXXXXXXXXXX']),
            F('caption', 'Short description (optional)', 'text', ['max' => 300, 'nullable' => 1]),
            F('poster', 'Custom cover image (optional)', 'image', ['nullable' => 1, 'help' => 'Leave empty to use the YouTube thumbnail.']),
            F('status', 'Show on the site', 'checkbox'),
        ],
        'before' => function (array &$d, ?array $old, ?int $id) {
            $yt = youtube_id((string) $d['url']);
            if (!$yt) {
                return 'That does not look like a YouTube video link.';
            }
            $d['yt_id'] = $yt;
            return null;
        },
    ],

    'albums' => [
        'table' => 'albums', 'label' => 'Album', 'plural' => 'Photo Gallery', 'perm' => 'content', 'sortable' => true, 'created' => true, 'order' => 'sort_order, id DESC',
        'defaults' => ['status' => 1], 'stay' => true,
        'sample' => ['title' => 'title', 'summary' => 'description'],
        'intro' => 'Create albums, then upload photos inside each album. Photos are resized and converted automatically. The 8 newest photos also feed the home page Media Block carousel.',
        'list' => [
            ['cover', 'Cover', fn($r) => ($c = $r['cover'] ?: DB::val('SELECT COALESCE(thumb, image) FROM album_photos WHERE album_id = ? ORDER BY sort_order, id LIMIT 1', [$r['id']])) ? '<img class="thumb" src="' . e(media_url($c)) . '" alt="" loading="lazy">' : ''],
            ['title', 'Album'],
            ['n', 'Photos', fn($r) => (string) (int) DB::val('SELECT COUNT(*) FROM album_photos WHERE album_id = ?', [$r['id']])],
            ['status', 'Status', 'status'],
        ],
        'fields' => [
            F('title', 'Album title', 'text', ['required' => 1, 'max' => 200]),
            F('slug', 'URL slug', 'text', ['max' => 190, 'help' => 'Leave blank to create it from the title.']),
            F('description', 'Description (optional)', 'textarea', ['rows' => 3, 'max' => 1000, 'nullable' => 1]),
            F('cover', 'Cover image (optional)', 'image', ['nullable' => 1, 'help' => 'If empty, the first photo is used.']),
            F('status', 'Show on the site', 'checkbox'),
        ],
        'before' => function (array &$d, ?array $old, ?int $id) {
            $d['slug'] = unique_slug('albums', slugify($d['slug'] !== '' ? $d['slug'] : $d['title']), $id);
            return null;
        },
        'extra' => function (?array $row): string {
            $o = '<div class="field"><span class="lbl">Photos</span>';
            if ($row) {
                $ph = DB::all('SELECT * FROM album_photos WHERE album_id = ? ORDER BY sort_order, id', [$row['id']]);
                if ($ph) {
                    $o .= '<ul class="photo-admin">';
                    foreach ($ph as $p) {
                        $o .= '<li><img src="' . e(media_url($p['thumb'] ?: $p['image'])) . '" alt="" loading="lazy"><input type="text" name="photo_caption[' . (int) $p['id'] . ']" value="' . e($p['caption']) . '" placeholder="Caption (optional)" maxlength="250" aria-label="Caption">'
                            . '<span class="ph-order"><input type="number" name="photo_order[' . (int) $p['id'] . ']" value="' . (int) $p['sort_order'] . '" aria-label="Order" title="Order"></span>'
                            . '<label class="del"><input type="checkbox" name="photo_del[' . (int) $p['id'] . ']" value="1"> Delete</label></li>';
                    }
                    $o .= '</ul>';
                }
            }
            return $o . '<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple><small class="help">Select one or more photos (JPG, PNG, WebP). They are saved when you press Save.</small></div>';
        },
        'after' => function (int $id, array $d, ?array $old) {
            foreach ((array) ($_POST['photo_del'] ?? []) as $pid => $_) {
                DB::exec('DELETE FROM album_photos WHERE id = ? AND album_id = ?', [(int) $pid, $id]);
            }
            foreach ((array) ($_POST['photo_caption'] ?? []) as $pid => $cap) {
                DB::exec('UPDATE album_photos SET caption = ?, sort_order = ? WHERE id = ? AND album_id = ?', [clean_text((string) $cap, 250) ?: null, (int) ($_POST['photo_order'][$pid] ?? 0), (int) $pid, $id]);
            }
            $f = $_FILES['photos'] ?? null;
            if ($f && is_array($f['name'])) {
                @set_time_limit(180);
                $next = 1 + (int) DB::val('SELECT MAX(sort_order) FROM album_photos WHERE album_id = ?', [$id]);
                foreach ($f['name'] as $i => $name) {
                    if (($f['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    try {
                        $m = Upload::image(['name' => $name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]]);
                        DB::insert('album_photos', ['album_id' => $id, 'image' => $m['path'], 'thumb' => $m['thumb'], 'caption' => null, 'sort_order' => $next++]);
                    } catch (RuntimeException $e) {
                        flash(e((string) $name) . ': ' . $e->getMessage(), 'err');
                    }
                }
            }
        },
        'on_delete' => fn(array $r) => DB::exec('DELETE FROM album_photos WHERE album_id = ?', [$r['id']]),
    ],

    'documents' => [
        'table' => 'documents', 'label' => 'Document', 'plural' => 'Documents & Downloads', 'perm' => 'content', 'sortable' => true, 'scope' => 'page_id', 'created' => true,
        'order' => 'page_id, sort_order, id', 'defaults' => ['status' => 1],
        'intro' => 'Upload PDFs, forms and disclosures and choose the page where each should be listed (e.g. Fee Structure, NBSE Mandatory Public Disclosure).',
        'list' => [
            ['title', 'Title'],
            ['page_id', 'Shown on page', fn($r) => $r['page_id'] ? e((string) DB::val('SELECT title FROM pages WHERE id = ?', [$r['page_id']])) : '<span class="muted">— none —</span>'],
            ['url', 'File', fn($r) => '<a href="' . e(media_url($r['url'])) . '" target="_blank" rel="noopener">' . e(file_ext_label($r['url'])) . '</a>'],
            ['status', 'Status', 'status'],
        ],
        'fields' => [
            F('title', 'Title', 'text', ['required' => 1, 'max' => 250]),
            F('url', 'File or link', 'file', ['required' => 1, 'max' => 500]),
            F('page_id', 'Show on page', 'select', ['options' => $pageOptions(0, '— Not listed on any page —')]),
            F('status', 'Show on the site', 'checkbox'),
        ],
        'before' => function (array &$d) {
            $d['page_id'] = (int) $d['page_id'] ?: null;
            return null;
        },
    ],

    'users' => [
        'table' => 'users', 'label' => 'User', 'plural' => 'Users', 'perm' => 'users', 'created' => true, 'order' => 'name',
        'defaults' => ['role' => 'editor', 'active' => 1],
        'intro' => 'Admin: everything. Editor: website content only. Results officer: exam results only.',
        'list' => [
            ['name', 'Name'], ['username', 'User ID', fn($r) => e((string) $r['username'])], ['email', 'Email'],
            ['role', 'Role', fn($r) => e(['admin' => 'Admin', 'editor' => 'Editor', 'results' => 'Results officer'][$r['role']] ?? $r['role'])],
            ['last_login', 'Last login', 'date'], ['active', 'Active', 'bool'],
        ],
        'fields' => [
            F('name', 'Full name', 'text', ['required' => 1, 'max' => 120]),
            F('username', 'User ID (login, optional)', 'text', ['max' => 80, 'nullable' => 1, 'help' => 'Short sign-in name, e.g. smcadmin. 3–40 characters: letters, numbers, dot, dash, underscore. Staff can sign in with this or with their email.']),
            F('email', 'Email (login)', 'email', ['required' => 1]),
            F('role', 'Role', 'select', ['options' => ['editor' => 'Editor (website content)', 'results' => 'Results officer (exam results)', 'admin' => 'Admin (everything)']]),
            F('active', 'Account active', 'checkbox'),
            F('password', 'Password', 'password', ['help' => 'Min. 10 characters with letters and numbers. Leave blank to keep the current password when editing.']),
        ],
        'before' => function (array &$d, ?array $old, ?int $id) {
            $un = strtolower(trim((string) ($d['username'] ?? '')));
            if ($un === '') {
                $d['username'] = null;
            } else {
                if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,39}$/', $un)) {
                    return 'User ID must be 3–40 characters: letters, numbers, dot, dash or underscore (no spaces or @).';
                }
                if ((int) DB::val('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$un, (int) $id]) > 0) {
                    return 'That User ID is already taken.';
                }
                $d['username'] = $un;
            }
            $pw = (string) $d['password'];
            unset($d['password']);
            if ($pw !== '') {
                if ($m = password_problem($pw)) {
                    return $m;
                }
                $d['password_hash'] = password_hash_new($pw);
            } elseif (!$old) {
                return 'Password is required for a new user.';
            }
            if ($id && $id === (int) (auth_user()['id'] ?? 0) && (!$d['active'] || $d['role'] !== 'admin')) {
                return 'You cannot deactivate or demote your own account.';
            }
            return null;
        },
        'can_delete' => function (array $r) {
            if ((int) $r['id'] === (int) (auth_user()['id'] ?? 0)) {
                return 'You cannot delete your own account.';
            }
            if ($r['role'] === 'admin' && (int) DB::val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1") < 2) {
                return 'At least one active admin is required.';
            }
            return null;
        },
    ],
];

function page_path_admin(array $r): string
{
    $parts = [$r['slug']];
    $pid = (int) $r['parent_id'];
    $guard = 0;
    while ($pid && $guard++ < 8) {
        $p = DB::one('SELECT slug, parent_id FROM pages WHERE id = ?', [$pid]);
        if (!$p) {
            break;
        }
        array_unshift($parts, $p['slug']);
        $pid = (int) $p['parent_id'];
    }
    return implode('/', $parts);
}
