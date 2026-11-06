# Portfolio-CMS

Projekt im Modul Interaktive Medien 5 an der FHGR · **Online:** [sarinadaros.ch](https://sarinadaros.ch) · **Prozess-Dokumentation:** [docs/prozess.md](docs/prozess.md)

**Inhalt:** [Kurzbeschreibung](#kurzbeschreibung) · [Projektidee](#projektidee) · [Screenshots](#screenshots) · [Setup](#setup) · [Learnings](#learnings) · [Schwierigkeiten](#schwierigkeiten) · [Ressourcen](#ressourcen)

## Kurzbeschreibung

Ein eigenes, schlankes Content-Management-System für mein Portfolio, ohne WordPress.

- **Website:** Seiten und Projekte aus Blöcken (Hero, Text, Bild, Galerie, Video, Projekte, Kontaktformular u. a.), Projektübersicht als «Spaltenwechsel» mit Filter, «Nächstes Projekt», ruhige Animationen (Herz-Intro, Hereingleiten, Parallax), für das Handy optimiert, keine Cookies.
- **Admin:** Login, Editor mit Blöcken und Vorschau, Corporate Design Manual (Farben, Textstile, Abstände als CSS-Variablen), Mediathek mit Alt-Texten und automatischen WebP-Versionen, Backup.
- **Technik:** PHP 8.4 ohne Framework, SQLite, HTML/CSS/Vanilla JavaScript, gehostet bei Infomaniak. Nur `public/` ist öffentlich erreichbar; CSRF-Schutz, Passwort-Hash, Content-Security-Policy, HTTPS.

## Projektidee

Für meine Bewerbung habe ich ein eigenes Design mit Lebenslauf gestaltet. Meine Website wollte ich anhand dieser Bewerbung gestalten, damit alles einheitlich wirkt. Zielgruppe sind Kreative sowie Auftraggeberinnen und Auftraggeber: Sie sollen mich kennenlernen und sehen, welche Projekte ich bereits umgesetzt habe. Das CMS dazu pflege ich selbst, als Designerin ohne Programmier-Hintergrund.

## Screenshots

| Website | Admin |
|---|---|
| ![Startseite](docs/screenshots/home.png) | ![Editor mit Blöcken](docs/screenshots/admin-editor.png) |
| ![Projekte mit Spaltenwechsel](docs/screenshots/projekte.png) | ![Corporate Design Manual](docs/screenshots/admin-manual.png) |
| ![Projektseite](docs/screenshots/projekt.png) | ![Mediathek](docs/screenshots/admin-mediathek.png) |
| ![Handy-Ansicht](docs/screenshots/handy.png) | ![Login](docs/screenshots/admin-login.png) |

## Setup

**Lokal (Mac):** `brew install php`, dann im Projektordner `php -S localhost:8000 -t public router.php` und http://localhost:8000/admin/ öffnen. Beim ersten Aufruf wird der Admin-Zugang angelegt.

**Online (Infomaniak):** `data/`, `inc/`, `public/`, `config.php` und `.htaccess` per SFTP hochladen, Speicherort der Website auf `…/public` setzen (PHP 8.4), Domain per DNS verbinden, SSL aktivieren. Danach nur noch geänderte Dateien hochladen; Inhalte werden im Online-Admin gepflegt.

## Learnings

*(folgt)*

## Schwierigkeiten

*(folgt)*

## Ressourcen

- PHP-Handbuch (php.net), MDN Web Docs, Lenis-Dokumentation
- Claude Code (Anthropic) als Coding-Assistenz: Ich habe Design und Entscheide vorgegeben und getestet, Claude hat den Code geschrieben. Regeln dafür in `CLAUDE.md`.
- Schrift: TeX Gyre Termes (GUST Font License)
