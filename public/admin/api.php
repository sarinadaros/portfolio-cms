<?php
/** Kleine Schnittstelle für das Admin-JavaScript (Mediathek, Sortieren). Antwortet immer mit JSON. */
require __DIR__ . '/_init.php';

if (!is_logged_in()) {
    json_out(['error' => 'Bitte neu anmelden.'], 401);
}

$action = (string) ($_GET['action'] ?? '');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    csrf_check();
} elseif (!in_array($action, ['media_list', 'media_usage', 'search', 'media_original'], true)) {
    // Alles, was etwas verändert, nur per POST (mit CSRF-Prüfung)
    json_out(['error' => 'Nur per POST erlaubt.'], 405);
}

// Bei sehr grossen Uploads verwirft PHP alles – dann ist $_POST leer
if ($isPost && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    json_out(['error' => 'Die Datei ist grösser als das Upload-Limit des Servers (' . ini_get('post_max_size') . ').'], 413);
}

$folders = function (): array {
    // «added» = wann zuletzt eine Datei in diesen Ordner hochgeladen wurde (zum Sortieren nach neu/alt)
    $rows = q('SELECT f.id, f.name, COUNT(m.id) AS count, MAX(m.created_at) AS added FROM folders f LEFT JOIN media m ON m.folder_id = f.id GROUP BY f.id ORDER BY f.name COLLATE NOCASE')->fetchAll();
    return array_map(fn ($r) => ['id' => (int) $r['id'], 'name' => $r['name'], 'count' => (int) $r['count'], 'added' => (string) ($r['added'] ?? '')], $rows);
};

try {
    switch ($action) {
        case 'media_list':
            $where = [];
            $params = [];
            $folder = (string) ($_GET['folder'] ?? 'all');
            if ($folder === 'none') {
                $where[] = 'folder_id IS NULL';
            } elseif ($folder !== 'all' && ctype_digit($folder)) {
                $where[] = 'folder_id = ?';
                $params[] = (int) $folder;
            }
            $kind = (string) ($_GET['kind'] ?? 'all');
            if (in_array($kind, ['image', 'video', 'font', 'file'], true)) {
                $where[] = 'kind = ?';
                $params[] = $kind;
            }
            $search = trim((string) ($_GET['q'] ?? ''));
            if ($search !== '') {
                $where[] = '(original_name LIKE ? OR alt LIKE ?)';
                $params[] = '%' . $search . '%';
                $params[] = '%' . $search . '%';
            }
            // Sortierung: neueste zuerst (Standard), älteste zuerst oder nach Name A–Z
            // nach dem Datum, an dem die Datei in die Mediathek hochgeladen wurde
            $orders = ['new' => 'created_at DESC, id DESC', 'old' => 'created_at ASC, id ASC', 'name' => 'original_name COLLATE NOCASE ASC, id DESC'];
            $order = $orders[(string) ($_GET['sort'] ?? 'new')] ?? $orders['new'];
            $sql = 'SELECT * FROM media' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $order;
            // Pro Datei auch, wo sie verwendet wird (für den kleinen Hinweis in der Mediathek)
            $usage = media_usage_map();
            $items = array_map(fn ($r) => media_for_js(media_prepare($r)) + ['usage' => $usage[(int) $r['id']] ?? []], q($sql, $params)->fetchAll());
            $total = (int) q('SELECT COUNT(*) FROM media')->fetchColumn();
            $none = (int) q('SELECT COUNT(*) FROM media WHERE folder_id IS NULL')->fetchColumn();
            json_out(['items' => $items, 'folders' => $folders(), 'total' => $total, 'unfiled' => $none]);

        case 'upload':
            if (!$isPost || empty($_FILES['file'])) {
                json_out(['error' => 'Keine Datei erhalten.'], 400);
            }
            $folderId = (int) ($_POST['folder_id'] ?? 0);
            if ($folderId && !q('SELECT 1 FROM folders WHERE id = ?', [$folderId])->fetchColumn()) {
                $folderId = 0;
            }
            $m = media_store_upload($_FILES['file'], $folderId ?: null);
            json_out(['item' => media_for_js($m)]);

        case 'media_update':
            $m = media_get((int) ($_POST['id'] ?? 0));
            if (!$m) {
                json_out(['error' => 'Datei nicht gefunden.'], 404);
            }
            $alt = [
                'de' => mb_substr(trim(strip_tags((string) ($_POST['alt_de'] ?? $m['alt']['de']))), 0, 300),
                'en' => mb_substr(trim(strip_tags((string) ($_POST['alt_en'] ?? $m['alt']['en']))), 0, 300),
            ];
            $folderId = array_key_exists('folder_id', $_POST) ? ((int) $_POST['folder_id'] ?: null) : $m['folder_id'];
            q('UPDATE media SET alt = ?, folder_id = ? WHERE id = ?', [to_json($alt), $folderId, $m['id']]);
            $fresh = media_prepare(q('SELECT * FROM media WHERE id = ?', [$m['id']])->fetch());
            json_out(['item' => media_for_js($fresh)]);

        case 'search':
            // Suche im Admin: Seiten, Projekte (Titel und Text), Dateien, Kategorien, Admin-Bereiche
            $term = trim((string) ($_GET['q'] ?? ''));
            if (mb_strlen($term) < 2) {
                json_out(['groups' => []]);
            }
            $find = fn (string $text): bool => mb_stripos($text, $term) !== false;
            // kurzer Ausschnitt rund um den Treffer
            $snippet = function (string $text) use ($term): string {
                $text = trim(preg_replace('/\s+/u', ' ', $text));
                $pos = mb_stripos($text, $term);
                if ($pos === false) {
                    return '';
                }
                $start = max(0, $pos - 30);
                return ($start > 0 ? '… ' : '') . mb_substr($text, $start, 90) . (mb_strlen($text) > $start + 90 ? ' …' : '');
            };
            // Texte aus den Blöcken (ohne HTML), für die Volltextsuche. Nur echte Texte (mit Leerzeichen oder HTML),
            // keine technischen Werte wie «full», «youtube» oder Kürzel; Blockeinstellungen («style») werden übersprungen.
            $plain = function (mixed $value, string $key = '') use (&$plain): string {
                if ($key === 'style' || $key === 'id') {
                    return '';
                }
                if (is_array($value)) {
                    $parts = [];
                    foreach ($value as $k => $v) {
                        $parts[] = $plain($v, (string) $k);
                    }
                    return implode(' ', array_filter($parts, 'strlen'));
                }
                if (!is_string($value) || preg_match('~^(https?:|/|#|mailto:)~', $value) || !preg_match('~[\s<]~', trim($value))) {
                    return '';
                }
                return html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], ' ', $value)), ENT_QUOTES, 'UTF-8');
            };
            $groups = ['page' => [], 'project' => [], 'media' => [], 'category' => [], 'admin' => []];
            foreach (q('SELECT id, type, title, slug, status, blocks FROM entries WHERE deleted_at IS NULL ORDER BY position, id')->fetchAll() as $row) {
                $title = tr(json_decode_array($row['title']), 'de') ?: '(ohne Titel)';
                $body = $plain(json_decode_array($row['blocks']));
                if ($find($title) || $find((string) $row['slug']) || $find($body)) {
                    $groups[$row['type'] === 'project' ? 'project' : 'page'][] = [
                        'title' => $title . ($row['status'] === 'published' ? '' : ' (Entwurf)'),
                        'hint' => $find($title) ? '' : $snippet($body),
                        'url' => url('admin/edit.php?id=' . (int) $row['id']),
                    ];
                }
            }
            $like = '%' . $term . '%';
            foreach (q('SELECT * FROM media WHERE original_name LIKE ? OR alt LIKE ? ORDER BY id DESC LIMIT 8', [$like, $like])->fetchAll() as $row) {
                $m = media_for_js(media_prepare($row));
                $groups['media'][] = ['title' => $m['name'], 'hint' => '', 'thumb' => $m['thumb'], 'url' => url('admin/media.php?q=' . rawurlencode($m['name']))];
            }
            foreach (categories_all() as $cat) {
                if ($find(tr($cat['name'], 'de'))) {
                    $groups['category'][] = ['title' => tr($cat['name'], 'de'), 'hint' => '', 'url' => url('admin/categories.php')];
                }
            }
            $areas = ['Übersicht' => 'admin/', 'Header' => 'admin/menu.php', 'Footer' => 'admin/footer.php',
                'Corporate Design Manual' => 'admin/brand.php', 'Mediathek' => 'admin/media.php', 'Kategorien' => 'admin/categories.php',
                'Vorlagen' => 'admin/templates.php', 'Einstellungen' => 'admin/settings.php', 'Papierkorb' => 'admin/trash.php', 'Profil' => 'admin/profile.php'];
            foreach ($areas as $label => $href) {
                if ($find($label)) {
                    $groups['admin'][] = ['title' => $label, 'hint' => '', 'url' => url($href)];
                }
            }
            $names = ['page' => 'Seiten', 'project' => 'Projekte', 'media' => 'Mediathek', 'category' => 'Kategorien', 'admin' => 'Bereiche'];
            $out = [];
            foreach ($groups as $key => $items) {
                if ($items) {
                    $out[] = ['label' => $names[$key], 'items' => array_slice($items, 0, 8)];
                }
            }
            json_out(['groups' => $out]);

        case 'media_crop':
            $m = media_crop((int) ($_POST['id'] ?? 0), (int) ($_POST['x'] ?? 0), (int) ($_POST['y'] ?? 0), (int) ($_POST['w'] ?? 0), (int) ($_POST['h'] ?? 0));
            json_out(['item' => media_for_js($m)]);

        case 'media_crop_reset':
            $m = media_crop_reset((int) ($_POST['id'] ?? 0));
            json_out(['item' => media_for_js($m)]);

        case 'media_original':
            // Original eines Bildes (zugeschnitten: das aufbewahrte, sonst die Datei selbst), zum Zuschneiden
            // und für «Original herunterladen». Nur angemeldet (Prüfung oben).
            $m = media_get((int) ($_GET['id'] ?? 0));
            if (!$m) {
                json_out(['error' => 'Datei nicht gefunden.'], 404);
            }
            $path = media_original_path($m) ?? upload_path($m['filename']);
            header('Content-Type: ' . $m['mime']);
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            if (!empty($_GET['download'])) {
                header('Content-Disposition: attachment; filename="' . str_replace(['"', '\\', "\r", "\n"], '', $m['original_name']) . '"');
            }
            readfile($path);
            exit;

        case 'media_usage':
            json_out(['usage' => media_usage((int) ($_GET['id'] ?? 0))]);

        case 'media_delete':
            $id = (int) ($_POST['id'] ?? 0);
            media_delete($id);
            json_out(['ok' => true]);

        case 'media_delete_many':
            // Mehrere ausgewählte Dateien endgültig löschen (Rückfrage passiert vorher in media.js)
            $ids = array_slice(array_map('intval', (array) ($_POST['ids'] ?? [])), 0, 500);
            foreach ($ids as $mid) {
                media_delete($mid);
            }
            json_out(['ok' => true, 'deleted' => count($ids)]);

        case 'media_move':
            $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
            $folderId = (int) ($_POST['folder_id'] ?? 0) ?: null;
            if ($folderId !== null && !q('SELECT id FROM folders WHERE id = ?', [$folderId])->fetch()) {
                json_out(['error' => 'Diesen Ordner gibt es nicht mehr.'], 400);
            }
            foreach ($ids as $mid) {
                q('UPDATE media SET folder_id = ? WHERE id = ?', [$folderId, $mid]);
            }
            json_out(['ok' => true, 'folders' => $folders()]);

        case 'folder_create':
            $name = mb_substr(trim(strip_tags((string) ($_POST['name'] ?? ''))), 0, 60);
            if ($name === '') {
                json_out(['error' => 'Bitte einen Namen eingeben.'], 400);
            }
            q('INSERT INTO folders (name) VALUES (?)', [$name]);
            json_out(['id' => (int) db()->lastInsertId(), 'folders' => $folders()]);

        case 'folder_rename':
            $name = mb_substr(trim(strip_tags((string) ($_POST['name'] ?? ''))), 0, 60);
            if ($name === '') {
                json_out(['error' => 'Bitte einen Namen eingeben.'], 400);
            }
            q('UPDATE folders SET name = ? WHERE id = ?', [$name, (int) ($_POST['id'] ?? 0)]);
            json_out(['folders' => $folders()]);

        case 'folder_delete':
            // Dateien bleiben erhalten und landen wieder in «Ohne Ordner»
            $fid = (int) ($_POST['id'] ?? 0);
            q('UPDATE media SET folder_id = NULL WHERE folder_id = ?', [$fid]);
            q('DELETE FROM folders WHERE id = ?', [$fid]);
            json_out(['folders' => $folders()]);

        case 'sort':
            $type = ($_POST['type'] ?? '') === 'page' ? 'page' : 'project';
            $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
            $stmt = db()->prepare('UPDATE entries SET position = ? WHERE id = ? AND type = ?');
            foreach ($ids as $pos => $eid) {
                $stmt->execute([$pos, $eid, $type]);
            }
            json_out(['ok' => true]);
    }
    json_out(['error' => 'Unbekannte Aktion.'], 400);
} catch (RuntimeException $err) {
    json_out(['error' => $err->getMessage()], 422);
}
