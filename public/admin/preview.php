<?php
/**
 * Vorschau: zeigt die Website mit ungespeicherten Änderungen. Es wird nichts gespeichert.
 * Aufruf nur per POST (Button «Vorschau»):
 *   ?id=5          aus dem Editor einer Seite / eines Projekts
 *   ?part=header   von der Seite «Header» (zeigt die Startseite)
 *   ?part=footer   von der Seite «Footer» (zeigt die Startseite)
 */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('admin/'));
}
csrf_check();

header('X-Robots-Tag: noindex, nofollow');
$admin = true;
$preview = true;
$part = (string) ($_GET['part'] ?? '');

// Header oder Footer: ungespeicherte Werte nur für diese Anfrage, angezeigt auf der Startseite
if ($part === 'header' || $part === 'footer') {
    if ($part === 'header') {
        $GLOBALS['setting_preview']['menu_items'] = menu_items_from_form((array) ($_POST['menu'] ?? []));
        $GLOBALS['setting_preview']['header_sticky'] = !empty($_POST['header_sticky']);
    } else {
        $GLOBALS['setting_preview']['footer_blocks'] = footer_blocks_from_form((string) ($_POST['blocks'] ?? '[]'));
    }
    set_lang('de');
    $entry = entry_by_slug('page', 'home', true);
    $view = $entry ? 'page' : 'notfound';
    require ROOT . '/inc/views/layout.php';
    exit;
}

$entry = entry_get((int) ($_GET['id'] ?? 0));
if (!$entry) {
    redirect(url('admin/'));
}

// Felder aus dem Formular übernehmen – gleich geprüft wie beim Speichern
$title = clean_tr($_POST['title'] ?? []);
$entry['title'] = $title['de'] !== '' ? $title : $entry['title'];
$entry['blocks'] = normalize_blocks(json_decode((string) ($_POST['blocks'] ?? '[]'), true));
$entry['layout'] = pick($_POST['layout'] ?? '', ['standard', 'hero', 'minimal'], 'standard');
$entry['cover_id'] = (int) ($_POST['cover_id'] ?? 0);
$entry['show_title'] = !empty($_POST['show_title']) ? 1 : 0;
$entry['meta'] = [
    'year' => mb_substr(trim(strip_tags((string) ($_POST['meta']['year'] ?? ''))), 0, 20),
    'client' => clean_tr($_POST['meta']['client'] ?? []),
    'role' => clean_tr($_POST['meta']['role'] ?? []),
];
$entry['seo'] = [
    'title' => clean_tr($_POST['seo']['title'] ?? []),
    'description' => clean_tr($_POST['seo']['description'] ?? []),
];

set_lang(($_POST['preview_lang'] ?? '') === 'en' ? 'en' : 'de');
$view = $entry['type'] === 'project' ? 'project' : 'page';
require ROOT . '/inc/views/layout.php';
