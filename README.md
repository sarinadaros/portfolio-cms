# Eigener Baukasten – ein selbst entwickeltes CMS für mein Portfolio

Ein eigenes, schlankes Content-Management-System (CMS) für mein Portfolio, ohne WordPress.
Projekt im Modul Interaktive Medien 5 an der FHGR, Sarina Da Ros.

| | |
|---|---|
| **Online** | [sarinadaros.ch](https://sarinadaros.ch) |
| **Prozess-Dokumentation** | [docs/prozess.md](docs/prozess.md): Vorgehen, Gestaltung, Entscheide |
| **Abgabe** | 08.01.2027 |

**Inhalt:** [1. Kurzbeschreibung](#1-kurzbeschreibung) · [2. Projektidee](#2-projektidee) · [3. Screenshots](#3-screenshots) · [4. Technik](#4-technik) · [5. Setup](#5-setup) · [6. Learnings](#6-learnings) · [7. Schwierigkeiten](#7-schwierigkeiten) · [8. Ressourcen](#8-ressourcen)

---

## 1. Kurzbeschreibung

> *Was das Projekt ist und was es kann, auf einen Blick.*

**Fragestellung:** Wie kann ich als Designerin ein eigenes, möglichst einfaches Content-Management-System entwickeln, mit dem ich mein Portfolio ohne WordPress selbst pflegen kann? Und wie weit komme ich dabei mit KI-gestütztem Vibecoding?

Das CMS hat zwei Teile:

| Teil | Für wen | Was es kann |
|---|---|---|
| **Website** | Besucherinnen und Besucher | Seiten und Projekte aus Blöcken (Hero, Text, Bild, Galerie, Video mit Ton-Knopf, Projekte, Kontaktformular u. a.), Projektübersicht als «Spaltenwechsel» mit Filter, «Nächstes Projekt», ruhige Animationen, für das Handy optimiert, keine Cookies |
| **Admin** | ich (und Gäste mit «Nur ansehen», z. B. für die Bewertung) | Login mit mehreren Nutzern und Rollen (Admin, Nur ansehen), Editor mit Blöcken und Vorschau, Corporate Design Manual (Farben, Schriften, Abstände an einem Ort), Mediathek mit Ordnern (Umschalter «Ordner / Alle Medien»), Filter «Alt-Text fehlt» und «Nicht verwendet», Bilder zuschneiden (mit «Auf Original zurücksetzen»), Alt-Texten und automatisch verkleinerten Bildern, Backup |

---

## 2. Projektidee

> *Warum es die Website gibt und für wen sie gedacht ist.*

- **Ausgangslage:** Für meine Bewerbung habe ich ein eigenes Design mit Lebenslauf gestaltet. Die Website sollte im gleichen Design erscheinen, damit alles einheitlich wirkt.
- **Zielgruppe:** Kreative sowie Auftraggeberinnen und Auftraggeber.
- **Ziel:** Wer die Seite besucht, soll mich kennenlernen und sehen, welche Projekte ich bereits umgesetzt habe. Übersichtlich und ansprechend, vor allem auf dem Handy.
- **Warum ein eigenes CMS:** Ich wollte Inhalte selbst pflegen und das Design an einem Ort festlegen, ohne Code und ohne die Vorgaben eines grossen Systems wie WordPress.

---

## 3. Screenshots

> *Wie Website und Admin aussehen. Weitere Bilder (Moodboard, Probleme, vorher/nachher) stehen in der [Prozess-Dokumentation](docs/prozess.md#5-probleme-und-lösungen-mit-bildern).*

**Website: Projektseite**

| Desktop | Handy |
|---|---|
| ![Projektseite mit Aufklapp-Abschnitten, Desktop](docs/screenshots/version%20auflistung%20alt.png) | ![Projektseite mit Aufklapp-Abschnitten, Handy](docs/screenshots/ansicht%20auflistung%20mobile.png) |

**Admin**

| Editor: Werkzeugleiste jedes Blocks | Mediathek mit Ordnern | Corporate Design Manual: Farben |
|---|---|---|
| ![Werkzeugleiste der Blöcke im Editor](docs/screenshots/navigation%20bauelemente.png) | ![Ordner in der Mediathek](docs/screenshots/ordner%20admin%20sidebar.png) | ![Farben im Corporate Design Manual mit Kontrast-Prüfung](docs/screenshots/manuel%20alt.png) |
| Einstellungen, verschieben, duplizieren, zuklappen, löschen | Bilder nach Projekt sortiert | jede Farbe mit Kontrast zum Hintergrund |

---

## 4. Technik

> *Womit das CMS gebaut ist und warum genau so.*

| Bereich | Wahl | Warum |
|---|---|---|
| Programmiersprache | PHP 8.4, ohne Framework | läuft auf meinem Hosting, der Code bleibt überschaubar |
| Datenbank | SQLite (eine Datei, kein eigener Datenbank-Server nötig), Zugriff mit PDO und vorbereiteten Abfragen, Aufbau über nummerierte Migrationen | keine Einrichtung nötig, Backup = Datei kopieren; vorbereitete Abfragen schützen vor SQL-Injection; Migrationen ändern die Struktur Schritt für Schritt, Inhalte bleiben erhalten |
| Darstellung | HTML, CSS, Vanilla JavaScript | volle Kontrolle über das Design, keine Build-Tools |
| Schrift | [TeX Gyre Termes](https://www.gust.org.pl/projects/e-foundry/tex-gyre/termes) | frei nutzbar, lokal eingebunden, keine externen Server |
| Hosting | Infomaniak (Schweiz), SSL von Let's Encrypt | Hosting war vorhanden, Daten bleiben in der Schweiz |

**Ordner im Repository**

| Ordner / Datei | Inhalt | Öffentlich erreichbar? |
|---|---|---|
| `public/` | Startpunkt der Website, Admin, CSS, JavaScript, Bilder | ja, nur dieser Ordner |
| `inc/` | Logik: Datenbank, Login, Blöcke, Medien, Einstellungen | nein |
| `inc/views/` | Vorlagen der Website (Layout, Seite, Projekt, 404) | nein |
| `data/` | Datenbank mit allen Inhalten, **nicht auf GitHub** | nein |
| `config.php` | technische Grundeinstellungen, ohne Passwörter | nein |
| `docs/` | Dokumentation und Screenshots | nein |

**Sicherheit**

| Massnahme | Warum |
|---|---|
| nur `public/` ist per Adresse erreichbar | Code, Datenbank und Einstellungen sind von aussen nicht abrufbar |
| Passwörter nur als Hash gespeichert | auch bei einem Datenleck sind sie nicht lesbar |
| CSRF-Schutz bei jedem Formular | niemand kann im Admin etwas «im Namen» der Anmeldung auslösen |
| alle Ausgaben escaped, Uploads geprüft | kein eingeschleuster Code über Texte oder Dateien |
| Login-Sperre nach mehr als 5 Fehlversuchen in 15 Minuten | erschwert das Erraten von Passwörtern |
| immer HTTPS | Verbindung ist verschlüsselt |
| keine Cookies für Besucher | Datenschutz, kein Cookie-Banner nötig (YouTube über `youtube-nocookie.com`; Ausnahme: Figma-Vorschauen) |
| keine sensiblen Daten auf GitHub | Datenbank, Uploads und persönliche Einstellungen sind in `.gitignore` ausgeschlossen |

---

## 5. Setup

> *Wie man das Projekt selbst startet.*

**Lokal (Mac)**

```bash
brew install php                              # einmalig
php -S localhost:8000 -t public router.php    # im Projektordner
```

Dann http://localhost:8000/admin/ öffnen. Beim ersten Aufruf wird der Admin-Zugang angelegt.

**Online (Infomaniak)**

1. `data/`, `inc/`, `public/`, `config.php` und `.htaccess` per SFTP in einen eigenen Ordner hochladen
2. Speicherort der Website auf `…/public` setzen, PHP 8.4 wählen
3. Domain per DNS verbinden, SSL-Zertifikat aktivieren
4. Im Admin unter *Einstellungen* die Adresse der Website eintragen

**Updates:** Code lokal ändern, testen, committen und nur die geänderten Dateien hochladen. Inhalte werden nur im Online-Admin bearbeitet.

---

## 6. Learnings

> *Was ich in diesem Projekt gelernt habe.*

**Eine Website betreiben, nicht nur gestalten**
Zu einer Website gehört mehr als das Design: Hosting, Domain, DNS, SSL-Zertifikat, PHP-Version und eine eigene Mailadresse. Dazu kommen SEO mit Seitentiteln, Beschreibungen und Alt-Texten sowie die Google Search Console.

**Datenschutz von Anfang an mitdenken**
Meine E-Mail-Adresse steht nicht direkt als Link auf der Seite, damit sie nicht so leicht von Spam-Bots gesammelt wird. Die Website setzt keine Cookies, das Hosting ist in der Schweiz und die Datenschutzerklärung habe ich selbst geschrieben.

**Arbeiten mit KI**
Zeigen ist schneller als beschreiben: Ich habe über 60 Screenshots geschickt. Am besten funktionierte es, Varianten vorschlagen zu lassen und dann selbst zu entscheiden. Vorbilder zu nennen hilft ebenfalls, zum Beispiel «wie beim Bearbeiten von Fotos auf dem iPhone» für das Zuschneiden mit «Auf Original zurücksetzen».

**Benutzerfreundlichkeit entsteht beim Benutzen**
Viele Verbesserungen im Admin kamen erst, als ich selbst damit gearbeitet habe: weniger Kästen, ?-Hinweise zur Erklärung, eine einzige Leiste in der Mediathek und ein «Bearbeiten»-Zugang direkt nach dem Login usw.

---

## 7. Schwierigkeiten

> *Was schwierig war und wie ich damit umgegangen bin. Ausführlich mit Bildern in der [Prozess-Dokumentation](docs/prozess.md#5-probleme-und-lösungen-mit-bildern).*

**Git und GitHub am Anfang**
Beim ersten Hochladen lud «Commit & Sync» ewig, danach sah alles leer aus. Ich wunderte mich auch, warum meine Inhalte nicht auf GitHub waren. Die Lösung: Datenbank und Bilder gehören absichtlich nicht dorthin. Auf GitHub liegt nur der Code, die Inhalte bleiben auf dem Server.

**Animationen und Details, die ruhig wirken sollen**
Bis die Animationen ruhig genug waren, brauchte es viele Runden, allein sechsmal «noch langsamer». Jede Änderung hatte Nebenwirkungen: Das Laufband stoppte, oder ein Block war beim Laden sofort sichtbar und sah aus wie ein Fehler. Gleich war es bei pixelgenauen Details, zum Beispiel bei den Ordnersymbolen in der Mediathek. Ich habe gelernt, in kleinen Schritten zu ändern und nach jedem Schritt zu testen.

**Fehler, deren Ursache man nicht sieht**
Ein YouTube-Video wurde nicht angezeigt (Fehler 153), und die Schrift sah online anders aus als bei mir. Der Grund: Die Schrift war von Adobe und nur auf meinem Mac installiert. Ich habe sie durch die frei nutzbare TeX Gyre Termes ersetzt, die direkt auf der Website eingebunden ist. Seitdem frage ich bei einem Fehler zuerst, woher er kommt, statt nur das Symptom zu beheben.

**Online stellen**
GitHub Pages wäre gratis gewesen, unterstützt aber kein PHP, deshalb bin ich zu Infomaniak gewechselt. Beim Hochladen mit FileZilla war ich vorsichtig und habe trotzdem einmal doppelte Ordner (`inc/inc`) erzeugt, die ich danach repariert habe.

**Ordnung und Backups**
Mit der Zeit hatte ich mehrere Projektordner (Upload, Backup, Arbeitsordner) und wusste nicht mehr genau, welcher wofür ist. Ausserdem dachte ich zuerst, ein Backup sichere alles. Inzwischen gibt es einen klaren Arbeitsordner, und Datenbank und Bilder werden getrennt gesichert.

---

## 8. Ressourcen

> *Welche Hilfsmittel und Quellen ich verwendet habe.*

| Ressource | Wofür |
|---|---|
| Claude Code (Anthropic) | Coding-Assistenz: Ich habe Design und Entscheide vorgegeben und getestet, Claude hat den Code geschrieben. Regeln dafür in [`CLAUDE.md`](CLAUDE.md). |
| PHP-Handbuch ([php.net](https://www.php.net/manual/de/)) | PHP-Funktionen nachschlagen |
| [MDN Web Docs](https://developer.mozilla.org/de/) | HTML, CSS und JavaScript nachschlagen |
| Pinterest | Moodboard und Inspiration |
| TeX Gyre Termes (GUST Font License) | Schrift der Website |
