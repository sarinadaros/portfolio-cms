<?php
declare(strict_types=1);

/*
 * Seiten und Projekte (Tabelle «entries») und Kategorien lesen.
 * Gespeichert wird in public/admin/edit.php.
 */

/** Datenbankzeile in ein praktisches Array umwandeln */
function entry_prepare(array $row): array
{
    $row['id'] = (int) $row['id'];
    foreach (['title', 'intro', 'seo', 'meta'] as $key) {
        $row[$key] = json_decode_array($row[$key]);
    }
    $row['blocks'] = json_decode_array($row['blocks']);
    $row['cover_id'] = (int) ($row['cover_id'] ?? 0);
    foreach (['show_title', 'in_menu', 'in_footer', 'position'] as $key) {
        $row[$key] = (int) $row[$key];
    }
    return $row;
}

/** Ein Eintrag nach ID (auch Entwürfe und Papierkorb) */
function entry_get(int $id): ?array
{
    $row = q('SELECT * FROM entries WHERE id = ?', [$id])->fetch();
    return $row ? entry_prepare($row) : null;
}

/** Ein Eintrag nach Adresse. Entwürfe nur mit $drafts = true (für angemeldete Admins). */
function entry_by_slug(string $type, string $slug, bool $drafts = false): ?array
{
    $sql = 'SELECT * FROM entries WHERE type = ? AND slug = ? AND deleted_at IS NULL';
    if (!$drafts) {
        $sql .= " AND status = 'published'";
    }
    $row = q($sql, [$type, $slug])->fetch();
    return $row ? entry_prepare($row) : null;
}

/** Alle Einträge einer Art, sortiert nach Position (ohne Papierkorb) */
function entries(string $type, bool $publishedOnly = true): array
{
    $sql = 'SELECT * FROM entries WHERE type = ? AND deleted_at IS NULL';
    if ($publishedOnly) {
        $sql .= " AND status = 'published'";
    }
    $sql .= ' ORDER BY position, id';
    return array_map('entry_prepare', q($sql, [$type])->fetchAll());
}

/** Nächstes veröffentlichtes Projekt in der Reihenfolge der Übersicht; nach dem letzten wieder das erste.
    null, wenn es kein anderes Projekt gibt. */
function next_project(array $entry): ?array
{
    $projects = entries('project');
    if (count($projects) < 2) {
        return null;
    }
    foreach ($projects as $i => $p) {
        if ($p['id'] === $entry['id']) {
            return $projects[($i + 1) % count($projects)];
        }
    }
    return $projects[0]; // z. B. Vorschau eines Entwurfs
}

/** Adresse auf der Website: /projekt/kuerzel, /kuerzel oder / für die Startseite */
function entry_url(array $entry, ?string $lang = null): string
{
    if ($entry['type'] === 'project') {
        return lurl('projekt/' . $entry['slug'], $lang);
    }
    return $entry['slug'] === 'home' ? lurl('', $lang) : lurl($entry['slug'], $lang);
}

function entry_title(array $entry): string
{
    $title = tr($entry['title']);
    return $title !== '' ? $title : '(ohne Titel)';
}

/* ---------- Header (Menü) ---------- */

/**
 * Menüpunkt prüfen. Ziel ist ein Eintrag (Seite/Projekt) oder ein externer Link:
 * ['target' => 'entry', 'entry_id' => 5, 'label' => {de, en}, 'url' => '', 'new_tab' => false]
 */
function normalize_menu_item(array $in): ?array
{
    $item = [
        'target' => ($in['target'] ?? '') === 'url' ? 'url' : 'entry',
        'entry_id' => (int) ($in['entry_id'] ?? 0),
        'url' => clean_url($in['url'] ?? ''),
        'label' => clean_tr($in['label'] ?? ''),
        'new_tab' => !empty($in['new_tab']),
        'button' => !empty($in['button']), // im Header als Button statt als normaler Link
    ];
    if ($item['target'] === 'url') {
        $item['entry_id'] = 0;
        return $item['url'] !== '' ? $item : null;
    }
    $item['url'] = '';
    $item['new_tab'] = false;
    return entry_get($item['entry_id']) ? $item : null;
}

/** Menüpunkte aus dem Formular der Seite «Header». Ziel kommt als «entry:5» oder «url». */
function menu_items_from_form(array $rows): array
{
    $items = [];
    foreach ($rows as $in) {
        $in = (array) $in;
        $target = (string) ($in['target'] ?? '');
        if ($target === 'url') {
            $in['target'] = 'url';
        } elseif (preg_match('/^entry:(\d+)$/', $target, $m)) {
            $in['target'] = 'entry';
            $in['entry_id'] = (int) $m[1];
        } else {
            continue;
        }
        $item = normalize_menu_item($in);
        if ($item) {
            $items[] = $item;
        }
        if (count($items) >= 20) {
            break;
        }
    }
    return $items;
}

/** Footer-Blöcke aus dem Formular der Seite «Footer»: nur erlaubte Block-Typen */
function footer_blocks_from_form(string $json): ?array
{
    $blocks = blocks_from_form($json);
    if ($blocks === null) {
        return null; // Block-Liste fehlt oder ist kaputt
    }
    return array_values(array_filter($blocks, fn ($b) => in_array($b['type'], footer_block_types(), true)));
}

/** Alle Menüpunkte (für den Admin), in der gespeicherten Reihenfolge */
function menu_items(): array
{
    $saved = setting('menu_items');
    if (!is_array($saved)) {
        // Noch nie gespeichert: Seiten mit dem früheren Häkchen «Im Hauptmenü» übernehmen
        $saved = [];
        foreach (entries('page', false) as $page) {
            if ($page['in_menu'] && $page['slug'] !== 'home') {
                $saved[] = ['target' => 'entry', 'entry_id' => $page['id']];
            }
        }
    }
    $items = [];
    foreach (array_slice($saved, 0, 20) as $in) {
        $item = normalize_menu_item((array) $in);
        if ($item) {
            $items[] = $item;
        }
    }
    return $items;
}

/**
 * Menü für die Website: [href, label, entry_id, slug, new_tab].
 * Entwürfe und Gelöschtes fallen weg, damit es keine kaputten Links gibt.
 */
function menu_links(): array
{
    $links = [];
    foreach (menu_items() as $item) {
        $label = tr($item['label']);
        if ($item['target'] === 'url') {
            $links[] = [
                'href' => $item['url'], 'label' => $label !== '' ? $label : $item['url'],
                'entry_id' => 0, 'slug' => '', 'new_tab' => $item['new_tab'], 'button' => $item['button'],
            ];
            continue;
        }
        $entry = entry_get($item['entry_id']);
        if (!$entry || $entry['status'] !== 'published' || $entry['deleted_at']) {
            continue;
        }
        $links[] = [
            'href' => entry_url($entry), 'label' => $label !== '' ? $label : entry_title($entry),
            'entry_id' => $entry['id'], 'slug' => $entry['type'] === 'page' ? $entry['slug'] : '', 'new_tab' => false,
            'button' => $item['button'],
        ];
    }
    return $links;
}

/* ---------- Footer ---------- */

/** Blöcke des Footers (gelten für alle Seiten), nur erlaubte Block-Typen */
function footer_blocks(): array
{
    $saved = setting('footer_blocks');
    $blocks = is_array($saved) ? $saved : footer_default_blocks();
    $blocks = array_filter(normalize_blocks($blocks), fn ($b) => in_array($b['type'], footer_block_types(), true));
    return array_values($blocks);
}

/** Startfassung des Footers aus den früheren Einstellungen: Kontakt-E-Mail, Social-Links, Seiten «Im Footer», Copyright */
function footer_default_blocks(): array
{
    $links = [];
    if (setting('contact_email')) {
        $links[] = ['label' => ['de' => setting('contact_email')], 'url' => 'mailto:' . setting('contact_email')];
    }
    foreach ((array) setting('socials', []) as $social) {
        $links[] = ['label' => ['de' => $social['label'] ?? ''], 'url' => $social['url'] ?? '', 'new_tab' => true];
    }
    foreach (entries('page', false) as $page) {
        if ($page['in_footer']) {
            $links[] = ['label' => $page['title'], 'url' => entry_url($page, 'de')];
        }
    }
    $blocks = [];
    if ($links) {
        $blocks[] = ['type' => 'links', 'data' => ['items' => $links]];
    }
    $blocks[] = ['type' => 'copyright', 'data' => ['name' => ['de' => setting('site_title')]]];
    return $blocks;
}

/** Einträge im Papierkorb, zuletzt gelöschte zuerst */
function trashed_entries(): array
{
    return array_map('entry_prepare', q('SELECT * FROM entries WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll());
}

/* ---------- Kategorien ---------- */

/** Alle Kategorien, alphabetisch: [id => Kategorie] */
function categories_all(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q('SELECT * FROM categories')->fetchAll() as $row) {
            $row['id'] = (int) $row['id'];
            $row['name'] = json_decode_array($row['name']);
            $cache[$row['id']] = $row;
        }
        uasort($cache, fn ($a, $b) => strcasecmp(tr($a['name'], 'de'), tr($b['name'], 'de')));
    }
    return $cache;
}

/** Kategorie-IDs pro Eintrag: [entry_id => [cat_id, ...]] */
function entry_category_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (q('SELECT entry_id, category_id FROM entry_categories')->fetchAll() as $row) {
            $map[(int) $row['entry_id']][] = (int) $row['category_id'];
        }
    }
    return $map;
}

/** Kategorien eines Eintrags (alphabetisch) */
function entry_categories(int $entryId): array
{
    $all = categories_all();
    $ids = entry_category_map()[$entryId] ?? [];
    $out = [];
    foreach ($all as $id => $cat) {
        if (in_array($id, $ids, true)) {
            $out[] = $cat;
        }
    }
    return $out;
}

/**
 * Projektinfos und Textstile aus dem Editor prüfen: Jahr, Kunde,
 * Textstil für den Titel (Standard H1) und für die Projektinfos (Standard Caption).
 */
function normalize_meta(array $in): array
{
    $styles = array_keys(type_styles());
    return [
        'year' => mb_substr(trim(strip_tags((string) ($in['year'] ?? ''))), 0, 20),
        'client' => clean_tr($in['client'] ?? []),
        'title_style' => pick($in['title_style'] ?? '', $styles, 'h1'),
        'info_style' => pick($in['info_style'] ?? '', $styles, 'caption'),
        // Projektinfos auf der Website zeigen (Standard: ja, auch bei älteren Projekten ohne diesen Wert)
        'show_info' => (string) ($in['show_info'] ?? '1') !== '0',
        // Bildmittelpunkt des Titelbilds beim Zuschneiden, z. B. «50% 30%» (x y)
        'cover_focus' => preg_match('/^(100|\d{1,2})% (100|\d{1,2})%$/', (string) ($in['cover_focus'] ?? '')) ? (string) $in['cover_focus'] : '50% 50%',
        // Eigenes Vorschaubild für Projektliste, Karussell und Spaltenwechsel (leer = Titelbild), mit eigenem Mittelpunkt
        'thumb_id' => max(0, (int) ($in['thumb_id'] ?? 0)),
        'thumb_focus' => preg_match('/^(100|\d{1,2})% (100|\d{1,2})%$/', (string) ($in['thumb_focus'] ?? '')) ? (string) $in['thumb_focus'] : '50% 50%',
    ];
}

/** CSS-Klasse für einen gewählten Textstil, leer beim Standard (z. B. h1 beim Titel) */
function style_class(array $entry, string $key, string $default): string
{
    $style = (string) ($entry['meta'][$key] ?? $default);
    return $style !== $default && isset(type_styles()[$style]) ? ' t-' . $style : '';
}

/* ---------- SEO ---------- */

/** SEO-Felder aus dem Editor prüfen: Titel, Beschreibung, Teilen-Bild, «nicht bei Google» */
function normalize_seo(array $in): array
{
    return [
        'title' => clean_tr($in['title'] ?? []),
        'description' => clean_tr($in['description'] ?? []),
        'image_id' => max(0, (int) ($in['image_id'] ?? 0)),
        'noindex' => !empty($in['noindex']),
    ];
}

/** Titel im Browser-Tab und bei Google: eigener SEO-Titel, sonst «Seite – Name der Website» */
function entry_page_title(array $entry): string
{
    $seoTitle = tr($entry['seo']['title'] ?? []);
    if ($seoTitle !== '') {
        return $seoTitle;
    }
    $siteTitle = (string) setting('site_title');
    if ($entry['type'] === 'page' && $entry['slug'] === 'home') {
        $tagline = tr(setting('tagline'));
        return $tagline !== '' ? $siteTitle . ' – ' . $tagline : $siteTitle;
    }
    return entry_title($entry) . ' – ' . $siteTitle;
}

/** Beschreibung bei Google: eigene, sonst die Einleitung, sonst die allgemeine aus den Einstellungen */
function entry_description(array $entry): string
{
    return tr($entry['seo']['description'] ?? [])
        ?: (blocks_intro_text($entry['blocks']) ?: tr(setting('meta_description')));
}

/** Bild beim Teilen: eigenes Teilen-Bild, sonst Titelbild, sonst das allgemeine aus den Einstellungen */
function entry_share_image(?array $entry): ?array
{
    if ($entry) {
        $image = media_get((int) ($entry['seo']['image_id'] ?? 0), 'image') ?? entry_cover($entry);
        if ($image) {
            return $image;
        }
    }
    return media_get((int) setting('share_image_id'), 'image');
}

/** Soll Google die Seite auslassen? (Testphase, Entwurf oder Häkchen «Nicht bei Google») */
function entry_noindex(?array $entry): bool
{
    return setting('noindex') || ($entry && ($entry['status'] !== 'published' || !empty($entry['seo']['noindex'])));
}

/**
 * Strukturierte Daten für Google (JSON-LD, schema.org): die Website, du als Person
 * (Angaben aus «Profil») und bei Projekten das Projekt als kreatives Werk.
 */
function structured_data(?array $entry): array
{
    $home = absolute_url('');
    $profile = (array) setting('profile', []);
    $name = trim((string) ($profile['name'] ?? '')) ?: (string) setting('site_title');

    $person = ['@type' => 'Person', '@id' => $home . '#person', 'name' => $name, 'url' => $home];
    if (trim((string) ($profile['job_title'] ?? '')) !== '') {
        $person['jobTitle'] = $profile['job_title'];
    }
    if (trim((string) ($profile['location'] ?? '')) !== '') {
        $person['address'] = ['@type' => 'PostalAddress', 'addressLocality' => $profile['location']];
    }
    $profiles = array_values(array_filter(array_column((array) ($profile['links'] ?? []), 'url')));
    if ($profiles) {
        $person['sameAs'] = $profiles;
    }

    $graph = [
        ['@type' => 'WebSite', '@id' => $home . '#website', 'name' => (string) setting('site_title'), 'url' => $home, 'inLanguage' => 'de-CH'],
        $person,
    ];

    if ($entry && $entry['type'] === 'project') {
        $work = [
            '@type' => 'CreativeWork',
            'name' => entry_title($entry),
            'url' => full_url(entry_url($entry)),
            'creator' => ['@id' => $home . '#person'],
            'inLanguage' => 'de-CH',
        ];
        $description = entry_description($entry);
        if ($description !== '') {
            $work['description'] = $description;
        }
        $image = entry_share_image($entry);
        if ($image) {
            $work['image'] = full_url(media_src($image, 1600));
        }
        $year = trim((string) ($entry['meta']['year'] ?? ''));
        if (preg_match('/^\d{4}$/', $year)) {
            $work['dateCreated'] = $year;
        }
        $categories = array_map(fn ($c) => tr($c['name']), entry_categories($entry['id']));
        if ($categories) {
            $work['keywords'] = implode(', ', $categories);
        }
        $graph[] = $work;
    }

    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

/** Titelbild eines Projekts: gewähltes Titelbild, sonst das erste Bild aus den Blöcken */
/** Vorschaubild für Listen (Projektliste, Karussell, Spaltenwechsel): eigenes Vorschaubild, sonst das Titelbild */
function entry_thumb(array $entry): ?array
{
    return media_get((int) ($entry['meta']['thumb_id'] ?? 0), 'image') ?? entry_cover($entry);
}

/** Bildmittelpunkt des Vorschaubilds (eigener, wenn ein Vorschaubild gewählt ist, sonst der des Titelbilds) */
function entry_thumb_focus(array $entry): string
{
    $key = !empty($entry['meta']['thumb_id']) && media_get((int) $entry['meta']['thumb_id'], 'image') ? 'thumb_focus' : 'cover_focus';
    return (string) ($entry['meta'][$key] ?? '50% 50%');
}

function entry_cover(array $entry): ?array
{
    $cover = media_get($entry['cover_id']);
    if ($cover) {
        return $cover;
    }
    foreach ($entry['blocks'] as $block) {
        if (!in_array($block['type'] ?? '', ['hero', 'image', 'image_text', 'gallery'], true)) {
            continue;
        }
        $d = $block['data'] ?? [];
        $image = media_get((int) ($d['media_id'] ?? ($d['items'][0]['media_id'] ?? 0)), 'image');
        if ($image) {
            return $image;
        }
    }
    return null;
}

/** Eindeutige Adresse (slug) für einen Eintrag finden */
function unique_slug(string $type, string $slug, int $exceptId = 0): string
{
    $slug = slugify($slug);
    // Diese Adressen sind schon vergeben (Ordner oder feste Seiten)
    $reserved = ['admin', 'assets', 'uploads', 'data', 'inc', 'en', 'projekt', 'sitemap-xml', 'robots-txt'];
    if ($type === 'page' && in_array($slug, $reserved, true)) {
        $slug .= '-seite';
    }
    $try = $slug;
    $n = 2;
    while ((int) q('SELECT COUNT(*) FROM entries WHERE type = ? AND slug = ? AND id != ?', [$type, $try, $exceptId])->fetchColumn() > 0) {
        $try = $slug . '-' . $n++;
    }
    return $try;
}
