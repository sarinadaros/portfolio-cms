<?php
declare(strict_types=1);

/**
 * Datenbank: eine einzige Datei (data/cms.sqlite).
 * Backup = diese Datei + der Ordner public/uploads/ kopieren.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $dir = ROOT . '/data';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $pdo = new PDO('sqlite:' . $dir . '/cms.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    migrate($pdo);
    return $pdo;
}

/** SQL mit Platzhaltern ausführen, z. B. q('SELECT * FROM media WHERE id = ?', [$id]) */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Änderungen an der Datenbank laufen schrittweise.
 * Neue Schritte immer UNTEN anhängen, nie bestehende ändern.
 */
function migrate(PDO $pdo): void
{
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();

    $steps = [
        1 => function (PDO $pdo): void {
            $pdo->exec("
                CREATE TABLE users (
                    id INTEGER PRIMARY KEY,
                    email TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL DEFAULT '',
                    password_hash TEXT NOT NULL,
                    created_at TEXT NOT NULL
                );
                CREATE TABLE login_attempts (
                    ip TEXT NOT NULL,
                    attempted_at INTEGER NOT NULL
                );
                CREATE TABLE settings (
                    key TEXT PRIMARY KEY,
                    value TEXT
                );
                CREATE TABLE folders (
                    id INTEGER PRIMARY KEY,
                    name TEXT NOT NULL
                );
                CREATE TABLE media (
                    id INTEGER PRIMARY KEY,
                    filename TEXT NOT NULL,
                    original_name TEXT NOT NULL,
                    mime TEXT NOT NULL,
                    kind TEXT NOT NULL,
                    size INTEGER NOT NULL DEFAULT 0,
                    width INTEGER,
                    height INTEGER,
                    variants TEXT NOT NULL DEFAULT '[]',
                    alt TEXT NOT NULL DEFAULT '{}',
                    folder_id INTEGER REFERENCES folders(id) ON DELETE SET NULL,
                    created_at TEXT NOT NULL
                );
                CREATE TABLE entries (
                    id INTEGER PRIMARY KEY,
                    type TEXT NOT NULL CHECK (type IN ('page','project')),
                    slug TEXT NOT NULL,
                    title TEXT NOT NULL DEFAULT '{}',
                    intro TEXT NOT NULL DEFAULT '{}',
                    seo TEXT NOT NULL DEFAULT '{}',
                    meta TEXT NOT NULL DEFAULT '{}',
                    blocks TEXT NOT NULL DEFAULT '[]',
                    layout TEXT NOT NULL DEFAULT 'standard',
                    cover_id INTEGER REFERENCES media(id) ON DELETE SET NULL,
                    status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','published')),
                    show_title INTEGER NOT NULL DEFAULT 1,
                    in_menu INTEGER NOT NULL DEFAULT 0,
                    in_footer INTEGER NOT NULL DEFAULT 0,
                    position INTEGER NOT NULL DEFAULT 0,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL,
                    published_at TEXT,
                    UNIQUE (type, slug)
                );
                CREATE TABLE categories (
                    id INTEGER PRIMARY KEY,
                    name TEXT NOT NULL DEFAULT '{}',
                    slug TEXT NOT NULL UNIQUE
                );
                CREATE TABLE entry_categories (
                    entry_id INTEGER NOT NULL REFERENCES entries(id) ON DELETE CASCADE,
                    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
                    PRIMARY KEY (entry_id, category_id)
                );
                CREATE TABLE templates (
                    id INTEGER PRIMARY KEY,
                    name TEXT NOT NULL,
                    type TEXT NOT NULL CHECK (type IN ('page','project')),
                    layout TEXT NOT NULL DEFAULT 'standard',
                    blocks TEXT NOT NULL DEFAULT '[]',
                    created_at TEXT NOT NULL
                );
            ");
            seed_content($pdo);
        },
        // Papierkorb: gelöschte Seiten/Projekte bekommen ein Datum statt sofort zu verschwinden
        2 => function (PDO $pdo): void {
            $pdo->exec('ALTER TABLE entries ADD COLUMN deleted_at TEXT DEFAULT NULL');
        },
        // Einleitung als Block: vorhandene «Kurze Einleitung» wird zum ersten Block der Seite.
        // Die alte Spalte intro bleibt unverändert stehen (Sicherheitskopie).
        3 => function (PDO $pdo): void {
            $update = $pdo->prepare('UPDATE entries SET blocks = ? WHERE id = ?');
            foreach ($pdo->query('SELECT id, intro, blocks FROM entries')->fetchAll() as $row) {
                $intro = json_decode_array($row['intro']);
                if (trim((string) ($intro['de'] ?? '')) === '' && trim((string) ($intro['en'] ?? '')) === '') {
                    continue;
                }
                $blocks = json_decode_array($row['blocks']);
                array_unshift($blocks, [
                    'id' => bin2hex(random_bytes(4)),
                    'type' => 'intro',
                    'data' => ['text' => ['de' => (string) ($intro['de'] ?? ''), 'en' => (string) ($intro['en'] ?? '')]],
                ]);
                $update->execute([to_json($blocks), $row['id']]);
            }
        },
        // Keine vorgefüllten Text-Blöcke: Beispieltexte vom ersten Start (und ein Testtext) entfernen.
        // Nur Blöcke mit genau diesem Text, alles selbst Geschriebene bleibt.
        4 => function (PDO $pdo): void {
            $samples = [
                '<p>Schreib mir eine E-Mail.</p>',
                '<p>Name, Adresse, E-Mail</p>',
                '<p>Datenschutzerklärung</p>',
                '<p>hdshfjkasdhfjks</p>',
                '<p>Worum geht es im Projekt? Was war deine Aufgabe?</p>',
                '<p>…</p>',
            ];
            $isSample = fn ($b) => ($b['type'] ?? '') === 'text' && in_array($b['data']['html']['de'] ?? '', $samples, true);

            foreach (['entries', 'templates'] as $table) {
                $update = $pdo->prepare("UPDATE $table SET blocks = ? WHERE id = ?");
                foreach ($pdo->query("SELECT id, blocks FROM $table")->fetchAll() as $row) {
                    $blocks = json_decode_array($row['blocks']);
                    $kept = array_values(array_filter($blocks, fn ($b) => !$isSample($b)));
                    if (count($kept) !== count($blocks)) {
                        $update->execute([to_json($kept), $row['id']]);
                    }
                }
            }
            // Vorlage «Seite: Text» ist danach leer und wird gelöscht
            $pdo->exec("DELETE FROM templates WHERE name = 'Seite: Text' AND blocks = '[]'");
        },
        // Testimonials: eigene Inhalte (Zitat, Name, Rolle, Firma, Bild, Projekt), im Block «Testimonial» auswählbar
        5 => function (PDO $pdo): void {
            $pdo->exec("
                CREATE TABLE testimonials (
                    id INTEGER PRIMARY KEY,
                    quote TEXT NOT NULL DEFAULT '{}',
                    name TEXT NOT NULL DEFAULT '',
                    role TEXT NOT NULL DEFAULT '{}',
                    company TEXT NOT NULL DEFAULT '',
                    media_id INTEGER REFERENCES media(id) ON DELETE SET NULL,
                    entry_id INTEGER REFERENCES entries(id) ON DELETE SET NULL,
                    show_on_home INTEGER NOT NULL DEFAULT 0,
                    position INTEGER NOT NULL DEFAULT 0,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )
            ");
        },
        // Testimonials doch als Block mit eigenen Feldern: die (leere) Tabelle wird nicht mehr gebraucht.
        // Sicherheit: nur löschen, wenn sie wirklich leer ist.
        6 => function (PDO $pdo): void {
            if ((int) $pdo->query('SELECT COUNT(*) FROM testimonials')->fetchColumn() === 0) {
                $pdo->exec('DROP TABLE testimonials');
            }
        },
        // Baukasten schlanker: Blöcke «Überschrift», «Buttons» und «Spalten» gibt es nicht mehr.
        // Bestehende werden zu Text-Blöcken, damit kein Inhalt verloren geht:
        // Überschrift → Text mit Überschrift, Buttons → Text mit Buttons, Spalten → ein Text-Block pro Spalte.
        7 => function (PDO $pdo): void {
            $empty = ['de' => '', 'en' => ''];
            $text = fn (array $from, array $data) => [
                'id' => $from['id'] ?? bin2hex(random_bytes(4)),
                'type' => 'text',
                'data' => $data + ['heading' => $empty, 'heading_size' => 'l', 'html' => $empty, 'text_style' => 'body', 'collapsible' => false],
                'style' => $from['style'] ?? [],
            ];
            $convert = function (array $blocks) use ($text, $empty): array {
                $out = [];
                foreach ($blocks as $b) {
                    $d = (array) ($b['data'] ?? []);
                    switch ($b['type'] ?? '') {
                        case 'heading':
                            $out[] = $text($b, [
                                'heading' => (array) ($d['text'] ?? $empty) + $empty,
                                'heading_size' => ($d['size'] ?? 'l') === 'm' ? 'm' : 'l',
                            ]);
                            break;
                        case 'buttons':
                            $html = ['de' => '', 'en' => ''];
                            foreach ((array) ($d['items'] ?? []) as $item) {
                                $class = ($item['style'] ?? 'primary') === 'secondary' ? 'button button--secondary' : 'button button--primary';
                                $url = clean_url((string) ($item['url'] ?? ''));
                                foreach (['de', 'en'] as $l) {
                                    $label = (string) ($item['label'][$l] ?? '');
                                    if ($label !== '' && $url !== '') {
                                        $html[$l] .= '<a class="' . $class . '" href="' . e($url) . '">' . e($label) . '</a> ';
                                    }
                                }
                            }
                            foreach ($html as $l => $h) {
                                $html[$l] = $h !== '' ? '<p>' . trim($h) . '</p>' : '';
                            }
                            $out[] = $text($b, ['html' => $html]);
                            break;
                        case 'columns':
                            $cols = array_values((array) ($d['cols'] ?? []));
                            $span = count($cols) >= 3 ? 'third' : 'half';
                            foreach ($cols as $i => $col) {
                                $out[] = $text(['id' => ($b['id'] ?? 'c') . '-' . $i, 'style' => ['span' => $span] + (array) ($b['style'] ?? [])], ['html' => (array) $col + $empty]);
                            }
                            break;
                        default:
                            $out[] = $b;
                    }
                }
                return $out;
            };

            foreach (['entries', 'templates'] as $table) {
                $update = $pdo->prepare("UPDATE $table SET blocks = ? WHERE id = ?");
                foreach ($pdo->query("SELECT id, blocks FROM $table")->fetchAll() as $row) {
                    $blocks = json_decode_array($row['blocks']);
                    $new = $convert($blocks);
                    if ($new !== $blocks) {
                        $update->execute([to_json($new), $row['id']]);
                    }
                }
            }
            // Footer (in den Einstellungen gespeichert)
            $row = $pdo->query("SELECT value FROM settings WHERE key = 'footer_blocks'")->fetch();
            if ($row) {
                $blocks = json_decode_array($row['value']);
                $new = $convert($blocks);
                if ($new !== $blocks) {
                    $pdo->prepare("UPDATE settings SET value = ? WHERE key = 'footer_blocks'")->execute([to_json($new)]);
                }
            }
        },
        // Kurze Texte mit Formatierung (fett/kursiv): Überschriften, Einleitung, Bildunterschriften, Unterzeile, Zitat.
        // Bisher reiner Text, ab jetzt gesäubertes HTML. Bestehende Texte werden einmal sicher umgewandelt
        // (Sonderzeichen maskiert, Zeilenumbrüche als <br>). Schon umgewandelte Texte (beginnen mit <p>) bleiben.
        8 => function (PDO $pdo): void {
            $toHtml = function ($value): array {
                $value = is_array($value) ? $value : ['de' => (string) $value];
                foreach (['de', 'en'] as $l) {
                    $v = trim((string) ($value[$l] ?? ''));
                    $value[$l] = ($v === '' || str_starts_with($v, '<p>'))
                        ? $v
                        : '<p>' . str_replace("\n", '<br>', htmlspecialchars($v, ENT_QUOTES, 'UTF-8')) . '</p>';
                }
                return $value;
            };
            $fields = [
                'text' => ['heading'],
                'intro' => ['heading', 'text'],
                'image' => ['caption'],
                'video' => ['caption'],
                'hero' => ['subtitle'],
                'testimonial' => ['quote'],
            ];
            $convert = function (array $blocks) use ($toHtml, $fields): array {
                foreach ($blocks as &$b) {
                    $type = $b['type'] ?? '';
                    foreach ($fields[$type] ?? [] as $key) {
                        if (isset($b['data'][$key])) {
                            $b['data'][$key] = $toHtml($b['data'][$key]);
                        }
                    }
                    if ($type === 'gallery') {
                        foreach ($b['data']['items'] ?? [] as $i => $item) {
                            $b['data']['items'][$i]['caption'] = $toHtml($item['caption'] ?? '');
                        }
                    }
                }
                unset($b);
                return $blocks;
            };

            foreach (['entries', 'templates'] as $table) {
                $update = $pdo->prepare("UPDATE $table SET blocks = ? WHERE id = ?");
                foreach ($pdo->query("SELECT id, blocks FROM $table")->fetchAll() as $row) {
                    $blocks = json_decode_array($row['blocks']);
                    $new = $convert($blocks);
                    if ($new !== $blocks) {
                        $update->execute([to_json($new), $row['id']]);
                    }
                }
            }
            $row = $pdo->query("SELECT value FROM settings WHERE key = 'footer_blocks'")->fetch();
            if ($row) {
                $blocks = json_decode_array($row['value']);
                $new = $convert($blocks);
                if ($new !== $blocks) {
                    $pdo->prepare("UPDATE settings SET value = ? WHERE key = 'footer_blocks'")->execute([to_json($new)]);
                }
            }
        },
        // 9: Benutzername zum Anmelden (bestehende Konten bekommen den Teil vor dem @ ihrer E-Mail)
        //    und Einmal-Links für «Passwort vergessen»
        9 => function (PDO $pdo): void {
            $pdo->exec("ALTER TABLE users ADD COLUMN username TEXT NOT NULL DEFAULT ''");
            $taken = [];
            $update = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
            foreach ($pdo->query('SELECT id, email FROM users ORDER BY id')->fetchAll() as $row) {
                $base = preg_replace('/[^a-z0-9._-]/', '', strtolower(strstr((string) $row['email'], '@', true) ?: ''));
                $name = $base !== '' ? $base : 'admin';
                $n = 2;
                while (isset($taken[$name])) {
                    $name = ($base !== '' ? $base : 'admin') . $n++;
                }
                $taken[$name] = true;
                $update->execute([$name, $row['id']]);
            }
            $pdo->exec("CREATE UNIQUE INDEX users_username ON users (username) WHERE username != ''");
            $pdo->exec('
                CREATE TABLE password_resets (
                    token_hash TEXT PRIMARY KEY,
                    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                    expires_at INTEGER NOT NULL
                )
            ');
        },
        // 10: Rolle pro Nutzer: «admin» darf alles, «viewer» darf nur ansehen (und das eigene Passwort ändern).
        //     Bestehende Konten bleiben Admin.
        10 => function (PDO $pdo): void {
            $pdo->exec("ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'admin'");
        },
    ];

    foreach ($steps as $number => $step) {
        if ($number > $version) {
            $pdo->beginTransaction();
            try {
                $step($pdo);
                $pdo->exec('PRAGMA user_version = ' . (int) $number);
                $pdo->commit();
            } catch (Throwable $err) {
                $pdo->rollBack();
                throw $err;
            }
        }
    }
}

/** Startinhalte beim allerersten Start */
function seed_content(PDO $pdo): void
{
    $time = date('Y-m-d H:i:s');
    $id = fn () => bin2hex(random_bytes(4));
    $txt = fn (string $html) => ['de' => $html, 'en' => ''];

    $pages = [
        // slug, Titel, Status, im Menü, im Footer, Titel zeigen, Position, Blöcke
        ['home', 'Home', 'published', 0, 0, 0, 0, [
            ['id' => $id(), 'type' => 'heading', 'data' => ['text' => $txt('Sarina Daros – Design, Motion und Video'), 'size' => 'xl', 'align' => 'left']],
            ['id' => $id(), 'type' => 'projects', 'data' => ['filter' => true, 'category' => 0, 'limit' => 0]],
        ]],
        ['projekte', 'Projekte', 'published', 1, 0, 1, 1, [
            ['id' => $id(), 'type' => 'projects', 'data' => ['filter' => true, 'category' => 0, 'limit' => 0]],
        ]],
        ['ueber-mich', 'Über mich', 'draft', 1, 0, 1, 2, [
            ['id' => $id(), 'type' => 'image_text', 'data' => ['media_id' => 0, 'side' => 'left', 'html' => $txt('<p>Hier steht ein kurzer Text über dich.</p>')]],
        ]],
        ['kontakt', 'Kontakt', 'draft', 1, 0, 1, 3, [
            ['id' => $id(), 'type' => 'text', 'data' => ['width' => 'normal', 'html' => $txt('<p>Schreib mir eine E-Mail.</p>')]],
        ]],
        ['impressum', 'Impressum', 'draft', 0, 1, 1, 4, [
            ['id' => $id(), 'type' => 'text', 'data' => ['width' => 'normal', 'html' => $txt('<p>Name, Adresse, E-Mail</p>')]],
        ]],
        ['datenschutz', 'Datenschutz', 'draft', 0, 1, 1, 5, [
            ['id' => $id(), 'type' => 'text', 'data' => ['width' => 'normal', 'html' => $txt('<p>Datenschutzerklärung</p>')]],
        ]],
    ];

    $stmt = $pdo->prepare('INSERT INTO entries (type, slug, title, blocks, status, in_menu, in_footer, show_title, position, created_at, updated_at, published_at)
        VALUES (\'page\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($pages as [$slug, $title, $status, $menu, $footer, $showTitle, $pos, $blocks]) {
        $stmt->execute([
            $slug, to_json(['de' => $title, 'en' => '']), to_json($blocks), $status,
            $menu, $footer, $showTitle, $pos, $time, $time, $status === 'published' ? $time : null,
        ]);
    }

    // Vorlagen, die du im Admin anpassen, löschen oder ergänzen kannst
    $templates = [
        ['Projekt: Bilder', 'project', 'standard', [
            ['id' => $id(), 'type' => 'text', 'data' => ['width' => 'normal', 'html' => $txt('<p>Worum geht es im Projekt? Was war deine Aufgabe?</p>')]],
            ['id' => $id(), 'type' => 'image', 'data' => ['media_id' => 0, 'width' => 'wide', 'caption' => $txt('')]],
            ['id' => $id(), 'type' => 'columns', 'data' => ['cols' => [$txt('<h3>Aufgabe</h3><p>…</p>'), $txt('<h3>Umsetzung</h3><p>…</p>')]]],
            ['id' => $id(), 'type' => 'gallery', 'data' => ['items' => [], 'columns' => 3]],
        ]],
        ['Projekt: Video', 'project', 'hero', [
            ['id' => $id(), 'type' => 'video', 'data' => ['source' => 'youtube', 'url' => '', 'media_id' => 0, 'width' => 'wide', 'loop' => false, 'caption' => $txt('')]],
            ['id' => $id(), 'type' => 'columns', 'data' => ['cols' => [$txt('<h3>Idee</h3><p>…</p>'), $txt('<h3>Umsetzung</h3><p>…</p>')]]],
            ['id' => $id(), 'type' => 'gallery', 'data' => ['items' => [], 'columns' => 3]],
        ]],
        ['Seite: Text', 'page', 'standard', [
            ['id' => $id(), 'type' => 'text', 'data' => ['width' => 'normal', 'html' => $txt('<p>…</p>')]],
        ]],
    ];
    $stmt = $pdo->prepare('INSERT INTO templates (name, type, layout, blocks, created_at) VALUES (?, ?, ?, ?, ?)');
    foreach ($templates as [$name, $type, $layout, $blocks]) {
        $stmt->execute([$name, $type, $layout, to_json($blocks), $time]);
    }

    $stmt = $pdo->prepare('INSERT INTO categories (name, slug) VALUES (?, ?)');
    foreach (['Grafikdesign', 'Motion Design', 'Video', 'Social Media'] as $cat) {
        $stmt->execute([to_json(['de' => $cat, 'en' => '']), slugify($cat)]);
    }
}
