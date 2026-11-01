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
} elseif (!in_array($action, ['media_list', 'media_usage'], true)) {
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
