# CLAUDE.md – Portfolio-CMS

Projektregeln für Claude Code. Bitte vor jeder Arbeit lesen.

## Worum es geht

Eigenes, schlankes CMS für mein Portfolio (sarinadaros.ch), ohne WordPress.
Projekt im Modul Interaktive Medien 5 an der FHGR. Abgabe: 08.01.2027, 23:59
(öffentliches GitHub-Repository mit Code und README, Projekt online). Online seit 02.11.2026 auf https://sarinadaros.ch
(Infomaniak, Ordner `sites/sarina-cms`, Speicherort der Website `/sites/sarina-cms/public`).

Ich (Sarina) bin Designerin, keine Programmiererin. Ich arbeite in VS Code auf einem Mac.

## Wie du mit mir arbeitest

- **Antworte auf Deutsch**, kurz und direkt. Menüs, Buttons und Einstellungen von Programmen auf Englisch nennen (z. B. **Source Control**, **Commit**).
- **Kleine Schritte:** eine Änderung nach der anderen. Danach sagen, wie ich sie im Browser teste.
- **Das Design entscheide ich.** Bei Gestaltungsfragen (Farben, Abstände, Schriften, Animationen) zuerst fragen oder 2–3 Varianten kurz beschreiben, nicht einfach selbst festlegen.
- **Vor grösseren Änderungen** (mehrere Dateien, neue Funktion, Datenbank) kurz den Plan in 2–4 Sätzen erklären und auf mein OK warten.
- **Einfach halten.** Lieber weniger Code als clevere Lösungen. Ich will den Code später in der README erklären können.
- Erkläre am Schluss in 1–3 Sätzen, **was** du geändert hast und **wo** (Dateiname).
- Wenn etwas nicht geht oder du unsicher bist: sag es offen.

## Technik (nicht ändern ohne Rückfrage)

- **PHP 8.4.** Lokal und auf dem Server (Infomaniak) läuft PHP 8.4. Keine Funktionen aus PHP 8.5+ verwenden. Vor einem Wechsel der PHP-Version zuerst lokal testen, dann erst auf dem Server umstellen.
- **Kein Framework, keine Build-Tools, kein npm** im Projekt. Reines PHP, HTML, CSS und Vanilla JavaScript.
- **Datenbank:** SQLite in `data/cms.sqlite`, Zugriff über `db()` und `q()` in `inc/db.php`.
- **Datenbank-Änderungen nur über Migrationen** in `inc/db.php`: neuen Schritt unten anhängen (nächste Nummer), bestehende Schritte nie ändern. Bestehende Inhalte müssen erhalten bleiben.
- **Externe Bibliotheken** nur lokal einbinden (in `public/assets/js/vendor/`), keine CDNs (Datenschutz).
- Besucher bekommen **keine Cookies**. Ausnahme (von Sarina so entschieden): Figma-Vorschau im Block «Links» lädt Figma direkt, Figma kann dabei Cookies setzen; muss in der Datenschutzerklärung stehen.

## Aufbau

Nur `public/` ist per URL erreichbar (Webroot). Code, Datenbank und Config liegen ausserhalb.
Pfade im Code: `ROOT` = Projektordner, `PUBLIC_ROOT` = `public/`.

- `public/index.php` – Eingang für alle öffentlichen Seiten (Adressen auswerten)
- `public/assets/css/site.css`, `public/assets/js/site.js` – Design und Skript der Website
- `public/admin/` – Admin-Bereich; `public/admin/assets/` – Admin-CSS und -JavaScript
- `public/uploads/` – hochgeladene Dateien
- `public/.htaccess` – für den echten Server; `.htaccess` im Projektordner sperrt alles (Sicherheitsnetz)
- `inc/` – Logik (Datenbank, Login, Blöcke, Medien, Einstellungen, Hilfsfunktionen)
- `inc/views/` – Vorlagen der Website (Layout, Seite, Projekt, 404)
- `inc/views/design.php` – Design-Einstellungen aus dem Admin als CSS-Variablen
- `data/` – Datenbank; `config.php` – Technik-Einstellungen
- `router.php` – nur für den lokalen Server

Texte, die übersetzt werden können, sind als `{"de": "...", "en": "..."}` gespeichert. Ausgabe mit `tr()`, feste Texte mit `t()`.

**Neuen Block-Typ hinzufügen** (alle vier Stellen):
1. `inc/blocks.php` → `block_labels()` (Kürzel und Name)
2. `inc/blocks.php` → `normalize_block()` (Felder prüfen)
3. `inc/blocks.php` → `render_block()` (HTML ausgeben)
4. `public/admin/assets/editor.js` → in `defs` und `order` eintragen

**Corporate Design Manual** (`public/admin/brand.php`): Farb-Rollen in `brand_roles()` (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie; Wert über `brand_color()`, Name über `color_name()`), Grundstile h1, h2, h3, lead, body, caption in `type_style_defaults()`, eigene Stile dazu über `type_styles()` (alle in `inc/settings.php`). Ausgabe als Variablen in `inc/views/design.php` (z. B. `--h1-size`, `--bg`). Grundstile wendet `site.css` unter «Textstile» an, eigene Stile bekommen die Klasse `.t-kürzel` direkt aus `design.php`.

**Testimonials:** normaler Block «testimonial» mit eigenen Feldern (`render_testimonial()` in `inc/blocks.php`). Die frühere Tabelle `testimonials` (Migration 5) wird in Migration 6 wieder entfernt.

**Raster mit 3 Spalten:** Block-Einstellungen `span` (Auswahl «Breite»: full = ganze Breite, half = Hälfte, third = Drittel; twothirds nur noch für ältere Blöcke) und `start` (1–3). `render_blocks()` in `inc/blocks.php` fasst aufeinanderfolgende schmale Blöcke zu `<div class="block-row">` zusammen (intern 6 Spalten in `site.css`, Mobile in `design.php`).

**Neue Einstellung hinzufügen:** Standardwert in `inc/settings.php` → `setting_defaults()`, Feld in `public/admin/settings.php`, speichern im POST-Teil von `public/admin/settings.php`.

## Sicherheit (immer einhalten)

- Jede Ausgabe mit `e()` escapen. Formatierten Text vor dem Speichern mit `clean_html()` / `clean_tr()` säubern.
- Jedes Formular mit `csrf_field()`, jede POST-Verarbeitung mit `csrf_check()`.
- Admin-Seiten beginnen mit `require __DIR__ . '/_init.php';` und `require_login();`.
- SQL nur mit Platzhaltern (`q('… WHERE id = ?', [$id])`), nie Werte direkt in SQL einsetzen.
- Uploads nur über `media_store_upload()`.

## Nicht anfassen

- `data/` (meine Datenbank) und `public/uploads/` (meine Bilder/Videos): nichts löschen, nichts verändern.
- `config.local.php` (persönliche Einstellungen, nicht auf GitHub).
- Keine Passwörter, Schlüssel oder persönlichen Daten in den Code schreiben.

## Testen

- Server läuft in VS Code über **Terminal → Run Task… → CMS starten** (http://localhost:8000, Admin: /admin/).
- Nach PHP-Änderungen: `php -l datei.php` für jede geänderte Datei.
- Sag mir, welche Seite ich im Browser neu laden und was ich anschauen soll (auch in der Handy-Ansicht, wenn das Layout betroffen ist).

## Online-Seite (Infomaniak)

- **Inhalte** bearbeitet Sarina nur noch im Online-Admin. Die lokale Datenbank ist nur zum Testen.
- **Code-Änderungen:** Nach jeder Änderung sagen, welche Dateien per FileZilla (SFTP) in welchen Ordner unter `sites/sarina-cms/` hochgeladen werden müssen.
- `data/` und `public/uploads/` **nie** vom Mac auf den Server hochladen (würde Online-Inhalte überschreiben).
- Neue Migrationen in `inc/db.php` laufen online beim ersten Aufruf: vorher mit einer Kopie der Online-Datenbank testen und Sarina vorher eine Sicherung machen lassen.

## Git und GitHub

- Das Repository ist **öffentlich** (seit 06.12.2026). Keine Geheimnisse committen: `config.local.php`, `data/`, Passwörter und persönliche Daten nie auf GitHub.
- **Nicht selbst committen oder pushen.** Ich mache das in VS Code (**Source Control → Commit → Sync Changes**), nachdem ich die Änderung getestet habe.
- Schlag mir am Ende einer Änderung eine kurze Commit-Nachricht auf Deutsch vor, z. B. «Projektkarten: Titel beim Hover über dem Bild».

## README

- Die `README.md` ist Teil der Abgabe (Kurzbeschreibung, Learnings, Schwierigkeiten, Ressourcen).
- Wenn eine Änderung eine Funktion hinzufügt oder die Bedienung ändert, die README im passenden Abschnitt kurz anpassen.
- Den Abschnitt «Learnings, Schwierigkeiten, Ressourcen» schreibe ich selbst. Du darfst mir Stichworte vorschlagen, aber nicht selbst ausfüllen.
