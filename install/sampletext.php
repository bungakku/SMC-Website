<?php
declare(strict_types=1);

/**
 * Readable sample text used by the installer instead of Lorem ipsum.
 * PHP twin of the "Sample text generator" in assets/js/admin.js – keep the word banks and sentence patterns in step with it.
 * Neutral wording only: no names, dates, numbers or claims about the school, so nothing can be mistaken for real information.
 * The installer seeds the random generator, so every fresh install gets the same demo content.
 */

function st_bank(): array
{
    static $b = [
        'adj' => ['quiet', 'careful', 'practical', 'unusual', 'steady', 'modest', 'bright', 'flexible', 'simple', 'honest', 'subtle', 'deliberate', 'open', 'patient', 'reliable', 'clever', 'gentle', 'sturdy', 'curious', 'measured', 'narrow', 'familiar', 'visible', 'temporary'],
        'noun' => ['process', 'idea', 'method', 'result', 'pattern', 'question', 'detail', 'approach', 'system', 'story', 'plan', 'habit', 'signal', 'structure', 'option', 'change', 'moment', 'answer', 'reason', 'effort', 'tool', 'step', 'record', 'balance', 'note', 'decision', 'example', 'direction', 'limit'],
        'verb' => ['build', 'shape', 'test', 'explain', 'support', 'record', 'simplify', 'move', 'check', 'connect', 'improve', 'follow', 'reveal', 'hold', 'change', 'guide', 'measure', 'replace', 'open', 'finish', 'describe', 'compare', 'reduce', 'protect', 'adjust', 'review', 'sort', 'carry'],
        'adv' => ['slowly', 'carefully', 'often', 'rarely', 'clearly', 'quietly', 'quickly', 'gradually', 'exactly', 'mostly'],
        'place' => ['near', 'beside', 'behind', 'under', 'around', 'across'],
        'conn' => ['Still,', 'In practice,', 'Even so,', 'For now,', 'As a result,', 'On the whole,', 'More often,', 'At the same time,', 'In most cases,', 'Put simply,', 'By contrast,'],
    ];
    return $b;
}

const ST_SENT = [
    'The {adj} {noun} {verb} the {noun}.',
    '{Conn} the {noun} sits {place} {a_adj} {noun}.',
    '{A_adj} {noun} {verb} {adv}.',
    'If the {noun} {verb}, the {noun} {verb} {adv}.',
    'We {verbBase} the {noun} {place} the {noun}.',
    'Most {nounPl} {verbBase} {adv} when the {noun} is {adj}.',
    'The {noun} is {adj}, and the {noun} is {adj}.',
    'Nobody {verb} the {noun} until the {noun} {verb}.',
    'The {noun} {verb} best when the {noun} stays {adj}.',
    'Every {adj} {noun} {verb} the {noun} {adv}.',
    'It helps when the {noun} {verb} the {noun}.',
    'The {noun} {verb} {adv}; the {noun} does the same.',
];
const ST_TITLES = ['A Short Overview', 'The {Adj} {Noun}', 'Notes on the {Noun}', '{Noun} and {Noun}', '{A_adj} Look at the {Noun}'];
const ST_SUMMARIES = ['A short summary of the {adj} {noun} and the {noun} behind it.', 'A short note on the {noun}, with a look at the {noun}.', 'An overview of the {noun} and how the {noun} {verb} {adv}.'];
const ST_ITEMS = ['The {adj} {noun}', 'The {noun} and the {noun}', 'A closer look at the {noun}', 'Notes on the {noun}'];
const ST_SMALL = ['a', 'an', 'the', 'and', 'of', 'at', 'on', 'in', 'for', 'to', 'with', 'or'];

function st_pick(array $a): string
{
    return $a[mt_rand(0, count($a) - 1)];
}

function st_cap(string $s): string
{
    return strtoupper(substr($s, 0, 1)) . substr($s, 1);
}

function st_article(string $w): string
{
    return (preg_match('/^(honest|hour|heir)/i', $w) || (preg_match('/^[aeiou]/i', $w) && !preg_match('/^(uni|use|eu)/i', $w))) ? 'an' : 'a';
}

function st_third(string $v): string
{
    if (preg_match('/[^aeiou]y$/', $v)) {
        return substr($v, 0, -1) . 'ies';
    }
    return preg_match('/(s|sh|ch|x|z)$/', $v) ? $v . 'es' : $v . 's';
}

function st_plural(string $n): string
{
    if (preg_match('/(s|sh|ch|x|z)$/', $n)) {
        return $n . 'es';
    }
    return preg_match('/[^aeiou]y$/', $n) ? substr($n, 0, -1) . 'ies' : $n . 's';
}

function st_fresh(array $bank, array &$used): string
{
    $i = 0;
    do {
        $w = st_pick($bank);
    } while (isset($used[$w]) && ++$i < 40);
    $used[$w] = true;
    return $w;
}

function st_fill(string $tpl): string
{
    $b = st_bank();
    $used = [];
    return (string) preg_replace_callback('/\{(\w+)\}/', function (array $m) use ($b, &$used): string {
        switch ($m[1]) {
            case 'Conn': return st_pick($b['conn']);
            case 'adj': return st_fresh($b['adj'], $used);
            case 'Adj': return st_cap(st_fresh($b['adj'], $used));
            case 'a_adj': $a = st_fresh($b['adj'], $used); return st_article($a) . ' ' . $a;
            case 'A_adj': $a = st_fresh($b['adj'], $used); return st_cap(st_article($a)) . ' ' . $a;
            case 'noun': return st_fresh($b['noun'], $used);
            case 'Noun': return st_cap(st_fresh($b['noun'], $used));
            case 'nounPl': return st_plural(st_fresh($b['noun'], $used));
            case 'verb': return st_third(st_fresh($b['verb'], $used));
            case 'verbBase': return st_fresh($b['verb'], $used);
            case 'adv': return st_fresh($b['adv'], $used);
            case 'place': return st_pick($b['place']);
        }
        return '';
    }, $tpl);
}

function st_title_case(string $s): string
{
    $prev = '';
    $out = [];
    foreach (explode(' ', $s) as $i => $w) {
        $out[] = ($i > 0 && !str_ends_with($prev, ':') && in_array(strtolower($w), ST_SMALL, true)) ? strtolower($w) : st_cap($w);
        $prev = $w;
    }
    return implode(' ', $out);
}

function st_sentence(): string
{
    return st_fill(st_pick(ST_SENT));
}

/** $varied = true skips the fixed "A Short Overview" so seeded headings and titles never repeat it. */
function st_title(bool $varied = false): string
{
    do {
        $t = st_title_case(st_fill(st_pick(ST_TITLES)));
    } while ($varied && $t === 'A Short Overview');
    return $t;
}

/** One or two sentences, never longer than $max characters (whole sentences only). */
function st_summary(int $max = 0): string
{
    $t = st_fill(st_pick(ST_SUMMARIES));
    if (mt_rand(0, 1) === 1) {
        $more = $t . ' ' . st_sentence();
        if ($max === 0 || strlen($more) <= $max) {
            $t = $more;
        }
    }
    return $t;
}

/** Short list entry / table text, e.g. "The quiet process". */
function st_item(): string
{
    return st_fill(st_pick(ST_ITEMS));
}

function st_paragraph(): string
{
    $n = mt_rand(3, 5);
    $out = [];
    $last = -1;
    for ($i = 0; $i < $n; $i++) {
        do {
            $k = mt_rand(0, count(ST_SENT) - 1);
        } while ($k === $last);
        $last = $k;
        $out[] = st_fill(ST_SENT[$k]);
    }
    return implode(' ', $out);
}

function sample_p(int $n = 1): string
{
    $o = '';
    for ($i = 0; $i < $n; $i++) {
        $o .= '<p>' . htmlspecialchars(st_paragraph(), ENT_QUOTES) . '</p>';
    }
    return $o;
}

function sample_list(int $n = 4, string $tag = 'ul'): string
{
    $o = "<$tag>";
    for ($i = 0; $i < $n; $i++) {
        $o .= '<li>' . htmlspecialchars(st_item(), ENT_QUOTES) . '</li>';
    }
    return $o . "</$tag>";
}

function sample_h(string $tag = 'h2'): string
{
    return "<$tag>" . htmlspecialchars(st_title(true), ENT_QUOTES) . "</$tag>";
}

function sample_table(array $head, int $rows, array $cells): string
{
    $o = '<table><thead><tr>';
    foreach ($head as $h) {
        $o .= '<th>' . $h . '</th>';
    }
    $o .= '</tr></thead><tbody>';
    for ($i = 1; $i <= $rows; $i++) {
        $o .= '<tr>';
        foreach ($cells as $c) {
            $o .= '<td>' . str_replace('{n}', (string) $i, $c) . '</td>';
        }
        $o .= '</tr>';
    }
    return $o . '</tbody></table>';
}

/** HTML body for a seeded page, by slug (same layout as lorem_page()). */
function sample_page(string $slug): string
{
    switch ($slug) {
        case 'about-us':
            return sample_h() . sample_p(2) . sample_h('h3') . sample_list(4) . sample_p();
        case 'vision':
            return sample_h() . sample_p() . '<blockquote>' . htmlspecialchars(st_sentence(), ENT_QUOTES) . '</blockquote>' . sample_p();
        case 'mission':
            return sample_h() . sample_p() . sample_list(5) . sample_p();
        case 'staff':
            return sample_p() . sample_table(['Name', 'Designation', 'Department'], 5, ['Staff member {n}', 'Designation', 'Department']);
        case 'nbse-mandatory-public-disclosure':
            return sample_p() . sample_table(['Sl. No.', 'Information', 'Details'], 6, ['{n}', 'Information item {n}', 'Details to be added']);
        case 'academics':
            return sample_h() . sample_p() . sample_list(5) . sample_p();
        case 'facilities':
            return sample_h() . sample_p() . sample_list(6) . sample_p();
        case 'hostel-transport':
            return sample_h() . sample_p() . sample_h() . sample_p() . sample_list(4);
        case 'admissions':
            return sample_p() . sample_h() . sample_list(4, 'ol') . sample_p();
        case 'fee-structure':
            return sample_p() . sample_table(['Class', 'Admission', 'Tuition', 'Other'], 5, ['Class {n}', '₹ 0,000', '₹ 0,000', '₹ 0,000']);
        case 'exam-results':
        case 'news':
        case 'gallery':
        case 'contact':
            return sample_p();
    }
    return sample_p(2); // home and anything else
}

/** Every non-page text the installer seeds (settings, banners, ticker, news, album). */
function sample_strings(): array
{
    $pool = []; // 16 different titles: welcome heading, 2 banners, album, 12 news items
    while (count($pool) < 16) {
        $t = st_title(true);
        if (!in_array($t, $pool, true)) {
            $pool[] = $t;
        }
    }
    return [
        'welcome_title' => $pool[0],
        'meta_description' => st_summary(160),
        'footer_about' => st_sentence() . ' ' . st_sentence(),
        'address' => "Address line to be added,\nLerie, Kohima, Nagaland",
        'office_hours' => "Weekdays: 00:00 – 00:00\nSaturday: 00:00 – 00:00",
        'banners' => [
            ['sub' => st_sentence(), 'link_text' => 'Learn more'],
            ['title' => $pool[1], 'sub' => st_sentence(), 'link_text' => 'Read more'],
            ['title' => $pool[2], 'sub' => st_sentence(), 'link_text' => 'View gallery'],
        ],
        'ticker' => [st_sentence(), st_sentence(), st_sentence()],
        'post_titles' => array_slice($pool, 4, 12),
        'excerpts' => [st_sentence(), st_sentence(), st_sentence(), st_sentence()],
        'body' => sample_p(2),
        'album_title' => $pool[3],
        'album_desc' => st_sentence(),
    ];
}
