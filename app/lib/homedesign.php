<?php
declare(strict_types=1);

/**
 * Home-page designs. A design only changes how the home page <main> is arranged and styled;
 * all content (page text, banners, posts, media) comes from the same database rows for every design.
 * Add a design: app/views/home/<id>.php + (optional) assets/css/home-<id>.css + one line below.
 */
const HOME_DEFAULT_DESIGN = 'classic';

/**
 * The designs that ship with the site. 'css' = the design has its own stylesheet (assets/css/home-<id>.css, loaded on the home page only);
 * 'js' (optional) = it also has a small script (assets/js/home-<id>.js, home page only, progressive enhancement: the page must work without it);
 * 'palette' = id of an Appearance "Quick colour set" that suits it (a suggestion only, never applied automatically).
 * @return array<string,array{label:string,blurb:string,css:bool,palette:string,js?:bool}>
 */
function home_designs(): array
{
    return [
        'classic'     => ['label' => 'Classic', 'blurb' => 'Full-width photo slider with a wave edge, quick-link cards, a welcome section, three news columns and a photo and video block. The look the site has always had.', 'css' => false, 'palette' => ''],
        'heritage'    => ['label' => 'Heritage', 'blurb' => 'The photo sits beside a large headline instead of behind it. Serif-led welcome and calm, timeline-style news. Traditional and dignified.', 'css' => true, 'palette' => 'maroon'],
        'campus'      => ['label' => 'Campus', 'blurb' => 'A bold full-width photo with quick-link tiles overlapping its edge, tabbed news on every screen and a wide photo and video area. Modern and lively.', 'css' => true, 'palette' => 'royal'],
        'noticeboard' => ['label' => 'Notice Board', 'blurb' => 'A slim banner with notices and events straight underneath. The lightest page, for parents and students who come for information first.', 'css' => true, 'palette' => 'green'],
        'immersive'   => ['label' => 'Immersive', 'blurb' => 'Depth and motion without extra weight: the hero photo and headline drift at different depths with the pointer and the scroll, quick links and news cards lift and tilt, the welcome photo swings into place. Same content and colours. Plain and still on phones that save data, slow devices and for visitors who prefer reduced motion.', 'css' => true, 'palette' => '', 'js' => true],
    ];
}

/** An administrator asked to look at a design before switching to it (?design=id). Only for signed-in users who may change settings. */
function home_design_preview(): ?string
{
    static $p = false;
    if ($p === false) {
        $p = null;
        $id = $_GET['design'] ?? null;
        if (is_string($id) && isset(home_designs()[$id]) && auth_user() !== null && can('settings')) {
            $p = $id;
        }
    }
    return $p;
}

/** Id of the design shown on the home page: the preview (admins only) or the saved choice, never anything unknown. */
function home_design_id(): string
{
    $saved = (string) setting('home_design', HOME_DEFAULT_DESIGN);
    $saved = isset(home_designs()[$saved]) ? $saved : HOME_DEFAULT_DESIGN;
    return home_design_preview() ?? $saved;
}

/** Stylesheet path (relative to assets/) the active design needs on the home page, or '' when it needs none. */
function home_design_css(): string
{
    $id = home_design_id();
    $f = 'css/home-' . $id . '.css';
    return !empty(home_designs()[$id]['css']) && is_file(ROOT . '/assets/' . $f) ? $f : '';
}

/** Script path (relative to assets/) the active design needs on the home page, or '' when it needs none. */
function home_design_js(): string
{
    $id = home_design_id();
    $f = 'js/home-' . $id . '.js';
    return !empty(home_designs()[$id]['js']) && is_file(ROOT . '/assets/' . $f) ? $f : '';
}

/** Saves the visitor-facing choice. Only a bundled id is accepted. */
function home_design_save(string $id): bool
{
    if (!isset(home_designs()[$id])) {
        return false;
    }
    set_setting('home_design', $id);
    return true;
}

/** Values every design needs (derived from settings and the page list, not from the design). */
function home_context(): array
{
    $siteName = school_name('School');
    $quick = setting_json('quick_links');
    if (!$quick) {
        foreach (['news', 'results', 'gallery', 'contact'] as $t) {
            if ($p = template_page($t)) {
                $quick[] = ['title' => $p['title'], 'url' => page_url($p)];
            }
        }
    }
    $qIcons = ['news', 'award', 'image', 'phone', 'book', 'cal'];
    $newsBase = template_url('news');
    $hasNewsPage = (bool) template_page('news');
    $galUrl = template_url('gallery');
    $contact = template_page('contact');
    $adm = null;
    foreach (all_pages() as $p) {
        if ($p['slug'] === 'admissions') {
            $adm = $p;
        }
    }
    return compact('siteName', 'quick', 'qIcons', 'newsBase', 'hasNewsPage', 'galUrl', 'contact', 'adm');
}
