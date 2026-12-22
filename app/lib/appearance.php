<?php
declare(strict_types=1);

/**
 * Appearance (site customiser).
 *
 * Modelled on the BungAku Theme Customizer (panels: header/logo, menu, colours, typography,
 * layout, contact & social, footer, blog) but adapted to this CMS:
 *  - one registry (ap_controls) drives the admin form, validation, CSS output and the live preview;
 *  - values are stored as ONE sanitised JSON setting ("appearance"), only what differs from default;
 *  - output is CSS custom properties + a few <body> classes; no free-form CSS is ever accepted;
 *  - per-device controls use the site's real breakpoints: Desktop > 1120px, Tablet 641-1120px, Mobile <= 640px;
 *    an empty Tablet/Mobile value inherits from the larger screen, an empty value anywhere means "Auto" (site default).
 */

const AP_BP_TABLET = 1120;
const AP_BP_MOBILE = 640;
const AP_DRAFT_TTL = 1800; // seconds an unsaved preview draft stays valid

const AP_FONTS = [
    'inter'     => ['Inter (default, built in)', '"Inter",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif'],
    'fraunces'  => ['Fraunces (default headings, built in)', '"Fraunces",Georgia,"Times New Roman",serif'],
    'system'    => ['System default', 'system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif'],
    'arial'     => ['Arial', 'Arial,Helvetica,sans-serif'],
    'verdana'   => ['Verdana', 'Verdana,Geneva,sans-serif'],
    'tahoma'    => ['Tahoma', 'Tahoma,Verdana,sans-serif'],
    'trebuchet' => ['Trebuchet MS', '"Trebuchet MS",Helvetica,sans-serif'],
    'georgia'   => ['Georgia', 'Georgia,"Times New Roman",serif'],
    'palatino'  => ['Palatino', '"Palatino Linotype",Palatino,"Book Antiqua",serif'],
    'times'     => ['Times New Roman', '"Times New Roman",Times,serif'],
];

/** @return array<string,string> group id => title */
function ap_groups(): array
{
    return [
        'header'  => 'Header & logo',
        'menu'    => 'Menu',
        'colors'  => 'Colours',
        'type'    => 'Typography',
        'layout'  => 'Layout & spacing',
        'topbar'  => 'Top bar & social icons',
        'footer'  => 'Footer',
        'news'    => 'News cards',
        'effects' => 'Effects',
    ];
}

/**
 * Control registry. Keys: g group, t type (color|num|select|bool|text), l label, d devices (true = D/T/M, or list),
 * def default (colour: hex or '@other_id'; num: hint only), hint (per-device display hint), min/max/step/u (num),
 * o options (select), v css var (string or per-device list), f format (px|rem|scale|num|raw), m css value map,
 * c body classes by value, x special emitter, k contrast partner ids [fg, bg], rl needs a reload of the preview, h help.
 *
 * @return array<string,array<string,mixed>>
 */
function ap_controls(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $dirs = ['left' => 'Left', 'right' => 'Right', 'top' => 'Above', 'bottom' => 'Below'];
    $c = [
        // ---------------- header & logo
        'logo_show'    => ['g' => 'header', 't' => 'bool', 'l' => 'Show the logo in the header', 'def' => 1, 'c' => [0 => 'ap-nologo']],
        'logo_pos'     => ['g' => 'header', 't' => 'select', 'l' => 'Logo position (beside the name)', 'd' => true, 'o' => $dirs, 'v' => '--brand-fd', 'm' => ['left' => 'row', 'right' => 'row-reverse', 'top' => 'column', 'bottom' => 'column-reverse'], 'hint' => ['Left', 'Same as larger', 'Same as larger']],
        'logo_size'    => ['g' => 'header', 't' => 'num', 'l' => 'Logo size', 'd' => true, 'min' => 24, 'max' => 160, 'step' => 2, 'u' => 'px', 'v' => '--logo-w', 'f' => 'px', 'hint' => [64, 64, 64]],
        'title_align'  => ['g' => 'header', 't' => 'select', 'l' => 'Name & tagline alignment', 'd' => true, 'o' => ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], 'v' => '--brand-ta', 'f' => 'raw', 'hint' => ['Left', 'Same as larger', 'Same as larger']],
        'title_size'   => ['g' => 'header', 't' => 'num', 'l' => 'School name size', 'd' => true, 'ind' => 1, 'min' => 12, 'max' => 40, 'step' => 1, 'u' => 'px', 'v' => '--brand-fs', 'f' => 'rem', 'hint' => [18, 17, 15]],
        'title_wrap'   => ['g' => 'header', 't' => 'select', 'l' => 'School name lines', 'd' => true, 'ind' => 1, 'o' => ['auto' => 'Automatic (wraps to fit)', 'one' => 'One line', 'break' => 'Only at my line breaks'], 'x' => 'title_wrap', 'hint' => ['Automatic', 'Automatic', 'Automatic'], 'h' => 'Automatic: the name wraps to fit (and uses your line breaks, if any). One line: never wraps. Only at my line breaks: breaks where you typed <br> below. Each screen size can differ.'],
        'title_text'   => ['g' => 'header', 't' => 'text', 'br' => 1, 'l' => 'School name in the header (optional)', 'max' => 120, 'h' => 'Empty = the name from Site settings. Type <br> where the name should start a new line, e.g. St. Mary\'s<br>Cathedral HSS. Only the header uses this text.'],
        'tag_show'     => ['g' => 'header', 't' => 'select', 'l' => 'Tagline', 'd' => true, 'ind' => 1, 'o' => ['1' => 'Show', '0' => 'Hide'], 'v' => '--tag-disp', 'm' => ['1' => 'block', '0' => 'none'], 'hint' => ['Show', 'Show', 'Hide']],
        'tag_size'     => ['g' => 'header', 't' => 'num', 'l' => 'Tagline size', 'd' => true, 'min' => 9, 'max' => 20, 'step' => 0.5, 'u' => 'px', 'v' => '--tag-fs', 'f' => 'rem', 'hint' => [11.5, 11.5, 11.5]],
        'accent_text'  => ['g' => 'header', 't' => 'text', 'l' => 'Highlighted part of the school name', 'max' => 60, 'rl' => 1, 'h' => 'Type the words from the school name to show in the highlight colour, e.g. "Cathedral". Leave empty for a single colour.'],
        'accent_color' => ['g' => 'header', 't' => 'color', 'l' => 'Highlight colour', 'def' => '#bf1e24', 'v' => '--brand-accent', 'k' => ['accent_color', 'header_bg']],
        'title_color'  => ['g' => 'header', 't' => 'color', 'l' => 'School name colour', 'def' => '#1f1a1d', 'v' => '--tc', 'k' => ['title_color', 'header_bg']],
        'tag_color'    => ['g' => 'header', 't' => 'color', 'l' => 'Tagline colour', 'def' => '#6f656b', 'v' => '--tgc', 'k' => ['tag_color', 'header_bg']],
        'header_bg'    => ['g' => 'header', 't' => 'color', 'l' => 'Header background', 'def' => '#fbf8f3', 'x' => 'header_bg'],
        'header_h'     => ['g' => 'header', 't' => 'num', 'l' => 'Header height', 'min' => 56, 'max' => 140, 'step' => 2, 'u' => 'px', 'v' => '--hh', 'f' => 'px', 'hint' => [76]],
        'sticky'       => ['g' => 'header', 't' => 'bool', 'l' => 'Keep the header fixed while scrolling', 'def' => 1, 'c' => [0 => 'ap-nosticky']],

        // ---------------- menu
        'menu_size'    => ['g' => 'menu', 't' => 'num', 'l' => 'Menu text size', 'd' => true, 'ind' => 1, 'min' => 12, 'max' => 24, 'step' => 0.5, 'u' => 'px', 'v' => ['--menu-fs', '--menu-fs-m', '--menu-fs-m'], 'f' => 'rem', 'hint' => [15, 17, 17]],
        'menu_pad'     => ['g' => 'menu', 't' => 'num', 'l' => 'Menu item padding (up/down)', 'd' => true, 'ind' => 1, 'min' => 4, 'max' => 28, 'step' => 1, 'u' => 'px', 'v' => ['--menu-py', '--menu-pym', '--menu-pym'], 'f' => 'px', 'hint' => [11, 16, 16]],
        'menu_gap'     => ['g' => 'menu', 't' => 'num', 'l' => 'Space between menu items (desktop)', 'min' => 8, 'max' => 64, 'step' => 2, 'u' => 'px', 'v' => '--menu-gap', 'f' => 'px', 'hint' => [28]],
        'menu_color'   => ['g' => 'menu', 't' => 'color', 'l' => 'Menu text colour', 'def' => '#463e43', 'v' => '--mc', 'k' => ['menu_color', 'header_bg']],
        'menu_hover'   => ['g' => 'menu', 't' => 'color', 'l' => 'Menu hover / active colour', 'def' => '@primary', 'v' => '--mh', 'k' => ['menu_hover', 'header_bg']],
        'menu_ul'      => ['g' => 'menu', 't' => 'color', 'l' => 'Hover underline colour', 'def' => '', 'v' => '--menu-ul', 'h' => 'Empty = the built-in gold-to-navy gradient.'],
        'dd_bg'        => ['g' => 'menu', 't' => 'color', 'l' => 'Dropdown background', 'def' => '#ffffff', 'v' => '--dd-bg'],
        'dd_text'      => ['g' => 'menu', 't' => 'color', 'l' => 'Dropdown text colour', 'def' => '@menu_color', 'v' => '--dd-c', 'k' => ['dd_text', 'dd_bg']],
        'dd_hover'     => ['g' => 'menu', 't' => 'color', 'l' => 'Dropdown hover colour', 'def' => '@menu_hover', 'v' => '--dd-h', 'k' => ['dd_hover', 'dd_bg']],
        'dd_border'    => ['g' => 'menu', 't' => 'color', 'l' => 'Dropdown top line', 'def' => '@accent', 'v' => '--dd-bd'],
        'mm_bg'        => ['g' => 'menu', 't' => 'color', 'l' => 'Mobile menu background', 'def' => '@page_bg', 'v' => '--mm-bg'],
        'mm_text'      => ['g' => 'menu', 't' => 'color', 'l' => 'Mobile menu text', 'def' => '@menu_color', 'v' => '--mm-c', 'k' => ['mm_text', 'mm_bg']],
        'mm_hover'     => ['g' => 'menu', 't' => 'color', 'l' => 'Mobile menu hover / active', 'def' => '@menu_hover', 'v' => '--mm-h', 'k' => ['mm_hover', 'mm_bg']],
        'mm_line'      => ['g' => 'menu', 't' => 'color', 'l' => 'Mobile menu divider lines', 'def' => '#e9e1d7', 'v' => '--mm-line'],
        'ham_size'     => ['g' => 'menu', 't' => 'num', 'l' => 'Menu button (hamburger) size', 'd' => ['t', 'm'], 'min' => 40, 'max' => 72, 'step' => 1, 'u' => 'px', 'v' => '--ham', 'f' => 'px', 'hint' => [53, 53]],
        'ham_color'    => ['g' => 'menu', 't' => 'color', 'l' => 'Menu button icon colour', 'def' => '@primary_d', 'v' => '--ham-c', 'k' => ['ham_color', 'ham_bg']],
        'ham_bg'       => ['g' => 'menu', 't' => 'color', 'l' => 'Menu button background', 'def' => '#ffffff', 'v' => '--ham-bg'],
        'ham_border'   => ['g' => 'menu', 't' => 'color', 'l' => 'Menu button border', 'def' => '#e9e1d7', 'v' => '--ham-bd'],

        // ---------------- colours
        'primary'      => ['g' => 'colors', 't' => 'color', 'l' => 'Main colour', 'def' => '#2c3b66', 'x' => 'primary', 'legacy' => 'color_primary', 'h' => 'Buttons, links, page title bands. Default is the navy of the school emblem.'],
        'accent'       => ['g' => 'colors', 't' => 'color', 'l' => 'Accent colour', 'def' => '#c8962e', 'x' => 'accent', 'legacy' => 'color_accent', 'h' => 'Highlights, underlines, small details.'],
        'page_bg'      => ['g' => 'colors', 't' => 'color', 'l' => 'Page background', 'def' => '#fbf8f3', 'v' => '--paper'],
        'text_color'   => ['g' => 'colors', 't' => 'color', 'l' => 'Body text colour', 'def' => '#1f1a1d', 'v' => '--ink', 'k' => ['text_color', 'page_bg']],
        'heading_color'=> ['g' => 'colors', 't' => 'color', 'l' => 'Heading colour', 'def' => '@text_color', 'v' => '--hc', 'k' => ['heading_color', 'page_bg']],
        'link_color'   => ['g' => 'colors', 't' => 'color', 'l' => 'Link colour', 'def' => '@primary', 'v' => '--lc', 'k' => ['link_color', 'page_bg']],
        'link_hover'   => ['g' => 'colors', 't' => 'color', 'l' => 'Link hover colour', 'def' => '@accent_d', 'v' => '--lh', 'k' => ['link_hover', 'page_bg']],

        // ---------------- typography
        'font_body'    => ['g' => 'type', 't' => 'select', 'l' => 'Body font', 'def' => 'inter', 'o' => ['inter', 'system', 'arial', 'verdana', 'tahoma', 'trebuchet', 'georgia', 'palatino', 'times'], 'x' => 'font_body', 'h' => 'Only fonts that need no external service, so pages stay fast and private.'],
        'font_heading' => ['g' => 'type', 't' => 'select', 'l' => 'Heading font', 'def' => 'fraunces', 'o' => ['fraunces', 'inter', 'system', 'arial', 'verdana', 'tahoma', 'trebuchet', 'georgia', 'palatino', 'times'], 'x' => 'font_heading'],
        'body_size'    => ['g' => 'type', 't' => 'num', 'l' => 'Body text size', 'd' => true, 'min' => 14, 'max' => 22, 'step' => 0.5, 'u' => 'px', 'v' => '--fs', 'f' => 'rem', 'hint' => [17, 17, 17]],
        'line_height'  => ['g' => 'type', 't' => 'num', 'l' => 'Line spacing', 'min' => 1.3, 'max' => 2.2, 'step' => 0.05, 'u' => '×', 'v' => '--lh', 'f' => 'num', 'hint' => [1.65]],
        'heading_scale'=> ['g' => 'type', 't' => 'num', 'l' => 'Heading size', 'd' => true, 'min' => 70, 'max' => 140, 'step' => 5, 'u' => '%', 'v' => '--hs', 'f' => 'scale', 'hint' => [100, 100, 100]],

        // ---------------- layout
        'container_w'  => ['g' => 'layout', 't' => 'num', 'l' => 'Page width', 'min' => 960, 'max' => 1440, 'step' => 10, 'u' => 'px', 'v' => '--cw', 'f' => 'px', 'hint' => [1200]],
        'section_space'=> ['g' => 'layout', 't' => 'select', 'l' => 'Space between sections', 'def' => 'normal', 'o' => ['compact' => 'Compact', 'normal' => 'Normal', 'relaxed' => 'Spacious'], 'v' => '--sp', 'm' => ['compact' => '0.7', 'normal' => '1', 'relaxed' => '1.35']],
        'sidebar_pos'  => ['g' => 'layout', 't' => 'select', 'l' => 'Sidebar position (pages with a sidebar)', 'def' => 'right', 'o' => ['right' => 'Right', 'left' => 'Left'], 'c' => ['left' => 'ap-side-left']],
        'sidebar_w'    => ['g' => 'layout', 't' => 'num', 'l' => 'Sidebar width', 'min' => 240, 'max' => 420, 'step' => 4, 'u' => 'px', 'v' => '--sbw', 'f' => 'px', 'hint' => [304]],
        'corner'       => ['g' => 'layout', 't' => 'num', 'l' => 'Corner roundness', 'min' => 0, 'max' => 20, 'step' => 1, 'u' => 'px', 'x' => 'corner', 'hint' => [6], 'h' => '0 = square corners on buttons, cards and boards.'],

        // ---------------- top bar & social
        'topbar_show'  => ['g' => 'topbar', 't' => 'select', 'l' => 'Top bar (phone, e-mail, icons)', 'd' => true, 'o' => ['1' => 'Show', '0' => 'Hide'], 'v' => '--tb-disp', 'm' => ['1' => 'block', '0' => 'none'], 'hint' => ['Show', 'Show', 'Show']],
        'topbar_bg'    => ['g' => 'topbar', 't' => 'color', 'l' => 'Top bar background', 'def' => '@primary_d', 'v' => '--tb-bg'],
        'topbar_text'  => ['g' => 'topbar', 't' => 'color', 'l' => 'Top bar text & icons', 'def' => '#f3e8ea', 'v' => '--tb-c', 'k' => ['topbar_text', 'topbar_bg']],
        'topbar_hover' => ['g' => 'topbar', 't' => 'color', 'l' => 'Top bar hover colour', 'def' => '@accent', 'v' => '--tb-h', 'k' => ['topbar_hover', 'topbar_bg']],
        'soc_top_size' => ['g' => 'topbar', 't' => 'num', 'l' => 'Top bar icon size', 'min' => 20, 'max' => 44, 'step' => 1, 'u' => 'px', 'v' => '--soc-sm', 'f' => 'px', 'hint' => [30]],
        'soc_size'     => ['g' => 'topbar', 't' => 'num', 'l' => 'Social icon size (footer, contact)', 'min' => 30, 'max' => 64, 'step' => 1, 'u' => 'px', 'v' => '--soc', 'f' => 'px', 'hint' => [42]],
        'soc_bg'       => ['g' => 'topbar', 't' => 'color', 'l' => 'Social icon background', 'def' => '', 'v' => '--soc-bg', 'h' => 'Empty = transparent with a thin border.'],
        'soc_color'    => ['g' => 'topbar', 't' => 'color', 'l' => 'Social icon colour', 'def' => '#ffffff', 'v' => '--soc-c'],
        'soc_hover_bg' => ['g' => 'topbar', 't' => 'color', 'l' => 'Social icon hover background', 'def' => '@accent', 'v' => '--soc-hbg'],
        'soc_hover_c'  => ['g' => 'topbar', 't' => 'color', 'l' => 'Social icon hover colour', 'def' => '#2b1d05', 'v' => '--soc-hc', 'k' => ['soc_hover_c', 'soc_hover_bg']],

        // ---------------- footer
        'footer_layout'=> ['g' => 'footer', 't' => 'select', 'l' => 'Footer columns', 'def' => 'auto', 'o' => ['auto' => 'Automatic (about + 3 columns)', '3' => '3 columns', '2' => '2 columns', '1' => '1 column (stacked)'], 'v' => '--foot-cols', 'm' => ['3' => 'repeat(3,minmax(0,1fr))', '2' => 'repeat(2,minmax(0,1fr))', '1' => 'minmax(0,1fr)']],
        'footer_pad'   => ['g' => 'footer', 't' => 'num', 'l' => 'Footer top padding', 'min' => 24, 'max' => 140, 'step' => 4, 'u' => 'px', 'v' => '--foot-pt', 'f' => 'px', 'hint' => [72]],
        'footer_bg'    => ['g' => 'footer', 't' => 'color', 'l' => 'Footer background', 'def' => '#0f1730', 'v' => '--ft-bg'],
        'footer_bar_bg'=> ['g' => 'footer', 't' => 'color', 'l' => 'Copyright bar background', 'def' => '#0a1024', 'v' => '--fb-bg'],
        'footer_text'  => ['g' => 'footer', 't' => 'color', 'l' => 'Footer text', 'def' => '#c5cbe0', 'v' => '--ft-c', 'k' => ['footer_text', 'footer_bg']],
        'footer_link'  => ['g' => 'footer', 't' => 'color', 'l' => 'Footer links', 'def' => '#e1e6f5', 'v' => '--ft-l', 'k' => ['footer_link', 'footer_bg']],
        'footer_link_h'=> ['g' => 'footer', 't' => 'color', 'l' => 'Footer link hover', 'def' => '@accent', 'v' => '--ft-lh', 'k' => ['footer_link_h', 'footer_bg']],
        'footer_head'  => ['g' => 'footer', 't' => 'color', 'l' => 'Footer headings', 'def' => '@accent', 'v' => '--ft-h', 'k' => ['footer_head', 'footer_bg']],

        // ---------------- news cards
        'news_cols'    => ['g' => 'news', 't' => 'select', 'l' => 'Cards per row (large screens)', 'def' => 'auto', 'o' => ['auto' => 'Automatic', '2' => '2', '3' => '3', '4' => '4'], 'c' => ['2' => 'ap-ncols-2', '3' => 'ap-ncols-3', '4' => 'ap-ncols-4']],
        'news_img'     => ['g' => 'news', 't' => 'bool', 'l' => 'Show picture', 'def' => 1, 'c' => [0 => 'ap-nonews-img']],
        'news_cat'     => ['g' => 'news', 't' => 'bool', 'l' => 'Show category', 'def' => 1, 'c' => [0 => 'ap-nonews-cat']],
        'news_date'    => ['g' => 'news', 't' => 'bool', 'l' => 'Show date', 'def' => 1, 'c' => [0 => 'ap-nonews-date']],
        'news_excerpt' => ['g' => 'news', 't' => 'bool', 'l' => 'Show short text', 'def' => 1, 'c' => [0 => 'ap-nonews-text']],
        'news_len'     => ['g' => 'news', 't' => 'num', 'l' => 'Short text length', 'min' => 60, 'max' => 320, 'step' => 10, 'u' => 'characters', 'hint' => [130], 'rl' => 1, 'h' => 'Used when a post has no hand-written summary.'],
        'news_more'    => ['g' => 'news', 't' => 'bool', 'l' => 'Show "Read more" link', 'def' => 1, 'c' => [0 => 'ap-nonews-more']],

        // ---------------- effects
        'calm'         => ['g' => 'effects', 't' => 'bool', 'l' => 'Reduce animations (calmer site)', 'def' => 0, 'c' => [1 => 'ap-calm'], 'h' => 'Switches off most movement and transitions. Visitors who ask their device for less motion get this automatically.'],
    ];
    return $c;
}

/** Quick-start colour sets. Applying one only fills the form; nothing is saved until Save. */
function ap_presets(): array
{
    return [
        'navy'   => ['label' => 'School navy (default)', 'v' => []],
        'maroon' => ['label' => 'Heritage maroon', 'v' => ['primary' => '#7a1f2b', 'accent' => '#c8962e', 'footer_bg' => '#2a0d12', 'footer_bar_bg' => '#1d080c', 'footer_text' => '#e6d2d5', 'footer_link' => '#f5e6e8']],
        'green'  => ['label' => 'Forest green', 'v' => ['primary' => '#1f5b3f', 'accent' => '#d4a537', 'footer_bg' => '#0c2218', 'footer_bar_bg' => '#081a12', 'footer_text' => '#c9ddd2', 'footer_link' => '#e6f2eb']],
        'royal'  => ['label' => 'Royal blue', 'v' => ['primary' => '#1d4ed8', 'accent' => '#f59e0b', 'footer_bg' => '#0b1b44', 'footer_bar_bg' => '#07122f', 'footer_text' => '#c7d2ee', 'footer_link' => '#e5ebfa']],
        'slate'  => ['label' => 'Charcoal & gold', 'v' => ['primary' => '#2f3640', 'accent' => '#c8962e', 'footer_bg' => '#14171c', 'footer_bar_bg' => '#0d0f13', 'footer_text' => '#c9cdd4', 'footer_link' => '#eceff3']],
    ];
}

/** Device keys for a control: [] for single-value controls. */
function ap_devs(array $c): array
{
    if (empty($c['d'])) {
        return [];
    }
    return $c['d'] === true ? ['d', 't', 'm'] : $c['d'];
}

/** Every storable key (device controls expand to id_d / id_t / id_m). @return array<string,array{0:string,1:?string}> key => [control id, device] */
function ap_keys(): array
{
    static $k = null;
    if ($k === null) {
        $k = [];
        foreach (ap_controls() as $id => $c) {
            $devs = ap_devs($c);
            if ($devs) {
                foreach ($devs as $d) {
                    $k[$id . '_' . $d] = [$id, $d];
                }
            } else {
                $k[$id] = [$id, null];
            }
        }
    }
    return $k;
}

function ap_clean_one(array $c, mixed $raw): ?string
{
    if (!is_string($raw) && !is_int($raw) && !is_float($raw)) {
        return null;
    }
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    switch ($c['t']) {
        case 'color':
            if (!preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $raw)) {
                return null;
            }
            $h = strtolower(substr($raw, 1));
            if (strlen($h) === 3) {
                $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
            }
            return '#' . $h;
        case 'num':
            if (!is_numeric($raw)) {
                return null;
            }
            $n = max((float) $c['min'], min((float) $c['max'], (float) $raw));
            $step = (float) ($c['step'] ?? 1);
            $n = round($n / $step) * $step;
            $n = max((float) $c['min'], min((float) $c['max'], $n));
            return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
        case 'select':
            $opts = $c['o'];
            $keys = array_is_list($opts) ? $opts : array_keys($opts);
            foreach ($keys as $k) {
                if ((string) $k === $raw) {
                    return (string) $k;
                }
            }
            return null;
        case 'bool':
            return $raw === '1' || $raw === '0' ? $raw : null;
        case 'text':
            if (!empty($c['br'])) {
                // keep only line-break markers: "<br>", "<br/>", "<br />" (any case) and newlines become one canonical "<br>"
                $raw = preg_replace('~<\s*br\s*/?\s*>|\R~iu', "\x01", $raw) ?? '';
                $t = strip_tags($raw);
                $t = preg_replace('/[\x00\x02-\x1F\x7F]+/u', ' ', $t) ?? '';
                $t = preg_replace('/\s*\x01[\s\x01]*/u', "\x01", $t) ?? '';
                $t = trim($t, " \x01");
                $t = mb_substr($t, 0, (int) ($c['max'] ?? 60), 'UTF-8');
                $t = trim($t, " \x01");
                return $t === '' ? null : str_replace("\x01", '<br>', $t);
            }
            $t = trim(strip_tags($raw));
            $t = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $t) ?? '';
            $t = mb_substr($t, 0, (int) ($c['max'] ?? 60), 'UTF-8');
            return trim($t) === '' ? null : trim($t);
    }
    return null;
}

/** Default value as a string (for comparison) or null when "auto". */
function ap_default(array $c): ?string
{
    if (!array_key_exists('def', $c)) {
        return null;
    }
    $d = $c['def'];
    if (is_string($d) && ($d === '' || $d[0] === '@')) {
        return null;
    }
    return (string) $d;
}

/** Validate a submitted/stored map. Only differing, valid values survive. @return array<string,string> */
function ap_sanitize(mixed $in): array
{
    $out = [];
    if (!is_array($in)) {
        return $out;
    }
    foreach (ap_keys() as $key => [$id, $dev]) {
        if (!array_key_exists($key, $in)) {
            continue;
        }
        $c = ap_controls()[$id];
        $v = ap_clean_one($c, $in[$key]);
        if ($v === null) {
            continue;
        }
        if ($dev === null && $v === ap_default($c)) {
            continue;
        }
        $out[$key] = $v;
    }
    return $out;
}

function ap_load_saved(): array
{
    $j = json_decode((string) setting('appearance', ''), true);
    $v = ap_sanitize(is_array($j) ? $j : []);
    foreach (ap_controls() as $id => $c) {
        if (!empty($c['legacy'])) {
            $x = ap_clean_one($c, (string) setting($c['legacy'], ''));
            if ($x !== null && $x !== ap_default($c)) {
                $v[$id] = $x;
            }
        }
    }
    return $v;
}

function ap_is_preview(): bool
{
    static $p = null;
    if ($p === null) {
        $p = isset($_GET['ap_preview']) && auth_user() !== null && can('settings');
    }
    return $p;
}

/** Effective overrides for this request (the admin's unsaved draft inside the live preview frame). @return array<string,string> */
function ap_values(bool $reload = false): array
{
    static $v = null;
    if ($v === null || $reload) {
        $v = ap_load_saved();
        if (ap_is_preview() && isset($_SESSION['ap_draft']) && is_array($_SESSION['ap_draft']) && time() - (int) ($_SESSION['ap_draft_at'] ?? 0) < AP_DRAFT_TTL) {
            $v = ap_sanitize($_SESSION['ap_draft']);
        }
    }
    return $v;
}

function ap_draft_set(array $clean): void
{
    $_SESSION['ap_draft'] = $clean;
    $_SESSION['ap_draft_at'] = time();
}

function ap_draft_clear(): void
{
    unset($_SESSION['ap_draft'], $_SESSION['ap_draft_at']);
}

/** One effective value (override or default); '' when auto. */
function ap(string $id, ?string $dev = null): string
{
    $key = $dev === null ? $id : $id . '_' . $dev;
    $v = ap_values();
    if (isset($v[$key])) {
        return $v[$key];
    }
    $c = ap_controls()[$id] ?? null;
    return $c ? (string) (ap_default($c) ?? '') : '';
}

function ap_on(string $id): bool
{
    return ap($id) === '1';
}

function ap_fmt(array $c, string $val): string
{
    if (isset($c['m'])) {
        return (string) ($c['m'][$val] ?? '');
    }
    $n = (float) $val;
    return match ($c['f'] ?? 'raw') {
        'px'    => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') . 'px',
        'rem'   => rtrim(rtrim(number_format($n / 16, 4, '.', ''), '0'), '.') . 'rem',
        'scale' => rtrim(rtrim(number_format($n / 100, 3, '.', ''), '0'), '.'),
        'num'   => rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.'),
        default => $val,
    };
}

function ap_rgba(string $hex, float $a): string
{
    $h = ltrim($hex, '#');
    return 'rgba(' . hexdec(substr($h, 0, 2)) . ',' . hexdec(substr($h, 2, 2)) . ',' . hexdec(substr($h, 4, 2)) . ',' . $a . ')';
}

/** Declarations for the special controls. */
function ap_special(string $kind, string $val, array $v): string
{
    switch ($kind) {
        case 'header_bg':
            return '--hdr-bg:' . ap_rgba($val, 0.92) . ';--hdr-bg-s:' . $val . ';';
        case 'corner':
            $r = (float) $val;
            $f = fn(float $n) => rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
            return '--r:' . $f($r) . 'px;--r-lg:' . $f(round($r * 1.33, 1)) . 'px;--r-sm:' . $f(round($r * 0.66, 1)) . 'px;--r-leaf:0;';
        case 'title_wrap':
            // white-space, max width of the brand block, whether typed line breaks show, and an ellipsis safety net
            return match ($val) {
                'one'   => '--brand-ws:nowrap;--brand-mw:none;--brand-br:none;--brand-ov:hidden;--brand-to:ellipsis;',
                'break' => '--brand-ws:nowrap;--brand-mw:none;--brand-br:inline;--brand-ov:hidden;--brand-to:ellipsis;',
                'auto'  => '--brand-ws:normal;--brand-mw:22rem;--brand-br:inline;--brand-ov:visible;--brand-to:clip;',
                default => '',
            };
        case 'font_body':
            return isset(AP_FONTS[$val]) && $val !== 'inter' ? '--ff:' . AP_FONTS[$val][1] . ';' : '';
        case 'font_heading':
            return isset(AP_FONTS[$val]) && $val !== 'fraunces' ? '--fh:' . AP_FONTS[$val][1] . ';' : '';
    }
    return '';
}

/** The full inline stylesheet for these overrides. Brand colours are always emitted (as before 1.3.0). */
function ap_css(array $v): string
{
    $p = $v['primary'] ?? '#2c3b66';
    $a = $v['accent'] ?? '#c8962e';
    $root = '--primary:' . $p . ';--primary-d:' . shade($p, -0.35) . ';--primary-l:' . shade($p, 0.9) . ';--accent:' . $a . ';--accent-d:' . shade($a, -0.3) . ';';
    $tab = '';
    $mob = '';
    $iD = '';
    $iT = '';
    $iM = '';
    foreach (ap_controls() as $id => $c) {
        if (isset($c['legacy'])) {
            continue;
        }
        $devs = ap_devs($c);
        $keys = $devs ? array_map(fn($d) => $id . '_' . $d, $devs) : [$id];
        foreach ($keys as $i => $key) {
            if (!isset($v[$key])) {
                continue;
            }
            $dev = $devs ? $devs[$i] : 'd';
            if (isset($c['x'])) {
                $decl = ap_special($c['x'], $v[$key], $v);
            } elseif (isset($c['v'])) {
                $var = is_array($c['v']) ? $c['v'][array_search($dev, ['d', 't', 'm'], true)] : $c['v'];
                $val = ap_fmt($c, $v[$key]);
                $decl = $val === '' ? '' : $var . ':' . $val . ';';
            } else {
                $decl = '';
            }
            if ($decl === '') {
                continue;
            }
            if (!empty($c['ind'])) {
                // device-specific defaults: each value applies to its own screen range only
                ${'i' . strtoupper($dev)} .= $decl;
            } elseif ($dev === 'd') {
                $root .= $decl;
            } elseif ($dev === 't') {
                $tab .= $decl;
            } else {
                $mob .= $decl;
            }
        }
    }
    $css = ':root{' . $root . '}';
    if ($tab !== '') {
        $css .= '@media (max-width:' . AP_BP_TABLET . 'px){:root{' . $tab . '}}';
    }
    if ($mob !== '') {
        $css .= '@media (max-width:' . AP_BP_MOBILE . 'px){:root{' . $mob . '}}';
    }
    if ($iD !== '') {
        $css .= '@media (min-width:' . (AP_BP_TABLET + 1) . 'px){:root{' . $iD . '}}';
    }
    if ($iT !== '') {
        $css .= '@media (min-width:' . (AP_BP_MOBILE + 1) . 'px) and (max-width:' . AP_BP_TABLET . 'px){:root{' . $iT . '}}';
    }
    if ($iM !== '') {
        $css .= '@media (max-width:' . AP_BP_MOBILE . 'px){:root{' . $iM . '}}';
    }
    return $css;
}

/** @return list<string> body classes for these overrides */
function ap_classes(array $v): array
{
    $out = [];
    foreach (ap_controls() as $id => $c) {
        if (empty($c['c'])) {
            continue;
        }
        $val = $v[$id] ?? (string) (ap_default($c) ?? '');
        if (isset($c['c'][$val])) {
            $out[] = $c['c'][$val];
        }
    }
    return $out;
}

/** Fonts that need a preload link (built-in files only). @return list<string> */
function ap_preload_fonts(array $v): array
{
    $out = [];
    if (($v['font_body'] ?? 'inter') === 'inter' || ($v['font_heading'] ?? '') === 'inter') {
        $out[] = 'inter';
    }
    if (($v['font_heading'] ?? 'fraunces') === 'fraunces') {
        $out[] = 'fraunces';
    }
    return $out;
}

/**
 * Header school name: the optional header text (with its own line breaks) or the site name, with the highlighted
 * words wrapped (first occurrence, case-sensitive). Everything is escaped; only <br class="nb"> is emitted as markup.
 */
function ap_brand_html(string $name): string
{
    $custom = ap('title_text');
    if ($custom !== '') {
        $name = $custom;
    }
    $name = str_replace('<br>', "\n", $name);
    $acc = ap('accent_text');
    if ($acc !== '' && ($pos = mb_strpos($name, $acc, 0, 'UTF-8')) !== false) {
        $len = mb_strlen($acc, 'UTF-8');
        $html = e(mb_substr($name, 0, $pos, 'UTF-8')) . '<span class="brand-accent">' . e($acc) . '</span>' . e(mb_substr($name, $pos + $len, null, 'UTF-8'));
    } else {
        $html = e($name);
    }
    // a space before each break keeps the words apart when breaks are switched off (One line / Automatic on a small screen)
    return str_replace("\n", ' <br class="nb">', $html);
}

/** Save a sanitised map: JSON row plus the two legacy colour settings. */
function ap_save(array $clean): void
{
    $legacy = [];
    foreach (ap_controls() as $id => $c) {
        if (!empty($c['legacy'])) {
            set_setting($c['legacy'], $clean[$id] ?? '');
            $legacy[] = $id;
        }
    }
    $store = array_diff_key($clean, array_flip($legacy));
    set_setting('appearance', $store ? json_encode($store, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
    ap_values(true);
}

/** Effective colour of a control, following "@other" references (used to prefill the admin form). */
function ap_resolve(string $id, array $vals, int $depth = 0): string
{
    $c = ap_controls()[$id] ?? null;
    if (!$c || $depth > 6) {
        return '#000000';
    }
    if (isset($vals[$id])) {
        return $vals[$id];
    }
    $d = (string) ($c['def'] ?? '');
    if ($d === '') {
        return '';
    }
    if ($d[0] !== '@') {
        return $d;
    }
    $ref = substr($d, 1);
    if ($ref === 'primary_d') {
        return shade(ap_resolve('primary', $vals, $depth + 1), -0.35);
    }
    if ($ref === 'accent_d') {
        return shade(ap_resolve('accent', $vals, $depth + 1), -0.3);
    }
    return ap_resolve($ref, $vals, $depth + 1);
}

/** Small JSON for the admin script: defaults/references, contrast pairs, reload flags, presets. */
function ap_meta(): array
{
    $m = ['controls' => [], 'presets' => []];
    foreach (ap_controls() as $id => $c) {
        $e = ['t' => $c['t']];
        if (isset($c['def'])) {
            $e['def'] = (string) $c['def'];
        }
        if (!empty($c['k'])) {
            $e['k'] = $c['k'];
        }
        if (!empty($c['rl'])) {
            $e['rl'] = 1;
        }
        if (!empty($c['d'])) {
            $e['d'] = ap_devs($c);
        }
        $m['controls'][$id] = $e;
    }
    foreach (ap_presets() as $pid => $p) {
        $m['presets'][$pid] = $p['v'];
    }
    $m['presetKeys'] = ['primary', 'accent', 'footer_bg', 'footer_bar_bg', 'footer_text', 'footer_link'];
    return $m;
}
