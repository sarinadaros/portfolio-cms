<?php
/*
 * Brand Guidelines und Einstellungen als CSS-Variablen.
 * Das eigentliche Design steht in public/assets/css/site.css und nutzt diese Variablen.
 * Textstil «h1» ergibt z. B. --h1-font, --h1-size, --h1-weight, --h1-lh, --h1-ls, --h1-color.
 */
$defaults = setting_defaults();

// Schriften: eingebaute als Schriftstapel, hochgeladene zusätzlich mit @font-face
$fontFace = '';
$fontCss = function (string $choice) use (&$fontFace): string {
    $stacks = font_stacks();
    if (preg_match('/^media:(\d+)$/', $choice, $m)) {
        $file = media_get((int) $m[1]);
        if ($file && $file['kind'] === 'font') {
            $name = 'Font' . (int) $file['id'];
            $format = str_ends_with($file['filename'], '.woff2') ? 'woff2' : 'woff';
            if (!str_contains($fontFace, '"' . $name . '"')) {
                $fontFace .= '@font-face{font-family:"' . $name . '";src:url("' . e($file['url']) . '") format("' . $format . '");font-display:swap;font-weight:100 900;}' . "\n";
            }
            return '"' . $name . '", ' . $stacks['system']['css'];
        }
    }
    return $stacks[$choice]['css'] ?? $stacks['system']['css'];
};
$color = fn (string $key) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) setting($key)) ? setting($key) : $defaults[$key];
$size = fn (string $key) => css_size(setting($key), $defaults[$key]);

$styles = type_styles();
$breakpoint = max(320, min(1400, (int) setting('mobile_breakpoint', 768)));
$ratio = in_array(setting('card_ratio'), ['4/3', '3/2', '16/9', '1/1', '3/4', 'auto'], true) ? setting('card_ratio') : '4/3';

$vars = '';
foreach ($styles as $key => $st) {
    $vars .= "  --$key-font: " . $fontCss($st['font']) . ";\n"
        . "  --$key-size: {$st['size']};\n"
        . "  --$key-weight: {$st['weight']};\n"
        . "  --$key-lh: {$st['line_height']}%;\n"
        . "  --$key-ls: " . ($st['letter_spacing'] / 100) . "em;\n"
        . "  --$key-color: var(--{$st['color']});\n";
}
?>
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
  --grid-columns: <?= max(1, min(4, (int) setting('grid_columns', 2))) ?>;
  --card-ratio: <?= $ratio ?>;
}
/* Mobile: bis <?= $breakpoint ?> px Breite gelten die Mobile-Grössen */
@media (max-width: <?= $breakpoint ?>px) {
  :root {
<?php foreach ($styles as $key => $st): ?>
    --<?= $key ?>-size: <?= $st['size_m'] ?>;
<?php endforeach; ?>
  }
}
</style>
