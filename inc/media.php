<?php
declare(strict_types=1);

/*
 * Mediathek: Dateien hochladen, prüfen, verkleinern, ausgeben und löschen.
 * Dateien liegen in public/uploads/, verkleinerte Bilder in public/uploads/sizes/.
 */

/** Erlaubte Dateitypen: Endung => [MIME-Typen, Art] */
function upload_types(): array
{
    return [
        'jpg' => [['image/jpeg'], 'image'],
        'jpeg' => [['image/jpeg'], 'image'],
        'png' => [['image/png'], 'image'],
        'gif' => [['image/gif'], 'image'],
        'webp' => [['image/webp'], 'image'],
        'avif' => [['image/avif'], 'image'],
        // SVG (z. B. Logo): wird beim Hochladen bereinigt, siehe clean_svg()
        'svg' => [['image/svg+xml', 'text/xml', 'application/xml', 'text/plain'], 'image'],
        'mp4' => [['video/mp4', 'application/mp4'], 'video'],
        'm4v' => [['video/mp4', 'video/x-m4v'], 'video'],
        'webm' => [['video/webm'], 'video'],
        'mov' => [['video/quicktime'], 'video'],
        'pdf' => [['application/pdf'], 'file'],
        'woff2' => [['font/woff2', 'application/octet-stream', 'application/font-woff2'], 'font'],
        'woff' => [['font/woff', 'application/font-woff', 'application/octet-stream'], 'font'],
    ];
}

/** Pfad einer Datei im Upload-Ordner auf dem Server */
function upload_path(string $filename): string
{
    return PUBLIC_ROOT . '/uploads/' . $filename;
}

/** Adresse einer Datei im Upload-Ordner für den Browser */
function upload_url(string $filename): string
{
    return url('uploads/' . $filename);
}

/**
 * Eine Datei aus der Mediathek. Mit $kind nur, wenn sie diese Art hat ('image', 'video', 'font', 'file'),
 * z. B. media_get($id, 'image') gibt null zurück, wenn es kein Bild ist.
 */
function media_get(int $id, string $kind = ''): ?array
{
    if ($id <= 0) {
        return null;
    }
    static $cache = [];
    if (!array_key_exists($id, $cache)) {
        $row = q('SELECT * FROM media WHERE id = ?', [$id])->fetch();
        $cache[$id] = $row ? media_prepare($row) : null;
    }
    $m = $cache[$id];
    return $m && ($kind === '' || $m['kind'] === $kind) ? $m : null;
}

/** Datenbankzeile in ein praktisches Array umwandeln (mit Adresse und Vorschaubild) */
function media_prepare(array $row): array
{
    $row['id'] = (int) $row['id'];
    $row['variants'] = media_variants($row['filename'], json_decode_array($row['variants']));
    $row['alt'] = json_decode_array($row['alt']) + ['de' => '', 'en' => ''];
    $row['url'] = upload_url($row['filename']);
    $row['thumb'] = media_src($row, 800);
    $row['folder_id'] = $row['folder_id'] !== null ? (int) $row['folder_id'] : null;
    return $row;
}

/**
 * Verkleinerte Kopien eines Bildes, nach Breite sortiert: [['w' => 800, 'file' => 'sizes/…-800.webp'], …].
 * Gespeichert sind sie entweder als Breite (ältere Bilder, gleiches Format wie das Original)
 * oder mit Dateiname (neuere Bilder, meist WebP).
 */
function media_variants(string $filename, array $stored): array
{
    $list = [];
    foreach ($stored as $v) {
        // Nur Dateien im Ordner sizes/ mit Bild-Endung (Schutz, z. B. beim Löschen)
        if (is_array($v) && isset($v['w'], $v['file']) && preg_match('~^sizes/[a-z0-9-]+\.(jpg|png|webp)$~', (string) $v['file'])) {
            $list[] = ['w' => (int) $v['w'], 'file' => (string) $v['file']];
        } elseif (is_numeric($v)) {
            $list[] = ['w' => (int) $v, 'file' => variant_name($filename, (int) $v)];
        }
    }
    usort($list, fn ($a, $b) => $a['w'] <=> $b['w']);
    return $list;
}

/** Bildadresse in passender Grösse: die kleinste Kopie, die mindestens $width breit ist */
function media_src(array $m, int $width = 0): string
{
    if ($width > 0) {
        foreach ($m['variants'] as $v) {
            if ($v['w'] >= $width) {
                return upload_url($v['file']);
            }
        }
    }
    return $m['url'];
}

/** Breite und Höhe der Datei, die media_src($m, $width) liefert (z. B. für die Teilen-Vorschau) */
function media_src_size(array $m, int $width): array
{
    $w = (int) $m['width'];
    foreach ($m['variants'] as $v) {
        if ($v['w'] >= $width && $v['w'] < $w) {
            $w = $v['w']; // es wird die kleinste passende Kopie geliefert
        }
    }
    $h = $m['width'] ? (int) round($m['height'] * $w / $m['width']) : 0;
    return [$w, $h];
}

/** Dateiname einer verkleinerten Kopie, z. B. sizes/bild-abc-800.webp (ohne $ext: Format des Originals) */
function variant_name(string $filename, int $width, string $ext = ''): string
{
    $info = pathinfo($filename);
    return 'sizes/' . $info['filename'] . '-' . $width . '.' . ($ext !== '' ? $ext : $info['extension']);
}

/**
 * <img> mit srcset, damit der Browser die passende Grösse lädt.
 * $sizes: wie breit das Bild auf der Seite etwa ist (für den Browser).
 */
function img_tag(?array $m, string $sizes = '100vw', string $altOverride = '', string $class = '', bool $lazy = true): string
{
    if (!$m || $m['kind'] !== 'image') {
        return '';
    }
    $alt = $altOverride !== '' ? $altOverride : tr($m['alt']);
    $srcset = [];
    foreach ($m['variants'] as $v) {
        $srcset[] = upload_url($v['file']) . ' ' . $v['w'] . 'w';
    }
    // Original nur anbieten, wenn es keine Version in der grössten Breite gibt (sonst lädt ein grosser
    // Bildschirm unnötig die Originaldatei, die viele MB gross sein kann)
    $largest = $m['variants'] ? max(array_column($m['variants'], 'w')) : 0;
    if ($m['width'] && $largest < max($GLOBALS['config']['image_sizes'])) {
        $srcset[] = $m['url'] . ' ' . (int) $m['width'] . 'w';
    }
    $attrs = [
        'src' => media_src($m, 1600),
        'alt' => $alt,
    ];
    if (count($srcset) > 1) {
        $attrs['srcset'] = implode(', ', $srcset);
        $attrs['sizes'] = $sizes;
    }
    if ($m['width'] && $m['height']) {
        $attrs['width'] = (string) $m['width'];
        $attrs['height'] = (string) $m['height'];
    }
    // Das erste Bild im Inhalt ist meist das grösste sichtbare (für Google «LCP»):
    // sofort und bevorzugt laden. Alle weiteren erst beim Hinscrollen.
    // Kleine Bilder (Logo, Porträt im Testimonial) zählen nicht
    $small = in_array(strtok($class, ' '), ['logo__img', 'testimonial__img'], true);
    if (empty($GLOBALS['first_image_done']) && !$small) {
        $GLOBALS['first_image_done'] = true;
        $attrs['fetchpriority'] = 'high';
    } elseif ($lazy) {
        $attrs['loading'] = 'lazy';
    }
    $attrs['decoding'] = 'async';
    if ($class !== '') {
        $attrs['class'] = $class;
    }
    $html = '<img';
    foreach ($attrs as $k => $v) {
        $html .= ' ' . $k . '="' . e($v) . '"';
    }
    return $html . '>';
}

/** Hochgeladene Datei prüfen und speichern. Gibt den neuen Eintrag zurück oder wirft einen Fehler. */
function media_store_upload(array $file, ?int $folderId = null): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Die Datei ist grösser als das Upload-Limit des Servers.',
            UPLOAD_ERR_FORM_SIZE => 'Die Datei ist zu gross.',
            UPLOAD_ERR_PARTIAL => 'Die Datei wurde nur teilweise hochgeladen.',
            UPLOAD_ERR_NO_FILE => 'Keine Datei ausgewählt.',
        ];
        throw new RuntimeException($messages[$file['error'] ?? 4] ?? 'Upload fehlgeschlagen.');
    }

    $maxBytes = (int) $GLOBALS['config']['upload_max_mb'] * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('Die Datei ist grösser als ' . $GLOBALS['config']['upload_max_mb'] . ' MB.');
    }

    // Endung UND Inhalt der Datei müssen zu einem erlaubten Typ passen
    $original = basename((string) $file['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $types = upload_types();
    if (!isset($types[$ext])) {
        throw new RuntimeException('Dateityp .' . $ext . ' ist nicht erlaubt.');
    }
    [$mimes, $kind] = $types[$ext];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($file['tmp_name']);
    if (!in_array($mime, $mimes, true)) {
        throw new RuntimeException('Der Inhalt der Datei passt nicht zur Endung .' . $ext . ' (' . $mime . ').');
    }

    // SVG: höchstens 1 MB und bereinigt (ohne Skripte, Links nach aussen usw.)
    $cleanSvg = null;
    if ($ext === 'svg') {
        if ($file['size'] > 1024 * 1024) {
            throw new RuntimeException('SVG-Dateien dürfen höchstens 1 MB gross sein.');
        }
        $cleanSvg = clean_svg((string) file_get_contents($file['tmp_name']));
        if ($cleanSvg === null) {
            throw new RuntimeException('Die SVG-Datei ist ungültig oder enthält nicht erlaubte Teile.');
        }
        $mime = 'image/svg+xml';
    }

    if (!is_dir(upload_path('sizes'))) {
        mkdir(upload_path('sizes'), 0775, true);
    }

    // Sicherer Dateiname: bereinigt + Zufallszeichen, damit nichts überschrieben wird
    $base = slugify(pathinfo($original, PATHINFO_FILENAME));
    $filename = $base . '-' . bin2hex(random_bytes(3)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $target = upload_path($filename);

    // move_uploaded_file() akzeptiert nur Dateien, die wirklich per Formular hochgeladen wurden
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Die Datei konnte nicht gespeichert werden. Hat der Ordner uploads/ Schreibrechte?');
    }
    @chmod($target, 0644);

    $width = $height = null;
    $variants = [];
    if ($cleanSvg !== null) {
        // Statt der hochgeladenen Datei die bereinigte Fassung speichern
        file_put_contents($target, $cleanSvg);
        [$width, $height] = svg_size($cleanSvg);
    } elseif ($kind === 'image') {
        fix_orientation($target, $mime);
        $size = @getimagesize($target);
        if ($size) {
            [$width, $height] = $size;
            $variants = make_variants($target, $mime, (int) $width);
        }
    }

    q('INSERT INTO media (filename, original_name, mime, kind, size, width, height, variants, alt, folder_id, created_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        $filename, $original, $mime, $kind, filesize($target) ?: 0, $width, $height,
        to_json($variants), to_json(['de' => '', 'en' => '']), $folderId ?: null, now(),
    ]);
    return media_get((int) db()->lastInsertId());
}

/** Handyfotos richtig drehen */
function fix_orientation(string $path, string $mime): void
{
    if ($mime !== 'image/jpeg' || !function_exists('exif_read_data') || !function_exists('imagecreatefromjpeg')) {
        return;
    }
    $exif = @exif_read_data($path);
    $orientation = (int) ($exif['Orientation'] ?? 1);
    $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
    if ($angle === 0) {
        return;
    }
    $img = @imagecreatefromjpeg($path);
    if (!$img) {
        return;
    }
    $rotated = imagerotate($img, $angle, 0);
    if ($rotated) {
        imagejpeg($rotated, $path, 90);
        imagedestroy($rotated);
    }
    imagedestroy($img);
}

/**
 * Verkleinerte Kopien für schnelles Laden erzeugen (aus JPG, PNG, WebP).
 * Gespeichert werden sie als WebP (kleiner), falls der Server das kann, sonst im Format des Originals.
 * Gibt [['w' => 800, 'file' => 'sizes/…-800.webp'], …] zurück.
 */
function make_variants(string $path, string $mime, int $width): array
{
    if (!function_exists('imagecreatetruecolor')) {
        return [];
    }
    $load = [
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png' => 'imagecreatefrompng',
        'image/webp' => 'imagecreatefromwebp',
    ][$mime] ?? null;
    if (!$load || !function_exists($load)) {
        return [];
    }
    @ini_set('memory_limit', '512M');
    $src = @$load($path);
    if (!$src) {
        return [];
    }
    $height = imagesy($src);
    $webp = function_exists('imagewebp') && (imagetypes() & IMG_WEBP);
    $made = [];
    foreach ($GLOBALS['config']['image_sizes'] as $w) {
        $w = (int) $w;
        if ($w >= $width) {
            continue; // nie vergrössern
        }
        $newHeight = (int) round($height * $w / $width);
        $dst = imagecreatetruecolor($w, $newHeight);
        if ($mime !== 'image/jpeg') {
            // Transparenz bei PNG und WebP behalten
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $newHeight, $width, $height);
        $file = variant_name(basename($path), $w, $webp ? 'webp' : '');
        $out = upload_path($file);
        $ok = match (true) {
            $webp => imagewebp($dst, $out, 80),
            $mime === 'image/jpeg' => imagejpeg($dst, $out, 82),
            $mime === 'image/png' => imagepng($dst, $out, 7),
            default => imagewebp($dst, $out, 82),
        };
        imagedestroy($dst);
        if ($ok) {
            $made[] = ['w' => $w, 'file' => $file];
        }
    }
    imagedestroy($src);
    return $made;
}

/** Datei samt verkleinerten Kopien (und dem Original eines zugeschnittenen Bildes) löschen */
function media_delete(int $id): void
{
    $m = media_fresh($id);
    if (!$m) {
        return;
    }
    @unlink(upload_path($m['filename']));
    foreach ($m['variants'] as $v) {
        @unlink(upload_path($v['file']));
    }
    if (($orig = media_original_path($m)) !== null) {
        @unlink($orig);
    }
    q('DELETE FROM media WHERE id = ?', [$id]);
}

/*
 * Zuschneiden wie bei «Fotos» auf dem iPhone: Es bleibt dieselbe Datei in der Mediathek (gleiche Nummer,
 * überall auf der Website gleich verwendet). Beim ersten Zuschneiden wird das Original versteckt in
 * uploads/originals/ aufbewahrt (für niemanden per Adresse erreichbar). Zugeschnitten wird immer vom Original
 * aus, «Zurücksetzen» holt es zurück.
 */

/** Eintrag frisch aus der Datenbank (ohne den Zwischenspeicher von media_get, der sich nach dem Zuschneiden ändert) */
function media_fresh(int $id): ?array
{
    $row = q('SELECT * FROM media WHERE id = ?', [$id])->fetch();
    return $row ? media_prepare($row) : null;
}

/** Bildformate, die zugeschnitten werden können (SVG, GIF und AVIF nicht) */
function media_croppable(array $m): bool
{
    return $m['kind'] === 'image' && in_array($m['mime'], ['image/jpeg', 'image/png', 'image/webp'], true);
}

/** Ordner für die Originale; beim ersten Mal anlegen und für den Browser sperren */
function media_originals_dir(): string
{
    $dir = upload_path('originals');
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    if (!is_file($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess', "# Originale zugeschnittener Bilder: nur über das Admin erreichbar\nRequire all denied\n");
    }
    return $dir;
}

/** Pfad zum aufbewahrten Original (Name = Nummer der Datei), oder null, wenn das Bild nie zugeschnitten wurde */
function media_original_path(array $m): ?string
{
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$m['mime']] ?? '';
    $path = upload_path('originals/' . (int) $m['id'] . '.' . $ext);
    return $ext !== '' && is_file($path) ? $path : null;
}

/** Neue Bilddatei an die Stelle der alten setzen: alte Datei und Kopien löschen, neue Kopien erstellen, Eintrag anpassen */
function media_replace_file(array $m, string $tmp): array
{
    // Neuer Dateiname (gleicher Anfang, neue Zufallszeichen), damit Browser nicht das alte Bild aus dem Speicher zeigen
    $base = preg_replace('~-[a-f0-9]{6}$~', '', pathinfo($m['filename'], PATHINFO_FILENAME));
    $filename = $base . '-' . bin2hex(random_bytes(3)) . '.' . pathinfo($m['filename'], PATHINFO_EXTENSION);
    if (!rename($tmp, upload_path($filename))) {
        throw new RuntimeException('Das Bild konnte nicht gespeichert werden.');
    }
    @chmod(upload_path($filename), 0644);
    @unlink(upload_path($m['filename']));
    foreach ($m['variants'] as $v) {
        @unlink(upload_path($v['file']));
    }
    [$width, $height] = getimagesize(upload_path($filename)) ?: [null, null];
    $variants = $width ? make_variants(upload_path($filename), $m['mime'], (int) $width) : [];
    q('UPDATE media SET filename = ?, size = ?, width = ?, height = ?, variants = ? WHERE id = ?', [
        $filename, filesize(upload_path($filename)) ?: 0, $width, $height, to_json($variants), $m['id'],
    ]);
    return media_fresh((int) $m['id']);
}

/** Bild zuschneiden. $x, $y, $w, $h in Pixeln des Originals. */
function media_crop(int $id, int $x, int $y, int $w, int $h): array
{
    $m = media_fresh($id);
    if (!$m || !media_croppable($m)) {
        throw new RuntimeException('Dieses Bild kann nicht zugeschnitten werden (nur JPG, PNG und WebP).');
    }
    $dir = media_originals_dir();
    $orig = media_original_path($m);
    if ($orig === null) {
        // Erstes Zuschneiden: aktuelle Datei als Original aufbewahren
        $orig = $dir . '/' . $m['id'] . '.' . ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$m['mime']];
        if (!copy(upload_path($m['filename']), $orig)) {
            throw new RuntimeException('Das Original konnte nicht aufbewahrt werden.');
        }
    }
    @ini_set('memory_limit', '512M');
    $load = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$m['mime']];
    $src = @$load($orig);
    if (!$src) {
        throw new RuntimeException('Das Bild konnte nicht gelesen werden.');
    }
    // Rahmen auf das Bild begrenzen (mindestens 10 × 10 Pixel)
    $ow = imagesx($src);
    $oh = imagesy($src);
    $x = max(0, min($x, $ow - 10));
    $y = max(0, min($y, $oh - 10));
    $w = max(10, min($w, $ow - $x));
    $h = max(10, min($h, $oh - $y));

    $dst = imagecreatetruecolor($w, $h);
    if ($m['mime'] !== 'image/jpeg') {
        imagealphablending($dst, false); // Transparenz bei PNG und WebP behalten
        imagesavealpha($dst, true);
    }
    imagecopy($dst, $src, 0, 0, $x, $y, $w, $h);
    $tmp = upload_path('originals/tmp-' . bin2hex(random_bytes(4)));
    $ok = match ($m['mime']) {
        'image/jpeg' => imagejpeg($dst, $tmp, 92),
        'image/png' => imagepng($dst, $tmp, 6),
        default => imagewebp($dst, $tmp, 92),
    };
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok) {
        @unlink($tmp);
        throw new RuntimeException('Das zugeschnittene Bild konnte nicht gespeichert werden.');
    }
    return media_replace_file($m, $tmp);
}

/** Zugeschnittenes Bild auf das Original zurücksetzen */
function media_crop_reset(int $id): array
{
    $m = media_fresh($id);
    $orig = $m ? media_original_path($m) : null;
    if ($orig === null) {
        throw new RuntimeException('Dieses Bild wurde nicht zugeschnitten.');
    }
    return media_replace_file($m, $orig); // das Original wird wieder zur Datei, der versteckte Ordner ist danach leer
}

/**
 * Wo werden Dateien verwendet? Für alle Dateien auf einmal: [media_id => [['id', 'title', 'type'], ...]].
 * Sucht in Seiten und Projekten (Titelbild, Blöcke, Teilen-Bild), im Footer und in den Einstellungen.
 */
function media_usage_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    $add = function (int $mediaId, array $where) use (&$map): void {
        if ($mediaId > 0 && !in_array($where, $map[$mediaId] ?? [], true)) {
            $map[$mediaId][] = $where;
        }
    };
    foreach (q('SELECT id, type, title, cover_id, blocks, seo, meta, deleted_at FROM entries')->fetchAll() as $row) {
        $where = [
            'id' => (int) $row['id'],
            'title' => (tr(json_decode_array($row['title']), 'de') ?: '(ohne Titel)') . ($row['deleted_at'] ? ' (im Papierkorb)' : ''),
            'type' => $row['type'],
        ];
        $add((int) $row['cover_id'], $where);
        $add((int) (json_decode_array($row['seo'])['image_id'] ?? 0), $where);
        $add((int) (json_decode_array($row['meta'])['thumb_id'] ?? 0), $where); // Vorschaubild
        preg_match_all('~"media_id":(\d+)[,}]~', (string) $row['blocks'], $m);
        foreach ($m[1] as $mid) {
            $add((int) $mid, $where);
        }
    }
    preg_match_all('~"media_id":(\d+)[,}]~', to_json(setting('footer_blocks', [])), $m);
    foreach ($m[1] as $mid) {
        $add((int) $mid, ['id' => 0, 'title' => 'Footer', 'type' => 'footer']);
    }
    foreach (['favicon_id', 'share_image_id'] as $key) {
        $add((int) setting($key), ['id' => 0, 'title' => 'Einstellungen', 'type' => 'settings']);
    }
    $add((int) setting('logo_id'), ['id' => 0, 'title' => 'Corporate Design Manual', 'type' => 'brand']);
    foreach (array_column(type_styles(), 'font') as $font) {
        if (preg_match('/^media:(\d+)$/', (string) $font, $f)) {
            $add((int) $f[1], ['id' => 0, 'title' => 'Corporate Design Manual', 'type' => 'brand']);
        }
    }
    return $map;
}

/** Wo wird eine Datei verwendet? (Liste wie in media_usage_map) */
function media_usage(int $id): array
{
    return media_usage_map()[$id] ?? [];
}

/** Dateigrösse lesbar, z. B. «2.4 MB» */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, '.', "'") . ' MB';
    }
    return max(1, (int) round($bytes / 1024)) . ' KB';
}

/** Daten einer Datei für das Admin-JavaScript */
function media_for_js(array $m): array
{
    return [
        'id' => $m['id'],
        'kind' => $m['kind'],
        'name' => $m['original_name'],
        'url' => $m['url'],
        'thumb' => $m['kind'] === 'image' ? media_src($m, 800) : '',
        'alt' => $m['alt'],
        'width' => $m['width'] !== null ? (int) $m['width'] : null,
        'height' => $m['height'] !== null ? (int) $m['height'] : null,
        'size' => format_bytes((int) $m['size']),
        'folder_id' => $m['folder_id'],
        'created' => date('d.m.Y', strtotime($m['created_at'])),
        'bytes' => (int) $m['size'],        // zum Sortieren nach Grösse (Liste)
        'created_at' => $m['created_at'],   // zum Sortieren nach Datum (Liste)
        'croppable' => media_croppable($m),
        'cropped' => media_original_path($m) !== null, // zugeschnitten: Original ist aufbewahrt
    ];
}

/** Mehrere Dateien für das Admin-JavaScript: [id => Daten] */
function media_map_for_js(array $ids): array
{
    $out = [];
    foreach ($ids as $id) {
        $m = media_get((int) $id);
        if ($m) {
            $out[$m['id']] = media_for_js($m);
        }
    }
    return $out;
}
