<?php
declare(strict_types=1);

/*
 * Baukasten: Jeder Block ist {id, type, data}.
 * normalize_blocks() prüft, was aus dem Editor kommt.
 * render_blocks() erzeugt das HTML für die Website.
 *
 * Neuen Block hinzufügen:
 *   1. hier in block_types() eintragen
 *   2. in normalize_block() die Felder prüfen
 *   3. in render_block() das HTML ausgeben
 *   4. in admin/assets/editor.js das Formular ergänzen
 */

function block_types(): array
{
    return ['heading', 'text', 'columns', 'image', 'image_text', 'video', 'gallery', 'quote', 'spacer', 'projects'];
}

function pick(mixed $value, array $allowed, string $default): string
{
    $value = (string) $value;
    return in_array($value, $allowed, true) ? $value : $default;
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
        $id = preg_replace('/[^a-z0-9]/i', '', (string) ($block['id'] ?? '')) ?: bin2hex(random_bytes(4));
        $out[] = ['id' => substr($id, 0, 16), 'type' => $block['type'], 'data' => normalize_block($block['type'], (array) ($block['data'] ?? []))];
    }
    return $out;
}

function normalize_block(string $type, array $d): array
{
    switch ($type) {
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
            $cols = array_slice(array_values((array) ($d['cols'] ?? [])), 0, 3);
            while (count($cols) < 2) {
                $cols[] = ['de' => '', 'en' => ''];
            }
            return ['cols' => array_map(fn ($c) => clean_tr($c, true), $cols)];
        case 'image':
            return [
                'media_id' => (int) ($d['media_id'] ?? 0),
                'width' => pick($d['width'] ?? '', ['normal', 'wide', 'full'], 'wide'),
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
                'width' => pick($d['width'] ?? '', ['normal', 'wide', 'full'], 'wide'),
                'loop' => !empty($d['loop']),
                'caption' => clean_tr($d['caption'] ?? ''),
            ];
        case 'gallery':
            $items = [];
            foreach ((array) ($d['items'] ?? []) as $item) {
                $mid = (int) ($item['media_id'] ?? 0);
                if ($mid > 0) {
                    $items[] = ['media_id' => $mid, 'caption' => clean_tr($item['caption'] ?? '')];
                }
            }
            return [
                'items' => $items,
                'columns' => max(2, min(4, (int) ($d['columns'] ?? 3))),
                'crop' => !empty($d['crop']),
            ];
        case 'quote':
            return ['text' => clean_tr($d['text'] ?? ''), 'author' => clean_tr($d['author'] ?? '')];
        case 'spacer':
            return ['size' => pick($d['size'] ?? '', ['s', 'm', 'l'], 'm')];
        case 'projects':
            return [
                'filter' => !empty($d['filter']),
                'category' => (int) ($d['category'] ?? 0),
                'limit' => max(0, (int) ($d['limit'] ?? 0)),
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

function render_block(array $block): string
{
    $d = $block['data'] ?? [];
    $type = $block['type'] ?? '';
    $inner = '';
    $width = 'normal';

    switch ($type) {
        case 'heading':
            $text = tr($d['text'] ?? []);
            if ($text === '') {
                return '';
            }
            $tag = !empty($GLOBALS['need_h1']) ? 'h1' : 'h2';
            $GLOBALS['need_h1'] = false;
            $inner = '<' . $tag . ' class="heading heading--' . e($d['size'] ?? 'l') . ' align-' . e($d['align'] ?? 'left') . '">' . nl2br(e($text)) . '</' . $tag . '>';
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
            $cols = array_filter(array_map(fn ($c) => tr($c), $d['cols'] ?? []), fn ($c) => $c !== '');
            if (!$cols) {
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
            $m = media_get((int) ($d['media_id'] ?? 0));
            if (!$m || $m['kind'] !== 'image') {
                return '';
            }
            $width = $d['width'] ?? 'wide';
            $sizes = $width === 'full' ? '100vw' : '(max-width: 1400px) 100vw, 1400px';
            $caption = tr($d['caption'] ?? []);
            $inner = '<figure class="media">' . img_tag($m, $sizes)
                . ($caption !== '' ? '<figcaption>' . e($caption) . '</figcaption>' : '') . '</figure>';
            break;

        case 'image_text':
            $m = media_get((int) ($d['media_id'] ?? 0));
            $html = tr($d['html'] ?? []);
            if (!$m && $html === '') {
                return '';
            }
            $inner = '<div class="image-text image-text--' . e($d['side'] ?? 'left') . '">'
                . '<figure class="media">' . img_tag($m, '(max-width: 800px) 100vw, 50vw') . '</figure>'
                . '<div class="prose">' . $html . '</div></div>';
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
            $items = $d['items'] ?? [];
            if (!$items) {
                return '';
            }
            $group = 'g' . e($block['id'] ?? bin2hex(random_bytes(3)));
            $cols = (int) ($d['columns'] ?? 3);
            $inner = '<div class="gallery gallery--' . $cols . (!empty($d['crop']) ? ' gallery--crop' : '') . '">';
            foreach ($items as $item) {
                $m = media_get((int) $item['media_id']);
                if (!$m || $m['kind'] !== 'image') {
                    continue;
                }
                $caption = tr($item['caption'] ?? []);
                $inner .= '<a class="gallery__item" href="' . e(media_src($m, 2400)) . '" data-lightbox="' . $group . '"'
                    . ' data-caption="' . e($caption) . '" data-alt="' . e(tr($m['alt'])) . '">'
                    . img_tag($m, '(max-width: 700px) 50vw, ' . round(100 / $cols) . 'vw')
                    . '</a>';
            }
            $inner .= '</div>';
            $width = 'wide';
            break;

        case 'quote':
            $text = tr($d['text'] ?? []);
            if ($text === '') {
                return '';
            }
            $author = tr($d['author'] ?? []);
            $inner = '<blockquote class="quote"><p>' . nl2br(e($text)) . '</p>'
                . ($author !== '' ? '<cite>' . e($author) . '</cite>' : '') . '</blockquote>';
            break;

        case 'spacer':
            return '<div class="spacer spacer--' . e($d['size'] ?? 'm') . '" aria-hidden="true"></div>';

        case 'projects':
            $inner = render_project_grid($d);
            $width = 'wide';
            break;

        default:
            return '';
    }

    return '<section class="block block--' . e($type) . ' w-' . e($width) . '" data-reveal>' . $inner . '</section>';
}

/** YouTube-/Vimeo-Adresse in eine Einbettung umwandeln */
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

function render_video(array $d): string
{
    $caption = tr($d['caption'] ?? []);
    $cap = $caption !== '' ? '<figcaption>' . e($caption) . '</figcaption>' : '';
    $source = $d['source'] ?? 'youtube';

    if ($source === 'youtube' || $source === 'vimeo') {
        $embed = video_embed_url($source, (string) ($d['url'] ?? ''));
        if ($embed === '') {
            return '';
        }
        return '<figure class="media"><div class="embed"><iframe src="' . e($embed) . '" title="Video" loading="lazy"'
            . ' allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></div>' . $cap . '</figure>';
    }

    $src = '';
    if ($source === 'upload') {
        $m = media_get((int) ($d['media_id'] ?? 0));
        $src = $m && $m['kind'] === 'video' ? $m['url'] : '';
    } elseif (preg_match('~^https?://~i', (string) ($d['url'] ?? ''))) {
        $src = (string) $d['url'];
    }
    if ($src === '') {
        return '';
    }
    $poster = media_get((int) ($d['poster_id'] ?? 0));
    $attrs = !empty($d['loop'])
        ? ' autoplay muted loop playsinline'
        : ' controls playsinline preload="metadata"';
    return '<figure class="media"><video src="' . e($src) . '"' . $attrs
        . ($poster ? ' poster="' . e(media_src($poster, 1600)) . '"' : '') . '></video>' . $cap . '</figure>';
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
        $used = [];
        foreach ($projects as $p) {
            foreach ($map[$p['id']] ?? [] as $cid) {
                $used[$cid] = true;
            }
        }
        $cats = array_filter(categories_all(), fn ($c) => isset($used[$c['id']]));
        if (count($cats) > 0) {
            $html .= '<div class="filter" role="group" aria-label="' . e(t('categories')) . '">'
                . '<button type="button" class="filter__btn is-active" data-filter="">' . e(t('all')) . '</button>';
            foreach ($cats as $cat) {
                $html .= '<button type="button" class="filter__btn" data-filter="' . e($cat['slug']) . '">' . e(tr($cat['name'])) . '</button>';
            }
            $html .= '</div>';
        }
    }

    $cols = (int) setting('grid_columns', 2);
    $html .= '<div class="project-grid" data-project-grid>';
    foreach ($projects as $p) {
        $cats = entry_categories($p['id']);
        $slugs = implode(' ', array_map(fn ($c) => $c['slug'], $cats));
        $names = implode(', ', array_map(fn ($c) => tr($c['name']), $cats));
        $cover = entry_cover($p);
        $year = trim((string) ($p['meta']['year'] ?? ''));
        $html .= '<a class="card" href="' . e(entry_url($p)) . '" data-cats="' . e($slugs) . '">'
            . '<div class="card__media">' . ($cover ? img_tag($cover, '(max-width: 700px) 100vw, ' . round(100 / max(1, $cols)) . 'vw', entry_title($p)) : '') . '</div>'
            . '<div class="card__text"><h3 class="card__title">' . e(entry_title($p)) . '</h3>'
            . '<p class="card__meta">' . e($names) . ($names !== '' && $year !== '' ? ' · ' : '') . e($year) . '</p></div>'
            . '</a>';
    }
    return $html . '</div>';
}

/** Namen der Blöcke im Admin */
function block_label(string $type): string
{
    return [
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
    ][$type] ?? $type;
}

/** Alle Mediathek-IDs, die in Blöcken vorkommen */
function blocks_media_ids(array $blocks): array
{
    $ids = [];
    foreach ($blocks as $b) {
        $d = $b['data'] ?? [];
        foreach (['media_id', 'poster_id'] as $k) {
            if (!empty($d[$k])) {
                $ids[] = (int) $d[$k];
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
