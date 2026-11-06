# Prozess-Dokumentation

Arbeitsprozess, Entscheide und Reflexion zum Portfolio-CMS. Zurück zur [README](../README.md).

## Vorgehen

Ich habe in kleinen Schritten gearbeitet: eine Änderung, im Browser testen, committen. Die KI-Assistenz (Claude Code) hat den Code geschrieben, ich habe entschieden, getestet und das Design vorgegeben. Die Regeln dafür stehen in [`CLAUDE.md`](../CLAUDE.md). Vieles ist erst beim Ausprobieren entstanden.

## Meilensteine

| Meilenstein | Datum |
|---|---|
| Kick-off, Proposal in Moodle | 19.10.2026 |
| Grundgerüst: PHP, SQLite, Login, Blöcke | 28.10.2026 |
| Corporate Design Manual, Header, Footer, Animationen, Spaltenwechsel, Filter | Oktober/November 2026 |
| Online auf sarinadaros.ch, Google Search Console | 02.–03.11.2026 |
| Coaching-Feedback | bis 04.12.2026 |
| Dokumentation fertig, Repository öffentlich | bis 08.01.2027 |

## Gestaltung

- **Grundidee:** angelehnt an das Design meiner Bewerbung. Ruhig, viel Leerraum, die Projekte stehen im Vordergrund.
- **Vorgehen:** Auf Pinterest habe ich Vorlagen von Bewerbungen und Websites gesammelt und daraus ein Moodboard erstellt. Von dort kam die Inspiration. Claude habe ich jeweils beschrieben, wie es in diesem Stil aussehen soll, und die Varianten im Browser beurteilt.
- **Fokus Handy:** Die Seite sollte vor allem auf dem Handy gut aussehen. Darum hat sie eine eigene, kompakte Anordnung statt einer verkleinerten Desktop-Ansicht (Hero untereinander, Footer in zwei Spalten, Projekte als ruhiges Raster).
- **Farben:** nur Farben aus dem Corporate Design Manual, jede mit einer Rolle (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie). Akzent Terracotta, so habe ich ihn in meiner Bewerbung definiert.
- **Typografie:** TeX Gyre Termes, lokal eingebunden, Textstile H1 bis Caption wie in Figma. Die Schrift stammt von meinem Moodboard.
- **Bewegung:** ruhig und eher langsam, nichts soll vom Inhalt ablenken. Bewegungen, die das Scrollen anhalten oder übernehmen, habe ich wieder entfernt.

## Entscheide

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

## Online stellen (02.11.2026)

Die Domain zeigte noch auf meine alte Seite bei GitHub Pages. GitHub Pages ist gratis, kann aber kein PHP ausführen. Darum läuft das CMS jetzt bei Infomaniak, wo ich schon Hosting hatte. Ich habe die Seite zuerst über die Vorschau-Adresse getestet, dann die DNS-Einträge umgestellt und das SSL-Zertifikat aktiviert. Dazu kamen eine eigene Adresse `kontakt@sarinadaros.ch` (Weiterleitung auf Gmail), Impressum und Datenschutz, Alt-Texte für alle Bilder, eine `robots.txt` mit Sitemap und die Anmeldung bei der Google Search Console.

## Feedback und Tests

- **Coaching-Feedback:** klar und übersichtlich.
- **Tests mit anderen Personen:** Familie und Freunde haben die Seite ausprobiert.

## Reflexion

*(folgt)*
