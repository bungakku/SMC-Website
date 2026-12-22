<?php
declare(strict_types=1);

/** Lorem Ipsum placeholder content used by the installer. Replace everything from the admin dashboard. */

function lorem_p(int $i = 0): string
{
    static $p = [
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
        'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.',
        'Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium doloremque laudantium, totam rem aperiam, eaque ipsa quae ab illo inventore veritatis et quasi architecto beatae vitae dicta sunt explicabo.',
        'Nemo enim ipsam voluptatem quia voluptas sit aspernatur aut odit aut fugit, sed quia consequuntur magni dolores eos qui ratione voluptatem sequi nesciunt.',
    ];
    return '<p>' . $p[$i % count($p)] . '</p>';
}

function lorem_list(int $n = 4, string $tag = 'ul'): string
{
    static $l = ['Lorem ipsum dolor sit amet', 'Consectetur adipiscing elit', 'Sed do eiusmod tempor incididunt', 'Ut labore et dolore magna aliqua', 'Quis nostrud exercitation ullamco', 'Duis aute irure dolor in reprehenderit'];
    $o = "<$tag>";
    for ($i = 0; $i < $n; $i++) {
        $o .= '<li>' . $l[$i % count($l)] . '</li>';
    }
    return $o . "</$tag>";
}

function lorem_table(array $head, array $rows): string
{
    $o = '<table><thead><tr>';
    foreach ($head as $h) {
        $o .= '<th>' . $h . '</th>';
    }
    $o .= '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $o .= '<tr>';
        foreach ($r as $c) {
            $o .= '<td>' . $c . '</td>';
        }
        $o .= '</tr>';
    }
    return $o . '</tbody></table>';
}

/** HTML body for a seeded page, by slug. */
function lorem_page(string $slug): string
{
    $rows = fn(int $n, array $cells) => array_map(fn($i) => array_map(fn($c) => str_replace('{n}', (string) ($i + 1), $c), $cells), range(0, $n - 1));
    switch ($slug) {
        case 'home':
            return lorem_p(0) . lorem_p(1);
        case 'about-us':
            return '<h2>Lorem ipsum dolor sit amet</h2>' . lorem_p(0) . lorem_p(1) . '<h3>Consectetur adipiscing elit</h3>' . lorem_list(4) . lorem_p(2);
        case 'vision':
            return '<h2>Lorem ipsum dolor</h2>' . lorem_p(0) . '<blockquote>Sed ut perspiciatis unde omnis iste natus error sit voluptatem accusantium.</blockquote>' . lorem_p(3);
        case 'mission':
            return '<h2>Consectetur adipiscing</h2>' . lorem_p(1) . lorem_list(5) . lorem_p(2);
        case 'staff':
            return lorem_p(0) . lorem_table(['Name', 'Designation', 'Department'], $rows(5, ['Lorem Ipsum {n}', 'Dolor sit amet', 'Consectetur']));
        case 'nbse-mandatory-public-disclosure':
            return lorem_p(1) . lorem_table(['Sl. No.', 'Information', 'Details'], $rows(6, ['{n}', 'Lorem ipsum dolor sit amet', 'Consectetur adipiscing elit']));
        case 'academics':
            return '<h2>Lorem ipsum dolor sit amet</h2>' . lorem_p(0) . lorem_list(5) . lorem_p(3);
        case 'exam-results':
            return lorem_p(3);
        case 'facilities':
            return '<h2>Lorem ipsum facilities</h2>' . lorem_p(1) . lorem_list(6) . lorem_p(2);
        case 'hostel-transport':
            return '<h2>Lorem ipsum hostel</h2>' . lorem_p(0) . '<h2>Dolor sit transport</h2>' . lorem_p(1) . lorem_list(4);
        case 'admissions':
            return lorem_p(0) . '<h3>Consectetur adipiscing elit</h3>' . lorem_list(4, 'ol') . lorem_p(2);
        case 'fee-structure':
            return lorem_p(1) . lorem_table(['Class', 'Admission', 'Tuition', 'Other'], $rows(5, ['Lorem {n}', '₹ 0,000', '₹ 0,000', '₹ 0,000']));
        case 'news':
        case 'gallery':
        case 'contact':
            return lorem_p(3);
    }
    return lorem_p(0) . lorem_p(1);
}

/** Every non-page text the installer seeds in Lorem ipsum mode (same shape as sample_strings()). */
function lorem_strings(): array
{
    return [
        'welcome_title' => 'Lorem ipsum dolor sit amet',
        'meta_description' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore.',
        'footer_about' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
        'address' => "Lorem ipsum dolor sit amet,\nLerie, Kohima, Nagaland",
        'office_hours' => "Lorem ipsum: 00:00 – 00:00\nDolor sit: 00:00 – 00:00",
        'banners' => [
            ['sub' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 'link_text' => 'Lorem ipsum'],
            ['title' => 'Lorem ipsum dolor sit amet', 'sub' => 'Sed do eiusmod tempor incididunt ut labore.', 'link_text' => 'Read more'],
            ['title' => 'Consectetur adipiscing elit', 'sub' => 'Ut enim ad minim veniam, quis nostrud.', 'link_text' => 'View gallery'],
        ],
        'ticker' => ['Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 'Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.', 'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.'],
        'post_titles' => ['Lorem ipsum dolor sit amet', 'Consectetur adipiscing elit sed do', 'Eiusmod tempor incididunt ut labore', 'Ut enim ad minim veniam quis', 'Duis aute irure dolor in reprehenderit', 'Excepteur sint occaecat cupidatat non', 'Sunt in culpa qui officia deserunt', 'Nemo enim ipsam voluptatem quia', 'Lorem ipsum notice dolor sit amet', 'Consectetur adipiscing elit sed do', 'Eiusmod tempor incididunt ut labore', 'Ut enim ad minim veniam quis nostrud'],
        'excerpts' => ['Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor.', 'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi.', 'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum.', 'Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia.'],
        'body' => lorem_p(0) . lorem_p(1),
        'album_title' => 'Lorem ipsum album',
        'album_desc' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.',
    ];
}
