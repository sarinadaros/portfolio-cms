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

    $allowed = ['p', 'br', 'strong', 'em', 'a', 'ul', 'ol', 'li', 'h3', 'h4', 'blockquote', 'span'];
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

            // <span> nur als Schriftfarbe aus dem Manual, z. B. class="c-accent"; sonst Tag entfernen, Inhalt behalten
            $colorClass = $tag === 'span' && in_array(preg_replace('/^c-/', '', trim($child->getAttribute('class'))), array_keys(color_choices()), true)
                && str_starts_with(trim($child->getAttribute('class')), 'c-')
                ? trim($child->getAttribute('class')) : '';
            if (!in_array($tag, $allowed, true) || ($tag === 'span' && $colorClass === '')) {
                // Tag entfernen, Inhalt behalten (z. B. <span>)
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            // Alle Attribute entfernen, ausser einem sicheren Link (Prüfung wie bei clean_url)
            // und der Klasse «button button--primary/secondary» (Link als Button im Text)
            $href = $tag === 'a' ? clean_url($child->getAttribute('href')) : '';
            $buttonClass = $tag === 'a' && in_array(trim($child->getAttribute('class')), ['button button--primary', 'button button--secondary'], true)
                ? trim($child->getAttribute('class')) : '';
            $blank = $tag === 'a' && $child->getAttribute('target') === '_blank';
            foreach (iterator_to_array($child->attributes ?? []) as $attr) {
                $child->removeAttribute($attr->name);
            }
            if ($colorClass !== '') {
                $child->setAttribute('class', $colorClass);
            }
            if ($tag === 'a') {
                if ($href !== '') {
                    $child->setAttribute('href', $href);
                    if ($buttonClass !== '') {
                        $child->setAttribute('class', $buttonClass);
                    }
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
 * Link-Adresse prüfen. Erlaubt: https://…, mailto:, tel:, /eigene-seite, #anker, eine E-Mail-Adresse (wird zu mailto:).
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
    // Nur eine E-Mail-Adresse eingetragen (z. B. «hallo@sarinadaros.ch»): als E-Mail-Link
    if (filter_var($url, FILTER_VALIDATE_EMAIL)) {
        return 'mailto:' . $url;
    }
    if (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+(/|$)~i', $url)) {
        return mb_substr('https://' . $url, 0, 500);
    }
    return '';
}

/**
 * Kurzer formatierter Text (Überschrift, Bildunterschrift, Zitat) für die Ausgabe: nur fett, kursiv, Farbe und Zeilenumbrüche.
 * Absätze werden zu Zeilenumbrüchen. Der Text wurde beim Speichern schon mit clean_html() gesäubert.
 */
function inline_html(string $html, bool $links = false): string
{
    // $links: Links und Buttons behalten (z. B. Einleitung); Adresse und Klasse wurden von clean_html() geprüft
    $html = preg_replace('~</p>\s*<p>~', '<br>', $html) ?? '';
    $html = trim(strip_tags($html, '<strong><em><br><span>' . ($links ? '<a>' : '')));
    // Leere Zeilen am Anfang und Ende weglassen (z. B. aus Versehen zweimal Enter gedrückt)
    return trim(preg_replace('~^(\s*<br\s*/?>)+|(<br\s*/?>\s*)+$~i', '', $html) ?? $html);
}

/** Formatierten Text als reinen Text (z. B. für Google, Browser-Tab, Attribute) */
function plain_text(string $html): string
{
    $html = preg_replace('~<br\s*/?>|</p>\s*<p>~i', ' ', $html) ?? '';
    return trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
}

/**
 * Klassen-Regeln aus <style> in einer SVG als Attribute an die Elemente schreiben (z. B. class="cls-1" → fill="#c56240").
 * Erlaubt sind nur Darstellungs-Eigenschaften mit harmlosen Werten (keine Verweise nach aussen, kein Code).
 */
function svg_inline_styles(DOMDocument $doc): void
{
    $props = ['fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap', 'stroke-linejoin',
        'stroke-miterlimit', 'stroke-dasharray', 'opacity', 'clip-rule', 'font-family', 'font-size', 'font-weight', 'font-style',
        'letter-spacing', 'text-anchor', 'isolation', 'mix-blend-mode'];
    $rules = [];
    foreach ($doc->getElementsByTagName('style') as $style) {
        $css = preg_replace('~/\*.*?\*/~s', '', $style->textContent) ?? '';
        preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $m, PREG_SET_ORDER);
        foreach ($m as [, $selectors, $body]) {
            $decl = [];
            foreach (explode(';', $body) as $line) {
                [$prop, $value] = array_map('trim', explode(':', $line, 2) + [1 => '']);
                $prop = strtolower($prop);
                // Wert: nur Buchstaben, Zahlen, #, Komma, Punkt, Prozent, Leerzeichen, Bindestrich, Anführungszeichen
                if (in_array($prop, $props, true) && $value !== '' && preg_match('~^[a-z0-9#.,%\s\-"\']+$~i', $value)) {
                    $decl[$prop] = $value;
                }
            }
            foreach (explode(',', $selectors) as $sel) {
                if (preg_match('~^\s*\.([a-z0-9_-]+)\s*$~i', $sel, $c)) {
                    $rules[$c[1]] = ($rules[$c[1]] ?? []) + $decl;
                }
            }
        }
    }
    if (!$rules) {
        return;
    }
    $xpath = new DOMXPath($doc);
    foreach ($xpath->query('//*[@class]') as $el) {
        foreach (preg_split('~\s+~', trim($el->getAttribute('class'))) as $class) {
            foreach ($rules[$class] ?? [] as $prop => $value) {
                $el->setAttribute($prop, $value);
            }
        }
    }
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

/**
 * SVG-Datei säubern, bevor sie gespeichert wird. SVG kann Programmcode enthalten,
 * darum bleiben nur bekannte Zeichen-Elemente und harmlose Attribute übrig:
 * keine Skripte, keine on…-Attribute (z. B. onload), keine eingebetteten Webseiten, keine Links nach aussen.
 * Gibt das bereinigte SVG zurück oder null, wenn die Datei kein gültiges SVG ist.
 */
function clean_svg(string $svg): ?string
{
    // Versteckte Verweise auf andere Dateien (XML-Entities) gar nicht erst zulassen
    if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg)) {
        return null;
    }
    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $ok = $doc->loadXML($svg, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if (!$ok || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
        return null;
    }

    $allowed = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textpath', 'defs', 'lineargradient', 'radialgradient', 'stop',
        'clippath', 'mask', 'pattern', 'use', 'symbol', 'title', 'desc',
        'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'femerge', 'femergenode', 'feflood', 'fecomposite',
    ];

    // Farben und Schrift aus <style> (z. B. «.cls-1 { fill: #c56240 }» aus Illustrator) direkt an die Formen schreiben,
    // denn <style> selbst wird entfernt. Nur einfache Klassen-Regeln und sichere Eigenschaften.
    svg_inline_styles($doc);

    $walk = function (DOMElement $el) use (&$walk, $allowed): void {
        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (!in_array(strtolower($child->localName), $allowed, true)) {
                    $el->removeChild($child); // z. B. <script>, <foreignObject>, <style>, <iframe>
                    continue;
                }
                $walk($child);
            } elseif ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
                $el->removeChild($child);
            }
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->localName);
            $value = strtolower(preg_replace('/\s+/', '', $attr->value));
            $isLink = $name === 'href';
            if (
                str_starts_with($name, 'on')                                      // onload, onclick …
                || ($isLink && !str_starts_with($attr->value, '#'))               // nur Verweise innerhalb der Datei
                || str_contains($value, 'javascript:') || str_contains($value, 'data:')
                || preg_match('/url\((?![\'"]?#)/', $value)                    // url(…) nur auf #id in der Datei
            ) {
                $el->removeAttributeNode($attr);
            }
        }
    };
    $walk($doc->documentElement);
    return $doc->saveXML($doc->documentElement);
}

/** Breite und Höhe eines SVG aus viewBox oder width/height (für das Seitenverhältnis), sonst [null, null] */
function svg_size(string $svg): array
{
    if (preg_match('/viewBox\s*=\s*"[\d.\-]+[\s,]+[\d.\-]+[\s,]+([\d.]+)[\s,]+([\d.]+)"/i', $svg, $m)) {
        return [(int) round((float) $m[1]), (int) round((float) $m[2])];
    }
    if (preg_match('/<svg[^>]*\swidth="([\d.]+)(px)?"[^>]*\sheight="([\d.]+)(px)?"/i', $svg, $m)) {
        return [(int) round((float) $m[1]), (int) round((float) $m[3])];
    }
    return [null, null];
}
