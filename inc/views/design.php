<?php
/*
 * Corporate Design Manual und Einstellungen als CSS-Variablen.
 * Das eigentliche Design steht in public/assets/css/site.css und nutzt diese Variablen.
 * Textstil «h1» ergibt z. B. --h1-font, --h1-size, --h1-weight, --h1-lh, --h1-ls, --h1-color.
 * Die Grundstile (h1 … caption) wendet site.css an. Für eigene Stile entsteht hier die Klasse .t-kürzel.
 */
$defaults = setting_defaults();

$size = fn (string $key) => css_size(setting($key), $defaults[$key]);

$styles = type_styles();
$breakpoint = max(320, min(1400, (int) setting('mobile_breakpoint', 768)));

// Schriftgrössen fliessend: ab 375 px Fensterbreite die Mobile-Grösse, bis zur Inhaltsbreite stufenlos
// grösser bis zur Desktop-Grösse. So bleiben die Proportionen gleich, ohne Sprung.
$fluidFrom = 375;
$fluidTo = max(600, min(2400, (int) setting('content_width', 1360)));
$fluid = function (string $desktop, string $mobile) use ($fluidFrom, $fluidTo): string {
    $d = size_in_px($desktop);
    $m = size_in_px($mobile);
    if ($d === $m) {
        return $desktop;
    }
    $slope = ($d - $m) / ($fluidTo - $fluidFrom);           // px pro px Fensterbreite
    $base = round($m - $slope * $fluidFrom, 2);
    $vw = round($slope * 100, 4);
    return 'clamp(' . min($d, $m) . 'px, calc(' . $base . 'px + ' . $vw . 'vw), ' . max($d, $m) . 'px)';
};

$vars = '';
$customClasses = '';
$fontFace = '';
foreach ($styles as $key => $st) {
    // Hochgeladene Schrift nur einmal einbinden, auch wenn mehrere Stile sie verwenden
    $face = font_face_css($st['font']);
    if (!str_contains($fontFace, $face)) {
        $fontFace .= $face;
    }
    $vars .= "  --$key-font: " . font_css($st['font']) . ";\n"
        . "  --$key-size: " . $fluid($st['size'], $st['size_m']) . ";\n"
        . "  --$key-weight: {$st['weight']};\n"
        . "  --$key-lh: {$st['line_height']}%;\n"
        . "  --$key-ls: " . ($st['letter_spacing'] / 100) . "em;\n"
        . "  --$key-color: var(--{$st['color']});\n";

    if (!isset(type_style_defaults()[$key])) {
        $customClasses .= ".t-$key {\n"
            . "  font-family: var(--$key-font);\n"
            . "  font-size: var(--$key-size);\n"
            . "  font-weight: var(--$key-weight);\n"
            . "  line-height: var(--$key-lh);\n"
            . "  letter-spacing: var(--$key-ls);\n"
            . "  color: var(--$key-color);\n"
            . "}\n";
    }
}
// Verwendete hochgeladene Schriften vorladen, damit Text schneller in der richtigen Schrift erscheint
$preload = [];
foreach ($styles as $st) {
    $file = preg_match('/^media:(\d+)$/', $st['font'], $m) ? media_get((int) $m[1], 'font') : null;
    if ($file) {
        $preload[$file['url']] = str_ends_with($file['filename'], '.woff2') ? 'font/woff2' : 'font/woff';
    }
    // Eingebaute Schrift: nur den Normalschnitt vorladen, die anderen lädt der Browser bei Bedarf
    $builtin = font_stacks()[$st['font']]['files'] ?? [];
    if ($builtin) {
        $preload[builtin_font_url(reset($builtin))] = 'font/woff2';
    }
}
?>
<?php foreach ($preload as $href => $type): ?>
<link rel="preload" href="<?= e($href) ?>" as="font" type="<?= e($type) ?>" crossorigin>
<?php endforeach; ?>
<style>
<?= $fontFace ?>
:root {
<?php foreach (brand_colors() as $key => $label): // z. B. --bg, --text, --link, --line ?>
  --<?= substr($key, 6) ?>: <?= e(brand_color($key)) ?>;
<?php endforeach; ?>
<?php foreach (extra_colors() as $c): // zusätzliche Farben, z. B. --x-terracotta ?>
  --<?= e($c['key']) ?>: <?= e($c['hex']) ?>;
<?php endforeach; ?>
<?= $vars ?>
  --space-s: <?= $size('space_s') ?>;
  --space-m: <?= $size('space_m') ?>;
  --space-l: <?= $size('space_l') ?>;
  --radius: <?= max(0, min(40, (int) setting('radius', 0))) ?>px;
  --content-width: <?= max(600, min(2400, (int) setting('content_width', 1360))) ?>px;
  --text-width: <?= max(400, min(1200, (int) setting('text_width', 680))) ?>px;
}
/* Mobile: bis <?= $breakpoint ?> px Breite stehen Blöcke nebeneinander untereinander (Schriftgrössen sind oben fliessend) */
@media (max-width: <?= $breakpoint ?>px) {
  .block-row { grid-template-columns: minmax(0, 1fr); }
  .block-row > .block { grid-column: 1 / -1 !important; } /* gilt auch bei «Beginnt in» */
  .entry-meta { grid-template-columns: minmax(0, 1fr); } /* Projektinfos untereinander */
  /* Testimonial kompakter: kleineres Foto, weniger Innenabstand, Zitat in Fliesstext-Grösse */
  .testimonial { --photo: 4.5rem; padding: var(--space-s); }
  .testimonial--photo { padding-top: calc(var(--photo) / 2 + var(--space-s) / 2); }
  .testimonial__quote { font-size: var(--body-size); }
  .testimonial__author { margin-top: calc(var(--space-s) * 0.75); }
  .block-row > .block { margin-inline: 0 !important; } /* kein Überlappen auf dem Handy */
  /* Footer kompakt in zwei Spalten: Blöcke «links» und «rechts» bleiben nebeneinander, © darunter über die ganze
     Breite; unten Platz für den Kontakt-Knopf, damit er nichts verdeckt */
  .site-footer .block-row { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: var(--space-s) var(--space-m); }
  .site-footer .block-row > .block.span-half.start-1 { grid-column: 1 !important; }
  .site-footer .block-row > .block.span-half.start-2 { grid-column: 2 !important; }
  .site-footer .block-row > .block--copyright { grid-column: 1 / -1 !important; order: 1; padding-top: var(--space-s); }
  .site-footer { padding-bottom: calc(var(--space-m) + 4.5rem); }
}
<?= $customClasses ?>
<?php if (setting('animations')): ?>
/* Weiche Seitenübergänge: beim Klick auf einen Link blendet die neue Seite sanft über (neuere Browser;
   ältere wechseln einfach normal). Ein/Aus mit «Animationen» in den Einstellungen. */
@view-transition { navigation: auto; }
::view-transition-old(root),
::view-transition-new(root) { animation-duration: 0.35s; animation-timing-function: ease; }
@media (prefers-reduced-motion: reduce) {
  @view-transition { navigation: none; }
}
<?php endif; ?>
<?php foreach (extra_colors() as $c): // Schriftfarbe im Text, z. B. .c-x-terracotta ?>
.c-<?= e($c['key']) ?> { color: var(--<?= e($c['key']) ?>); }
<?php endforeach; ?>
</style>
