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

/** Veröffentlichte Seiten mit Häkchen «Im Menü» (ohne Startseite) */
function menu_pages(): array
{
    return array_values(array_filter(entries('page'), fn ($p) => $p['in_menu'] && $p['slug'] !== 'home'));
}

/** Veröffentlichte Seiten mit Häkchen «Im Footer» */
function footer_pages(): array
{
    return array_values(array_filter(entries('page'), fn ($p) => $p['in_footer']));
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

/** Titelbild eines Projekts: gewähltes Titelbild, sonst das erste Bild aus den Blöcken */
function entry_cover(array $entry): ?array
{
    $cover = media_get($entry['cover_id']);
    if ($cover) {
        return $cover;
    }
    foreach ($entry['blocks'] as $block) {
        if (!in_array($block['type'] ?? '', ['image', 'image_text', 'gallery', 'hero'], true)) {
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
