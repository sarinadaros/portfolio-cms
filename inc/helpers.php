<?php
declare(strict_types=1);

/*
 * Kleine Hilfsfunktionen, die überall gebraucht werden:
 * Ausgabe, Adressen, JSON, Sprachen und feste Texte der Website.
 */

/** Text sicher für HTML ausgeben (verhindert eingeschleusten Code) */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Wert nur nehmen, wenn er in der Liste erlaubter Werte steht, sonst $default */
function pick(mixed $value, array $allowed, string $default): string
{
    $value = (string) $value;
    return in_array($value, $allowed, true) ? $value : $default;
}

/** Läuft die Seite gerade über HTTPS? */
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
    // Automatisch: Abstand zwischen Webroot des Servers und unserem public/-Ordner
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(PUBLIC_ROOT) ?: PUBLIC_ROOT;
    $base = '';
    if ($doc !== '' && str_starts_with($root, $doc)) {
        $base = str_replace('\\', '/', substr($root, strlen($doc)));
    }
    return $base = rtrim($base, '/');
}

/** Adresse innerhalb der Website, z. B. url('admin/') → /admin/ */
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

/** Volle Adresse zu einem Pfad, der schon mit base() beginnt (z. B. aus entry_url() oder media_src()) */
function full_url(string $path): string
{
    return absolute_url(substr($path, strlen(base())));
}

/** Weiterleiten und abbrechen */
function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

/** Antwort für das Admin-JavaScript (JSON) und abbrechen */
function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Aktuelles Datum mit Uhrzeit, so wie es in der Datenbank steht */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Text in eine Adresse umwandeln, z. B. «Über mich» → «ueber-mich» */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = strtr($text, [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a',
        'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
    ]);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 80) : 'eintrag';
}

/** JSON aus der Datenbank lesen; bei Fehlern ein leeres Array */
function json_decode_array(?string $json): array
{
    if ($json === null || $json === '') {
        return [];
    }
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

/** Array als JSON für die Datenbank (Umlaute bleiben lesbar) */
function to_json(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
}

/* ---------- Sprachen ---------- */

/** Sprache der aktuellen Seite festlegen ('de' oder 'en') */
function set_lang(string $lang): void
{
    $GLOBALS['lang'] = $lang === 'en' && en_enabled() ? 'en' : 'de';
}

function lang(): string
{
    return $GLOBALS['lang'] ?? 'de';
}

/** Ist Englisch in den Einstellungen eingeschaltet? */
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
        'no_projects' => ['de' => 'Noch keine Projekte.', 'en' => 'No projects yet.'],
        'project_one' => ['de' => '%d Projekt', 'en' => '%d project'],
        'project_many' => ['de' => '%d Projekte', 'en' => '%d projects'],
        'filter_all' => ['de' => 'Alle anzeigen', 'en' => 'Show all'],
        'filter_show_one' => ['de' => '%d Projekt anzeigen', 'en' => 'Show %d project'],
        'filter_show_many' => ['de' => '%d Projekte anzeigen', 'en' => 'Show %d projects'],
        'filter_reset' => ['de' => 'Zurücksetzen', 'en' => 'Reset'],
        'filter_close' => ['de' => 'Filter schliessen', 'en' => 'Close filter'],
        'filter_label' => ['de' => 'Filter', 'en' => 'Filter'],
        'filter_cat' => ['de' => 'Kategorie', 'en' => 'Category'],
        'filter_client' => ['de' => 'Kunde', 'en' => 'Client'],
        'filter_year' => ['de' => 'Jahr', 'en' => 'Year'],
        'divider_next' => ['de' => 'Weiter zum nächsten Abschnitt', 'en' => 'Continue to next section'],
        'collage_cta' => ['de' => 'Dein Projekt?', 'en' => 'Your project?'],
        'next_project' => ['de' => 'Nächstes Projekt', 'en' => 'Next project'],
        'collage_cta_link' => ['de' => 'Schreib mir', 'en' => 'Get in touch'],
        'anim_pause' => ['de' => 'Animation anhalten', 'en' => 'Pause animation'],
        'anim_play' => ['de' => 'Animation abspielen', 'en' => 'Play animation'],
        'back_projects' => ['de' => 'Alle Projekte', 'en' => 'All projects'],
        'menu' => ['de' => 'Menü', 'en' => 'Menu'],
        'gallery' => ['de' => 'Bildergalerie', 'en' => 'Image gallery'],
        'videos' => ['de' => 'Videos', 'en' => 'Videos'],
        'projects' => ['de' => 'Projekte', 'en' => 'Projects'],
        'tools' => ['de' => 'Tools', 'en' => 'Tools'],
        'testimonials' => ['de' => 'Stimmen von Kundinnen und Kunden', 'en' => 'Testimonials'],
        'close' => ['de' => 'Schliessen', 'en' => 'Close'],
        'prev' => ['de' => 'Zurück', 'en' => 'Previous'],
        'next' => ['de' => 'Weiter', 'en' => 'Next'],
        'not_found' => ['de' => 'Seite nicht gefunden', 'en' => 'Page not found'],
        'not_found_text' => ['de' => 'Diese Seite gibt es nicht (mehr).', 'en' => 'This page does not exist.'],
        'to_home' => ['de' => 'Zur Startseite', 'en' => 'Back to home'],
        'year' => ['de' => 'Jahr', 'en' => 'Year'],
        'client' => ['de' => 'Kunde', 'en' => 'Client'],
        'categories' => ['de' => 'Kategorie', 'en' => 'Category'],
        'play_video' => ['de' => 'Video abspielen', 'en' => 'Play video'],
        'sound_on' => ['de' => 'Ton einschalten', 'en' => 'Turn sound on'],
        'sound_off' => ['de' => 'Ton ausschalten', 'en' => 'Turn sound off'],
        'to_project' => ['de' => 'Zum Projekt', 'en' => 'View project'],
        'contact' => ['de' => 'Kontakt', 'en' => 'Contact'],
        'contact_name' => ['de' => 'Name', 'en' => 'Name'],
        'contact_email' => ['de' => 'E-Mail', 'en' => 'Email'],
        'contact_message' => ['de' => 'Nachricht', 'en' => 'Message'],
        'contact_name_ph' => ['de' => 'Vorname Nachname', 'en' => 'First name Last name'],
        'contact_email_ph' => ['de' => 'deine E-Mail-Adresse', 'en' => 'your email address'],
        'contact_message_ph' => ['de' => 'Hallo Sarina, ich plane ein Projekt und hätte gerne … (Worum geht es? Bis wann?)', 'en' => 'Hi Sarina, I am planning a project …'],
        'contact_send' => ['de' => 'Senden', 'en' => 'Send'],
        'contact_sending' => ['de' => 'Wird gesendet …', 'en' => 'Sending …'],
        'contact_thanks' => ['de' => 'Danke, deine Nachricht ist angekommen. Ich melde mich bald.', 'en' => 'Thank you, your message has arrived.'],
        'contact_error' => ['de' => 'Das hat leider nicht geklappt. Bitte versuch es nochmals oder schreib mir eine E-Mail.', 'en' => 'Something went wrong. Please try again.'],
        'project_info' => ['de' => 'Projektinfos', 'en' => 'Project info'],
        'skip' => ['de' => 'Zum Inhalt springen', 'en' => 'Skip to content'],
    ];
    return $strings[$key][lang()] ?? $strings[$key]['de'] ?? $key;
}
