<?php
declare(strict_types=1);

/**
 * Site search: pages, news / notices / events, documents and photo albums. Exam results are never searched.
 * Plain LIKE matching (every word must appear somewhere in the item), ranked in PHP; fine for a school-sized site.
 */

const SEARCH_PER_PAGE = 10;
const SEARCH_CANDIDATES = 300;   // rows read per source before ranking

function search_enabled(): bool
{
    return setting('search_enabled', '1') !== '0';
}

/** The words of a query: 2–40 characters each, at most six, duplicates dropped. Quotes and brackets around words are ignored. */
function search_terms(string $q): array
{
    $q = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $q));
    $out = [];
    foreach (preg_split('/[\s,;]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $w) {
        $w = trim($w, "\"'“”‘’()[]{}<>");
        if (mb_strlen($w) < 2) {
            continue;
        }
        $w = mb_substr($w, 0, 40);
        $out[mb_strtolower($w)] ??= $w;
        if (count($out) >= 6) {
            break;
        }
    }
    return array_values($out);
}

/** HTML → one line of plain text (blocks separated by a space). */
function search_plain(?string $html): string
{
    $h = (string) preg_replace('~<(script|style)\b.*?</\1>~is', ' ', (string) $html);
    $h = (string) preg_replace('~</?(?:p|div|br|li|ul|ol|h[1-6]|tr|td|th|table|blockquote|figure|figcaption)\b[^>]*>~i', ' ', $h);
    return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** LIKE pattern for a word, with %, _ and the escape character itself made literal ('|' is the escape character). */
function search_like(string $t): string
{
    return '%' . strtr($t, ['|' => '||', '%' => '|%', '_' => '|_']) . '%';
}

/** "(col LIKE ? OR col2 LIKE ?) AND (…)" – one group per word; the arguments are appended to $args. */
function search_where(array $cols, array $terms, array &$args): string
{
    $and = [];
    foreach ($terms as $t) {
        $or = [];
        foreach ($cols as $c) {
            $or[] = "$c LIKE ? ESCAPE '|'";
            $args[] = search_like($t);
        }
        $and[] = '(' . implode(' OR ', $or) . ')';
    }
    return implode(' AND ', $and);
}

/**
 * Score of an item for the words, or null when a word is missing from title + summary + text altogether
 * (the database match also hits HTML tags and attributes; this is the real check).
 */
function search_score(array $terms, string $title, string $desc, string $body): ?int
{
    $lt = mb_strtolower($title);
    $ld = mb_strtolower($desc);
    $lb = mb_strtolower($body);
    $score = 0;
    foreach ($terms as $t) {
        $w = mb_strtolower($t);
        $inT = mb_strpos($lt, $w) !== false;
        $inD = $desc !== '' && mb_strpos($ld, $w) !== false;
        $n = $body !== '' ? mb_substr_count($lb, $w) : 0;
        if (!$inT && !$inD && $n === 0) {
            return null;
        }
        if ($inT) {
            $score += 10;
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($w, '/') . '/u', $lt)) {
                $score += 5;   // the title has a word that starts with it
            }
        }
        if ($inD) {
            $score += 4;
        }
        $score += min($n, 5);
    }
    if (count($terms) > 1) {
        $phrase = mb_strtolower(implode(' ', $terms));
        if (mb_strpos($lt, $phrase) !== false) {
            $score += 15;
        } elseif (mb_strpos($lb, $phrase) !== false) {
            $score += 3;
        }
    }
    return $score;
}

/** A short plain-text extract around the first word found in the text (or the start of the summary). */
function search_snippet(array $terms, string $body, string $desc, int $len = 170): string
{
    $pos = null;
    foreach ($terms as $t) {
        $p = mb_stripos($body, $t);
        if ($p !== false && ($pos === null || $p < $pos)) {
            $pos = $p;
        }
    }
    if ($pos === null) {
        $src = $desc !== '' ? $desc : $body;
        return mb_strlen($src) > $len ? rtrim(mb_substr($src, 0, $len - 1)) . '…' : $src;
    }
    $start = max(0, $pos - 55);
    if ($start > 0) {
        $sp = mb_strpos($body, ' ', $start);
        if ($sp !== false && $sp < $pos) {
            $start = $sp + 1;
        }
    }
    $chunk = mb_substr($body, $start, $len);
    if ($start + $len < mb_strlen($body)) {
        $sp = mb_strrpos($chunk, ' ');
        if ($sp !== false && $sp > $len * 0.6) {
            $chunk = mb_substr($chunk, 0, $sp);
        }
        $chunk = rtrim($chunk, " ,;:.") . '…';
    }
    return ($start > 0 ? '…' : '') . $chunk;
}

/** Escaped HTML of $text with every occurrence of the words wrapped in <mark>. Nothing but <mark> is ever added. */
function search_mark(string $text, array $terms): string
{
    $ranges = [];
    foreach ($terms as $t) {
        $tl = mb_strlen($t);
        $off = 0;
        while ($tl > 0 && ($p = mb_stripos($text, $t, $off)) !== false) {
            $ranges[] = [$p, $p + $tl];
            $off = $p + $tl;
        }
    }
    if (!$ranges) {
        return e($text);
    }
    usort($ranges, fn($a, $b) => $a[0] <=> $b[0]);
    $merged = [];
    foreach ($ranges as [$s, $en]) {
        if ($merged && $s <= $merged[count($merged) - 1][1]) {
            $merged[count($merged) - 1][1] = max($merged[count($merged) - 1][1], $en);
        } else {
            $merged[] = [$s, $en];
        }
    }
    $html = '';
    $at = 0;
    foreach ($merged as [$s, $en]) {
        $html .= e(mb_substr($text, $at, $s - $at)) . '<mark>' . e(mb_substr($text, $s, $en - $s)) . '</mark>';
        $at = $en;
    }
    return $html . e(mb_substr($text, $at));
}

/** A page is only a result when the visitor can actually reach it (published, and so are all its parents). */
function search_page_reachable(array $p): bool
{
    $pages = all_pages();
    if (!isset($pages[(int) $p['id']]) || !empty($p['link_url'])) {
        return false;
    }
    $f = find_page(explode('/', page_path($p)));
    return $f !== null && (int) $f['id'] === (int) $p['id'];
}

/**
 * All matches, best first.
 * @return list<array{type:string,label:string,title:string,url:string,where:string,snippet:string,score:int,ts:int,ext:string}>
 */
function search_run(array $terms): array
{
    $items = [];
    $add = function (string $type, string $label, string $title, string $url, string $where, string $desc, string $body, int $ts, string $ext = '') use (&$items, $terms): void {
        $score = search_score($terms, $title, $desc, $body);
        if ($score === null) {
            return;
        }
        $items[] = ['type' => $type, 'label' => $label, 'title' => $title, 'url' => $url, 'where' => $where,
            'snippet' => search_snippet($terms, $body, $desc), 'score' => $score, 'ts' => $ts, 'ext' => $ext];
    };

    // ---- pages
    $args = [];
    $w = search_where(['title', 'meta_desc', 'body'], $terms, $args);
    foreach (DB::all("SELECT * FROM pages WHERE status = 'published' AND (link_url IS NULL OR link_url = '') AND $w ORDER BY sort_order, id LIMIT " . SEARCH_CANDIDATES, $args) as $p) {
        if (!search_page_reachable($p)) {
            continue;
        }
        $trail = array_slice(breadcrumbs($p), 0, -1);
        $add('page', lbl('search.type_page'), (string) $p['title'], page_url($p),
            implode(' › ', array_map(fn($x) => (string) $x['title'], $trail)), search_plain((string) $p['meta_desc']), search_plain((string) $p['body']), strtotime((string) $p['updated_at']) ?: 0);
    }

    // ---- news, notices, events
    $np = template_page('news');
    if ($np) {
        $args = [now()];
        $w = search_where(['p.title', 'p.excerpt', 'p.body'], $terms, $args);
        $base = page_path($np);
        foreach (DB::all('SELECT p.id, p.title, p.slug, p.excerpt, p.body, p.publish_at, p.event_date, c.name AS cat_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . post_visible_sql() . " AND $w ORDER BY p.publish_at DESC LIMIT " . SEARCH_CANDIDATES, $args) as $p) {
            $when = strtotime((string) ($p['event_date'] ?: $p['publish_at'])) ?: 0;
            $add('post', (string) ($p['cat_name'] ?: lbl('search.type_news')), (string) $p['title'], url($base . '/' . $p['slug']),
                $when ? date('j M Y', $when) : '', search_plain((string) $p['excerpt']), search_plain((string) $p['body']), strtotime((string) $p['publish_at']) ?: 0);
        }
    }

    // ---- documents (the link goes straight to the file)
    $args = [];
    $w = search_where(['d.title'], $terms, $args);
    $pages = all_pages();
    foreach (DB::all("SELECT d.* FROM documents d WHERE d.status = 1 AND $w ORDER BY d.id DESC LIMIT " . SEARCH_CANDIDATES, $args) as $d) {
        $pid = (int) ($d['page_id'] ?? 0);
        if ($pid && !isset($pages[$pid])) {
            continue;   // belongs to a page that is not published
        }
        $ext = strtolower((string) pathinfo((string) parse_url((string) $d['url'], PHP_URL_PATH), PATHINFO_EXTENSION));
        $add('doc', lbl('search.type_doc'), (string) $d['title'], media_url((string) $d['url']),
            $pid ? (string) $pages[$pid]['title'] : '', '', '', strtotime((string) $d['created_at']) ?: 0, preg_match('/^[a-z0-9]{2,5}$/', $ext) ? strtoupper($ext) : '');
    }

    // ---- photo albums
    $gp = template_page('gallery');
    if ($gp) {
        $args = [];
        $w = search_where(['title', 'description'], $terms, $args);
        $base = page_path($gp);
        foreach (DB::all("SELECT id, title, slug, description FROM albums WHERE status = 1 AND $w ORDER BY id DESC LIMIT " . SEARCH_CANDIDATES, $args) as $a) {
            $add('album', lbl('search.type_album'), (string) $a['title'], url($base . '/' . $a['slug']), (string) $gp['title'], search_plain((string) $a['description']), '', 0);
        }
    }

    $rank = ['page' => 0, 'post' => 1, 'doc' => 2, 'album' => 3];
    usort($items, fn($a, $b) => [$b['score'], $rank[$a['type']], $b['ts'], $a['title']] <=> [$a['score'], $rank[$b['type']], $a['ts'], $b['title']]);
    return $items;
}
