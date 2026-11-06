# Prozess-Dokumentation

Wie das Portfolio-CMS entstanden ist: Vorgehen, Gestaltung, Entscheide und Reflexion.
Die [README](../README.md) beschreibt das Ergebnis, diese Datei den Weg dorthin.

**Inhalt**

0. [Proposal](#0-proposal)
1. [Vorgehen](#1-vorgehen)
2. [Meilensteine](#2-meilensteine)
3. [Gestaltung](#3-gestaltung)
4. [Entscheide](#4-entscheide)
5. [Probleme und Lösungen mit Bildern](#5-probleme-und-lösungen-mit-bildern)
6. [Online stellen](#6-online-stellen)
7. [Feedback und Tests](#7-feedback-und-tests)
8. [Reflexion](#8-reflexion)

---

## 0. Proposal

> *Was ich zu Beginn geplant habe (Kick-off, 19.10.2026) und was daraus geworden ist. Der Text ist mein ursprüngliches Proposal.*

### Projekttitel

Eigener Baukasten – ein selbst entwickeltes CMS für mein Portfolio

### Fragestellung

Wie kann ich als Designerin ein eigenes, möglichst einfaches Content-Management-System entwickeln, mit dem ich mein Portfolio ohne WordPress selbst pflegen kann? Und wie weit komme ich dabei mit KI-gestütztem Vibecoding?

### Ausgangslage

Mein bestehendes Portfolio (sarinadaros.ch) soll komplett neu aufgesetzt und rebranded werden. Künftig möchte ich neue Projekte selbstständig über ein eigenes CMS erfassen, ohne den Code anzufassen.

### Erwartete Ergebnisse

- Ein eigenes CMS mit geschütztem Admin-Bereich (Login), in dem ich Projekte und Seiten erstellen, bearbeiten und veröffentlichen sowie Bilder und Videos hochladen kann
- Ein modularer Baukasten, mit dem sich Projektseiten aus Blöcken zusammensetzen lassen (z. B. Text, Bild, Video, Galerie)
- Ein neu gestaltetes, schlichtes Portfolio in HTML und CSS mit Fokus auf flüssiges Scrolling
- Die Inhalte des alten Portfolios werden über das neue CMS übertragen. Das ist zugleich der Praxistest des Systems.
- Optional: Mehrsprachigkeit (DE/EN)
- Das Projekt ist online auf einer Subdomain von sarinadaros.ch und ersetzt später die bestehende Website
- Ein öffentliches GitHub-Repository mit README (Beschreibung, Learnings, Schwierigkeiten, Ressourcen)

### Was daraus geworden ist

| Geplant | Umgesetzt |
|---|---|
| CMS mit Login, Projekte und Seiten, Bilder und Videos | **erreicht**, dazu Vorschau, Vorlagen, Papierkorb, Mediathek mit Ordnern und Alt-Texten, Backup |
| Baukasten aus Blöcken | **erreicht**, 13 Block-Typen, dazu Corporate Design Manual für Farben, Schriften und Abstände |
| schlichtes Portfolio mit flüssigem Scrolling | **erreicht**, ohne zusätzliche Scroll-Bibliothek: normales Scrollen mit ruhigen Animationen und Parallax |
| alte Inhalte übertragen | **erreicht**, alle Projekte über den Admin erfasst; der Praxistest hat viele Verbesserungen ausgelöst |
| optional: Mehrsprachigkeit DE/EN | **vorbereitet**: Texte können Deutsch und Englisch speichern, die englische Version ist im Admin abschaltbar und im Moment aus |
| online auf einer Subdomain, später Ersatz der alten Website | **geändert**: direkt auf sarinadaros.ch, die alte Website ist bereits ersetzt (02.11.2026) |
| öffentliches GitHub-Repository mit README | **in Arbeit**, wird bis zur Abgabe öffentlich |

---

## 1. Vorgehen

> *Wie ich gearbeitet habe und wie die Arbeit zwischen mir und der KI aufgeteilt war.*

Ich bin Designerin, keine Programmiererin. Den Code hat die KI-Assistenz Claude Code geschrieben, ich habe entschieden, gestaltet und getestet.

| Schritt | Was ich gemacht habe |
|---|---|
| 1. Beschreiben | in eigenen Worten sagen, was ich möchte, oft mit Screenshot |
| 2. Varianten | bei Gestaltungsfragen 2–3 Vorschläge ansehen und einen auswählen |
| 3. Testen | im Browser prüfen, auch in der Handy-Ansicht |
| 4. Verbessern | Feedback geben, bis es stimmt |
| 5. Sichern | Commit in VS Code mit kurzer Nachricht, nur geänderte Dateien hochladen |

Die Regeln für die Zusammenarbeit stehen in [`CLAUDE.md`](../CLAUDE.md), z. B. «kleine Schritte», «das Design entscheide ich», «Sicherheit immer einhalten».

---

## 2. Meilensteine

> *Wann welcher Teil fertig war.*

| Datum | Meilenstein |
|---|---|
| 19.10.2026 | Kick-off, Proposal in Moodle |
| 28.10.2026 | Grundgerüst: PHP, SQLite, Login, Blöcke |
| Oktober/November 2026 | Corporate Design Manual, Header, Footer, Animationen, Spaltenwechsel, Filter |
| 02.–03.11.2026 | Online auf sarinadaros.ch, Google Search Console |
| bis 04.12.2026 | Coaching-Feedback |
| bis 08.01.2027 | Dokumentation fertig, Repository öffentlich |

---

## 3. Gestaltung

> *Woher die Gestaltung kommt und nach welchen Regeln sie aufgebaut ist.*

### Grundidee

- angelehnt an das Design meiner **Bewerbung**, damit alles einheitlich wirkt
- ruhig, viel Leerraum, die Projekte stehen im Vordergrund
- **Fokus Handy:** eigene, kompakte Anordnung statt einer verkleinerten Desktop-Ansicht (Hero untereinander, Footer in zwei Spalten, Projekte als ruhiges Raster)

### Moodboard

Auf Pinterest habe ich Vorlagen von Bewerbungen und Websites gesammelt und daraus ein Moodboard erstellt. Claude habe ich jeweils beschrieben, wie es in diesem Stil aussehen soll.

*Bilder: Inspiration, Quelle Pinterest. Die Rechte liegen bei den jeweiligen Urheberinnen und Urhebern.*

| Hero: Bild und Farbfläche | Galerie | Galerie 2 |
|---|---|---|
| ![Inspiration Hero](screenshots/inspo%20hero.png) | ![Inspiration Galerie](screenshots/inspo%20gallerie.png) | ![Inspiration Galerie 2](screenshots/inspo%20gallerie%202.png) |

| Karussell | Zitat | Testimonial |
|---|---|---|
| ![Inspiration Karussell](screenshots/inspo%20karousell.png) | ![Inspiration Zitat](screenshots/inspo%20zitat.png) | ![Inspiration Testimonial](screenshots/inspo%20zitat%201.png) |

### Farben, Schrift, Bewegung

| Thema | Entscheid |
|---|---|
| **Farben** | nur Farben aus dem Corporate Design Manual, jede mit einer Rolle (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie). Akzent Terracotta, so habe ich ihn in meiner Bewerbung definiert. |
| **Schrift** | TeX Gyre Termes, lokal eingebunden, Textstile H1 bis Caption wie in Figma. Die Schrift stammt von meinem Moodboard. |
| **Bewegung** | ruhig und eher langsam, nichts soll vom Inhalt ablenken. Bewegungen, die das Scrollen anhalten oder übernehmen, habe ich wieder entfernt. |

**Vom Farbfeld zur Farbrolle:** Zuerst gab es im Admin nur einzelne Farbfelder, ohne klare Aufgabe. Danach habe ich jeder Farbe eine Rolle und einen Namen gegeben.

| Vorher: Farbfelder ohne Rollen | Nachher: Rollen mit Namen |
|---|---|
| ![Farben im Admin ohne Rollen, mit Kontrast-Warnungen](screenshots/manuel%20alt.png) | ![Farbrollen mit Namen, im Chat mit Claude definiert](screenshots/manuel%20neu.png) |

---

## 4. Entscheide

> *Was ich zuerst versucht habe, warum es nicht gepasst hat und wofür ich mich entschieden habe.*

Vieles ist erst beim Ausprobieren entstanden. Die wichtigsten Entscheide:

| Thema | Erster Versuch | Problem | Entscheid |
|---|---|---|---|
| **Projektübersicht** | Collage, Bilder fahren beim Scrollen mit | Scrollen fühlte sich gezogen an, Projekte wurden übersehen | **Spaltenwechsel:** alle Projekte auf einer Spur, ruhige Schritte (4,5 s Bewegung, 2,5 s Pause), am Schluss «Dein Projekt?» |
| **Bildformat Übersicht** | Kacheln passend auf einen Bildschirm | Bilder zu klein | grösser, bis Hochformat 2:3; Karussell auf Home einheitlich in 4:5 |
| **Filter** | Dropdowns auf der Trennlinie | Auswahl lag über den Projekten, wirkte unsauber | **Seitenleiste von rechts**, jedes Häkchen filtert sofort |
| **Startseite: Intro** | Herz schlägt | Schlag wirkte zu laut | Herz **atmet** ruhig, 1,1 s, Klick überspringt |
| **Startseite: Hero** | Box zeichnet sich, Kreis, Hereinschieben beim Scrollen, Seite angehalten | wirkte unruhig oder «gepinnt», auf dem Handy nicht kompakt | Bild und Box gleiten beim Laden von links und rechts herein, beim Scrollen **Parallax**; auf dem Handy untereinander |
| **Projektseiten** | — | man musste zurück zur Übersicht | **«Nächstes Projekt»** am Ende, grosser Titel, Linien zeichnen sich |
| **Kontaktformular** | Rahmen zeichnet sich beim Scrollen | zu spät, unruhig | zwei Striche treffen sich, Felder leicht versetzt, gleich beim Laden |
| **Blöcke beim Laden** | Einblenden per Script | Blöcke blitzten kurz auf und verschwanden wieder | Blöcke sind von Anfang an versteckt (kleines Script im Kopf der Seite) |
| **Ladezeit** | Original-Bilder im `srcset` | grosse Bildschirme luden bis 8000 px breite PNGs | nur noch WebP-Versionen bis 2400 px |

---

## 5. Probleme und Lösungen mit Bildern

> *Ausgewählte Probleme mit Screenshot, Ursache und Lösung.*

### Filter: vom Dropdown zur Seitenleiste

![Filter als Dropdown über den Projekten](screenshots/filter.png)

- **Problem:** Die Auswahl öffnete sich über den Projekten und wirkte unsauber.
- **Lösung:** Der Filter öffnet sich jetzt als Seitenleiste von rechts, wie ein eigenes Fenster. Jedes Häkchen filtert sofort.

### Projektseite: Aufklapp-Abschnitte

| Desktop | Handy |
|---|---|
| ![Projektseite mit Aufklapp-Abschnitten, Desktop](screenshots/version%20auflistung%20alt.png) | ![Projektseite mit Aufklapp-Abschnitten, Handy](screenshots/ansicht%20auflistung%20mobile.png) |

- **Zwischenstand:** Prozess, Team, Meine Rolle, Ergebnis und Erkenntnisse als Abschnitte zum Aufklappen.
- **Geprüft:** in der Handy-Ansicht des Browsers (393 × 852 px), ob Abstände und Linien auch klein funktionieren.

### YouTube: «Fehler 153»

![YouTube-Video zeigt Fehler 153](screenshots/fehler%20youtube%20anzeige.png)

- **Problem:** Eingebettete YouTube-Videos zeigten nur «Fehler bei der Konfiguration des Videoplayers».
- **Ursache:** YouTube braucht die Adresse der Website. Die strenge Sicherheitseinstellung hat sie nicht mitgeschickt.
- **Lösung:** Das Video sendet jetzt nur die Domain mit (`referrerpolicy="strict-origin-when-cross-origin"`), weiterhin über `youtube-nocookie.com`, also ohne Cookies.

### Admin: Editor und Mediathek

| Werkzeugleiste jedes Blocks | Ordner in der Mediathek |
|---|---|
| ![Werkzeugleiste der Blöcke im Editor](screenshots/navigation%20bauelemente.png) | ![Ordner in der Mediathek](screenshots/ordner%20admin%20sidebar.png) |
| Einstellungen (Hintergrund, Abstände), verschieben, duplizieren, zuklappen, löschen | Bilder nach Projekt in Ordnern, mit Anzahl Dateien |

---

## 6. Online stellen

> *Wie die Website von meinem Mac auf den Server und unter meine Domain gekommen ist.*

**Ausgangslage:** Die Domain sarinadaros.ch zeigte auf meine alte Seite bei GitHub Pages. GitHub Pages ist gratis, kann aber kein PHP ausführen. Darum läuft das CMS jetzt bei Infomaniak, wo ich schon Hosting hatte.

| Nr. | Schritt | Datum |
|---|---|---|
| 1 | Dateien per SFTP (FileZilla) in einen eigenen Ordner hochladen | 02.11.2026 |
| 2 | Speicherort auf `public/` setzen, PHP 8.4 einstellen | 02.11.2026 |
| 3 | über die Vorschau-Adresse von Infomaniak testen | 02.11.2026 |
| 4 | DNS-Einträge von GitHub auf Infomaniak umstellen, GitHub Pages abschalten | 02.11.2026 |
| 5 | SSL-Zertifikat (Let's Encrypt) aktivieren, `www` auf die Adresse ohne `www` weiterleiten | 02.11.2026 |
| 6 | eigene Adresse `kontakt@sarinadaros.ch` (Weiterleitung auf Gmail), Impressum und Datenschutz | 02.11.2026 |
| 7 | Alt-Texte für alle Bilder | 03.11.2026 |
| 8 | Google Search Console, Sitemap und `robots.txt` | 03.–06.11.2026 |
| 9 | Backup: Datenbank und Bilder in OneDrive | 06.11.2026 |

**Seither gilt:** Code lokal ändern, testen, committen und nur geänderte Dateien hochladen. Inhalte bearbeite ich nur noch im Online-Admin.

---

## 7. Feedback und Tests

> *Wer die Seite angeschaut hat und was zurückkam.*

| Von wem | Rückmeldung |
|---|---|
| Coaching | klar und übersichtlich |
| Familie und Freunde | haben die Seite auf Handy und Computer ausprobiert |

---

## 8. Reflexion

> *Rückblick: was gut lief, was ich anders machen würde.*

*(folgt)*
