<?php
declare(strict_types=1);

/** Allow-list HTML sanitiser for rich-text fields. */
function clean_html(mixed $html): string
{
    $html = is_scalar($html) ? trim((string) $html) : '';
    if ($html === '') {
        return '';
    }
    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'blockquote' => [], 'hr' => [],
        'a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [], 'caption' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'figure' => [], 'figcaption' => [], 'span' => [], 'div' => [], 'sup' => [], 'sub' => [],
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
