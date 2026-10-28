<?php
/**
 * Vorschau aus dem Editor: zeigt die Seite mit den ungespeicherten Änderungen.
 * Es wird nichts gespeichert. Aufruf nur per POST aus admin/edit.php (Button «Vorschau»).
 */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('admin/'));
}
csrf_check();

$entry = entry_get((int) ($_GET['id'] ?? 0));
if (!$entry) {
    redirect(url('admin/'));
}

// Felder aus dem Formular übernehmen – gleich geprüft wie beim Speichern
$title = clean_tr($_POST['title'] ?? []);
$entry['title'] = $title['de'] !== '' ? $title : $entry['title'];
$entry['intro'] = clean_tr($_POST['intro'] ?? []);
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

header('X-Robots-Tag: noindex, nofollow');
set_lang(($_POST['preview_lang'] ?? '') === 'en' ? 'en' : 'de');
$admin = true;
$preview = true;
$view = $entry['type'] === 'project' ? 'project' : 'page';
require ROOT . '/inc/views/layout.php';
