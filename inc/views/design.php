<?php
/*
 * Corporate Design Manual und Einstellungen als CSS-Variablen.
 * Das eigentliche Design steht in public/assets/css/site.css und nutzt diese Variablen.
 * Textstil «h1» ergibt z. B. --h1-font, --h1-size, --h1-weight, --h1-lh, --h1-ls, --h1-color.
 * Die Grundstile (h1 … caption) wendet site.css an. Für eigene Stile entsteht hier die Klasse .t-kürzel.
 */
$defaults = setting_defaults();

$color = fn (string $key) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) setting($key)) ? setting($key) : $defaults[$key];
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
<?php foreach (brand_colors() as $key => $label): ?>
  --<?= substr($key, 6) ?>: <?= e($color($key)) ?>;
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
  .project-layout { grid-template-columns: minmax(0, 1fr); }
  .project-aside { position: static; }
  /* Abstand Projektinfos → erster Block: Standard Abstand S, sonst «Abstand oben» des ersten Blocks */
  .project-aside + .project-content > .blocks:first-child > .block:first-child { margin-top: var(--space-s); }
  .project-aside + .project-content > .blocks:first-child > .block.pt-0:first-child { margin-top: 0; }
  .project-aside + .project-content > .blocks:first-child > .block.pt-m:first-child { margin-top: var(--space-m); }
  .project-aside + .project-content > .blocks:first-child > .block.pt-l:first-child { margin-top: var(--space-l); }
  .project-aside + .project-content > :first-child:not(.blocks) { margin-top: var(--space-s); }
  .block-row > .block { margin-inline: 0 !important; } /* kein Überlappen auf dem Handy */
}
<?= $customClasses ?>
</style>
