<?php
declare(strict_types=1);

/*
 * Baukasten: Jeder Block ist {id, type, data, style}.
 *   normalize_blocks()  prüft, was aus dem Editor kommt (vor dem Speichern)
 *   render_blocks()     erzeugt das HTML für die Website
 *
 * Neuen Block hinzufügen:
 *   1. in block_labels() mit Namen eintragen
 *   2. in normalize_block() die Felder prüfen
 *   3. in render_block() das HTML ausgeben
 *   4. in public/admin/assets/editor.js das Formular ergänzen (defs und order)
 */

/** Alle Block-Typen mit ihrem Namen im Admin */
function block_labels(): array
{
    return [
        'intro' => 'Einleitung',
        'heading' => 'Überschrift',
        'text' => 'Text',
        'columns' => 'Spalten',
        'image' => 'Bild',
        'image_text' => 'Bild + Text',
        'video' => 'Video',
        'gallery' => 'Galerie',
        'quote' => 'Zitat',
        'spacer' => 'Abstand',
        'projects' => 'Projektliste',
        'buttons' => 'Buttons',
        'links' => 'Links',
        'copyright' => 'Copyright',
        'divider' => 'Trennlinie',
        'accordion' => 'Akkordeon',
        'facts' => 'Fakten',
        'logos' => 'Logos',
        'testimonial' => 'Testimonial',
        'hero' => 'Hero',
    ];
}

/** Blöcke, die im Footer erlaubt sind */
function footer_block_types(): array
{
    return ['text', 'columns', 'image', 'buttons', 'links', 'copyright', 'divider', 'spacer'];
}

/** Nur die Kürzel, z. B. ['heading', 'text', …] */
function block_types(): array
{
    return array_keys(block_labels());
}

function block_label(string $type): string
{
    return block_labels()[$type] ?? $type;
}

/* ---------- Prüfen vor dem Speichern ---------- */

/**
 * Block-Liste aus dem Editor-Formular lesen. Gibt null zurück, wenn sie fehlt oder kaputt ist
 * (z. B. weil das Editor-Skript nicht geladen hat). Dann darf nicht gespeichert werden,
 * sonst wären alle Blöcke der Seite weg.
 */
function blocks_from_form(mixed $json): ?array
{
    $raw = is_string($json) ? json_decode($json, true) : null;
    return is_array($raw) ? normalize_blocks($raw) : null;
}

function normalize_blocks(mixed $raw): array
{
    if (!is_array($raw)) {
        return [];
    }
    $out = [];
    foreach ($raw as $block) {
        if (!is_array($block) || !in_array($block['type'] ?? '', block_types(), true)) {
            continue;
        }
        // Block-ID: nur Buchstaben und Zahlen, sonst eine neue
        $id = preg_replace('/[^a-z0-9]/i', '', (string) ($block['id'] ?? '')) ?: bin2hex(random_bytes(4));
        $out[] = [
            'id' => substr($id, 0, 16),
            'type' => $block['type'],
            'data' => normalize_block($block['type'], (array) ($block['data'] ?? [])),
            'style' => normalize_block_style((array) ($block['style'] ?? [])),
        ];
    }
    return $out;
}

/** Gestaltung, die jeder Block hat: Hintergrund und Abstand oben/unten */
function normalize_block_style(array $s): array
{
    return [
        'bg' => pick($s['bg'] ?? '', ['none', 'surface', 'accent', 'dark'], 'none'),
        'bg_mode' => pick($s['bg_mode'] ?? '', ['band', 'box'], 'band'),
        'pt' => pick($s['pt'] ?? '', ['auto', '0', 's', 'm', 'l'], 'auto'),
        'pb' => pick($s['pb'] ?? '', ['auto', '0', 's', 'm', 'l'], 'auto'),
    ];
}

/** Liste eines Blocks (z. B. Bilder einer Galerie), höchstens $max Einträge */
function block_items(array $d, int $max): array
{
    return array_slice(array_values((array) ($d['items'] ?? [])), 0, $max);
}

/** Felder eines Blocks prüfen. Unbekannte Felder fallen weg, ungültige Werte werden zum Standard. */
function normalize_block(string $type, array $d): array
{
    $widths = ['normal', 'wide', 'full'];

    switch ($type) {
        case 'intro':
            return ['text' => clean_tr($d['text'] ?? '')];

        case 'heading':
            return [
                'text' => clean_tr($d['text'] ?? ''),
                'size' => pick($d['size'] ?? '', ['m', 'l', 'xl'], 'l'),
                'align' => pick($d['align'] ?? '', ['left', 'center'], 'left'),
            ];

        case 'text':
            return [
                'html' => clean_tr($d['html'] ?? '', true),
                'width' => pick($d['width'] ?? '', ['narrow', 'normal', 'wide'], 'normal'),
            ];

        case 'columns':
            // 2 oder 3 Spalten
            $cols = array_slice(array_values((array) ($d['cols'] ?? [])), 0, 3);
            while (count($cols) < 2) {
                $cols[] = ['de' => '', 'en' => ''];
            }
            return ['cols' => array_map(fn ($c) => clean_tr($c, true), $cols)];

        case 'image':
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'width' => pick($d['width'] ?? '', $widths, 'wide'),
                'caption' => clean_tr($d['caption'] ?? ''),
            ];

        case 'image_text':
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'side' => pick($d['side'] ?? '', ['left', 'right'], 'left'),
                'html' => clean_tr($d['html'] ?? '', true),
            ];

        case 'video':
            return [
                'source' => pick($d['source'] ?? '', ['upload', 'youtube', 'vimeo', 'link'], 'youtube'),
                'media_id' => (int) ($d['media_id'] ?? 0),
                'poster_id' => (int) ($d['poster_id'] ?? 0),
                'url' => trim(strip_tags((string) ($d['url'] ?? ''))),
                'width' => pick($d['width'] ?? '', $widths, 'wide'),
                'loop' => !empty($d['loop']),
                'caption' => clean_tr($d['caption'] ?? ''),
            ];

        case 'gallery':
            $items = [];
            foreach (block_items($d, 200) as $item) {
                $mediaId = (int) ($item['media_id'] ?? 0);
                if ($mediaId > 0) {
                    $items[] = ['media_id' => $mediaId, 'caption' => clean_tr($item['caption'] ?? '')];
                }
            }
            return [
                'items' => $items,
                'columns' => max(2, min(4, (int) ($d['columns'] ?? 3))),
                'crop' => !empty($d['crop']),
            ];

        case 'quote':
            return [
                'text' => clean_tr($d['text'] ?? ''),
                'author' => clean_tr($d['author'] ?? ''),
            ];

        case 'spacer':
            return ['size' => pick($d['size'] ?? '', ['s', 'm', 'l'], 'm')];

        case 'projects':
            return [
                'filter' => !empty($d['filter']),
                'category' => (int) ($d['category'] ?? 0),
                'limit' => max(0, (int) ($d['limit'] ?? 0)),
            ];

        case 'buttons':
            $items = [];
            foreach (block_items($d, 3) as $item) {
                $items[] = [
                    'label' => clean_tr($item['label'] ?? ''),
                    'url' => clean_url($item['url'] ?? ''),
                    'style' => pick($item['style'] ?? '', ['primary', 'secondary'], 'primary'),
                    'new_tab' => !empty($item['new_tab']),
                ];
            }
            return [
                'items' => $items,
                'align' => pick($d['align'] ?? '', ['left', 'center', 'right'], 'left'),
            ];

        case 'links':
            // Liste von Links, z. B. Social Media, E-Mail (mailto:) oder /impressum
            $items = [];
            foreach (block_items($d, 20) as $item) {
                $items[] = [
                    'label' => clean_tr($item['label'] ?? ''),
                    'url' => clean_url($item['url'] ?? ''),
                    'new_tab' => !empty($item['new_tab']),
                ];
            }
            return ['items' => $items];

        case 'copyright':
            return ['name' => clean_tr($d['name'] ?? '')];

        case 'divider':
            return ['width' => pick($d['width'] ?? '', $widths, 'wide')];

        case 'accordion':
            $items = [];
            foreach (block_items($d, 30) as $item) {
                $items[] = [
                    'title' => clean_tr($item['title'] ?? ''),
                    'html' => clean_tr($item['html'] ?? '', true),
                ];
            }
            return ['items' => $items, 'open_first' => !empty($d['open_first'])];

        case 'facts':
            $items = [];
            foreach (block_items($d, 12) as $item) {
                $items[] = [
                    'value' => clean_tr($item['value'] ?? ''),
                    'label' => clean_tr($item['label'] ?? ''),
                ];
            }
            return ['items' => $items, 'columns' => max(2, min(4, (int) ($d['columns'] ?? 3)))];

        case 'logos':
            $items = [];
            foreach (block_items($d, 40) as $item) {
                $mediaId = (int) ($item['media_id'] ?? 0);
                if ($mediaId > 0) {
                    $items[] = ['media_id' => $mediaId, 'url' => clean_url($item['url'] ?? '')];
                }
            }
            return ['items' => $items, 'columns' => max(2, min(6, (int) ($d['columns'] ?? 4)))];

        case 'testimonial':
            // Ein bestimmtes Testimonial oder alle mit «Auf Home zeigen»
            return [
                'mode' => pick($d['mode'] ?? '', ['single', 'home'], 'single'),
                'testimonial_id' => (int) ($d['testimonial_id'] ?? 0),
            ];

        case 'hero':
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'video_id' => (int) ($d['video_id'] ?? 0),
                'title' => clean_tr($d['title'] ?? ''),
                'text' => clean_tr($d['text'] ?? ''),
                'button_label' => clean_tr($d['button_label'] ?? ''),
                'button_url' => clean_url($d['button_url'] ?? ''),
                'height' => pick($d['height'] ?? '', ['auto', 'large', 'screen'], 'large'),
                'align' => pick($d['align'] ?? '', ['left', 'center'], 'left'),
            ];
    }
    return [];
}

/* ---------- Ausgabe auf der Website ---------- */

function render_blocks(array $blocks): string
{
    $html = '';
    foreach ($blocks as $block) {
        $html .= render_block($block);
    }
    return $html;
}

/**
 * Die erste Überschrift einer Seite wird <h1>, wenn die Seite selbst keinen Titel zeigt
 * (gesteuert über $GLOBALS['need_h1'] in den Vorlagen). Alle weiteren werden <h2>.
 */
function heading_tag(): string
{
    $tag = !empty($GLOBALS['need_h1']) ? 'h1' : 'h2';
    $GLOBALS['need_h1'] = false;
    return $tag;
}

/** CSS-Klassen für die Gestaltung eines Blocks */
function block_style_classes(array $s): string
{
    $s = normalize_block_style($s);
    $classes = '';
    if ($s['bg'] !== 'none') {
        $classes .= ' has-bg bg-' . $s['bg'] . ' bg-' . $s['bg_mode'];
    }
    if ($s['pt'] !== 'auto') {
        $classes .= ' pt-' . $s['pt'];
    }
    if ($s['pb'] !== 'auto') {
        $classes .= ' pb-' . $s['pb'];
    }
    return $classes;
}

/** Einen Block als HTML. $inner = Inhalt, $width = Breite (normal, wide, full). Leere Blöcke geben '' zurück. */
function render_block(array $block): string
{
    $d = $block['data'] ?? [];
    $type = $block['type'] ?? '';
    $inner = '';
    $width = 'normal';

    switch ($type) {
        case 'intro':
            // Einleitung im Textstil «Lead» aus dem Corporate Design Manual
            $text = tr($d['text'] ?? []);
            if ($text === '') {
                return '';
            }
            $inner = '<p class="t-lead">' . nl2br(e($text)) . '</p>';
            break;

        case 'heading':
            $text = tr($d['text'] ?? []);
            if ($text === '') {
                return '';
            }
            $tag = heading_tag();
            $class = 'heading heading--' . e($d['size'] ?? 'l') . ' align-' . e($d['align'] ?? 'left');
            $inner = '<' . $tag . ' class="' . $class . '">' . nl2br(e($text)) . '</' . $tag . '>';
            $width = 'wide';
            break;

        case 'text':
            $html = tr($d['html'] ?? []);
            if ($html === '') {
                return '';
            }
            $inner = '<div class="prose">' . $html . '</div>';
            $width = $d['width'] ?? 'normal';
            break;

        case 'columns':
            $filled = array_filter(array_map(fn ($c) => tr($c), $d['cols'] ?? []), fn ($c) => $c !== '');
            if (!$filled) {
                return '';
            }
            $inner = '<div class="columns columns--' . count($d['cols']) . '">';
            foreach ($d['cols'] as $col) {
                $inner .= '<div class="prose">' . tr($col) . '</div>';
            }
            $inner .= '</div>';
            $width = 'wide';
            break;

        case 'image':
            $image = media_get((int) ($d['media_id'] ?? 0), 'image');
            if (!$image) {
                return '';
            }
            $width = $d['width'] ?? 'wide';
            $sizes = $width === 'full' ? '100vw' : '(max-width: 1400px) 100vw, 1400px';
            $inner = '<figure class="media">' . img_tag($image, $sizes) . figcaption($d) . '</figure>';
            break;

        case 'image_text':
            $image = media_get((int) ($d['media_id'] ?? 0));
            $html = tr($d['html'] ?? []);
            if (!$image && $html === '') {
                return '';
            }
            $inner = '<div class="image-text image-text--' . e($d['side'] ?? 'left') . '">'
                . '<figure class="media">' . img_tag($image, '(max-width: 800px) 100vw, 50vw') . '</figure>'
                . '<div class="prose">' . $html . '</div>'
                . '</div>';
            $width = 'wide';
            break;

        case 'video':
            $inner = render_video($d);
            if ($inner === '') {
                return '';
            }
            $width = $d['width'] ?? 'wide';
            break;

        case 'gallery':
            $inner = render_gallery($d, (string) ($block['id'] ?? ''));
            if ($inner === '') {
                return '';
            }
            $width = 'wide';
            break;

        case 'quote':
            $text = tr($d['text'] ?? []);
            if ($text === '') {
                return '';
            }
            $author = tr($d['author'] ?? []);
            $inner = '<blockquote class="quote"><p>' . nl2br(e($text)) . '</p>'
                . ($author !== '' ? '<cite>' . e($author) . '</cite>' : '')
                . '</blockquote>';
            break;

        case 'spacer':
            return '<div class="spacer spacer--' . e($d['size'] ?? 'm') . '" aria-hidden="true"></div>';

        case 'buttons':
            foreach ($d['items'] ?? [] as $item) {
                $label = tr($item['label'] ?? []);
                if ($label === '' || ($item['url'] ?? '') === '') {
                    continue;
                }
                $newTab = !empty($item['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
                $inner .= '<a class="button button--' . e($item['style']) . '" href="' . e($item['url']) . '"' . $newTab . '>'
                    . e($label) . '</a>';
            }
            if ($inner === '') {
                return '';
            }
            $inner = '<div class="buttons align-' . e($d['align'] ?? 'left') . '">' . $inner . '</div>';
            break;

        case 'links':
            foreach ($d['items'] ?? [] as $item) {
                if (($item['url'] ?? '') === '') {
                    continue;
                }
                // Ohne Text: Adresse anzeigen (bei E-Mail ohne «mailto:»)
                $label = tr($item['label'] ?? []);
                if ($label === '') {
                    $label = preg_replace('~^mailto:~i', '', $item['url']);
                }
                $newTab = !empty($item['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
                $inner .= '<li><a href="' . e($item['url']) . '"' . $newTab . '>' . e($label) . '</a></li>';
            }
            if ($inner === '') {
                return '';
            }
            $inner = '<ul class="link-list">' . $inner . '</ul>';
            $width = 'wide';
            break;

        case 'copyright':
            // Jahreszahl immer aktuell; ohne Namen der Name der Website
            $name = tr($d['name'] ?? []);
            $inner = '<p class="copyright t-caption">© ' . date('Y') . ' ' . e($name !== '' ? $name : setting('site_title')) . '</p>';
            $width = 'wide';
            break;

        case 'divider':
            $width = $d['width'] ?? 'wide';
            $inner = '<hr class="divider">';
            break;

        case 'accordion':
            foreach ($d['items'] ?? [] as $i => $item) {
                $title = tr($item['title'] ?? []);
                if ($title === '') {
                    continue;
                }
                $open = $i === 0 && !empty($d['open_first']) ? ' open' : '';
                $inner .= '<details class="accordion__item"' . $open . '>'
                    . '<summary class="accordion__title">' . e($title) . '</summary>'
                    . '<div class="accordion__content prose">' . tr($item['html'] ?? []) . '</div>'
                    . '</details>';
            }
            if ($inner === '') {
                return '';
            }
            $inner = '<div class="accordion">' . $inner . '</div>';
            break;

        case 'facts':
            foreach ($d['items'] ?? [] as $item) {
                $value = tr($item['value'] ?? []);
                $label = tr($item['label'] ?? []);
                if ($value === '' && $label === '') {
                    continue;
                }
                $inner .= '<div class="facts__item">'
                    . '<dt class="facts__value">' . e($value) . '</dt>'
                    . '<dd class="facts__label">' . e($label) . '</dd>'
                    . '</div>';
            }
            if ($inner === '') {
                return '';
            }
            $inner = '<dl class="facts facts--cols-' . (int) ($d['columns'] ?? 3) . '">' . $inner . '</dl>';
            $width = 'wide';
            break;

        case 'logos':
            foreach ($d['items'] ?? [] as $item) {
                $image = media_get((int) ($item['media_id'] ?? 0), 'image');
                if (!$image) {
                    continue;
                }
                $img = img_tag($image, '200px', '', 'logos__img');
                if (($item['url'] ?? '') !== '') {
                    $img = '<a href="' . e($item['url']) . '" target="_blank" rel="noopener noreferrer">' . $img . '</a>';
                }
                $inner .= '<li class="logos__item">' . $img . '</li>';
            }
            if ($inner === '') {
                return '';
            }
            $inner = '<ul class="logos logos--cols-' . (int) ($d['columns'] ?? 4) . '">' . $inner . '</ul>';
            $width = 'wide';
            break;

        case 'testimonial':
            if (($d['mode'] ?? 'single') === 'home') {
                $list = testimonials(true);
            } else {
                $one = testimonial_get((int) ($d['testimonial_id'] ?? 0));
                $list = $one ? [$one] : [];
            }
            $inner = render_testimonials($list);
            if ($inner === '') {
                return '';
            }
            $width = 'wide';
            break;

        case 'hero':
            $inner = render_hero($d);
            if ($inner === '') {
                return '';
            }
            $width = 'full';
            break;

        case 'projects':
            $inner = render_project_grid($d);
            $width = 'wide';
            break;

        default:
            return '';
    }

    $classes = 'block block--' . $type . ' w-' . $width . block_style_classes($block['style'] ?? []);
    return '<section class="' . e($classes) . '" data-reveal>' . $inner . '</section>';
}

/** Bildunterschrift aus dem Feld «caption», leer wenn keine */
function figcaption(array $d): string
{
    $caption = tr($d['caption'] ?? []);
    return $caption !== '' ? '<figcaption>' . e($caption) . '</figcaption>' : '';
}

/** Galerie: Raster aus Bildern, Klick öffnet die Lightbox (siehe site.js) */
function render_gallery(array $d, string $blockId): string
{
    $items = $d['items'] ?? [];
    if (!$items) {
        return '';
    }
    $group = 'g' . e($blockId !== '' ? $blockId : bin2hex(random_bytes(3)));
    $cols = (int) ($d['columns'] ?? 3);
    $html = '<div class="gallery gallery--' . $cols . (!empty($d['crop']) ? ' gallery--crop' : '') . '">';
    foreach ($items as $item) {
        $image = media_get((int) $item['media_id'], 'image');
        if (!$image) {
            continue;
        }
        $html .= '<a class="gallery__item" href="' . e(media_src($image, 2400)) . '" data-lightbox="' . $group . '"'
            . ' data-caption="' . e(tr($item['caption'] ?? [])) . '" data-alt="' . e(tr($image['alt'])) . '">'
            . img_tag($image, '(max-width: 700px) 50vw, ' . round(100 / $cols) . 'vw')
            . '</a>';
    }
    return $html . '</div>';
}

/** Testimonials: Zitat, Name, «Rolle, Firma», Bild und Link zum Projekt (nur wenn es online ist) */
function render_testimonials(array $list): string
{
    $html = '';
    foreach ($list as $t) {
        $quote = tr($t['quote']);
        if ($quote === '') {
            continue;
        }
        $image = media_get($t['media_id'], 'image');
        $details = implode(', ', array_filter([tr($t['role']), $t['company']], fn ($v) => $v !== ''));
        $project = $t['entry_id'] ? entry_get($t['entry_id']) : null;
        $projectLink = $project && $project['status'] === 'published' && !$project['deleted_at']
            ? '<a class="testimonial__project" href="' . e(entry_url($project)) . '">' . e(t('to_project')) . ' →</a>'
            : '';

        $html .= '<figure class="testimonial">'
            . '<blockquote class="testimonial__quote t-lead"><p>' . nl2br(e($quote)) . '</p></blockquote>'
            . '<figcaption class="testimonial__author">'
            . ($image ? img_tag($image, '96px', $t['name'], 'testimonial__img') : '')
            . '<span class="testimonial__text">'
            . ($t['name'] !== '' ? '<span class="testimonial__name">' . e($t['name']) . '</span>' : '')
            . ($details !== '' ? '<span class="testimonial__details">' . e($details) . '</span>' : '')
            . $projectLink
            . '</span>'
            . '</figcaption>'
            . '</figure>';
    }
    return $html !== '' ? '<div class="testimonials">' . $html . '</div>' : '';
}

/** Hero: Bild oder Video über die ganze Breite, darauf Titel, Text und Button */
function render_hero(array $d): string
{
    $image = media_get((int) ($d['media_id'] ?? 0), 'image');
    $video = media_get((int) ($d['video_id'] ?? 0), 'video');
    $title = tr($d['title'] ?? []);
    $text = tr($d['text'] ?? []);
    $button = tr($d['button_label'] ?? []);
    if (!$image && !$video && $title === '') {
        return '';
    }

    $media = '';
    if ($video) {
        $poster = $image ? ' poster="' . e(media_src($image, 2400)) . '"' : '';
        $media = '<video class="hero-block__video" src="' . e($video['url']) . '" autoplay muted loop playsinline' . $poster . '></video>';
    } elseif ($image) {
        $media = img_tag($image, '100vw', '', 'hero-block__img', false);
    }

    $content = '';
    if ($title !== '') {
        $tag = heading_tag();
        $content .= '<' . $tag . ' class="hero-block__title">' . nl2br(e($title)) . '</' . $tag . '>';
    }
    if ($text !== '') {
        $content .= '<p class="hero-block__text">' . nl2br(e($text)) . '</p>';
    }
    if ($button !== '' && ($d['button_url'] ?? '') !== '') {
        $content .= '<a class="button button--primary hero-block__button" href="' . e($d['button_url']) . '">' . e($button) . '</a>';
    }

    return '<div class="hero-block hero-block--' . e($d['height'] ?? 'large') . ' align-' . e($d['align'] ?? 'left') . '">'
        . ($media !== '' ? '<div class="hero-block__media">' . $media . '</div>' : '')
        . ($content !== '' ? '<div class="hero-block__content">' . $content . '</div>' : '')
        . '</div>';
}

/** YouTube-/Vimeo-Adresse in eine Einbettung umwandeln (YouTube ohne Cookies, Vimeo mit «Do not track») */
function video_embed_url(string $source, string $url): string
{
    if ($source === 'youtube' && preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0';
    }
    if ($source === 'vimeo' && preg_match('~vimeo\.com/(?:video/)?(\d+)(?:/([a-f0-9]+))?~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1' . (!empty($m[2]) ? '&h=' . $m[2] : '');
    }
    return '';
}

/** Video: YouTube/Vimeo eingebettet, sonst hochgeladene Datei oder Link zu einer MP4-Datei */
function render_video(array $d): string
{
    $source = $d['source'] ?? 'youtube';

    if ($source === 'youtube' || $source === 'vimeo') {
        $embed = video_embed_url($source, (string) ($d['url'] ?? ''));
        if ($embed === '') {
            return '';
        }
        return '<figure class="media"><div class="embed">'
            . '<iframe src="' . e($embed) . '" title="Video" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>'
            . '</div>' . figcaption($d) . '</figure>';
    }

    $src = '';
    if ($source === 'upload') {
        $file = media_get((int) ($d['media_id'] ?? 0), 'video');
        $src = $file ? $file['url'] : '';
    } elseif (preg_match('~^https?://~i', (string) ($d['url'] ?? ''))) {
        $src = (string) $d['url'];
    }
    if ($src === '') {
        return '';
    }

    // Als Loop: automatisch, ohne Ton und ohne Bedienelemente. Sonst mit Bedienelementen.
    $attrs = !empty($d['loop']) ? ' autoplay muted loop playsinline' : ' controls playsinline preload="metadata"';
    $poster = media_get((int) ($d['poster_id'] ?? 0));
    if ($poster) {
        $attrs .= ' poster="' . e(media_src($poster, 1600)) . '"';
    }
    return '<figure class="media"><video src="' . e($src) . '"' . $attrs . '></video>' . figcaption($d) . '</figure>';
}

/** Projektraster mit optionalem Kategorie-Filter */
function render_project_grid(array $d): string
{
    $projects = entries('project');
    $map = entry_category_map();
    $only = (int) ($d['category'] ?? 0);
    if ($only) {
        $projects = array_values(array_filter($projects, fn ($p) => in_array($only, $map[$p['id']] ?? [], true)));
    }
    if (!empty($d['limit'])) {
        $projects = array_slice($projects, 0, (int) $d['limit']);
    }
    if (!$projects) {
        return '<p class="muted">' . e(t('no_projects')) . '</p>';
    }

    $html = '';
    if (!empty($d['filter']) && !$only) {
        $html .= render_project_filter($projects, $map);
    }

    $cols = max(1, (int) setting('grid_columns', 2));
    $html .= '<div class="project-grid" data-project-grid>';
    foreach ($projects as $p) {
        $cats = entry_categories($p['id']);
        $slugs = implode(' ', array_map(fn ($c) => $c['slug'], $cats));
        $names = implode(', ', array_map(fn ($c) => tr($c['name']), $cats));
        $year = trim((string) ($p['meta']['year'] ?? ''));
        $cover = entry_cover($p);
        $image = $cover ? img_tag($cover, '(max-width: 700px) 100vw, ' . round(100 / $cols) . 'vw', entry_title($p)) : '';

        $html .= '<a class="card" href="' . e(entry_url($p)) . '" data-cats="' . e($slugs) . '">'
            . '<div class="card__media">' . $image . '</div>'
            . '<div class="card__text">'
            . '<h3 class="card__title">' . e(entry_title($p)) . '</h3>'
            . '<p class="card__meta">' . e($names) . ($names !== '' && $year !== '' ? ' · ' : '') . e($year) . '</p>'
            . '</div>'
            . '</a>';
    }
    return $html . '</div>';
}

/** Filter-Knöpfe über dem Projektraster: nur Kategorien, die auch vorkommen */
function render_project_filter(array $projects, array $map): string
{
    $used = [];
    foreach ($projects as $p) {
        foreach ($map[$p['id']] ?? [] as $catId) {
            $used[$catId] = true;
        }
    }
    $cats = array_filter(categories_all(), fn ($c) => isset($used[$c['id']]));
    if (!$cats) {
        return '';
    }
    $html = '<div class="filter" role="group" aria-label="' . e(t('categories')) . '">'
        . '<button type="button" class="filter__btn is-active" data-filter="">' . e(t('all')) . '</button>';
    foreach ($cats as $cat) {
        $html .= '<button type="button" class="filter__btn" data-filter="' . e($cat['slug']) . '">' . e(tr($cat['name'])) . '</button>';
    }
    return $html . '</div>';
}

/** Neuer, leerer Einleitungs-Block (steht bei neuen Seiten und Projekten automatisch zuoberst) */
function intro_block(array $text = ['de' => '', 'en' => '']): array
{
    return ['id' => bin2hex(random_bytes(4)), 'type' => 'intro', 'data' => ['text' => $text], 'style' => normalize_block_style([])];
}

/** Text der ersten Einleitung einer Seite (z. B. als Beschreibung für Google) */
function blocks_intro_text(array $blocks): string
{
    foreach ($blocks as $block) {
        if (($block['type'] ?? '') === 'intro') {
            return tr($block['data']['text'] ?? []);
        }
    }
    return '';
}

/** Alle Mediathek-IDs, die in Blöcken vorkommen */
function blocks_media_ids(array $blocks): array
{
    $ids = [];
    foreach ($blocks as $block) {
        $d = $block['data'] ?? [];
        foreach (['media_id', 'poster_id', 'video_id'] as $key) {
            if (!empty($d[$key])) {
                $ids[] = (int) $d[$key];
            }
        }
        foreach ($d['items'] ?? [] as $item) {
            if (!empty($item['media_id'])) {
                $ids[] = (int) $item['media_id'];
            }
        }
    }
    return array_values(array_unique($ids));
}
