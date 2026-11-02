# Portfolio-CMS

Ein eigenes, schlankes Content-Management-System für mein Portfolio (sarinadaros.ch), ohne WordPress.
Projekt im Modul Interaktive Medien 5 an der FHGR.

**Fragestellung:** Wie kann ich ein eigenes, möglichst einfaches CMS entwickeln, mit dem ich mein Portfolio ohne WordPress selbst pflege?

- **Online:** [sarinadaros.ch](https://sarinadaros.ch)
- **Abgabe:** Freitag, 08.01.2027, 23:59 Uhr (GitHub-Repository und Projektdokumentation)

## Projektidee

*(ergänzen: 3–5 Sätze in eigenen Worten)*

- **Ausgangslage:** *(ergänzen: z. B. warum kein WordPress, was dich an bestehenden Lösungen gestört hat)*
- **Ziel:** *(ergänzen: was das CMS können soll und für wen)*
- **Zielgruppe der Website:** *(ergänzen: z. B. Auftraggebende aus Bildung, Sozialem, Marketing)*
- **Zielgruppe des Admins:** ich selbst, als Designerin ohne Programmier-Hintergrund. Das CMS soll ohne Code-Kenntnisse bedienbar sein.

## Screenshots

Bilder liegen in `docs/screenshots/`.

| Website | Admin |
|---|---|
| *(Startseite: `docs/screenshots/home.png`)* | *(Editor mit Blöcken: `docs/screenshots/admin-editor.png`)* |
| *(Projekte mit Spaltenwechsel und Filter: `docs/screenshots/projekte.png`)* | *(Corporate Design Manual: `docs/screenshots/admin-manual.png`)* |
| *(Projektseite: `docs/screenshots/projekt.png`)* | *(Mediathek: `docs/screenshots/admin-mediathek.png`)* |
| *(Handy-Ansicht: `docs/screenshots/handy.png`)* | *(Login: `docs/screenshots/admin-login.png`)* |

## Funktionen

- **Geschützter Admin-Bereich** mit Login per Benutzername oder E-Mail (Passwort-Hash, CSRF-Schutz, Sperre nach 5 Fehlversuchen); «Passwort vergessen» schickt einen Einmal-Link per E-Mail (30 Minuten gültig, gespeichert nur als Hash, Link nur mit der eingestellten Website-Adresse)
- **Profil:** Angaben über dich (Name, Beruf, Ort, Profile; für Google) sowie E-Mail und Passwort ändern, immer mit dem aktuellen Passwort bestätigt. Erreichbar unten in der Sidebar
- **Seiten und Projekte** erstellen, bearbeiten, duplizieren, löschen; Status *Entwurf* oder *Online*
- **Papierkorb:** Gelöschtes lässt sich wiederherstellen (als Entwurf) oder endgültig löschen
- **Vorschau:** zeigt die Seite mit ungespeicherten Änderungen in einem neuen Tab, ohne zu speichern
- **Kontakt-Knopf:** kleiner Knopf «Kontakt» unten rechts, erscheint beim Scrollen und verschwindet beim Footer und beim Kontaktformular (in den Einstellungen abschaltbar)
- **Formatierung überall:** Überschriften, Einleitung, Bildunterschriften, Hero-Unterzeile und Zitate können einzelne Wörter fett, kursiv oder in einer Farbe aus dem Manual haben (gesäubert gespeichert, für Google als reiner Text)
- **Baukasten mit Blöcken:** Hero (Bild mit farbiger Box, die über den Bildrand ragt; Titel mit Kursiv, Unterzeile, Button; Animation ein- und ausschaltbar: beim Laden gleiten Bild und Box wie Bänder von links und rechts herein, beim Scrollen Parallax, die Box schwebt vor dem Bild), Einleitung (steht bei neuen Seiten und Projekten automatisch zuoberst, optional mit Überschrift, Textstil wählbar, Standard «Lead»; dient auch als Beschreibung für Google), Text (mit optionaler Überschrift H2/H3; fett, kursiv, Links und Buttons über markierten Text, Zwischentitel, Listen; optional aufklappbar), Bild, Bild + Text, Galerie (Raster mit Lightbox oder mit Link pro Bild, oder Slider mit ‹ 1 / 3 › zum Blättern), Alle Projekte (veröffentlichte Projekte automatisch als Bildraster mit Link, Anzahl und Projekte pro Zeile wählbar (Standard 4), als Raster, Karussell mit Endlos-Schleife oder Spaltenwechsel (alle Projekte auf einer Spur, die in ruhigen Schritten im Slalom durch die Spalten wandert; grosse Kacheln bis Hochformat 2:3, im Stand ist jede Kachel ganz sichtbar; zum Schluss eine Kachel «Dein Projekt?»; auf dem Handy ruhiges Raster; optional Filter nach Kategorie, Kunde und Jahr und Anzahl der Projekte auf der Trennlinie), Titel beim Darüberfahren oder darunter), Video (Upload, YouTube, Vimeo, MP4-Link, auch als stummer Loop; weitere Links im selben Block oder mehrere Video-Blöcke hintereinander werden zum Slider; Quelle wird aus dem Link erkannt), Links (Liste, z. B. Social Media; Figma-Links wahlweise als eingebettete Vorschau), Copyright (nur Footer, Jahr automatisch), Tools (Logos einfarbig mit Namen, als laufendes Band oder Raster), Kontaktformular (Name, E-Mail, Nachricht über Formspree, Meldung ohne Seitenwechsel, Spam-Schutz), Testimonial (Kasten mit rundem Foto; mehrere hintereinander werden zum Slider), Trennlinie (optional mit dem Favicon-Herz in der Mitte; Klick aufs Herz holt den nächsten Block in die Bildschirmmitte, ein zweiter Klick fährt wieder hoch)
- **Einstellungen pro Block** (Knopf oben rechts im Block): Hintergrund (Fläche, Akzent, Dunkel) als Band oder Fläche, Abstand oben und unten, **Breite**: ganze Breite, Hälfte oder Drittel, «Position» (links, Mitte, rechts) und **Ausrichtung** des Inhalts (linksbündig, mittig, rechtsbündig); schmale Blöcke stehen nebeneinander, auf dem Handy untereinander. Bild, Video und Linie wahlweise randlos
- **Vorlagen (Templates):** fertige Block-Abfolgen für neue Projekte/Seiten, eigene Vorlagen direkt aus dem Editor speichern
- **Layouts:** Projekte mit Standard (Titel, dann Titelbild), grossem Titelbild oben oder ohne Titelbild; Seiten ohne oder mit grossem Titelbild oben
- **Mediathek:** Bilder, Videos, Schriften und PDFs hochladen (auch per Ziehen), Ordner wie im Finder (als Kacheln, Doppelklick öffnet), Bilder- und Listenansicht, mehrere Dateien auswählen (mit Shift einen Bereich) und zusammen verschieben oder löschen (mit Warnung, wenn eine noch verwendet wird), Alt-Text DE/EN, Anzeige wo eine Datei verwendet wird, Original unverändert herunterladen. Bilder werden automatisch in 800/1600/2400 px als WebP gespeichert (schnelles Laden mit `srcset`). SVG (z. B. Logo) möglich, wird beim Hochladen bereinigt. In Galerien Alt-Text direkt beim Bild, mit Warnung, wenn er fehlt
- **Testimonials** als Block im Baukasten: Zitat, Name, Rolle, Firma, Bild und zugehöriges Projekt direkt im Block; Link «Zum Projekt», sobald das Projekt online ist
- **Kategorien** als feste Liste, pro Projekt mehrere wählbar, Filter auf der Website
- **Footer:** eigene Admin-Seite, aus Blöcken aufgebaut wie eine Seite (Text, Spalten, Bild, Buttons, Links, Copyright, Trennlinie, Abstand); gilt für alle Seiten und Projekte
- **Header:** eigene Admin-Seite. Im Editor jeder Seite steht der Header oben als gesperrter Block (nur ansehen, bearbeitet wird er unter «Header»). Menüpunkte zu Seiten, Projekten oder externen Links hinzufügen, mit ↑ ↓ sortieren, entfernen; eigener Text pro Punkt möglich. Entwürfe erscheinen nicht. Auf dem Handy automatisch Burger-Menü
- **Corporate Design Manual:** das Design-System an einem Ort. Farbliste mit Farbe, Name, Rolle und Einsatz: 7 feste Farben (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie; CSS-Variablen z. B. `--bg`, `--link`) und beliebig viele zusätzliche (`--x-name`); sortierbar, löschbar (gelöschte feste Farben nehmen eine Ersatzfarbe, Hintergrund und Text bleiben immer), Textstile wie in Figma: 6 Grundstile (H1, H2, H3, Lead, Body, Caption) und beliebig viele eigene (z. B. «Button», ergibt die Klasse `.t-button`). Pro Stil Schrift, Grösse Desktop und Mobile (in pt, px-Wert zur Kontrolle daneben; dazwischen wird die Schrift mit der Fensterbreite fliessend kleiner, mit CSS `clamp()`), Schriftschnitt, Zeilenhöhe, Laufweite und Farbe, mit Live-Vorschau. Dazu Abstände S/M/L und Breiten in px, Ecken-Rundung, Mobile-Breite, Logo und Favicon. Alles wird als CSS-Variablen ausgegeben (`inc/views/design.php`)
- **Scrollen:** normales Scrollen des Browsers, Kopfzeile verschwindet beim Runterscrollen. Parallax bei grossen Einzelbildern (Hero, Titelbild der Projekte, Bild, Bild + Text): das Bild bewegt sich in seinem Rahmen langsamer als die Seite, auf dem Handy schwächer. Respektiert «Bewegung reduzieren»
- **Responsive** von Handy bis grossem Bildschirm, auch im Admin
- **Mehrsprachig vorbereitet:** Englisch ist eingebaut, aber ausgeschaltet und im Admin ausgeblendet (einschalten über `english_enabled` in `inc/settings.php`); fehlende Übersetzungen zeigen Deutsch
- **SEO:** pro Seite Titel und Beschreibung mit Google-Vorschau und Zeichenzähler, eigenes Bild beim Teilen, «Nicht bei Google anzeigen» (z. B. Impressum); Hinweis bei Bildern ohne Alt-Text; vollständige Teilen-Vorschau (Open Graph, X), strukturierte Daten für Google (JSON-LD: Website, Person aus dem Profil, Projekte als kreatives Werk), Sitemap mit Titelbildern, `noindex` während der Testphase
- **Backup:** Datenbank im Admin herunterladen

## Vorgehen

1. **Planung:** Anforderungen formuliert, Plan in Phasen erstellt, Regeln für die Zusammenarbeit in `CLAUDE.md` festgehalten.
2. **Grundgerüst:** PHP und SQLite, Login, Admin-Bereich, Seiten und Projekte aus Blöcken.
3. **Sicherheit der Struktur:** nur der Ordner `public/` ist öffentlich, Code und Datenbank liegen ausserhalb.
4. **Corporate Design Manual:** Farben, Textstile wie in Figma (H1–Caption und eigene), Schriftgrössen in pt, Abstände in px, Live-Vorschau.
5. **Code aufgeräumt:** in vier Paketen (Logik, Admin-Seiten, Admin-JavaScript, Website), jeweils mit Vorher-nachher-Vergleich.
6. **Header und Footer:** als eigene Seiten, im Editor als gesperrte Blöcke sichtbar, mit Vorschau.
7. **Baukasten angepasst:** neu Einleitung, Text mit Überschrift, Links, Copyright, Testimonial; entfernt Fakten, Hero, Logos.
8. **Bedienung verbessert:** Titel als Block, Textstil-Etiketten, Block-Einstellungen oben rechts, Zuklappen per Klick, Löschen direkt im CMS, Speichern immer oben rechts, Vorlagen bei «+ Neu».
9. **SEO:** Google-Vorschau, Teilen-Bild, «Nicht bei Google», strukturierte Daten, Sitemap mit Bildern.
10. **Profil:** Angaben über mich, E-Mail und Passwort ändern.
11. **Ladezeit:** WebP automatisch, wichtigstes Bild zuerst, Komprimierung, Schriften vorladen.
12. **Medien:** SVG-Upload mit Bereinigung, Warnungen bei fehlendem Alt-Text.
13. **Absicherung:** Tests gegen eingeschleusten Code, Schutz vor leeren Block-Listen, Datenbank-Änderungen zuerst an einer Kopie getestet.
14. **Neue Blöcke und Bedienung:** Alle Projekte (Raster, Karussell, Spaltenwechsel), Tools, Kontaktformular, Figma-Vorschau; Formatierung (fett, kursiv, Farbe, Stil) überall; Blöcke zugeklappt, mit Griff verschieben.
15. **Animationen:** Einblenden beim Laden und Scrollen, Linien, die sich zeichnen, Parallax bei grossen Bildern, Herz-Intro auf der Startseite, Seitenübergänge; alles abschaltbar und mit Rücksicht auf «Bewegung reduzieren».
16. **Seite «Projekte»:** Spaltenwechsel (Projekte wandern im Slalom), Filter nach Kategorie, Kunde und Jahr (Seitenleiste von rechts, jedes Häkchen filtert sofort), Anzahl der Projekte und Herz auf der Trennlinie, eigenes Vorschaubild pro Projekt, «Nächstes Projekt» am Ende jeder Projektseite (automatisch in der Reihenfolge der Übersicht, nach dem letzten wieder das erste).
17. **Admin-Komfort:** Mediathek mit Ordnern, Sortierung und «Verwendet in», Suche im ganzen Admin (Cmd + K), ziehbare Spalten, Login mit Benutzername und «Passwort vergessen».

## Gestaltung

*(Gestalterische Dokumentation. Die Fakten unten stimmen mit dem Code überein; die Begründungen ergänzt du.)*

- **Grundidee:** *(ergänzen: Stimmung, Wirkung, Referenzen, Figma-Entwurf)*
- **Corporate Design Manual im Admin:** Farben haben Rollen (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie). Auf der Website werden nur diese Farben verwendet. *(ergänzen: warum Terracotta als Akzent)*
- **Typografie:** Textstile H1, H2, H3, Lead, Body, Caption und eigene Stile, Schrift TeX Gyre Termes (lokal eingebunden). *(ergänzen: warum diese Schrift)*
- **Leerraum:** grosszügige Abstände, Grundabstände im Admin einstellbar. *(ergänzen: Wirkung)*
- **Bewegung:** ruhig und zurückhaltend; Projekte als Spaltenwechsel, Linien zeichnen sich, Testimonials und Kontaktformular mit gezeichnetem Rahmen. *(ergänzen: warum Bewegung, was du bewusst weggelassen hast)*
- **Wichtige Entscheide und Iterationen:** *(ergänzen: z. B. Collage → Spaltenwechsel: Scrollen übernommen, dann wieder entfernt, weil …)*

## Projektplan und Prozess

*(Prozessuale Dokumentation)*

| Meilenstein | Datum | Stand |
|---|---|---|
| Kick-off, Proposal in Moodle | 19.10.2026 | *(ergänzen)* |
| Grundgerüst: PHP, SQLite, Login, Blöcke | 28.10.2026 | erledigt |
| Corporate Design Manual, Header, Footer | Oktober 2026 | erledigt |
| Animationen, Spaltenwechsel, Filter | November 2026 | erledigt |
| Online auf Infomaniak (sarinadaros.ch) | 02.11.2026 | erledigt |
| Coaching-Feedback | bis 04.12.2026 | offen |
| Prüfungen: Validierung, PHP 8.1, Sicherheit, Barrierefreiheit, Handy | *(ergänzen)* | offen |
| Dokumentation fertig, Repository öffentlich | bis 08.01.2027 | offen |

- **Arbeitsweise:** kleine Schritte, jede Änderung im Browser getestet und einzeln committet (Verlauf im Repository). Regeln für die Zusammenarbeit mit der KI-Assistenz in `CLAUDE.md`.
- **Coaching-Feedback:** *(ergänzen: was die Dozierenden gesagt haben und was du daraufhin geändert hast)*
- **Peer-Feedback / Tests mit anderen Personen:** *(ergänzen)*

## Technik

| Bereich | Wahl | Warum |
|---|---|---|
| Backend | PHP 8.1+ ohne Framework | läuft auf dem Infomaniak-Hosting, überschaubar |
| Datenbank | SQLite (eine Datei) | keine Einrichtung, einfaches Backup |
| Frontend | HTML, CSS, wenig JavaScript | volle Kontrolle über das Design |
| Admin | Vanilla JavaScript | keine Build-Tools nötig |
| Schrift | [TeX Gyre Termes](https://www.gust.org.pl/projects/e-foundry/tex-gyre/termes) (lokal in `public/assets/fonts/`, GUST Font License) | freie Schrift ähnlich Nimbus Roman, mit Kursiv und Fett, ohne externe Server |

Blöcke werden pro Seite als JSON gespeichert, übersetzbare Felder als `{"de": "...", "en": "..."}`.
Datenbank-Änderungen laufen über Migrationen (`PRAGMA user_version` in `inc/db.php`).

## Ordnerstruktur

Nur der Ordner `public/` ist im Internet erreichbar. Code, Datenbank und Config liegen daneben,
damit man sie nicht per Adresse aufrufen kann.

```
public/                      ÖFFENTLICH (die Domain zeigt auf diesen Ordner)
  index.php                  Eingang für alle öffentlichen Seiten (Adressen auswerten)
  assets/css/site.css        Design der Website (nutzt Variablen aus den Einstellungen)
  assets/js/site.js          Menü, Filter, Lightbox, Scrollen
  admin/                     Admin-Bereich (Übersicht, Editor, Mediathek, Kategorien, Vorlagen, Einstellungen)
  uploads/                   hochgeladene Dateien (nicht auf GitHub)
  .htaccess                  schöne Adressen, HTTPS, Sperren
inc/                         Logik: Datenbank, Login, Blöcke, Medien, Einstellungen
inc/views/                   Vorlagen der Website (Layout, Seite, Projekt, 404)
data/                        Datenbank (nicht auf GitHub)
config.php                   technische Grundeinstellungen
router.php                   nur lokal: ersetzt .htaccess beim PHP-Testserver
.htaccess                    Sicherheitsnetz: sperrt alles ausserhalb von public/
.vscode/                     Startbefehl für VS Code
```

## Lokal testen mit VS Code

### Einmalig: PHP installieren (Mac)

Im Terminal:

```bash
# Homebrew, falls noch nicht installiert: https://brew.sh
brew install php
php -v    # sollte 8.1 oder höher zeigen
```

### Starten

1. Ordner `portfolio-cms` in VS Code öffnen (**File → Open Folder…**)
2. **Terminal → Run Task… → CMS starten** (oder `Cmd+Shift+B`)
3. Im Browser öffnen: **http://localhost:8000/admin/**
4. Beim ersten Aufruf legst du deinen Admin-Zugang an (E-Mail + Passwort)
5. Die Website siehst du unter **http://localhost:8000/**

Stoppen: im Terminal-Fenster `Ctrl+C`.

Ohne VS Code-Task geht es auch direkt im Terminal (im Ordner `portfolio-cms`):

```bash
php -d upload_max_filesize=256M -d post_max_size=260M -S localhost:8000 -t public router.php
```

Tipp: `config.local.example.php` kopieren, Kopie `config.local.php` nennen. Dann siehst du lokal PHP-Fehler direkt im Browser.

### Neu beginnen

Server stoppen, `data/cms.sqlite` sowie die Dateien in `public/uploads/` löschen, Server wieder starten.

## Erste Schritte im Admin

1. **Corporate Design Manual:** Farben, Textstile, Abstände, Logo
2. **Einstellungen:** Name der Website, Icons
3. **Footer:** Links zu Social Media, E-Mail und Impressum, Copyright
4. **Kategorien** prüfen (Grafikdesign, Motion Design, Video, Social Media sind angelegt)
5. **Mediathek:** Ordner pro altem Projekt anlegen, Bilder hochladen, Alt-Text ergänzen
6. **Projekte → + Neu**, Vorlage wählen, Blöcke füllen, Status *Online*, Speichern
7. Seiten *Über mich*, *Kontakt*, *Impressum*, *Datenschutz* ausfüllen und auf *Online* stellen
8. **Header:** Menüpunkte zusammenstellen
9. Reihenfolge der Projekte in der **Übersicht** per Ziehen

## Online stellen (Infomaniak)

Die Website läuft auf **sarinadaros.ch** (Infomaniak Webhosting, PHP 8.4). So wurde sie am 02.11.2026 online gestellt:

0. **Sicherung:** `data/cms.sqlite` und `public/uploads/` kopiert. Die alte WordPress-Seite bleibt im Ordner `sites/sarinadaros.ch` liegen (Rückfallebene).
1. **Hochladen per SFTP** (FileZilla, Port 22) in einen neuen Ordner `sites/sarina-cms`: `data/`, `inc/`, `public/`, `config.php`, `.htaccess`. Nicht hochladen: `.git/`, `.vscode/`, `config.local.php`, `router.php`.
2. **Infomaniak → Website → Erweitert → Speicherort der Website:** `/sites/sarina-cms/public`. So sind nur die Dateien in `public/` per Adresse erreichbar.
3. **PHP-Version 8.4**, `allow_url_fopen` aus, nur die Endung `.php` als PHP ausführen (weniger Angriffsfläche).
4. **Vorher testen** über die Vorschau-URL von Infomaniak (Wartungsmodus dafür ausgeschaltet; die Domain zeigte zu diesem Zeitpunkt noch auf die alte Seite).
5. **DNS-Zone:** Die Einträge, die auf GitHub Pages zeigten (vier A-Einträge, CNAME `www`), ersetzt durch A `185.125.27.103`, AAAA `2001:1600:0:aaaa::80:3d` und CNAME `www → sarinadaros.ch`. E-Mail-Einträge (MX, SPF, DKIM, DMARC) unverändert.
6. **SSL-Zertifikat** (Let's Encrypt) für `sarinadaros.ch` und `www.sarinadaros.ch`, verlängert sich automatisch. `.htaccess` leitet auf HTTPS und auf die Adresse ohne `www` weiter.
7. **Im Online-Admin:** *Einstellungen → Adresse der Website* auf `https://sarinadaros.ch`. Getestet: Login, Passwort vergessen (E-Mail), Kontaktformular, alle Seiten, Handy.
8. **Später:** «vor Google verstecken» ausschalten, sobald Impressum und Datenschutz fertig sind.

### Updates

- **Code** (Design, Animationen, Funktionen): lokal ändern und testen, committen, dann nur die geänderten Dateien per SFTP nach `sites/sarina-cms/` hochladen.
- **Inhalte** (Texte, Bilder, Projekte): nur noch im Online-Admin. `data/` und `public/uploads/` nie vom Mac auf den Server hochladen, sonst werden Online-Inhalte überschrieben.

## Sicherheit

- Passwörter mit `password_hash()`, Sitzung mit `HttpOnly`/`SameSite`
- Jedes Formular und jede Admin-Anfrage mit CSRF-Token
- Alle Ausgaben mit `htmlspecialchars()`; formatierter Text wird beim Speichern auf erlaubte Tags reduziert
- Uploads: Endung **und** Dateiinhalt werden geprüft, zufällige Dateinamen, in `uploads/` wird kein PHP ausgeführt. SVG-Dateien werden bereinigt (keine Skripte, keine Links nach aussen, keine XML-Entities) und mit strenger Content-Security-Policy ausgeliefert
- Nur `public/` ist öffentlich; Code, Datenbank und Config liegen ausserhalb. Zusätzlich sind interne Dateien (`.md`, `.sqlite`, `.git` usw.) gesperrt
- Immer HTTPS (Weiterleitung und HSTS), Sicherheits-Header gegen Einbetten und Zugriff auf Kamera/Mikrofon
- Content-Security-Policy: Skripte nur von der eigenen Website, Videos nur von YouTube/Vimeo
- Admin: Abmeldung nach 4 Stunden ohne Aktivität, Login-Sperre nach 5 Fehlversuchen, Einrichtung auf dem Server gesperrt
- Besucher bekommen keine Cookies; YouTube läuft über `youtube-nocookie.com`, Vimeo mit «Do not track»; Ausnahme: eingebettete Figma-Vorschauen laden Figma direkt (in der Datenschutzerklärung erwähnen)

## Learnings, Schwierigkeiten, Ressourcen

*(Hier während des Projekts ergänzen.)*

- Learnings:
- Schwierigkeiten:
- Ressourcen: PHP-Handbuch (php.net), MDN Web Docs, Lenis-Dokumentation, Claude (Anthropic) als Coding-Assistenz
