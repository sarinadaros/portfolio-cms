<?php
declare(strict_types=1);

/** Text sicher für HTML ausgeben */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/** Pfad, unter dem die Website läuft ('' = direkt auf der Domain) */
function base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = $GLOBALS['config']['base_path'] ?? null;
    if ($configured !== null) {
        return $base = rtrim((string) $configured, '/');
    }
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(PUBLIC_ROOT) ?: PUBLIC_ROOT;
    $base = '';
    if ($doc !== '' && str_starts_with($root, $doc)) {
        $base = str_replace('\\', '/', substr($root, strlen($doc)));
    }
    return $base = rtrim($base, '/');
}

function url(string $path = ''): string
{
    return base() . '/' . ltrim($path, '/');
}

/** Datei aus /assets mit Versionsnummer (damit der Browser Änderungen sofort lädt) */
function asset(string $path): string
{
    $file = PUBLIC_ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return url($path) . '?v=' . $v;
}

/** Volle Adresse mit Domain (für Teilen, Sitemap, Suchmaschinen) */
function absolute_url(string $path = ''): string
{
    $site = rtrim((string) setting('site_url'), '/');
    if ($site === '') {
        $scheme = is_https() ? 'https' : 'http';
        $site = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base();
    }
    return $site . '/' . ltrim($path, '/');
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n']);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 80) : 'eintrag';
}

function json_decode_array(?string $json): array
{
    if ($json === null || $json === '') {
        return [];
    }
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function to_json(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
}

/* ---------- Sprachen ---------- */

function set_lang(string $lang): void
{
    $GLOBALS['lang'] = $lang === 'en' && en_enabled() ? 'en' : 'de';
}

function lang(): string
{
    return $GLOBALS['lang'] ?? 'de';
}

function en_enabled(): bool
{
    return (bool) setting('english_enabled');
}

/** Pfad mit Sprachpräfix (/en/...) */
function lurl(string $path = '', ?string $lang = null): string
{
    $lang ??= lang();
    $path = ltrim($path, '/');
    if ($lang === 'en') {
        return url('en/' . $path);
    }
    return url($path);
}

/**
 * Übersetzbaren Wert lesen: {"de": "...", "en": "..."}.
 * Fehlt Englisch, wird Deutsch angezeigt.
 */
function tr(mixed $value, ?string $lang = null): string
{
    $lang ??= lang();
    if (is_string($value)) {
        return $value;
    }
    if (!is_array($value)) {
        return '';
    }
    $text = trim((string) ($value[$lang] ?? ''));
    if ($text === '' || $lang === 'de' || !en_enabled()) {
        $text = (string) ($value['de'] ?? '');
    }
    return $text;
}

/** Feste Texte der Website (Buttons usw.) */
function t(string $key): string
{
    static $strings = [
        'all' => ['de' => 'Alle', 'en' => 'All'],
        'next_project' => ['de' => 'Nächstes Projekt', 'en' => 'Next project'],
        'back_projects' => ['de' => 'Alle Projekte', 'en' => 'All projects'],
        'menu' => ['de' => 'Menü', 'en' => 'Menu'],
        'close' => ['de' => 'Schliessen', 'en' => 'Close'],
        'prev' => ['de' => 'Zurück', 'en' => 'Previous'],
        'next' => ['de' => 'Weiter', 'en' => 'Next'],
        'not_found' => ['de' => 'Seite nicht gefunden', 'en' => 'Page not found'],
        'not_found_text' => ['de' => 'Diese Seite gibt es nicht (mehr).', 'en' => 'This page does not exist.'],
        'to_home' => ['de' => 'Zur Startseite', 'en' => 'Back to home'],
        'year' => ['de' => 'Jahr', 'en' => 'Year'],
        'client' => ['de' => 'Kunde', 'en' => 'Client'],
        'role' => ['de' => 'Rolle', 'en' => 'Role'],
        'categories' => ['de' => 'Kategorie', 'en' => 'Category'],
        'no_projects' => ['de' => 'Noch keine Projekte.', 'en' => 'No projects yet.'],
        'play_video' => ['de' => 'Video abspielen', 'en' => 'Play video'],
        'skip' => ['de' => 'Zum Inhalt springen', 'en' => 'Skip to content'],
    ];
    return $strings[$key][lang()] ?? $strings[$key]['de'] ?? $key;
}
