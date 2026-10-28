<?php
/*
 * Design-Werte aus den Einstellungen als CSS-Variablen.
 * Das eigentliche Design steht in assets/css/site.css und nutzt diese Variablen.
 */
$fonts = font_stacks();
$fontFace = '';
$fontCss = function (string $which) use ($fonts, &$fontFace): string {
    $choice = (string) setting('font_' . $which, 'system');
    if ($choice === 'custom') {
        $m = media_get((int) setting('font_' . $which . '_id'));
        if ($m && $m['kind'] === 'font') {
            $name = 'Custom' . ucfirst($which);
            $format = str_ends_with($m['filename'], '.woff2') ? 'woff2' : 'woff';
            $fontFace .= '@font-face{font-family:"' . $name . '";src:url("' . $m['url'] . '") format("' . $format . '");font-display:swap;font-weight:100 900;}';
            return '"' . $name . '", ' . $fonts['system']['css'];
        }
        $choice = 'system';
    }
    return $fonts[$choice]['css'] ?? $fonts['system']['css'];
};
$color = fn (string $key) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) setting($key)) ? setting($key) : setting_defaults()[$key];

$scale = ['small' => ['1.5rem', '2rem', '2.6rem', '4vw'], 'medium' => ['1.6rem', '2.2rem', '3rem', '5.5vw'], 'large' => ['1.8rem', '2.6rem', '3.6rem', '7vw']][setting('heading_scale', 'medium')] ?? ['1.6rem', '2.2rem', '3rem', '5.5vw'];
$space = ['small' => '3rem', 'medium' => '5rem', 'large' => '8rem'][setting('spacing', 'medium')] ?? '5rem';
$ratio = in_array(setting('card_ratio'), ['4/3', '3/2', '16/9', '1/1', '3/4', 'auto'], true) ? setting('card_ratio') : '4/3';
?>
<style>
<?= $fontFace ?>
:root {
  --bg: <?= e($color('color_bg')) ?>;
  --surface: <?= e($color('color_surface')) ?>;
  --text: <?= e($color('color_text')) ?>;
  --muted: <?= e($color('color_muted')) ?>;
  --accent: <?= e($color('color_accent')) ?>;
  --font-body: <?= $fontCss('body') ?>;
  --font-heading: <?= $fontCss('heading') ?>;
  --font-size: <?= max(14, min(24, (int) setting('font_size', 18))) ?>px;
  --heading-weight: <?= (int) setting('heading_weight', 600) ?>;
  --h-m: <?= $scale[0] ?>;
  --h-l: <?= $scale[1] ?>;
  --h-xl: clamp(<?= $scale[2] ?>, <?= $scale[3] ?>, <?= str_replace('rem', '', $scale[2]) * 2 ?>rem);
  --radius: <?= max(0, min(40, (int) setting('radius', 0))) ?>px;
  --content-width: <?= max(800, min(2400, (int) setting('content_width', 1360))) ?>px;
  --text-width: <?= max(400, min(1000, (int) setting('text_width', 680))) ?>px;
  --space-block: <?= $space ?>;
  --grid-columns: <?= max(1, min(4, (int) setting('grid_columns', 2))) ?>;
  --card-ratio: <?= $ratio ?>;
}
</style>
