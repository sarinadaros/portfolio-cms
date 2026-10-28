<?php
declare(strict_types=1);

/*
 * Eingaben säubern, bevor sie gespeichert werden:
 * formatierter Text (clean_html), Link-Adressen (clean_url), übersetzbare Felder (clean_tr).
 */

/**
 * Formatierten Text aus dem Editor aufräumen.
 * Erlaubt sind nur einfache Auszeichnungen (fett, kursiv, Links, Listen, Zwischentitel).
 * Alles andere (Skripte, Stile, fremde Tags) wird entfernt.
 */
function clean_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    $allowed = ['p', 'br', 'strong', 'em', 'a', 'ul', 'ol', 'li', 'h3', 'h4', 'blockquote'];
    $rename = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h3', 'h2' => 'h3', 'h5' => 'h4', 'h6' => 'h4'];
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link'];

    $doc = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="__root">' . $html . '</div></body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $root = $doc->getElementById('__root');
    if (!$root) {
        return '';
    }

    $walk = function (DOMNode $node) use (&$walk, $doc, $allowed, $rename, $drop): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, $drop, true)) {
                $node->removeChild($child);
                continue;
            }

            $walk($child);

            if (isset($rename[$tag])) {
                $new = $doc->createElement($rename[$tag]);
                while ($child->firstChild) {
                    $new->appendChild($child->firstChild);
                }
                foreach (iterator_to_array($child->attributes ?? []) as $attr) {
                    $new->setAttribute($attr->name, $attr->value);
                }
                $node->replaceChild($new, $child);
                $child = $new;
                $tag = $rename[$tag];
            }

            if (!in_array($tag, $allowed, true)) {
                // Tag entfernen, Inhalt behalten (z. B. <span>)
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            // Alle Attribute entfernen, ausser einem sicheren Link (Prüfung wie bei clean_url)
            $href = $tag === 'a' ? clean_url($child->getAttribute('href')) : '';
            $blank = $tag === 'a' && $child->getAttribute('target') === '_blank';
            foreach (iterator_to_array($child->attributes ?? []) as $attr) {
                $child->removeAttribute($attr->name);
            }
            if ($tag === 'a') {
                if ($href !== '') {
                    $child->setAttribute('href', $href);
                    if ($blank || preg_match('~^https?://~i', $href)) {
                        $child->setAttribute('target', '_blank');
                        $child->setAttribute('rel', 'noopener');
                    }
                } else {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                }
            }
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }

    // Leere Absätze am Anfang/Ende entfernen
    $out = preg_replace('~^(\s*<p>(\s|&nbsp;|<br>)*</p>)+|(<p>(\s|&nbsp;|<br>)*</p>\s*)+$~u', '', $out) ?? $out;

    // Lose Textstücke ohne Absatz in einen Absatz packen
    if ($out !== '' && !preg_match('~^\s*<(p|ul|ol|h3|h4|blockquote)~', $out)) {
        $out = '<p>' . $out . '</p>';
    }
    return trim($out);
}

/**
 * Link-Adresse prüfen. Erlaubt: https://…, mailto:, tel:, /eigene-seite, #anker.
 * «www.beispiel.ch» wird zu «https://www.beispiel.ch». Alles andere (z. B. javascript:) wird leer.
 */
function clean_url(mixed $url): string
{
    $url = trim(strip_tags((string) $url));
    if ($url === '') {
        return '';
    }
    if (preg_match('~^(https?://|mailto:|tel:|/(?!/)|#)~i', $url)) {
        return mb_substr($url, 0, 500);
    }
    if (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+(/|$)~i', $url)) {
        return mb_substr('https://' . $url, 0, 500);
    }
    return '';
}

/** Übersetzbares Textfeld ({de, en}) säubern */
function clean_tr(mixed $value, bool $html = false): array
{
    $value = is_array($value) ? $value : ['de' => (string) $value];
    $out = [];
    foreach (['de', 'en'] as $l) {
        $v = (string) ($value[$l] ?? '');
        $out[$l] = $html ? clean_html($v) : trim(strip_tags($v));
    }
    return $out;
}
