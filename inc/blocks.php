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
        'hero' => 'Hero',
        'intro' => 'Einleitung',
        'text' => 'Text',
        'image' => 'Bild',
        'image_text' => 'Bild + Text',
        'video' => 'Video',
        'gallery' => 'Galerie',
        'all_projects' => 'Alle Projekte',
        'tools' => 'Tools',
        'links' => 'Links',
        'copyright' => 'Copyright',
        'divider' => 'Trennlinie',
        'testimonial' => 'Testimonial',
        'contact' => 'Kontaktformular',
    ];
}

/** Blöcke, die im Footer erlaubt sind */
function footer_block_types(): array
{
    return ['text', 'image', 'links', 'copyright', 'divider'];
}

/** Nur die Kürzel, z. B. ['hero', 'text', …] */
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

/** Einstellungen, die jeder Block hat («Einstellungen» oben rechts im Block): Spalten, Hintergrund, Abstand oben/unten */
function normalize_block_style(array $s): array
{
    return [
        'bg' => pick($s['bg'] ?? '', ['none', 'surface', 'accent', 'dark'], 'none'),
        'bg_mode' => pick($s['bg_mode'] ?? '', ['band', 'box'], 'band'),
        'pt' => pick($s['pt'] ?? '', ['auto', '0', 's', 'm', 'l'], 'auto'),
        'pb' => pick($s['pb'] ?? '', ['auto', '0', 's', 'm', 'l'], 'auto'),
        // Raster mit 3 Spalten: full = 3 Spalten, twothirds = 2 Spalten, third = 1 Spalte, half = Hälfte.
        // Schmalere Blöcke nacheinander stehen nebeneinander.
        'span' => pick($s['span'] ?? '', ['full', 'half', 'third', 'twothirds'], 'full'),
        // Beginnt in Spalte 1, 2 oder 3 (bei Hälfte: 1 = links, 2 = rechts); auto = einfach anschliessend
        'start' => pick($s['start'] ?? '', ['auto', '1', '2', '3'], 'auto'),
        // Nur in einer Zeile mit anderen Blöcken: vertikale Ausrichtung und Überlappen des Nachbarn
        'valign' => pick($s['valign'] ?? '', ['start', 'center', 'end'], 'start'),
        'overlap' => pick($s['overlap'] ?? '', ['none', 'left', 'right'], 'none'),
        // Ausrichtung des Inhalts im Block: linksbündig (Standard), mittig oder rechtsbündig
        'align' => pick($s['align'] ?? '', ['left', 'center', 'right'], 'left'),
        // Animation beim Scrollen: auto = wie in den Einstellungen, none = dieser Block bleibt ruhig
        'anim' => pick($s['anim'] ?? '', ['auto', 'none'], 'auto'),
    ];
}

/** Liste eines Blocks (z. B. Bilder einer Galerie), höchstens $max Einträge */
function block_items(array $d, int $max): array
{
    return array_slice(array_values((array) ($d['items'] ?? [])), 0, $max);
}

/** Gewählter Textstil eines Feldes als CSS-Klasse, z. B. ' t-lead'; leer = Standard des Feldes */
function field_style(array $d, string $key): string
{
    $style = (string) ($d[$key] ?? '');
    return $style !== '' && isset(type_styles()[$style]) ? ' t-' . e($style) : '';
}

/** Überschrift mit gewähltem Stil: l = H2, m = H3 (wie bisher) oder ein Textstil aus dem Manual */
function heading_html(string $text, string $size): string
{
    $tag = heading_tag();
    $class = in_array($size, ['l', 'm'], true) ? 'heading heading--' . $size : 'heading t-' . e($size);
    return '<' . $tag . ' class="' . $class . '">' . $text . '</' . $tag . '>';
}

/** Felder eines Blocks prüfen. Unbekannte Felder fallen weg, ungültige Werte werden zum Standard. */
function normalize_block(string $type, array $d): array
{
    // Bild, Video, Trennlinie: «full» = randlos bis an den Bildschirmrand, sonst Inhaltsbreite.
    // Wie breit ein Block im Raster ist, steht in den Einstellungen des Blocks (span, start).
    $widths = ['wide', 'full'];
    // Textstil pro Feld: '' = Standard des Feldes, sonst ein Stil aus dem Corporate Design Manual
    $style = fn (string $k) => pick($d[$k] ?? '', array_merge([''], array_keys(type_styles())), '');
    $headingSize = fn () => pick($d['heading_size'] ?? '', array_merge(['l', 'm'], array_keys(type_styles())), 'l');

    switch ($type) {
        case 'hero':
            // Grosses Bild mit farbiger Box daneben, die über den Bildrand ragt (z. B. oben auf Home)
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'title' => clean_tr($d['title'] ?? '', true), // fett/kursiv möglich, z. B. einzelne Wörter kursiv
                'subtitle' => clean_tr($d['subtitle'] ?? '', true),
                'title_style' => $style('title_style'),
                'subtitle_style' => $style('subtitle_style'),
                'button_label' => clean_tr($d['button_label'] ?? ''),
                'button_url' => clean_url($d['button_url'] ?? ''),
                'box' => pick($d['box'] ?? '', ['accent', 'dark', 'surface'], 'accent'),
                'side' => pick($d['side'] ?? '', ['left', 'right'], 'left'),
                'slide' => (bool) ($d['slide'] ?? true), // Animation: Hereingleiten beim Laden, Parallax beim Scrollen
            ];

        case 'intro':
            return [
                'heading' => clean_tr($d['heading'] ?? '', true), // optional, wie beim Text-Block; fett/kursiv möglich
                'heading_size' => $headingSize(),
                'text' => clean_tr($d['text'] ?? '', true),
                'text_style' => pick($d['text_style'] ?? '', array_keys(type_styles()), 'lead'),
            ];

        case 'text':
            return [
                // Überschrift über dem Text (optional), Stil H2 («l») oder H3 («m»)
                'heading' => clean_tr($d['heading'] ?? '', true), // fett/kursiv möglich
                'heading_size' => $headingSize(),
                'html' => clean_tr($d['html'] ?? '', true),
                // Textstil für den Text, z. B. «body» (Standard), «lead» oder «h2» – aus dem Corporate Design Manual
                'text_style' => pick($d['text_style'] ?? '', array_keys(type_styles()), 'body'),
                // Aufklappbar: auf der Website nur die Überschrift sichtbar, der Text öffnet sich per Klick
                'collapsible' => !empty($d['collapsible']),
            ];

        case 'image':
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'width' => pick($d['width'] ?? '', $widths, 'wide'),
                // «screen» = bildschirmhoch, das Bild wird dafür zugeschnitten
                'height' => pick($d['height'] ?? '', ['auto', 'screen'], 'auto'),
                // Rahmen: feine Linie (Farbe «Linie») oder ohne; bildschirmhohe Bilder hatten bisher immer eine Linie
                'frame' => pick($d['frame'] ?? (($d['height'] ?? '') === 'screen' ? 'line' : 'none'), ['none', 'line'], 'none'),
                'caption' => clean_tr($d['caption'] ?? '', true),
                'caption_style' => $style('caption_style'),
            ];

        case 'image_text':
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'side' => pick($d['side'] ?? '', ['left', 'right'], 'left'),
                'frame' => pick($d['frame'] ?? '', ['none', 'line'], 'none'), // Rahmen ums Bild
                'html' => clean_tr($d['html'] ?? '', true),
                'text_style' => $style('text_style'),
            ];

        case 'video':
            return [
                'source' => video_source($d),
                'media_id' => (int) ($d['media_id'] ?? 0),
                'poster_id' => (int) ($d['poster_id'] ?? 0),
                'url' => trim(strip_tags((string) ($d['url'] ?? ''))),
                'width' => pick($d['width'] ?? '', $widths, 'wide'),
                'loop' => !empty($d['loop']),
                // Format der eingebetteten Videos: auto = quer, YouTube-Shorts hoch
                'ratio' => pick($d['ratio'] ?? '', ['auto', '16/9', '9/16', '1/1', '4/5'], 'auto'),
                'caption' => clean_tr($d['caption'] ?? '', true),
                'caption_style' => $style('caption_style'),
                // Weitere Videos als Links (ein Link pro Zeile): zusammen mit dem ersten ein Slider
                'more' => array_values(array_slice(array_filter(
                    array_map(fn ($u) => trim(strip_tags((string) $u)), is_array($d['more'] ?? null) ? $d['more'] : (preg_split('~\R~', (string) ($d['more'] ?? '')) ?: [])),
                    fn ($u) => (bool) preg_match('~^https?://~i', $u)
                ), 0, 20)),
            ];

        case 'gallery':
            $items = [];
            foreach (block_items($d, 200) as $item) {
                $mediaId = (int) ($item['media_id'] ?? 0);
                if ($mediaId > 0) {
                    $items[] = [
                        'media_id' => $mediaId,
                        'caption' => clean_tr($item['caption'] ?? '', true),
                        'url' => clean_url($item['url'] ?? ''), // mit Link: Klick führt dorthin statt in die Lightbox
                    ];
                }
            }
            return [
                'items' => $items,
                'columns' => max(2, min(4, (int) ($d['columns'] ?? 3))),
                'crop' => !empty($d['crop']),
                'display' => pick($d['display'] ?? '', ['grid', 'slider'], 'grid'), // slider = ein Bild, unten blättern
                'caption_style' => $style('caption_style'), // Textstil aller Bildunterschriften
            ];

        case 'all_projects':
            return [
                // Projekte pro Zeile am Desktop (Standard 4); Tablet höchstens 3, Handy 2
                'per_row' => max(2, min(6, (int) ($d['per_row'] ?? 4))),
                'display' => pick($d['display'] ?? '', ['grid', 'carousel', 'collage'], 'grid'), // Raster, Karussell oder Collage
                'width' => pick($d['width'] ?? '', ['wide', 'full'], 'wide'), // full = randlos bis an den Bildschirmrand
                'limit' => max(0, min(100, (int) ($d['limit'] ?? 0))), // 0 = alle, z. B. 4 auf Home
                'titles' => pick($d['titles'] ?? '', ['hover', 'below'], 'hover'), // Titel beim Darüberfahren oder darunter
                'filter' => !empty($d['filter']), // Collage: Filter nach Kategorie
            ];

        case 'links':
            // Liste von Links, z. B. Social Media, E-Mail (mailto:) oder /impressum
            $items = [];
            foreach (block_items($d, 20) as $item) {
                $items[] = [
                    'label' => clean_tr($item['label'] ?? ''),
                    'url' => clean_url($item['url'] ?? ''),
                    'new_tab' => !empty($item['new_tab']),
                    'preview' => !empty($item['preview']), // Figma-Link: als Vorschau einbetten
                ];
            }
            // Anordnung der Links: nebeneinander (Standard) oder untereinander
            return ['items' => $items, 'stack' => !empty($d['stack'])];

        case 'copyright':
            return ['name' => clean_tr($d['name'] ?? '')];

        case 'divider':
            return [
                'width' => pick($d['width'] ?? '', $widths, 'wide'),
                'icon' => !empty($d['icon']), // Favicon (Herz) in der Mitte der Linie
                // Auf der Linie: nichts, Anzahl + Filter der Projekte darunter, oder eigener Text links und Link rechts
                // (ältere Trennlinien ohne diese Einstellung: Filter, wie bisher)
                'side' => pick($d['side'] ?? 'filter', ['none', 'filter', 'text'], 'none'),
                'left' => clean_tr($d['left'] ?? ''),
                'link_label' => clean_tr($d['link_label'] ?? ''),
                'link_url' => clean_url($d['link_url'] ?? ''),
            ];

        case 'tools':
            // Tools mit Logo und Name (wie Galerie-Bilder: media_id, caption = Name, url = optionaler Link)
            $items = [];
            foreach (block_items($d, 60) as $item) {
                $mediaId = (int) ($item['media_id'] ?? 0);
                if ($mediaId > 0) {
                    $items[] = [
                        'media_id' => $mediaId,
                        'caption' => clean_tr($item['caption'] ?? '', true),
                        'url' => clean_url($item['url'] ?? ''),
                    ];
                }
            }
            return [
                'heading' => clean_tr($d['heading'] ?? '', true),
                'heading_size' => $headingSize(),
                'items' => $items,
                'per_row' => max(2, min(10, (int) ($d['per_row'] ?? 6))),
                'display' => pick($d['display'] ?? '', ['carousel', 'grid'], 'carousel'),
                // Namen unter den Logos anzeigen (ältere Blöcke ohne diese Einstellung: ja)
                'show_names' => (bool) ($d['show_names'] ?? true),
            ];

        case 'contact':
            // Kontaktformular über Formspree: nur echte Formspree-Adressen (https://formspree.io/f/…)
            $endpoint = trim((string) ($d['endpoint'] ?? ''));
            return [
                'heading' => clean_tr($d['heading'] ?? '', true),
                'heading_size' => $headingSize(),
                'text' => clean_tr($d['text'] ?? '', true),
                'endpoint' => preg_match('~^https://formspree\.io/f/[A-Za-z0-9]{4,20}$~', $endpoint) ? $endpoint : '',
                'button_label' => clean_tr($d['button_label'] ?? ''),
            ];

        case 'testimonial':
            // Stimme einer Kundin / eines Kunden, alle Felder direkt im Block
            return [
                'quote' => clean_tr($d['quote'] ?? '', true),
                'quote_style' => $style('quote_style'),
                'name' => mb_substr(trim(strip_tags((string) ($d['name'] ?? ''))), 0, 80),
                'role' => clean_tr($d['role'] ?? ''),
                'company' => mb_substr(trim(strip_tags((string) ($d['company'] ?? ''))), 0, 80),
                'media_id' => (int) ($d['media_id'] ?? 0),
                // Bild im Kreis: zuschneiden (Foto) oder ganz zeigen (Logo); Mittelpunkt z. B. «50% 30%»
                'photo_fit' => pick($d['photo_fit'] ?? '', ['cover', 'contain'], 'cover'),
                'photo_focus' => preg_match('/^(100|\d{1,2})% (100|\d{1,2})%$/', (string) ($d['photo_focus'] ?? '')) ? (string) $d['photo_focus'] : '50% 50%',
                'entry_id' => (int) ($d['entry_id'] ?? 0),
            ];

    }
    return [];
}

/* ---------- Ausgabe auf der Website ---------- */

/**
 * Alle Blöcke als HTML. Blöcke mit Breite «Hälfte», «Drittel» oder «Zwei Drittel», die aufeinander folgen,
 * kommen zusammen in eine Zeile (<div class="block-row">) und stehen so nebeneinander (auf dem Handy untereinander).
 */
function render_blocks(array $blocks): string
{
    $html = '';
    $row = '';
    $blocks = array_values($blocks);
    foreach ($blocks as $i => $block) {
        // Mehrere Testimonials oder Videos direkt hintereinander: zusammen ein Slider (Einstellungen vom ersten)
        $type = (string) ($block['type'] ?? '');
        if (in_array($type, ['testimonial', 'video'], true)) {
            if (($blocks[$i - 1]['type'] ?? '') === $type) {
                continue; // schon im Slider des ersten enthalten
            }
            $group = [];
            for ($k = $i; ($blocks[$k]['type'] ?? '') === $type; $k++) {
                $group[] = $blocks[$k];
            }
            if (count($group) < 2) {
                $part = render_block($block);
            } else {
                $part = $type === 'video' ? render_video_slider($group) : render_testimonial_slider($group);
            }
        } else {
            $part = render_block($block);
        }
        if ($part === '') {
            continue;
        }
        $span = normalize_block_style((array) ($block['style'] ?? []))['span'];
        if ($span === 'full') {
            if ($row !== '') {
                $html .= '<div class="block-row">' . $row . '</div>';
                $row = '';
            }
            $html .= $part;
        } else {
            $row .= $part;
        }
    }
    if ($row !== '') {
        $html .= '<div class="block-row">' . $row . '</div>';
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

/** CSS-Klassen für die Einstellungen eines Blocks */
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
    if ($s['align'] !== 'left') {
        $classes .= ' ta-' . $s['align'];
    }
    if ($s['anim'] === 'none') {
        $classes .= ' no-anim';
    }
    if ($s['span'] !== 'full') {
        $classes .= ' span-' . $s['span'];
        if ($s['start'] !== 'auto') {
            $classes .= ' start-' . $s['start'];
        }
        if ($s['valign'] !== 'start') {
            $classes .= ' valign-' . $s['valign'];
        }
        if ($s['overlap'] !== 'none') {
            $classes .= ' overlap-' . $s['overlap'];
        }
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
        case 'hero':
            $inner = render_hero($d);
            if ($inner === '') {
                return '';
            }
            $width = 'full';
            break;

        case 'intro':
            // Einleitung: optionale Überschrift, Text im gewählten Textstil (Standard «Lead»)
            $heading = inline_html(tr($d['heading'] ?? []));
            $text = inline_html(tr($d['text'] ?? []), true);
            if ($text === '' && $heading === '') {
                return '';
            }
            if ($heading !== '') {
                $inner = heading_html($heading, (string) ($d['heading_size'] ?? 'l'));
            }
            if ($text !== '') {
                $inner .= '<p class="t-' . e($d['text_style'] ?? 'lead') . '">' . $text . '</p>';
            }
            break;

        case 'text':
            $heading = inline_html(tr($d['heading'] ?? []));
            $html = tr($d['html'] ?? []);
            if ($heading === '' && $html === '') {
                return '';
            }
            if ($heading !== '') {
                $inner = heading_html($heading, (string) ($d['heading_size'] ?? 'l'));
            }
            if ($html !== '') {
                $style = ($d['text_style'] ?? 'body') !== 'body' ? ' t-' . e($d['text_style']) : '';
                $inner .= '<div class="prose' . $style . '">' . $html . '</div>';
            }
            // Aufklappbar (nur mit Überschrift): <details> funktioniert ohne JavaScript und mit Tastatur
            if (!empty($d['collapsible']) && $heading !== '' && $html !== '') {
                $inner = '<details class="text-toggle"><summary>'
                    . heading_html($heading, (string) ($d['heading_size'] ?? 'l'))
                    . '</summary><div class="prose' . $style . '">' . $html . '</div></details>';
            } elseif (!empty($d['collapsible']) && $heading !== '') {
                // Noch ohne Text: gleich aussehen wie die anderen (Linie), aber ohne Pfeil, weil es nichts zum Aufklappen gibt
                $inner = '<div class="text-toggle text-toggle--empty"><div class="text-toggle__head">'
                    . heading_html($heading, (string) ($d['heading_size'] ?? 'l')) . '</div></div>';
            }
            $width = 'normal'; // gut lesbare Zeilenlänge (Textbreite), in schmalen Spalten die Spaltenbreite
            break;

        case 'image':
            $image = media_get((int) ($d['media_id'] ?? 0), 'image');
            if (!$image) {
                return '';
            }
            $width = $d['width'] ?? 'wide';
            $sizes = $width === 'full' ? '100vw' : '(max-width: 1400px) 100vw, 1400px';
            $tall = ($d['height'] ?? 'auto') === 'screen' ? ' media--screen' : '';
            $frame = ($d['frame'] ?? ($tall !== '' ? 'line' : 'none')) === 'line' ? ' media--frame' : '';
            $inner = '<figure class="media' . $tall . $frame . '">' . parallax_wrap(img_tag($image, $sizes)) . figcaption($d) . '</figure>';
            break;

        case 'image_text':
            $image = media_get((int) ($d['media_id'] ?? 0));
            $html = tr($d['html'] ?? []);
            if (!$image && $html === '') {
                return '';
            }
            $inner = '<div class="image-text image-text--' . e($d['side'] ?? 'left') . '">'
                . '<figure class="media' . (($d['frame'] ?? 'none') === 'line' ? ' media--frame' : '') . '">' . ($image ? parallax_wrap(img_tag($image, '(max-width: 800px) 100vw, 50vw')) : '') . '</figure>'
                . '<div class="prose' . field_style($d, 'text_style') . '">' . $html . '</div>'
                . '</div>';
            $width = 'wide';
            break;

        case 'video':
            $inner = render_video($d);
            // Weitere Links im selben Block: alle Videos zusammen als Slider
            if (!empty($d['more'])) {
                $slides = $inner !== '' ? '<div class="slider__slide">' . $inner . '</div>' : '';
                foreach ($d['more'] as $url) {
                    $video = render_video(['source' => video_source(['source' => 'link', 'url' => $url]), 'url' => $url, 'ratio' => $d['ratio'] ?? 'auto']);
                    $slides .= $video !== '' ? '<div class="slider__slide">' . $video . '</div>' : '';
                }
                $count = substr_count($slides, 'class="slider__slide"');
                $inner = $count > 1 ? video_slider($slides, $count) : $inner;
            }
            if ($inner === '') {
                return '';
            }
            $width = $d['width'] ?? 'wide';
            break;

        case 'all_projects':
            $inner = render_all_projects($d);
            $width = ($d['width'] ?? 'wide') === 'full' ? 'full' : 'wide';
            break;

        case 'gallery':
            $inner = render_gallery($d, (string) ($block['id'] ?? ''));
            if ($inner === '') {
                return '';
            }
            $width = 'wide';
            break;

        case 'links':
            $previews = '';
            foreach ($d['items'] ?? [] as $item) {
                if (($item['url'] ?? '') === '') {
                    continue;
                }
                // Figma-Link mit «Als Vorschau einbetten»: Vorschau statt Listeneintrag
                $figma = !empty($item['preview']) ? figma_embed_url($item['url']) : '';
                if ($figma !== '') {
                    $label = tr($item['label'] ?? []);
                    $previews .= '<figure class="media figma-embed"><div class="embed" style="--embed-ratio:16/10">'
                        . '<iframe src="' . e($figma) . '" title="' . e($label !== '' ? $label : 'Figma') . '" loading="lazy" allowfullscreen></iframe>'
                        . '</div>' . ($label !== '' ? '<figcaption><a href="' . e($item['url']) . '" target="_blank" rel="noopener noreferrer">' . e($label) . '</a></figcaption>' : '')
                        . '</figure>';
                    continue;
                }
                $label = tr($item['label'] ?? []);
                $url = $item['url'];
                $newTab = !empty($item['new_tab']) ? ' target="_blank" rel="noopener noreferrer"' : '';
                // E-Mail-Adresse: nicht zeigen (Schutz vor Spam), sondern zur Seite mit dem Kontaktformular verlinken
                $contact = str_starts_with(strtolower($url), 'mailto:') ? contact_page_url() : '';
                if ($contact !== '') {
                    $url = $contact;
                    $label = $label !== '' && !str_contains($label, '@') ? $label : t('contact');
                    $newTab = '';
                }
                // Ohne Text: Adresse anzeigen (bei E-Mail ohne «mailto:»)
                if ($label === '') {
                    $label = preg_replace('~^mailto:~i', '', $url);
                }
                $inner .= '<li><a href="' . e($url) . '"' . $newTab . '>' . e($label) . '</a></li>';
            }
            if ($inner === '' && $previews === '') {
                return '';
            }
            $inner = ($inner !== '' ? '<ul class="link-list' . (!empty($d['stack']) ? ' link-list--stack' : '') . '">' . $inner . '</ul>' : '') . $previews;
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
            $side = $d['side'] ?? 'filter';
            // «Filter»: site.js setzt Anzahl und Filter der Projekte darunter auf die Linie
            $inner = '<hr class="divider"' . ($side === 'filter' ? ' data-divider-filter' : '') . '>';
            // Mit Favicon: Symbol in der Mitte der Linie
            $icon = !empty($d['icon']) ? media_get((int) setting('favicon_id'), 'image') : null;
            if ($icon) {
                $inner .= '<button type="button" class="divider-icon__img" data-divider-next aria-label="' . e(t('divider_next')) . '">' . img_tag($icon, '64px', '') . '</button>';
            }
            // «Eigener Text»: links ein kurzer Text, rechts ein Link (z. B. «Alle Projekte» zur Seite Projekte)
            $texts = '';
            if ($side === 'text') {
                $left = tr($d['left'] ?? []);
                $label = tr($d['link_label'] ?? []);
                $href = (string) ($d['link_url'] ?? '');
                if ($left !== '') {
                    $texts .= '<span class="divider-text divider-text--left">' . e($left) . '</span>';
                }
                if ($label !== '' && $href !== '') {
                    $texts .= '<a class="divider-text divider-text--right divider-link" href="' . e($href) . '">' . e($label) . ' <span aria-hidden="true">→</span></a>';
                }
            }
            if ($icon || $texts !== '') {
                $inner = '<div class="divider-icon' . ($icon ? '' : ' divider-icon--plain') . ($texts !== '' ? ' has-filter' : '') . '">' . $inner . $texts . '</div>';
            }
            break;

        case 'tools':
            $inner = render_tools($d);
            if ($inner === '') {
                return '';
            }
            $width = 'wide';
            break;

        case 'contact':
            $inner = render_contact($d);
            if ($inner === '') {
                return '';
            }
            $width = 'normal';
            break;

        case 'testimonial':
            $inner = render_testimonial($d);
            if ($inner === '') {
                return '';
            }
            $width = 'normal';
            break;

        default:
            return '';
    }

    $classes = 'block block--' . $type . ' w-' . $width . block_style_classes($block['style'] ?? []);
    return '<section class="' . e($classes) . '">' . $inner . '</section>';
}

/** Bildunterschrift aus dem Feld «caption», leer wenn keine */
/** Rahmen fürs Parallax: das Bild bewegt sich darin beim Scrollen langsamer als die Seite (site.js, site.css «Parallax») */
function parallax_wrap(string $img): string
{
    return $img === '' ? '' : '<div class="parallax">' . $img . '</div>';
}

function figcaption(array $d): string
{
    $caption = inline_html(tr($d['caption'] ?? []));
    $class = trim(field_style($d, 'caption_style'));
    return $caption !== '' ? '<figcaption' . ($class !== '' ? ' class="' . $class . '"' : '') . '>' . $caption . '</figcaption>' : '';
}

/** Galerie: Raster aus Bildern, Klick öffnet die Lightbox (siehe site.js) */
function render_gallery(array $d, string $blockId): string
{
    $items = $d['items'] ?? [];
    if (!$items) {
        return '';
    }
    if (($d['display'] ?? 'grid') === 'slider') {
        return render_slider($items, field_style($d, 'caption_style'));
    }
    $group = 'g' . e($blockId !== '' ? $blockId : bin2hex(random_bytes(3)));
    $cols = (int) ($d['columns'] ?? 3);
    $html = '<div class="gallery gallery--' . $cols . (!empty($d['crop']) ? ' gallery--crop' : '') . '">';
    foreach ($items as $item) {
        $image = media_get((int) $item['media_id'], 'image');
        if (!$image) {
            continue;
        }
        $caption = inline_html(tr($item['caption'] ?? []));
        $img = img_tag($image, '(max-width: 700px) 50vw, ' . round(100 / $cols) . 'vw');
        if (($item['url'] ?? '') !== '') {
            // Bild mit Link (z. B. zu einem Projekt): Bildunterschrift erscheint beim Darüberfahren
            $html .= '<a class="gallery__item gallery__item--link" href="' . e($item['url']) . '">' . $img
                . ($caption !== '' ? '<span class="gallery__label' . field_style($d, 'caption_style') . '">' . $caption . '</span>' : '')
                . '</a>';
            continue;
        }
        $html .= '<a class="gallery__item" href="' . e(media_src($image, 2400)) . '" data-lightbox="' . $group . '"'
            . ' data-caption="' . e(plain_text($caption)) . '" data-alt="' . e(tr($image['alt'])) . '">' . $img . '</a>';
    }
    return $html . '</div>';
}

/**
 * Galerie als Slider: immer ein Bild sichtbar, darunter ‹ 1 / 3 › zum Blättern.
 * Blättern per Pfeil, Klick aufs Bild, Wischen und Pfeiltasten (site.js). Ohne JavaScript lässt es sich seitlich scrollen.
 * Bilder werden nie zugeschnitten: Alle stehen ganz in einer gleich grossen Fläche (Format des ersten Bildes),
 * damit die Höhe beim Blättern nicht springt.
 */
function render_slider(array $items, string $captionStyle = ''): string
{
    $slides = '';
    $ratio = '';
    $count = 0;
    foreach ($items as $item) {
        $image = media_get((int) $item['media_id'], 'image');
        if (!$image) {
            continue;
        }
        if ($ratio === '') {
            $ratio = !$image['width'] || !$image['height'] ? '1 / 1' : (int) $image['width'] . ' / ' . (int) $image['height'];
        }
        $caption = inline_html(tr($item['caption'] ?? []));
        $img = img_tag($image, '(max-width: 1400px) 100vw, 1400px');
        if (($item['url'] ?? '') !== '') {
            $img = '<a href="' . e($item['url']) . '">' . $img . '</a>';
        }
        $count++;
        $slides .= '<figure class="slider__slide">' . $img
            . ($caption !== '' ? '<figcaption class="slider__caption' . ($captionStyle !== '' ? $captionStyle : ' t-caption') . '">' . $caption . '</figcaption>' : '')
            . '</figure>';
    }
    if ($slides === '') {
        return '';
    }
    return slider_markup($slides, $count, t('gallery'), ' slider--images', ' data-slider-click style="--slide-ratio:' . e($ratio) . '"');
}

/**
 * Gerüst eines Sliders: Spur mit den Folien, darunter ‹ 1 / 3 › (nur bei mehr als einer Folie).
 * $class und $attrs (schon geprüft/escaped) ergänzen das Gerüst, z. B. bei Bildern Format und «Klick blättert weiter».
 */
function slider_markup(string $slides, int $count, string $label, string $class = '', string $attrs = ''): string
{
    return '<div class="slider' . $class . '" data-slider' . $attrs . '>'
        . '<div class="slider__track" tabindex="0" role="region" aria-roledescription="Slider" aria-label="' . e($label) . '">' . $slides . '</div>'
        . ($count > 1 ? '<div class="slider__nav">'
            . '<button type="button" class="slider__btn slider__btn--prev" data-slider-prev aria-label="' . e(t('prev')) . '"></button>'
            . '<span class="slider__count" data-slider-count aria-live="polite">1 / ' . $count . '</span>'
            . '<button type="button" class="slider__btn slider__btn--next" data-slider-next aria-label="' . e(t('next')) . '"></button>'
            . '</div>' : '')
        . '</div>';
}

/**
 * Video-Slider: Querformat = ein Video pro Ansicht; Hochformat/Quadrat = mehrere nebeneinander (wie Reels).
 * Gibt den fertigen Slider zurück. Breite einer Folie: höchstens so breit, dass das Video 70 % der Fensterhöhe hoch ist.
 */
function video_slider(string $slides, int $count): string
{
    if (!preg_match('~embed--tall" style="--embed-ratio:(\d+)/(\d+)~', $slides, $m)) {
        return slider_markup($slides, $count, t('videos'), ' slider--videos');
    }
    $width = round(70 * (int) $m[1] / (int) $m[2], 2); // z. B. 9/16 → 39.38vh
    return slider_markup($slides, $count, t('videos'), ' slider--videos slider--multi', ' style="--slide-w:' . $width . 'vh"');
}

/** Mehrere Video-Blöcke hintereinander als ein Slider (ein Video pro Folie, gleich gross wie der Galerie-Slider) */
function render_video_slider(array $group): string
{
    $slides = '';
    $count = 0;
    foreach ($group as $block) {
        $inner = render_video(normalize_block('video', (array) ($block['data'] ?? [])));
        if ($inner !== '') {
            $slides .= '<div class="slider__slide">' . $inner . '</div>';
            $count++;
        }
    }
    if ($slides === '') {
        return '';
    }
    $classes = 'block block--video w-wide' . block_style_classes($group[0]['style'] ?? []);
    return '<section class="' . e($classes) . '">' . video_slider($slides, $count) . '</section>';
}

/** Mehrere Testimonial-Blöcke hintereinander als ein Slider (eine Stimme pro Folie) */
function render_testimonial_slider(array $group): string
{
    $slides = '';
    $count = 0;
    foreach ($group as $block) {
        $inner = render_testimonial(normalize_block('testimonial', (array) ($block['data'] ?? [])));
        if ($inner !== '') {
            $slides .= '<div class="slider__slide">' . $inner . '</div>';
            $count++;
        }
    }
    if ($slides === '') {
        return '';
    }
    $classes = 'block block--testimonial w-normal' . block_style_classes($group[0]['style'] ?? []);
    return '<section class="' . e($classes) . '">' . slider_markup($slides, $count, t('testimonials')) . '</section>';
}

/**
 * Alle veröffentlichten Projekte als Bildraster (wie die Galerie mit Links).
 * Bild = Titelbild des Projekts, sonst das erste Bild darin. Reihenfolge wie in der Übersicht im Admin.
 */
function render_all_projects(array $d): string
{
    $projects = entries('project');
    if (!empty($d['limit'])) {
        $projects = array_slice($projects, 0, (int) $d['limit']);
    }
    if (!$projects) {
        return '<p>' . e(t('no_projects')) . '</p>';
    }
    // Gespeicherte Blöcke von früher haben noch kein «per_row»: dann 4 pro Zeile
    $cols = max(2, min(6, (int) ($d['per_row'] ?? 4)));
    $below = ($d['titles'] ?? 'hover') === 'below';
    $carousel = ($d['display'] ?? 'grid') === 'carousel';
    $tiles = [];
    foreach ($projects as $p) {
        $cover = entry_thumb($p); // eigenes Vorschaubild oder Titelbild
        $title = entry_title($p);
        $img = $cover
            ? img_tag($cover, '(max-width: 700px) 50vw, ' . round(100 / $cols) . 'vw', $title)
            : '<span class="gallery__noimg"></span>';
        if ($cover) { // Bildmittelpunkt des Vorschaubilds, damit beim Zuschneiden das Wichtige sichtbar bleibt
            $img = preg_replace('~^<img~', '<img style="object-position:' . e(entry_thumb_focus($p)) . '"', $img);
        }
        $tiles[] = '<a class="gallery__item gallery__item--link" href="' . e(entry_url($p)) . '">' . $img
            . '<span class="gallery__label">' . e($title) . '</span></a>';
    }
    if (($d['display'] ?? 'grid') === 'collage') {
        return render_project_collage($projects, $cols, !empty($d['filter'])); // 2 bis 6 Spalten (Projekte pro Zeile / Spalten)
    }
    $look = ' gallery--crop' . ($below ? ' gallery--titles-below' : '');
    if ($carousel && count($projects) > 1) {
        // Karussell: so viele nebeneinander wie «pro Zeile», mit Pfeilen in einer Endlos-Schleife (site.js)
        $slides = implode('', array_map(fn ($t) => '<div class="slider__slide">' . $t . '</div>', $tiles));
        return slider_markup($slides, count($tiles), t('projects'), ' slider--multi slider--projects' . $look, ' data-slider-loop style="--per-row:' . $cols . '"');
    }
    return '<div class="gallery gallery--' . $cols . $look . '">' . implode('', $tiles) . '</div>';
}

/**
 * Hero: Bild (links oder rechts) und eine farbige Box mit Titel, Unterzeile und Button,
 * die über den Bildrand ragt. Farben aus dem Corporate Design Manual (Akzent, Dunkel oder Fläche).
 */
function render_hero(array $d): string
{
    $image = media_get((int) ($d['media_id'] ?? 0), 'image');
    // Titel: nur fett/kursiv, Absätze werden zu Zeilenumbrüchen
    $title = tr($d['title'] ?? []);
    $title = trim(strip_tags(preg_replace('~</p>\s*<p>~', '<br>', $title), '<em><strong><br><span>'));
    $subtitle = inline_html(tr($d['subtitle'] ?? []));
    $button = tr($d['button_label'] ?? []);
    if (!$image && $title === '') {
        return '';
    }

    $box = '';
    if ($title !== '') {
        $tag = heading_tag();
        $box .= '<' . $tag . ' class="hero-block__title' . (field_style($d, 'title_style') ?: ' t-h1') . '">' . $title . '</' . $tag . '>';
    }
    if ($subtitle !== '') {
        $box .= '<p class="hero-block__subtitle' . field_style($d, 'subtitle_style') . '">' . $subtitle . '</p>';
    }
    if ($button !== '' && ($d['button_url'] ?? '') !== '') {
        $box .= '<a class="button button--primary hero-block__button" href="' . e($d['button_url']) . '">' . e($button) . '</a>';
    }

    $slide = ($d['slide'] ?? true) ? ' hero-block--parallax' : ''; // ältere Blöcke ohne Wert: an
    return '<div class="hero-block hero-block--image-' . e($d['side'] ?? 'left') . $slide . '">'
        . ($image ? '<figure class="hero-block__media' . ($slide !== '' ? ' parallax' : '') . '">' . img_tag($image, '(max-width: 800px) 100vw, 60vw', '', 'hero-block__img', false) . '</figure>' : '')
        . ($box !== '' ? '<div class="hero-block__box bg-' . e($d['box'] ?? 'accent') . '">' . $box . '</div>' : '')
        . '</div>';
}

/** Testimonial: Zitat, Name, «Rolle, Firma», Bild und Link zum Projekt (nur wenn es online ist) */
/**
 * Collage: Projekte in Spalten (höchstens 4, Handy 2), ruhig ohne Bewegung.
 * Bilder 4:5 (hoch); beim Darüberfahren 2:3, ganze Fläche in der Akzentfarbe mit dem Projektnamen, die anderen Bilder der Spalte rutschen nach.
 */
function render_project_collage(array $projects, int $cols, bool $filter = false): string
{
    // Feste Reihenfolge: alle Projekte, zum Schluss «Dein Projekt? Schreib mir».
    $seq = [];
    $used = []; // Kategorien, die bei diesen Projekten vorkommen (für den Filter)
    $clients = []; // Kunden / Auftraggeber aus den Projektinfos
    $years = []; // Jahre aus den Projektinfos
    foreach (array_values($projects) as $p) {
        $cover = entry_thumb($p); // eigenes Vorschaubild oder Titelbild
        $title = entry_title($p);
        $cats = entry_category_map()[(int) $p['id']] ?? [];
        foreach ($cats as $c) {
            $used[$c] = true;
        }
        $client = trim(html_entity_decode(strip_tags(tr($p['meta']['client'] ?? [])), ENT_QUOTES, 'UTF-8'));
        $year = trim((string) ($p['meta']['year'] ?? ''));
        if ($client !== '') $clients[$client] = true;
        if ($year !== '') $years[$year] = true;
        // Bildausschnitt wie im Projekt gewählt (Bildmittelpunkt des Titelbilds)
        $focus = entry_thumb_focus($p);
        $img = $cover ? img_tag($cover, '(max-width: 700px) 50vw, 25vw', $title, '', false) : ''; // sofort laden: die Bänder fliegen beim Laden ein
        if ($img !== '' && preg_match('/^(100|\d{1,2})% (100|\d{1,2})%$/', $focus)) {
            $img = preg_replace('~^<img~', '<img style="object-position:' . e($focus) . '"', $img);
        }
        // Beim Darüberfahren unter dem Titel klein: Kategorien · Jahr
        $catNames = array_map(fn ($c) => tr(categories_all()[$c]['name'] ?? []), $cats);
        $meta = implode(' · ', array_filter([implode(', ', array_filter($catNames)), $year], 'strlen'));
        $seq[] = '<a class="collage__item" href="' . e(entry_url($p)) . '" data-cats="' . e(implode(' ', $cats)) . '"'
            . ' data-client="' . e($client) . '" data-year="' . e($year) . '">'
            . '<span class="collage__media">' . $img . '</span>'
            . '<span class="collage__label"><strong>' . e($title) . '</strong>'
            . ($meta !== '' ? '<span class="collage__meta">' . e($meta) . '</span>' : '') . '</span></a>';
    }
    $contact = contact_page_url();
    if ($contact !== '') {
        $seq[] = '<a class="collage__item collage__item--cta" href="' . e($contact) . '">'
            . '<span class="collage__cta">' . e(t('collage_cta')) . '<span>' . e(t('collage_cta_link')) . ' →</span></span></a>';
    }
    // Jede Kachel kommt genau einmal vor: Kachel k steht in Spalte k % Spalten. Alle Spalten sind gleich hoch;
    // hat eine Spalte eine Kachel weniger, werden ihre Kacheln etwas höher. So steht die Collage ohne Animation.
    // Mit Animation baut site.js daraus eine Spur im Slalom (data-collage).
    $len = count($seq);
    $rows = max(1, (int) ceil($len / $cols));
    $columns = array_fill(0, $cols, '');
    foreach ($seq as $i => $tile) {
        $columns[$i % $cols] .= $tile;
    }
    // Filter nach Kategorie (nur wenn mindestens zwei Kategorien vorkommen). site.js setzt ihn klein über die Trennlinie.
    // Anzahl Projekte (site.js setzt sie links auf die Trennlinie und zählt beim Filtern mit)
    $total = count($projects);
    $html = '<p class="project-count" data-project-count data-one="' . e(t('project_one')) . '" data-many="' . e(t('project_many')) . '">'
        . e(sprintf($total === 1 ? t('project_one') : t('project_many'), $total)) . '</p>';
    // Knopf «Filter» mit Burger-Symbol; ein Klick öffnet die Auswahl zum Ankreuzen für Kategorie, Kunde und Jahr
    // (aus den Projektinfos). Eine Gruppe erscheint nur, wenn es mindestens zwei Möglichkeiten gibt.
    if ($filter) {
        static $filterNr = 0;
        $catOptions = [];
        foreach (categories_all() as $id => $cat) {
            if (isset($used[$id])) {
                $catOptions[(string) $id] = tr($cat['name']);
            }
        }
        $clients = array_keys($clients);
        natcasesort($clients);
        $years = array_keys($years);
        rsort($years); // neuestes Jahr zuerst
        $groups = [
            'cat' => [t('filter_cat'), $catOptions],
            'client' => [t('filter_client'), array_combine($clients, $clients)],
            'year' => [t('filter_year'), array_combine(array_map('strval', $years), array_map('strval', $years))],
        ];
        $options = '';
        foreach ($groups as $key => [$label, $values]) {
            if (count($values) < 2) {
                continue;
            }
            // Gruppe mit Namen, darunter alles zum Ankreuzen (mehrere möglich)
            $options .= '<fieldset class="project-filter__group"><legend class="project-filter__legend" data-group-label="' . e($label) . '">' . e($label) . '</legend>';
            foreach ($values as $value => $text) {
                $options .= '<label class="project-filter__check"><input type="checkbox" data-filter-key="' . $key . '" value="' . e((string) $value) . '">'
                    . '<span>' . e($text) . '</span></label>';
            }
            $options .= '</fieldset>';
        }
        if ($options !== '') {
            // Knopf «Filter» öffnet eine Seitenleiste von rechts (site.js hängt sie ans Ende der Seite)
            $panel = 'project-filter-' . (++$filterNr);
            $html .= '<div class="project-filter" data-project-filter>'
                . '<button type="button" class="project-filter__toggle" aria-expanded="false" aria-controls="' . $panel . '">'
                . '<span data-filter-label>' . e(t('filter_label')) . '</span>'
                . '<svg class="project-filter__icon" viewBox="0 0 16 12" aria-hidden="true"><path d="M0 1h16M0 6h16M0 11h16" stroke="currentColor" stroke-width="1.2"/></svg>'
                . '</button>'
                . '<div class="project-filter__drawer" id="' . $panel . '" role="dialog" aria-modal="true" aria-labelledby="' . $panel . '-title" hidden>'
                . '<div class="project-filter__backdrop" data-filter-close></div>'
                . '<div class="project-filter__panel">'
                . '<div class="project-filter__head"><h2 class="project-filter__title t-h3" id="' . $panel . '-title">' . e(t('filter_label')) . '</h2>'
                . '<button type="button" class="project-filter__close" data-filter-close aria-label="' . e(t('filter_close')) . '">'
                . '<svg viewBox="0 0 12 12" aria-hidden="true"><path d="M1 1l10 10M11 1L1 11" stroke="currentColor" stroke-width="1.2"/></svg></button></div>'
                . '<div class="project-filter__body">' . $options . '</div>'
                . '<div class="project-filter__foot">'
                . '<button type="button" class="project-filter__reset" data-filter-clear>' . e(t('filter_reset')) . '</button>'
                . '<button type="button" class="button button--primary" data-filter-done data-one="' . e(t('filter_show_one')) . '" data-many="' . e(t('filter_show_many')) . '">' . e(t('filter_all')) . '</button>'
                . '</div>'
                . '</div>'
                . '</div>'
                . '</div>';
        }
    }
    // data-pause / data-play: Beschriftung des Knopfs «Animation anhalten», den site.js links auf die Trennlinie setzt
    $html .= '<div class="collage" data-collage data-pause="' . e(t('anim_pause')) . '" data-play="' . e(t('anim_play')) . '" style="--cols:' . $cols . '">';
    foreach ($columns as $i => $col) {
        // --n = Höhe der Spalte in Kacheln (Querformat 4:3)
        $html .= '<div class="collage__col" style="--i:' . $i . ';--n:' . $rows . '"><div class="collage__track">' . $col . '</div></div>';
    }
    return $html . '</div>';
}

/**
 * Tools: Logo (einfarbig in der Textfarbe, per CSS-Maske) und Name darunter.
 * Name = eingetragener Name, sonst der Alt-Text des Bildes. Im Admin abschaltbar («Namen unter den Logos anzeigen»).
 * Als laufendes Band (wie das Projekt-Karussell) oder als Raster. Logos werden nie zugeschnitten.
 */
function render_tools(array $d): string
{
    $tiles = [];
    foreach ($d['items'] ?? [] as $item) {
        $image = media_get((int) ($item['media_id'] ?? 0), 'image');
        if (!$image) {
            continue;
        }
        $name = plain_text(tr($item['caption'] ?? []));
        if ($name === '') {
            $name = plain_text(tr($image['alt']));
        }
        $logo = '<span class="tool__logo" style="--logo:url(\'' . e(media_src($image, 800)) . '\')" role="img" aria-label="' . e($name) . '"></span>';
        $label = $name !== '' && ($d['show_names'] ?? true) ? '<span class="tool__name">' . e($name) . '</span>' : '';
        $tiles[] = ($item['url'] ?? '') !== ''
            ? '<a class="tool" href="' . e($item['url']) . '" target="_blank" rel="noopener noreferrer">' . $logo . $label . '</a>'
            : '<div class="tool">' . $logo . $label . '</div>';
    }
    if (!$tiles) {
        return '';
    }
    $html = '';
    $heading = inline_html(tr($d['heading'] ?? []));
    if ($heading !== '') {
        $html .= heading_html($heading, (string) ($d['heading_size'] ?? 'l'));
    }
    $perRow = max(2, min(10, (int) ($d['per_row'] ?? 6)));
    if (($d['display'] ?? 'carousel') === 'carousel' && count($tiles) > 1) {
        $slides = implode('', array_map(fn ($t) => '<div class="slider__slide">' . $t . '</div>', $tiles));
        return $html . slider_markup($slides, count($tiles), t('tools'), ' slider--multi slider--projects slider--tools', ' data-slider-loop style="--per-row:' . $perRow . '"');
    }
    return $html . '<div class="tools-grid" style="--per-row:' . $perRow . '">' . implode('', $tiles) . '</div>';
}

/** Adresse der ersten veröffentlichten Seite mit einem Kontaktformular (mit Formspree-Adresse), sonst leer */
function contact_page_url(): string
{
    static $url = null;
    if ($url === null) {
        $url = '';
        foreach (entries('page') as $page) {
            foreach ($page['blocks'] as $b) {
                if (($b['type'] ?? '') === 'contact' && !empty($b['data']['endpoint'])) {
                    $url = entry_url($page);
                    break 2;
                }
            }
        }
    }
    return $url;
}

/**
 * Kontaktformular: schickt Name, E-Mail und Nachricht an Formspree. Mit JavaScript ohne Seitenwechsel
 * (site.js, Meldung «Danke» direkt im Formular), ohne JavaScript normal per Formular.
 * Spam-Schutz: unsichtbares Feld «_gotcha», das nur Spam-Programme ausfüllen.
 */
function render_contact(array $d): string
{
    $endpoint = (string) ($d['endpoint'] ?? '');
    if ($endpoint === '') {
        return '';
    }
    $html = '';
    $heading = inline_html(tr($d['heading'] ?? []));
    if ($heading !== '') {
        $html .= heading_html($heading, (string) ($d['heading_size'] ?? 'l'));
    }
    $text = inline_html(tr($d['text'] ?? []), true);
    if ($text !== '') {
        $html .= '<p class="contact__intro">' . $text . '</p>';
    }
    $button = tr($d['button_label'] ?? []) ?: t('contact_send');
    $field = fn (string $name, string $label, string $input) => '<label class="contact__field"><span>' . e($label) . '</span>' . $input . '</label>';
    return $html . '<form class="contact" action="' . e($endpoint) . '" method="POST" data-contact'
        . ' data-sending="' . e(t('contact_sending')) . '" data-thanks="' . e(t('contact_thanks')) . '" data-error="' . e(t('contact_error')) . '">'
        // Beispieltexte (placeholder) zeigen, was in die Felder gehört; sie verschwinden beim Tippen
        . $field('name', t('contact_name'), '<input type="text" name="name" required maxlength="100" autocomplete="name" placeholder="' . e(t('contact_name_ph')) . '">')
        . $field('email', t('contact_email'), '<input type="email" name="email" required maxlength="200" autocomplete="email" placeholder="' . e(t('contact_email_ph')) . '">')
        . $field('message', t('contact_message'), '<textarea name="message" required rows="4" maxlength="5000" placeholder="' . e(t('contact_message_ph')) . '"></textarea>')
        . '<input type="text" name="_gotcha" class="contact__trap" tabindex="-1" autocomplete="off" aria-hidden="true">'
        . '<div class="contact__actions"><button type="submit" class="button button--primary">' . e($button) . '</button>'
        . '<p class="contact__status" role="status" aria-live="polite"></p></div>'
        . '</form>';
}

/** Rundes Bild im Testimonial mit gewähltem Ausschnitt (Mittelpunkt) oder ganz gezeigt (Logo) */
function testimonial_img(array $image, string $name, array $d): string
{
    $contain = ($d['photo_fit'] ?? 'cover') === 'contain';
    $html = img_tag($image, '160px', $name, 'testimonial__img' . ($contain ? ' testimonial__img--logo' : ''));
    $focus = preg_match('/^(100|\d{1,2})% (100|\d{1,2})%$/', (string) ($d['photo_focus'] ?? '')) ? $d['photo_focus'] : '50% 50%';
    return $contain ? $html : preg_replace('~^<img~', '<img style="object-position:' . e($focus) . '"', $html);
}

function render_testimonial(array $d): string
{
    $quote = inline_html(tr($d['quote'] ?? []));
    if ($quote === '') {
        return '';
    }
    $name = (string) ($d['name'] ?? '');
    $image = media_get((int) ($d['media_id'] ?? 0), 'image');
    $details = implode(', ', array_filter([tr($d['role'] ?? []), (string) ($d['company'] ?? '')], fn ($v) => $v !== ''));

    // Projekt nur verlinken, wenn es ein veröffentlichtes Projekt ist
    $project = entry_get((int) ($d['entry_id'] ?? 0));
    $projectLink = '';
    if ($project && $project['type'] === 'project' && $project['status'] === 'published' && !$project['deleted_at']) {
        $projectLink = '<a class="testimonial__project" href="' . e(entry_url($project)) . '">' . e(t('to_project')) . ' →</a>';
    }

    // Kasten mit feiner Linie, rundes Foto mittig auf der oberen Linie, darunter Zitat und Name (alles zentriert)
    return '<figure class="testimonial' . ($image ? ' testimonial--photo' : '') . '">'
        . ($image ? testimonial_img($image, $name, $d) : '')
        . '<blockquote class="testimonial__quote' . (field_style($d, 'quote_style') ?: ' t-lead') . '"><p>' . $quote . '</p></blockquote>'
        . ($name !== '' || $details !== '' || $projectLink !== '' ? '<figcaption class="testimonial__author t-caption">'
            . ($name !== '' ? '<span class="testimonial__name">' . e($name) . '</span>' : '')
            . ($details !== '' ? '<span class="testimonial__details">' . e($details) . '</span>' : '')
            . $projectLink
            . '</figcaption>' : '')
        . '</figure>';
}

/** Quelle eines Videos: gewählt, aber bei einem Link aus der Adresse erkannt (YouTube, Vimeo, MP4) */
function video_source(array $d): string
{
    $source = pick($d['source'] ?? '', ['upload', 'youtube', 'vimeo', 'link'], 'youtube');
    $url = (string) ($d['url'] ?? '');
    if ($source !== 'upload' && $url !== '') {
        if (preg_match('~youtu\.?be~i', $url)) {
            return 'youtube';
        }
        if (preg_match('~vimeo\.com~i', $url)) {
            return 'vimeo';
        }
        if (preg_match('~\.(mp4|webm|mov)(\?|$)~i', $url)) {
            return 'link';
        }
    }
    return $source;
}

/** Figma-Link (Design, Prototyp, Board) in die offizielle Einbettung umwandeln, sonst leer */
function figma_embed_url(string $url): string
{
    if (!preg_match('~^https://(www\.)?figma\.com/(file|design|proto|board|slides)/[A-Za-z0-9]+~', $url)) {
        return '';
    }
    return 'https://www.figma.com/embed?embed_host=share&url=' . rawurlencode($url);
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
        // Format: gewählt, sonst automatisch (YouTube-Shorts hoch 9:16, alles andere quer 16:9)
        $ratio = ($d['ratio'] ?? 'auto') !== 'auto' ? (string) $d['ratio'] : (str_contains((string) ($d['url'] ?? ''), '/shorts/') ? '9/16' : '16/9');
        $tall = in_array($ratio, ['9/16', '4/5', '1/1'], true) ? ' embed--tall' : '';
        return '<figure class="media"><div class="embed' . $tall . '" style="--embed-ratio:' . e($ratio) . '">'
            // referrerpolicy: YouTube braucht die Adresse der Website (nur die Domain, keine Unterseite), sonst «Fehler 153».
            // Im Admin (Vorschau) wird sonst gar keine Adresse mitgeschickt.
            . '<iframe src="' . e($embed) . '" title="Video" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>'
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
    $video = '<video src="' . e($src) . '"' . $attrs . '></video>';
    if (!empty($d['loop'])) {
        // Loop startet ohne Ton (Browser erlauben automatisches Abspielen nur so). Knopf unten rechts schaltet
        // den Ton ein und aus (site.js). Ohne JavaScript bleibt er versteckt.
        $video = '<div class="video-sound">' . $video
            . '<button type="button" class="video-sound__btn" data-video-sound hidden aria-pressed="false"'
            . ' data-on="' . e(t('sound_on')) . '" data-off="' . e(t('sound_off')) . '" aria-label="' . e(t('sound_on')) . '">'
            . '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h4l5-4v14l-5-4H4z" fill="currentColor"/>'
            . '<path class="video-sound__off" d="M16 9l5 6M21 9l-5 6" fill="none" stroke="currentColor" stroke-width="1.6"/>'
            . '<path class="video-sound__on" d="M16 8.5a5 5 0 0 1 0 7M18.5 6a8.5 8.5 0 0 1 0 12" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>'
            . '</button></div>';
    }
    return '<figure class="media">' . $video . figcaption($d) . '</figure>';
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
            return plain_text(tr($block['data']['text'] ?? []));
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
