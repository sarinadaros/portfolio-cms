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

        // Design
        'color_bg' => '#f4f2ee',
        'color_surface' => '#e9e6e0',
        'color_text' => '#1c1c1c',
        'color_muted' => '#6b6b6b',
        'color_accent' => '#c24d2c',
        'font_body' => 'system',
        'font_heading' => 'system',
        'font_body_id' => 0,
        'font_heading_id' => 0,
        'font_size' => 18,
        'heading_scale' => 'medium',
        'heading_weight' => 600,
        'radius' => 0,
        'content_width' => 1360,
        'text_width' => 680,
        'spacing' => 'medium',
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

/** Schrift-Auswahl: Name => CSS-Schriftstapel */
function font_stacks(): array
{
    return [
        'system' => ['label' => 'Systemschrift (sans)', 'css' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif'],
        'grotesk' => ['label' => 'Helvetica / Arial', 'css' => '"Helvetica Neue", Helvetica, Arial, sans-serif'],
        'serif' => ['label' => 'Serif (Georgia)', 'css' => 'Georgia, "Times New Roman", Times, serif'],
        'mono' => ['label' => 'Monospace', 'css' => 'ui-monospace, "SF Mono", Menlo, Consolas, monospace'],
        'custom' => ['label' => 'Eigene Schrift (hochgeladen)', 'css' => ''],
    ];
}
