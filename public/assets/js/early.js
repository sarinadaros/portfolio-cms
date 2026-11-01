/*
 * Läuft im <head>, bevor die Seite gezeichnet wird: meldet, dass JavaScript an ist.
 * site.css versteckt damit Blöcke, die beim Scrollen einblenden, schon von Anfang an
 * (sonst sind sie kurz sichtbar und verschwinden wieder, bis site.js geladen ist).
 */
document.documentElement.classList.add('js');
