<?php
declare(strict_types=1);

/** Allow-list HTML sanitiser for rich-text fields. */
function clean_html(mixed $html): string
{
    $html = is_scalar($html) ? trim((string) $html) : '';
    if ($html === '') {
        return '';
    }
    // Every allowed element may carry a filtered `style` (colour, alignment, font, size, indent, float, width…) – see clean_style().
    $base = ['style'];
    $allowed = [
        'p' => $base, 'br' => [], 'strong' => $base, 'b' => $base, 'em' => $base, 'i' => $base, 'u' => $base, 's' => $base,
        'ul' => $base, 'ol' => $base, 'li' => $base, 'h2' => $base, 'h3' => $base, 'h4' => $base, 'blockquote' => $base, 'hr' => [],
        'a' => ['href', 'title', 'target', 'rel', 'style'], 'img' => ['src', 'alt', 'width', 'height', 'style'],
        'table' => $base, 'thead' => $base, 'tbody' => $base, 'tfoot' => $base, 'tr' => $base, 'caption' => $base,
        'th' => ['colspan', 'rowspan', 'scope', 'style'], 'td' => ['colspan', 'rowspan', 'style'],
        'figure' => $base, 'figcaption' => $base, 'span' => $base, 'div' => $base, 'sup' => $base, 'sub' => $base,
    ];
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select',
        'svg', 'math', 'link', 'meta', 'base', 'noscript', 'template', 'frame', 'frameset', 'applet'];

    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__r');
    if (!$root) {
        return e(strip_tags($html));
    }

    $safeUrl = function (string $v, bool $img): ?string {
        $v = trim($v);
        $probe = preg_replace('/[\x00-\x20]+/', '', $v);
        if ($probe === '' || $probe === null) {
            return null;
        }
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $probe, $m)) {
            $ok = $img ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];
            return in_array(strtolower($m[1]), $ok, true) ? $v : null;
        }
        return $v;
    };

    $walk = function (DOMNode $node) use (&$walk, $allowed, $drop, $safeUrl): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMText) {
                continue;
            }
            if (!($child instanceof DOMElement)) {
                $node->removeChild($child);
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, $drop, true)) {
                $node->removeChild($child);
                continue;
            }
            if (!isset($allowed[$tag])) {
                $walk($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if (!in_array($name, $allowed[$tag], true)) {
                    $child->removeAttribute($attr->name);
                    continue;
                }
                if ($name === 'href' || $name === 'src') {
                    $v = $safeUrl($attr->value, $name === 'src');
                    if ($v === null) {
                        $child->removeAttribute($attr->name);
                    } else {
                        $child->setAttribute($attr->name, $v);
                    }
                } elseif ($name === 'style') {
                    $st = clean_style((string) $attr->value);
                    if ($st === '') {
                        $child->removeAttribute('style');
                    } else {
                        $child->setAttribute('style', $st);
                    }
                } elseif ($name === 'target' && $attr->value !== '_blank') {
                    $child->removeAttribute('target');
                } elseif (in_array($name, ['colspan', 'rowspan', 'width', 'height'], true)) {
                    $child->setAttribute($attr->name, (string) max(1, (int) $attr->value));
                }
            }
            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            } elseif ($tag === 'a') {
                $child->removeAttribute('rel');
            }
            if ($tag === 'img' && !$child->hasAttribute('src')) {
                $node->removeChild($child);
                continue;
            }
            if ($tag === 'img') {
                $child->setAttribute('loading', 'lazy');
            }
            $walk($child);
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $c) {
        $out .= $doc->saveHTML($c);
    }
    return trim($out);
}

/**
 * Filter an inline style down to a short allow-list of presentation properties with strictly validated values.
 * Anything else (url(), expression(), position, z-index, !important, comments, escapes …) is dropped.
 * Keep the property list in sync with `valid_styles` in assets/js/admin.js.
 */
function clean_style(string $css): string
{
    if ($css === '' || strlen($css) > 1000) {
        return '';
    }
    $color = '/^(#[0-9a-f]{3,8}|rgba?\(\s*\d{1,3}%?\s*[,\s]\s*\d{1,3}%?\s*[,\s]\s*\d{1,3}%?\s*(?:[,\/]\s*[\d.]{1,5}%?\s*)?\)|[a-z]{3,20})$/i';
    $len = static fn(string $v, int $max): bool => (bool) preg_match('/^(\d{1,4}(?:\.\d{1,2})?)(px|pt|em|rem|%)$/', $v, $m) && (float) $m[1] <= $max;
    $rules = [
        'color' => static fn($v) => (bool) preg_match($color, $v),
        'background-color' => static fn($v) => (bool) preg_match($color, $v),
        'text-align' => static fn($v) => in_array($v, ['left', 'right', 'center', 'justify'], true),
        'font-family' => static fn($v) => (bool) preg_match('/^[A-Za-z0-9 ,\'"_-]{1,120}$/', $v),
        'font-size' => static fn($v) => (bool) preg_match('/^(\d{1,3}(?:\.\d{1,2})?)(px|pt|em|rem|%)$/', $v, $m) && (float) $m[1] <= ($m[2] === '%' ? 500 : (in_array($m[2], ['em', 'rem'], true) ? 10 : 120)),
        'font-weight' => static fn($v) => in_array($v, ['normal', 'bold'], true) || (bool) preg_match('/^[1-9]00$/', $v),
        'font-style' => static fn($v) => in_array($v, ['normal', 'italic'], true),
        'text-decoration' => static fn($v) => (bool) preg_match('/^(none|underline|line-through)( (underline|line-through))?$/', $v),
        'padding-left' => static fn($v) => $len($v, 400),
        'margin-left' => static fn($v) => $v === 'auto' || $len($v, 400),
        'margin-right' => static fn($v) => $v === 'auto' || $len($v, 400),
        'float' => static fn($v) => in_array($v, ['left', 'right', 'none'], true),
        'display' => static fn($v) => in_array($v, ['block', 'inline', 'inline-block'], true),
        'vertical-align' => static fn($v) => in_array($v, ['baseline', 'top', 'middle', 'bottom'], true),
        'width' => static fn($v) => $v === 'auto' || $len($v, 3000),
        'height' => static fn($v) => $v === 'auto' || $len($v, 3000),
        'border-collapse' => static fn($v) => in_array($v, ['collapse', 'separate'], true),
    ];
    $out = [];
    foreach (explode(';', $css) as $decl) {
        $decl = trim($decl);
        if ($decl === '' || !str_contains($decl, ':')) {
            continue;
        }
        [$prop, $val] = explode(':', $decl, 2);
        $prop = strtolower(trim($prop));
        $val = trim(preg_replace('/\s+/', ' ', $val) ?? '');
        if (isset($rules[$prop]) && $val !== '' && $rules[$prop]($val)) {
            $out[$prop] = $val;
        }
    }
    $res = '';
    foreach ($out as $k => $v) {
        $res .= $k . ': ' . $v . '; ';
    }
    return rtrim($res);
}

/** Plain text clamp/trim helper for single-line inputs. */
function clean_text(mixed $s, int $max = 255): string
{
    if (is_array($s) || is_object($s)) {
        return '';
    }
    $s = trim((string) $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $max);
}

/** Accept only http(s) / relative URLs (blocks javascript: etc.). */
function clean_url(mixed $u, int $max = 500): string
{
    if (is_array($u) || is_object($u)) {
        return '';
    }
    $u = trim((string) $u);
    if ($u === '') {
        return '';
    }
    $probe = preg_replace('/[\x00-\x20]+/', '', $u);
    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', (string) $probe, $m) && !in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true)) {
        return '';
    }
    return mb_substr($u, 0, $max);
}

/**
 * Whatever was pasted for the Google Map, turned into a link the Contact page can show in a frame – or '' when it cannot.
 * Accepts the whole <iframe …> code from Google ("Share → Embed a map"), the embed link itself, or an ordinary Google Maps
 * address link that names a place or holds ?q= / @lat,lng (shown through Google's keyless "output=embed" view).
 * Short links (maps.app.goo.gl, goo.gl/maps) cannot be resolved here and are refused.
 */
function map_embed_url(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '' || strlen($raw) > 6000) {
        return '';
    }
    if (stripos($raw, '<iframe') !== false) {
        if (!preg_match('~\ssrc\s*=\s*(["\'])(.*?)\1~is', $raw, $m)) {
            return '';
        }
        $raw = $m[2];
    }
    $raw = trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($raw === '' || strlen($raw) > 4000 || preg_match('/[\x00-\x20"<>\\\\]/', $raw)) {
        return '';
    }
    $p = parse_url($raw);
    if (!is_array($p) || strtolower((string) ($p['scheme'] ?? '')) !== 'https' || isset($p['user']) || isset($p['port'])) {
        return '';
    }
    $host = strtolower((string) ($p['host'] ?? ''));
    if (!in_array($host, ['www.google.com', 'google.com', 'maps.google.com'], true)) {
        return '';
    }
    $path = (string) ($p['path'] ?? '');
    if (str_contains($path, '..') || str_contains($path, '//') || stripos($path, '%2e') !== false || stripos($path, '%2f') !== false) {
        return '';
    }
    parse_str((string) ($p['query'] ?? ''), $q);
    // 1. Google's own embed link: used exactly as given
    if (preg_match('~^/maps/embed(/|$)~i', $path) && !empty($p['query'])) {
        return 'https://www.google.com' . $path . '?' . $p['query'];
    }
    // 2. an address link: find what to show
    $place = '';
    if (isset($q['q']) && is_string($q['q']) && trim($q['q']) !== '') {
        $place = trim($q['q']);
    } elseif (isset($q['query']) && is_string($q['query']) && trim($q['query']) !== '') {
        $place = trim($q['query']);
    } elseif (preg_match('~^/maps/(?:place|search)/([^/]+)~i', $path, $m)) {
        $place = trim(urldecode(str_replace('+', ' ', $m[1])));
    } elseif (preg_match('~/@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)~', $path, $m)) {
        $place = $m[1] . ',' . $m[2];
    }
    if ($place === '' || !preg_match('~^/maps(/|$)~i', $path)) {
        return '';
    }
    return 'https://maps.google.com/maps?q=' . rawurlencode(mb_substr($place, 0, 200)) . '&z=15&output=embed';
}
