<?php
declare(strict_types=1);

/**
 * Editable texts & labels. Every heading, button and short message that visitors see and that is not page content
 * is listed here with its built-in default. Admin → Texts & labels stores only the changes (one JSON setting);
 * lbl() returns the change or the default. Output is always escaped by the caller: e(lbl('group.key')).
 * A few entries are stored in their older settings (the 's' key) so Site settings and this screen stay in step.
 */

const LABELS_SETTING = 'labels';

/** @return array<string,array{0:string,1:string}> group id => [title, help] (screen order) */
function label_groups(): array
{
    return [
        'site'    => ['Whole website', 'Texts that appear on many pages. The two marked “screen readers” are not visible but are read aloud.'],
        'home'    => ['Home page', 'Headings and buttons on the home page. Banner slide titles and quick-link cards are edited in their own lists.'],
        'updates' => ['Home page – Events, News & Notices', 'The three-column block under the welcome text.'],
        'news'    => ['News & announcements', 'The News page, news cards and single posts. Page titles themselves are edited in Pages.'],
        'gallery' => ['Photo gallery', 'The gallery page and its albums.'],
        'contact' => ['Contact page', 'Headings, form labels and the message shown after sending.'],
        'search'  => ['Search', 'The search button and bar in the header, the phone-menu search box and the search results page. Switch search on or off in Site settings → Search.'],
        'results' => ['Exam results page', 'The search form, the result card and the printable marksheet.'],
        'footer'  => ['Footer & ticker', 'The footer column headings and the label at the start of the ticker. The footer credit line is fixed.'],
    ];
}

/**
 * Registry: key => [group, where it appears, default, extra]. extra: max length, 's' older setting key,
 * 'tok' placeholders, 'hint' note shown under the field, 'long' use a textarea.
 *
 * @return array<string,array<string,mixed>>
 */
function label_defs(): array
{
    static $d = null;
    if ($d !== null) {
        return $d;
    }
    $a = static fn(string $g, string $where, string $def, array $x = []): array => ['g' => $g, 'w' => $where, 'd' => $def] + $x;
    $d = [
        // ---- whole website
        'site.skip'        => $a('site', 'Skip link for keyboard users (screen readers)', 'Skip to main content', ['max' => 60]),
        'site.menu'        => $a('site', 'Menu button name on phones (screen readers)', 'Menu', ['max' => 30]),
        'site.home'        => $a('site', 'First step of the “you are here” trail above page titles', 'Home', ['max' => 40]),
        'site.back_home'   => $a('site', 'Button on the “page not found” and error pages', 'Back to home', ['max' => 40]),

        // ---- home page
        'home.eyebrow'       => $a('home', 'Small heading above the welcome text', 'Welcome', ['max' => 40, 's' => 'home_eyebrow']),
        'home.welcome_title' => $a('home', 'Welcome heading', '', ['max' => 150, 's' => 'home_welcome_title', 'hint' => 'Empty = the Home page title (hide it with “Show the title on the page” in Pages → Home).']),
        'home.slide_btn'     => $a('home', 'Banner button when its text is left empty', 'Learn more', ['max' => 30]),
        'home.media_eyebrow' => $a('home', 'Small heading of the photos & videos block', 'Moments', ['max' => 40, 's' => 'home_media_eyebrow']),
        'home.media_title'   => $a('home', 'Heading of the photos & videos block', 'Photos & Videos', ['max' => 100, 's' => 'home_media_title']),
        'home.open_gallery'  => $a('home', 'Button to the photo gallery', 'Open gallery', ['max' => 40]),
        'home.youtube'       => $a('home', 'Button to the YouTube channel', 'YouTube channel', ['max' => 40]),
        'home.cta_title'     => $a('home', 'Question box near the bottom – heading', 'Have a question?', ['max' => 80]),
        'home.cta_text'      => $a('home', 'Question box near the bottom – text', 'Get in touch with the school office.', ['max' => 160]),

        // ---- events / news / notices block
        'updates.eyebrow'     => $a('updates', 'Small heading above the block', 'What’s happening', ['max' => 40]),
        'updates.title'       => $a('updates', 'Block heading', 'Events, Campus News & Notices', ['max' => 100]),
        'updates.view_all'    => $a('updates', 'Link to the full list (top and in each column)', 'View all', ['max' => 30]),
        'updates.events_h'    => $a('updates', 'Events column heading', 'Upcoming Events', ['max' => 40]),
        'updates.news_h'      => $a('updates', 'News column heading', 'Campus News', ['max' => 40]),
        'updates.notices_h'   => $a('updates', 'Notices column heading', 'Notices', ['max' => 40]),
        'updates.events_tab'  => $a('updates', 'Events tab on phones', 'Events', ['max' => 20]),
        'updates.news_tab'    => $a('updates', 'News tab on phones', 'News', ['max' => 20]),
        'updates.notices_tab' => $a('updates', 'Notices tab on phones', 'Notices', ['max' => 20]),
        'updates.events_empty'  => $a('updates', 'Events column when there is nothing to show', 'No upcoming events right now. Please check back soon.', ['max' => 160]),
        'updates.news_empty'    => $a('updates', 'News column when there is nothing to show', 'No campus news yet.', ['max' => 160]),
        'updates.notices_empty' => $a('updates', 'Notices column when there is nothing to show', 'No notices at the moment.', ['max' => 160]),
        'updates.tag_today'   => $a('updates', 'Tag on an event happening today', 'Today', ['max' => 20]),
        'updates.tag_past'    => $a('updates', 'Tag on an event that is over', 'Past', ['max' => 20]),
        'updates.tag_imp'     => $a('updates', 'Tag on a pinned (important) post', 'Important', ['max' => 20]),
        'updates.tag_new'     => $a('updates', 'Tag on a notice from the last 7 days', 'New', ['max' => 20]),
        'updates.att_one'     => $a('updates', 'Attachment count – one file', '{n} attachment', ['max' => 40, 'tok' => '{n} = the number']),
        'updates.video'       => $a('updates', 'Marker (screen readers / tooltip) on a Campus News item that has a video', 'Video', ['max' => 20]),
        'updates.att_many'    => $a('updates', 'Attachment count – several files', '{n} attachments', ['max' => 40, 'tok' => '{n} = the number']),

        // ---- news & posts
        'news.all'          => $a('news', 'First category filter on the News page', 'All', ['max' => 30]),
        'news.newer'        => $a('news', 'Previous-page button', '← Newer', ['max' => 30]),
        'news.older'        => $a('news', 'Next-page / load-more button', 'Older →', ['max' => 30]),
        'news.page_of'      => $a('news', 'Page counter', 'Page {page} of {pages}', ['max' => 40, 'tok' => '{page} and {pages} = the numbers']),
        'news.empty'        => $a('news', 'News page when there are no posts', 'No posts to show yet. Please check back soon.', ['max' => 160]),
        'news.read_more'    => $a('news', 'Link at the end of each news card', 'Read more', ['max' => 30]),
        'post.event'        => $a('news', 'Label before the date of an event', 'Event:', ['max' => 30]),
        'post.attachments'  => $a('news', 'Heading of a post’s attachments', 'Attachments & links', ['max' => 60]),
        'post.prev'         => $a('news', 'Link to the previous post', '← Previous', ['max' => 30]),
        'post.next'         => $a('news', 'Link to the next post', 'Next →', ['max' => 30]),
        'post.side_title'   => $a('news', 'Side box heading on a post', 'News', ['max' => 40]),
        'post.side_all'     => $a('news', 'Side box link back to the list', '← All news & announcements', ['max' => 60]),
        'docs.title'        => $a('news', 'Heading of the downloads list on pages', 'Downloads & documents', ['max' => 60]),

        // ---- gallery
        'gallery.photo_one'  => $a('gallery', 'Photo count on an album card – one photo', '{n} photo', ['max' => 30, 'tok' => '{n} = the number']),
        'gallery.photo_many' => $a('gallery', 'Photo count on an album card – several photos', '{n} photos', ['max' => 30, 'tok' => '{n} = the number']),
        'gallery.empty'      => $a('gallery', 'Gallery page with no albums yet', 'Photos will be added soon.', ['max' => 160]),
        'gallery.all_albums' => $a('gallery', 'Link back to all albums', '← All albums', ['max' => 40]),
        'gallery.album_empty' => $a('gallery', 'Album with no photos yet', 'No photos in this album yet.', ['max' => 160]),

        // ---- contact
        'contact.address'    => $a('contact', 'Heading of the address', 'Address', ['max' => 40]),
        'contact.phone'      => $a('contact', 'Heading of the phone number', 'Phone', ['max' => 40]),
        'contact.email'      => $a('contact', 'Heading of the e-mail address', 'Email', ['max' => 40]),
        'contact.hours'      => $a('contact', 'Heading of the office hours', 'Office hours', ['max' => 40]),
        'contact.form_title' => $a('contact', 'Heading of the message form', 'Send us a message', ['max' => 60]),
        'contact.f_name'     => $a('contact', 'Form field – name (a * is added for required fields)', 'Your name', ['max' => 40]),
        'contact.f_email'    => $a('contact', 'Form field – e-mail', 'Email', ['max' => 40]),
        'contact.f_phone'    => $a('contact', 'Form field – phone', 'Phone', ['max' => 40]),
        'contact.f_subject'  => $a('contact', 'Form field – subject', 'Subject', ['max' => 40]),
        'contact.f_message'  => $a('contact', 'Form field – message', 'Message', ['max' => 40]),
        'contact.send'       => $a('contact', 'Send button', 'Send message', ['max' => 40]),
        'contact.thanks'     => $a('contact', 'Message shown after a message is sent', 'Thank you. Your message has been received.', ['max' => 200]),
        'contact.map_title'  => $a('contact', 'Name of the map for screen readers', 'School location map', ['max' => 60]),

        // ---- exam results
        'results.form_title' => $a('results', 'Heading of the search form', 'Find your result', ['max' => 60]),
        'results.roll'       => $a('results', 'Roll number field and row', 'Roll No', ['max' => 30]),
        'results.class'      => $a('results', 'Class field and row', 'Class', ['max' => 30]),
        'results.term'       => $a('results', 'Term field', 'Semester / Term / Unit', ['max' => 40]),
        'results.year'       => $a('results', 'Year field', 'Year', ['max' => 30]),
        'results.select'     => $a('results', 'First choice in the drop-down lists', 'Select…', ['max' => 30]),
        'results.view'       => $a('results', 'Search button', 'View result', ['max' => 40]),
        'results.marksheet'  => $a('results', 'Title of the result card and marksheet (followed by term and year)', 'Marksheet', ['max' => 40]),
        'results.name'       => $a('results', 'Student name row', 'Name', ['max' => 30]),
        'results.section'    => $a('results', 'Section row (marksheet)', 'Section', ['max' => 30]),
        'results.subject'    => $a('results', 'Table column – subject', 'Subject', ['max' => 30]),
        'results.internal'   => $a('results', 'Table column – internal marks', 'Internal', ['max' => 30]),
        'results.external'   => $a('results', 'Table column – external marks', 'External', ['max' => 30]),
        'results.practical'  => $a('results', 'Table column – practical marks', 'Practical', ['max' => 30]),
        'results.total'      => $a('results', 'Table column – total', 'Total', ['max' => 30]),
        'results.grade'      => $a('results', 'Table column – grade', 'Grade', ['max' => 30]),
        'results.overall'    => $a('results', 'Last row of the table', 'Overall', ['max' => 30]),
        // ---- search
        'search.title'       => $a('search', 'Search page heading, and the browser tab title', 'Search', ['max' => 40]),
        'search.open'        => $a('search', 'Name of the header search button and search boxes (screen readers)', 'Search the site', ['max' => 50]),
        'search.placeholder' => $a('search', 'Grey hint inside the search box', 'Search pages, news, notices…', ['max' => 60]),
        'search.button'      => $a('search', 'Search button text', 'Search', ['max' => 24]),
        'search.close'       => $a('search', 'Close button of the header search bar (screen readers)', 'Close search', ['max' => 40]),
        'search.hint'        => $a('search', 'Text under the box before anything is searched', 'Type a word or phrase to search the pages, news, notices and documents of this website.', ['max' => 200]),
        'search.found_one'   => $a('search', 'Result count – one result', 'One result for “{q}”', ['max' => 100, 'tok' => '{q} = the words searched']),
        'search.found_many'  => $a('search', 'Result count – several results', '{n} results for “{q}”', ['max' => 100, 'tok' => '{n} = how many, {q} = the words searched']),
        'search.none'        => $a('search', 'When nothing matches', 'No results for “{q}”.', ['max' => 100, 'tok' => '{q} = the words searched']),
        'search.none_help'   => $a('search', 'Advice under “no results”', 'Check the spelling, or try fewer or different words.', ['max' => 160]),
        'search.short'       => $a('search', 'When the words are too short', 'Please type at least two letters.', ['max' => 100]),
        'search.quick'       => $a('search', 'Heading above the list of main pages', 'Or go straight to', ['max' => 50]),
        'search.type_page'   => $a('search', 'Tag on a page result', 'Page', ['max' => 24]),
        'search.type_news'   => $a('search', 'Tag on a news result without a category', 'News', ['max' => 24]),
        'search.type_doc'    => $a('search', 'Tag on a document result', 'Document', ['max' => 24]),
        'search.type_album'  => $a('search', 'Tag on a photo album result', 'Photo album', ['max' => 24]),
        'search.on_page'     => $a('search', 'Before the page a document belongs to', 'On page:', ['max' => 30]),

        'results.na'         => $a('results', 'Hidden note read by screen readers for a dash / blank mark', 'Not applicable', ['max' => 40]),
        'results.percentage' => $a('results', 'Percentage line', 'Percentage:', ['max' => 30]),
        'results.print'      => $a('results', 'Button that opens the marksheet', 'Print marksheet', ['max' => 40]),
        'results.print_pdf'  => $a('results', 'Button on the marksheet page', 'Print / Save as PDF', ['max' => 40]),
        'results.sign_principal'  => $a('results', 'Signature line at the bottom of the printed marksheet (right)', 'Principal', ['max' => 60]),
        'results.sign_controller' => $a('results', 'Signature line at the bottom of the printed marksheet (left)', 'Controller of Examinations', ['max' => 60]),
        'results.p1'         => $a('results', 'Two-phase table – Phase I column', 'P-I', ['max' => 20]),
        'results.p2'         => $a('results', 'Two-phase table – Phase II column', 'P-II', ['max' => 20]),
        'results.tot'        => $a('results', 'Two-phase table – External total column', 'Tot', ['max' => 20]),
        'results.in'         => $a('results', 'Two-phase table – Internal total column', 'IN', ['max' => 20]),
        'results.gt'         => $a('results', 'Two-phase table – grand total column', 'G.T', ['max' => 20]),
        'results.result'     => $a('results', 'Result line (Pass / Fail / Awaited)', 'Result:', ['max' => 30]),
        'results.pass'       => $a('results', 'Word for a pass', 'Pass', ['max' => 20]),
        'results.fail'       => $a('results', 'Word for a fail (also shown instead of a grade)', 'FAIL', ['max' => 20]),
        'results.max_notes'  => $a('results', 'Heading of the maximum-marks notes at the bottom of the marksheet', 'Maximum marks', ['max' => 40]),
        'results.all_subjects' => $a('results', 'Wording in the maximum-marks notes when a maximum applies to every subject', 'all subjects', ['max' => 40]),
        'results.qualified'  => $a('results', 'Result word for classes on "qualified / needs improvement" (NBSE norms: Classes VIII to X)', 'Qualified', ['max' => 25]),
        'results.needs_improvement' => $a('results', 'Result word for a subject / student below the qualifying grade (NBSE norms: Classes VIII to X)', 'Needs improvement', ['max' => 30]),
        'results.subject_result' => $a('results', 'Last column heading when a subject shows Pass / Fail instead of a grade (NBSE norms: Classes XI-XII)', 'Result', ['max' => 20]),
        'results.aggregate'  => $a('results', 'Aggregate of the best subjects (NBSE norms: Classes XI-XII)', 'Aggregate', ['max' => 30]),
        'results.division'   => $a('results', 'Division (NBSE norms: Classes XI-XII)', 'Division', ['max' => 20]),
        'results.div_first'  => $a('results', 'First division', 'First', ['max' => 20]),
        'results.div_second' => $a('results', 'Second division', 'Second', ['max' => 20]),
        'results.div_third'  => $a('results', 'Third division', 'Third', ['max' => 20]),
        'results.awaited'    => $a('results', 'Word for a result that is not complete yet', 'Awaited', ['max' => 20]),
        'results.ab'         => $a('results', 'Mark shown for an absent student', 'AB', ['max' => 10]),
        'results.not_counted' => $a('results', 'Hidden note for a Phase II mark that is not counted', 'Not counted', ['max' => 40]),
        'results.not_entered' => $a('results', 'Hidden note for a mark not entered yet', 'Not entered yet', ['max' => 40]),
        'results.note_phase2' => $a('results', 'Note under a two-phase table when Phase II is not counted', 'A dash in Phase II means those marks are not counted (below the pass mark or absent); Phase I marks are carried forward.', ['max' => 220]),
        'results.note_await' => $a('results', 'Note under a table when some marks are not entered yet', 'Some marks are not entered yet (shown as …). The result is not final.', ['max' => 220]),

        // ---- footer & ticker
        'footer.explore'  => $a('footer', 'Footer – pages column', 'Explore', ['max' => 40]),
        'footer.links'    => $a('footer', 'Footer – useful links column', 'Useful links', ['max' => 40]),
        'footer.contact'  => $a('footer', 'Footer – contact column', 'Contact', ['max' => 40]),
        'ticker.label'    => $a('footer', 'Label at the start of the news ticker', 'Latest', ['max' => 24, 's' => 'ticker_label']),
    ];
    return $d;
}

/** Saved changes from the JSON setting (key => text). @return array<string,string> */
function labels_saved(bool $reload = false): array
{
    static $v = null;
    if ($v === null || $reload) {
        $j = json_decode((string) setting(LABELS_SETTING, ''), true);
        $v = [];
        if (is_array($j)) {
            $defs = label_defs();
            foreach ($j as $k => $t) {
                if (is_string($k) && is_string($t) && isset($defs[$k]) && empty($defs[$k]['s']) && $t !== '') {
                    $v[$k] = $t;
                }
            }
        }
    }
    return $v;
}

/** The text for a label: the saved change, or the default. {tokens} are replaced from $vars. Callers escape: e(lbl(...)). */
function lbl(string $key, array $vars = []): string
{
    $defs = label_defs();
    if (!isset($defs[$key])) {
        return $key;
    }
    $d = $defs[$key];
    $t = !empty($d['s']) ? trim((string) setting((string) $d['s'], '')) : (labels_saved()[$key] ?? '');
    if ($t === '') {
        $t = (string) $d['d'];
    }
    if ($vars) {
        $map = [];
        foreach ($vars as $k => $val) {
            $map['{' . $k . '}'] = (string) $val;
        }
        $t = strtr($t, $map);
    }
    return $t;
}

/** One clean text: tags and control characters removed, whitespace collapsed, cut to the entry's limit. */
function labels_clean_one(array $d, mixed $raw): string
{
    if (!is_string($raw)) {
        return '';
    }
    $t = strip_tags($raw);
    $t = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $t) ?? '';
    $t = trim(preg_replace('/\s{2,}/u', ' ', $t) ?? '');
    return mb_substr($t, 0, (int) ($d['max'] ?? 100), 'UTF-8');
}

/**
 * Applies a posted map (key => text). A text that is empty or equal to the default removes the change.
 * Entries with an older setting key are written to that setting. Unknown keys are ignored.
 *
 * @param array<string,mixed> $in
 */
function labels_save(array $in): int
{
    $store = [];
    $changed = 0;
    foreach (label_defs() as $key => $d) {
        if (!array_key_exists($key, $in)) {
            $store[$key] = labels_saved()[$key] ?? null;
            continue;
        }
        $t = labels_clean_one($d, $in[$key]);
        if ($t === (string) $d['d']) {
            $t = '';
        }
        if (!empty($d['s'])) {
            set_setting((string) $d['s'], $t);
        } elseif ($t !== '') {
            $store[$key] = $t;
        }
        $changed += $t !== '' ? 1 : 0;
    }
    $store = array_filter($store, fn($v) => is_string($v) && $v !== '');
    set_setting(LABELS_SETTING, $store ? json_encode($store, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
    labels_saved(true);
    return $changed;
}

/** Clears every change (and the older settings that some entries use). */
function labels_reset_all(): void
{
    foreach (label_defs() as $d) {
        if (!empty($d['s'])) {
            set_setting((string) $d['s'], '');
        }
    }
    set_setting(LABELS_SETTING, '');
    labels_saved(true);
}

/** The current text of an entry as shown in the form (saved change or empty = default). */
function labels_current(string $key): string
{
    $d = label_defs()[$key];
    if (!empty($d['s'])) {
        return trim((string) setting((string) $d['s'], ''));
    }
    return labels_saved()[$key] ?? '';
}
