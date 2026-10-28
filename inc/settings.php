<?php
declare(strict_types=1);

/** Standardwerte aller Einstellungen (werden im Admin unter «Einstellungen» geändert) */
function setting_defaults(): array
{
    return [
        // Allgemein
        'site_title' => 'Sarina Daros',
        'site_url' => '',
        'tagline' => ['de' => 'Design, Motion und Video', 'en' => 'Design, motion and video'],
        'meta_description' => ['de' => '', 'en' => ''],
        'contact_email' => '',
        'logo_id' => 0,
        'favicon_id' => 0,
        'share_image_id' => 0,

        // Sprachen
        'english_enabled' => false,

        // Suchmaschinen: solange die Seite nicht offiziell live ist, ausgeschlossen
        'noindex' => true,

        // Brand Guidelines: Farben (Namen siehe brand_colors())
        'color_primary' => '#1c1c1c',
        'color_secondary' => '#6b6b6b',
        'color_bg' => '#f4f2ee',
        'color_text' => '#1c1c1c',
        'color_accent' => '#c24d2c',
        'color_surface' => '#e9e6e0',
        'color_muted' => '#6b6b6b',

        // Brand Guidelines: Textstile (Namen siehe type_style_names())
        'type_styles' => type_style_defaults(),

        // Brand Guidelines: Abstände und Breiten
        'space_s' => '24px',
        'space_m' => '48px',
        'space_l' => '80px',
        'content_width' => 1360,
        'text_width' => 680,
        'radius' => 0,
        'mobile_breakpoint' => 768,

        // Darstellung
        'grid_columns' => 2,
        'card_ratio' => '4/3',
        'card_style' => 'below',
        'header_sticky' => true,
        'animations' => true,
        'smooth_scroll' => true,

        // Footer
        'footer_text' => ['de' => '© Sarina Daros', 'en' => '© Sarina Daros'],
        'socials' => [],
    ];
}

function settings_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $values = setting_defaults();
    foreach (q('SELECT key, value FROM settings')->fetchAll() as $row) {
        $values[$row['key']] = json_decode((string) $row['value'], true);
    }
    return $cache = $values;
}

function setting(string $key, mixed $default = null): mixed
{
    $all = settings_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function save_settings(array $values): void
{
    $stmt = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    foreach ($values as $key => $value) {
        $stmt->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }
}

/** Eingebaute Schriften: Name => CSS-Schriftstapel. Hochgeladene Schriften kommen dazu (font_choices()). */
function font_stacks(): array
{
    return [
        'system' => ['label' => 'Systemschrift (sans)', 'css' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif'],
        'grotesk' => ['label' => 'Helvetica / Arial', 'css' => '"Helvetica Neue", Helvetica, Arial, sans-serif'],
        'serif' => ['label' => 'Serif (Georgia)', 'css' => 'Georgia, "Times New Roman", Times, serif'],
        'mono' => ['label' => 'Monospace', 'css' => 'ui-monospace, "SF Mono", Menlo, Consolas, monospace'],
    ];
}

/** Alle wählbaren Schriften: eingebaute + hochgeladene (Wert 'media:ID') */
function font_choices(): array
{
    $out = [];
    foreach (font_stacks() as $key => $f) {
        $out[$key] = $f['label'];
    }
    foreach (q("SELECT id, original_name FROM media WHERE kind = 'font' ORDER BY original_name")->fetchAll() as $m) {
        $out['media:' . $m['id']] = $m['original_name'];
    }
    return $out;
}

/* ---------- Brand Guidelines ---------- */

/** Farben der Brand Guidelines: Einstellung => Name. Auf der Website als Variable, z. B. color_bg => --bg */
function brand_colors(): array
{
    return [
        'color_primary' => 'Primär',
        'color_secondary' => 'Sekundär',
        'color_bg' => 'Hintergrund',
        'color_text' => 'Text',
        'color_accent' => 'Akzent (Links, Hover)',
        'color_surface' => 'Fläche (hinter Bildern)',
        'color_muted' => 'Nebentext',
    ];
}

/** Die sechs Textstile: Kürzel => Name */
function type_style_names(): array
{
    return [
        'h1' => 'Überschrift gross',
        'h2' => 'Überschrift mittel',
        'h3' => 'Überschrift klein',
        'lead' => 'Einleitung',
        'body' => 'Fliesstext',
        'small' => 'Bildunterschrift / Klein',
    ];
}

/**
 * Standardwerte der Textstile.
 * size/size_m = Grösse Desktop/Mobile (px oder rem), line_height und letter_spacing in % (wie in Figma),
 * color = Name einer Farbe aus brand_colors() ohne «color_», z. B. 'text'.
 */
function type_style_defaults(): array
{
    $style = fn (string $size, string $sizeM, int $weight, int $lh, int $ls, string $color = 'text') => [
        'font' => 'system', 'size' => $size, 'size_m' => $sizeM, 'weight' => $weight,
        'line_height' => $lh, 'letter_spacing' => $ls, 'color' => $color,
    ];
    return [
        'h1' => $style('64px', '40px', 600, 110, -1),
        'h2' => $style('40px', '30px', 600, 115, -1),
        'h3' => $style('28px', '22px', 600, 125, 0),
        'lead' => $style('22px', '19px', 400, 145, 0),
        'body' => $style('18px', '17px', 400, 155, 0),
        'small' => $style('14px', '13px', 400, 140, 0, 'muted'),
    ];
}

/** Grösse prüfen: Zahl mit px oder rem, z. B. «64px» oder «1.5rem» */
function css_size(mixed $value, string $default): string
{
    $value = str_replace(',', '.', trim((string) $value));
    return preg_match('/^\d{1,4}(\.\d{1,3})?(px|rem)$/', $value) ? $value : $default;
}

/** Einen Textstil prüfen; fehlende oder falsche Werte durch den Standard ersetzen */
function normalize_type_style(array $in, array $def): array
{
    $int = fn (string $k, int $min, int $max) => is_numeric($in[$k] ?? null) ? max($min, min($max, (int) round((float) $in[$k]))) : $def[$k];
    $colors = array_map(fn ($k) => substr($k, 6), array_keys(brand_colors()));
    $font = (string) ($in['font'] ?? '');
    return [
        'font' => isset(font_stacks()[$font]) || preg_match('/^media:\d+$/', $font) ? $font : $def['font'],
        'size' => css_size($in['size'] ?? '', $def['size']),
        'size_m' => css_size($in['size_m'] ?? '', $def['size_m']),
        'weight' => (int) (round($int('weight', 100, 900) / 100) * 100),
        'line_height' => $int('line_height', 50, 300),
        'letter_spacing' => $int('letter_spacing', -20, 50),
        'color' => in_array($in['color'] ?? '', $colors, true) ? $in['color'] : $def['color'],
    ];
}

/** Alle Textstile, geprüft und mit Standardwerten ergänzt */
function type_styles(): array
{
    $saved = (array) setting('type_styles', []);
    $out = [];
    foreach (type_style_defaults() as $key => $def) {
        $out[$key] = normalize_type_style((array) ($saved[$key] ?? []), $def);
    }
    return $out;
}
