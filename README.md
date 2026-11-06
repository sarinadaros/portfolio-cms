# Portfolio-CMS

Ein eigenes, schlankes Content-Management-System für mein Portfolio, ohne WordPress.
Projekt im Modul Interaktive Medien 5 an der FHGR.

**Fragestellung:** Wie kann ich ein eigenes, möglichst einfaches CMS entwickeln, mit dem ich mein Portfolio ohne WordPress selbst pflege?

- **Online:** [sarinadaros.ch](https://sarinadaros.ch)
- **Abgabe:** 08.01.2027 (GitHub-Repository und Projektdokumentation)

## Projektidee

Für meine Bewerbung habe ich ein eigenes Design mit Lebenslauf gestaltet. Meine Website wollte ich anhand dieser Bewerbung gestalten, damit alles einheitlich wirkt. Sie soll übersichtlich und ansprechend sein. Am Ende zählt vor allem eines: Wer die Seite besucht, soll mich kennenlernen und sehen, welche Projekte ich bereits umgesetzt habe.

- **Ziel:** ein eigenes CMS, mit dem ich Seiten und Projekte aus Blöcken zusammenstelle und das Design an einem Ort festlege, ohne Code.
- **Zielgruppe der Website:** Kreative sowie Auftraggeberinnen und Auftraggeber, die mich und meine Arbeit kennenlernen möchten.
- **Zielgruppe des Admins:** ich selbst, als Designerin ohne Programmier-Hintergrund.

## Screenshots

| Website | Admin |
|---|---|
| ![Startseite](docs/screenshots/home.png) | ![Editor mit Blöcken](docs/screenshots/admin-editor.png) |
| ![Projekte mit Spaltenwechsel](docs/screenshots/projekte.png) | ![Corporate Design Manual](docs/screenshots/admin-manual.png) |
| ![Projektseite](docs/screenshots/projekt.png) | ![Mediathek](docs/screenshots/admin-mediathek.png) |
| ![Handy-Ansicht](docs/screenshots/handy.png) | ![Login](docs/screenshots/admin-login.png) |

## Funktionen

**Website**
- Seiten und Projekte aus Blöcken: Hero, Einleitung, Text, Bild, Bild + Text, Galerie, Video, Alle Projekte, Tools, Links, Testimonial, Kontaktformular, Trennlinie
- Projektübersicht als **Spaltenwechsel** (Projekte wandern ruhig im Slalom durch die Spalten), als Raster oder Karussell; **Filter** nach Kategorie, Kunde und Jahr als Seitenleiste
- «Nächstes Projekt» am Ende jeder Projektseite, automatisch in der Reihenfolge der Übersicht
- Animationen: Herz-Intro auf der Startseite, Hereingleiten, Parallax bei grossen Bildern, Linien, die sich zeichnen; alles abschaltbar, respektiert «Bewegung reduzieren»
- Responsive, SEO (Titel, Beschreibung, Teilen-Bild, Sitemap, strukturierte Daten), keine Cookies für Besucher

**Admin**
- Login mit Benutzername oder E-Mail, «Passwort vergessen» per E-Mail-Link
- Editor mit Blöcken, Block-Einstellungen (Hintergrund, Breite, Abstände), Vorschau, Vorlagen, Papierkorb
- **Corporate Design Manual:** Farben mit Rollen, Textstile wie in Figma, Abstände, Logo und Favicon; alles wird als CSS-Variablen ausgegeben
- Mediathek mit Ordnern, Alt-Text, «Verwendet in», automatische WebP-Versionen (800/1600/2400 px)
- Header und Footer als eigene Seiten, Suche im ganzen Admin (Cmd + K), Backup der Datenbank

## Prozess und Entscheide

Ich habe in kleinen Schritten gearbeitet: eine Änderung, im Browser testen, committen. Die KI-Assistenz (Claude Code) hat den Code geschrieben, ich habe entschieden, getestet und das Design vorgegeben. Die Regeln dafür stehen in `CLAUDE.md`. Vieles ist erst beim Ausprobieren entstanden. Die wichtigsten Schritte:

| Thema | Erster Versuch | Problem | Entscheid |
|---|---|---|---|
| **Projektübersicht** | Collage, Bilder fahren beim Scrollen mit | Scrollen fühlte sich gezogen an, Projekte wurden übersehen | **Spaltenwechsel:** alle Projekte auf einer Spur, ruhige Schritte (4,5 s Bewegung, 2,5 s Pause), jede Kachel im Stand ganz sichtbar, am Schluss «Dein Projekt?» |
| **Bildformat Übersicht** | Kacheln passend auf einen Bildschirm | Bilder zu klein | grösser, bis Hochformat 2:3; Karussell auf Home einheitlich in 4:5 |
| **Filter** | Dropdowns auf der Trennlinie | Auswahl lag über den Projekten, wirkte unsauber | **Seitenleiste von rechts**, jedes Häkchen filtert sofort |
| **Startseite: Intro** | Herz schlägt | Schlag wirkte zu laut | Herz **atmet** ruhig, 1,1 s, Klick überspringt |
| **Startseite: Hero** | Box zeichnet sich, Kreis, Hereinschieben beim Scrollen, Seite angehalten | wirkte unruhig oder «gepinnt», auf dem Handy nicht kompakt | Bild und Box gleiten beim Laden von links und rechts herein, beim Scrollen **Parallax**; auf dem Handy untereinander |
| **Kontaktformular** | Rahmen zeichnet sich beim Scrollen | zu spät, unruhig | zwei Striche treffen sich, Felder leicht versetzt, gleich beim Laden |
| **Blöcke beim Laden** | Einblenden per Script | Blöcke blitzten kurz auf und verschwanden wieder | Blöcke sind von Anfang an versteckt (kleines Script im Kopf der Seite) |
| **Ladezeit** | Original-Bilder im `srcset` | grosse Bildschirme luden bis 8000 px breite PNGs | nur noch WebP-Versionen bis 2400 px |

**Online stellen (02.11.2026):** Die Domain zeigte noch auf meine alte Seite bei GitHub Pages. GitHub Pages ist gratis, kann aber kein PHP ausführen. Darum läuft das CMS jetzt bei Infomaniak, wo ich schon Hosting hatte. Ich habe die Seite zuerst über die Vorschau-Adresse getestet, dann die DNS-Einträge umgestellt und das SSL-Zertifikat aktiviert. Dazu kamen eine eigene Adresse `kontakt@sarinadaros.ch` (Weiterleitung auf Gmail), Impressum und Datenschutz, Alt-Texte für alle Bilder und die Anmeldung bei der Google Search Console.

| Meilenstein | Datum |
|---|---|
| Kick-off, Proposal in Moodle | 19.10.2026 |
| Grundgerüst: PHP, SQLite, Login, Blöcke | 28.10.2026 |
| Corporate Design Manual, Header, Footer, Animationen, Spaltenwechsel, Filter | Oktober/November 2026 |
| Online auf sarinadaros.ch, Google Search Console | 02.–03.11.2026 |
| Coaching-Feedback | bis 04.12.2026 |
| Dokumentation fertig, Repository öffentlich | bis 08.01.2027 |

- **Coaching-Feedback:** klar und übersichtlich.
- **Tests mit anderen Personen:** Familie und Freunde haben die Seite ausprobiert.

## Gestaltung

- **Grundidee:** angelehnt an das Design meiner Bewerbung. Ruhig, viel Leerraum, die Projekte stehen im Vordergrund.
- **Vorgehen:** Auf Pinterest habe ich Vorlagen von Bewerbungen und Websites gesammelt und daraus ein Moodboard erstellt. Von dort kam die Inspiration. Claude habe ich jeweils beschrieben, wie es in diesem Stil aussehen soll, und die Varianten im Browser beurteilt.
- **Fokus Handy:** Die Seite sollte vor allem auf dem Handy gut aussehen. Darum hat sie eine eigene, kompakte Anordnung statt einer verkleinerten Desktop-Ansicht (Hero untereinander, Footer in zwei Spalten, Projekte als ruhiges Raster).
- **Farben:** nur Farben aus dem Corporate Design Manual, jede mit einer Rolle (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie). Akzent Terracotta, so habe ich ihn in meiner Bewerbung definiert.
- **Typografie:** TeX Gyre Termes, lokal eingebunden, Textstile H1 bis Caption wie in Figma. Die Schrift stammt von meinem Moodboard.
- **Bewegung:** ruhig und eher langsam, nichts soll vom Inhalt ablenken. Bewegungen, die das Scrollen anhalten oder übernehmen, habe ich wieder entfernt.

## Technik

| Bereich | Wahl | Warum |
|---|---|---|
| Backend | PHP 8.4 ohne Framework | läuft auf dem Infomaniak-Hosting, überschaubar |
| Datenbank | SQLite (eine Datei) | keine Einrichtung, einfaches Backup |
| Frontend | HTML, CSS, Vanilla JavaScript | volle Kontrolle über das Design, keine Build-Tools |
| Schrift | [TeX Gyre Termes](https://www.gust.org.pl/projects/e-foundry/tex-gyre/termes) (GUST Font License) | frei, mit Kursiv und Fett, ohne externe Server |
| Hosting | Infomaniak (Schweiz), Let's Encrypt | Hosting war vorhanden, Daten bleiben in der Schweiz |

Blöcke werden pro Seite als JSON gespeichert, übersetzbare Felder als `{"de": "...", "en": "..."}`. Datenbank-Änderungen laufen über Migrationen in `inc/db.php`.

```
public/        öffentlich: index.php, Admin, CSS/JS, Uploads, .htaccess
inc/           Logik: Datenbank, Login, Blöcke, Medien, Einstellungen
inc/views/     Vorlagen der Website (Layout, Seite, Projekt, 404)
data/          Datenbank (nicht auf GitHub)
config.php     technische Grundeinstellungen
router.php     nur lokal: ersetzt .htaccess beim PHP-Testserver
```

**Sicherheit:** Nur `public/` ist per Adresse erreichbar. Passwörter als Hash, CSRF-Schutz bei jedem Formular, alle Ausgaben escaped, Uploads nach Endung und Inhalt geprüft (SVG bereinigt), Content-Security-Policy, immer HTTPS, Login-Sperre nach 5 Fehlversuchen. Besucher bekommen keine Cookies (YouTube über `youtube-nocookie.com`, Ausnahme: Figma-Vorschauen).

## Setup

**Lokal (Mac):**

```bash
brew install php          # einmalig
php -S localhost:8000 -t public router.php
```

Oder in VS Code: **Terminal → Run Task… → CMS starten**. Dann http://localhost:8000/admin/ öffnen und beim ersten Aufruf den Admin-Zugang anlegen.

**Online (Infomaniak):**
1. Per SFTP in einen eigenen Ordner hochladen: `data/`, `inc/`, `public/`, `config.php`, `.htaccess`
2. Speicherort der Website auf `…/public` setzen, PHP 8.4
3. Domain per DNS auf das Hosting zeigen lassen, SSL-Zertifikat aktivieren
4. Im Admin unter *Einstellungen* die Adresse der Website eintragen

**Updates:** Code lokal ändern, testen, committen, nur die geänderten Dateien hochladen. Inhalte nur im Online-Admin bearbeiten, `data/` und `public/uploads/` nie vom Mac hochladen.

## Learnings, Schwierigkeiten, Ressourcen

*(Hier während des Projekts ergänzen.)*

- Learnings:
- Schwierigkeiten:
- Ressourcen: PHP-Handbuch (php.net), MDN Web Docs, Lenis-Dokumentation, Claude (Anthropic) als Coding-Assistenz
