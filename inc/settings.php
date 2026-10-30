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

        // Corporate Design Manual: Farb-Rollen (siehe brand_roles())
        'color_bg' => '#f4f2ee',
        'color_text' => '#1c1c1c',
        'color_accent' => '#c24d2c',
        'color_surface' => '#e9e6e0',
        'color_muted' => '#6b6b6b',
        // Neue Rollen: leer = wie Akzent (Link) bzw. Text (Linie), siehe brand_color()
        'color_link' => '',
        'color_line' => '',
        // Eigener Name jeder Farbe, z. B. ['color_bg' => 'Creme']
        'color_names' => [],
        // Eigene Texte für Rolle und Einsatz, z. B. ['color_bg' => ['role' => 'Hintergrund', 'usage' => 'Ganze Seite']]
        'color_roles' => [],
        // Zusätzliche Farben: [['key' => 'x-terracotta', 'hex' => '#…', 'name' => '…', 'role' => '…', 'usage' => '…'], …]
        'color_extra' => [],
        // Reihenfolge der Farben im Manual und in den Auswahlen, z. B. ['color_bg', 'x-salbei', 'color_text', …]
        'color_order' => [],
        // Gelöschte feste Farben (z. B. ['color_line']): nehmen dann eine andere Farbe, siehe color_fallback()
        'color_hidden' => [],

        // Corporate Design Manual: Textstile (Grundstile siehe type_style_defaults(), dazu eigene)
        'type_styles' => type_style_defaults(),

        // Corporate Design Manual: Abstände und Breiten
        'space_s' => '24px',
        'space_m' => '48px',
        'space_l' => '80px',
        'content_width' => 1360,
        'text_width' => 680,
        'radius' => 0,
        'mobile_breakpoint' => 768,

        // Header (Menü): null = noch nie gespeichert (dann gelten die alten Häkchen «Im Hauptmenü»)
        'menu_items' => null,

        // Profil: Angaben über dich (für Google), bearbeitet unter «Profil»
        'profile' => ['name' => '', 'job_title' => '', 'location' => '', 'links' => []],

        // Footer aus Blöcken: null = noch nie gespeichert (dann wird er aus den alten Footer-Einstellungen gebaut)
        'footer_blocks' => null,

        // Darstellung
        'header_sticky' => true,
        // Kleiner «Kontakt»-Knopf unten rechts, erscheint beim Scrollen (führt zur Seite mit dem Kontaktformular)
        'float_contact' => true,
        // Animationen beim Scrollen (Einblenden, Linien zeichnen sich)
        'animations' => true,

        // Frühere Footer-Einstellung: nur noch für die Übernahme in den Block-Footer (footer_default_blocks())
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
    // Vorschau (public/admin/preview.php): ungespeicherte Werte nur für diese Anfrage
    if (array_key_exists($key, $GLOBALS['setting_preview'] ?? [])) {
        return $GLOBALS['setting_preview'][$key];
    }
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
        // Freie Schrift im Projekt (public/assets/fonts/), sehr ähnlich wie Nimbus Roman, mit Kursiv und Fett
        'termes' => [
            'label' => 'TeX Gyre Termes (wie Nimbus Roman)',
            'css' => '"TeX Gyre Termes", "Times New Roman", Times, serif',
            'files' => [
                // Schnitt => Datei in public/assets/fonts/tex-gyre-termes/
                '400 normal' => 'texgyretermes-regular.woff2',
                '400 italic' => 'texgyretermes-italic.woff2',
                '700 normal' => 'texgyretermes-bold.woff2',
                '700 italic' => 'texgyretermes-bolditalic.woff2',
            ],
        ],
    ];
}

/** Adresse einer eingebauten Schriftdatei, z. B. für die Schrift «termes» */
function builtin_font_url(string $file): string
{
    return asset('assets/fonts/tex-gyre-termes/' . $file);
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

/** CSS-Schriftstapel für eine Schrift-Auswahl, z. B. 'serif' oder 'media:12' */
function font_css(string $choice): string
{
    $stacks = font_stacks();
    $file = preg_match('/^media:(\d+)$/', $choice, $m) ? media_get((int) $m[1], 'font') : null;
    if ($file) {
        return '"Font' . $file['id'] . '", ' . $stacks['system']['css'];
    }
    return $stacks[$choice]['css'] ?? $stacks['system']['css'];
}

/** @font-face für eine hochgeladene Schrift (leer bei eingebauten Schriften) */
function font_face_css(string $choice): string
{
    // Eingebaute Schrift mit eigenen Dateien (z. B. «termes»): ein @font-face pro Schnitt,
    // dann nimmt der Browser für Kursiv und Fett automatisch die richtige Datei
    $builtin = font_stacks()[$choice]['files'] ?? [];
    if ($builtin) {
        $css = '';
        $family = trim(explode(',', font_stacks()[$choice]['css'])[0]);
        foreach ($builtin as $variant => $fileName) {
            [$weight, $style] = explode(' ', $variant);
            $css .= '@font-face{font-family:' . $family . ';src:url("' . e(builtin_font_url($fileName)) . '") format("woff2");'
                . 'font-weight:' . $weight . ';font-style:' . $style . ';font-display:swap;}' . "\n";
        }
        return $css;
    }

    $file = preg_match('/^media:(\d+)$/', $choice, $m) ? media_get((int) $m[1], 'font') : null;
    if (!$file) {
        return '';
    }
    $format = str_ends_with($file['filename'], '.woff2') ? 'woff2' : 'woff';
    return '@font-face{font-family:"Font' . $file['id'] . '";src:url("' . e($file['url']) . '") format("' . $format . '");'
        . 'font-display:swap;font-weight:100 900;}' . "\n";
}

/* ---------- Corporate Design Manual ---------- */

/**
 * Farb-Rollen des Corporate Design Manuals: Einstellung => [Rolle, Einsatz].
 * Auf der Website als Variable, z. B. color_bg => --bg, color_link => --link.
 */
function brand_roles(): array
{
    // Rolle und Einsatz lassen sich im Manual umschreiben; die Aufgabe auf der Website (Kürzel) bleibt gleich
    $custom = (array) setting('color_roles', []);
    $clean = fn ($v) => mb_substr(trim(strip_tags((string) $v)), 0, 60);
    $out = [];
    foreach (brand_role_defaults() as $key => [$role, $usage]) {
        $c = (array) ($custom[$key] ?? []);
        $out[$key] = [$clean($c['role'] ?? '') ?: $role, $clean($c['usage'] ?? '') ?: $usage];
    }
    return $out;
}

/** Standard-Texte der Rollen (feste Aufgaben auf der Website) */
function brand_role_defaults(): array
{
    return [
        'color_bg' => ['Hintergrund', 'Ganze Seite'],
        'color_surface' => ['Fläche', 'Hinter Bildern, abgesetzte Sektionen'],
        'color_text' => ['Text', 'Titel, Fliesstext'],
        'color_muted' => ['Nebentext', 'Bildlegenden, Jahr, Kategorie, Credits'],
        'color_accent' => ['Akzent', 'Grosse Headlines, Highlights, Icons'],
        'color_link' => ['Link', 'Links, Buttons, Hover'],
        'color_line' => ['Linie', 'Trennlinien, Rahmen'],
    ];
}

/** Rollen mit Namen der Rolle: Einstellung => Rolle (z. B. color_bg => Hintergrund) */
function brand_colors(): array
{
    return array_map(fn ($r) => $r[0], brand_roles());
}

/** Wert einer Farbe; Link und Linie übernehmen Akzent bzw. Text, solange sie nicht gesetzt sind */
function brand_color(string $key): string
{
    $fallback = color_fallback();
    // Gelöscht (oder Link/Linie noch nie gesetzt): Farbe der Ersatz-Rolle, z. B. Linie → Text
    if (isset($fallback[$key]) && in_array($key, color_hidden(), true)) {
        return brand_color($fallback[$key]);
    }
    $value = (string) setting($key, '');
    if (preg_match('/^#[0-9a-f]{6}$/i', $value)) {
        return $value;
    }
    return isset($fallback[$key]) && in_array($key, ['color_link', 'color_line'], true)
        ? brand_color($fallback[$key]) : (string) (setting_defaults()[$key] ?? '#000000');
}

/** Ersatz, wenn eine feste Farbe gelöscht ist. Hintergrund und Text braucht die Website immer (nicht löschbar). */
function color_fallback(): array
{
    return [
        'color_surface' => 'color_bg',
        'color_muted' => 'color_text',
        'color_accent' => 'color_text',
        'color_link' => 'color_accent',
        'color_line' => 'color_text',
    ];
}

/** Gelöschte feste Farben */
function color_hidden(): array
{
    return array_values(array_intersect((array) setting('color_hidden', []), array_keys(color_fallback())));
}

/** Kürzel einer Farbe, die noch in der Liste steht (gelöschte → ihre Ersatz-Farbe), z. B. 'line' → 'text' */
function visible_color_key(string $key): string
{
    $fallback = color_fallback();
    for ($i = 0; $i < 5 && in_array('color_' . $key, color_hidden(), true); $i++) {
        $key = substr($fallback['color_' . $key], 6);
    }
    return $key;
}

/** Eigener Name einer Farbe (z. B. «Creme»), sonst leer */
function color_name(string $key): string
{
    $names = (array) setting('color_names', []);
    return mb_substr(trim(strip_tags((string) ($names[$key] ?? ''))), 0, 40);
}

const MAX_EXTRA_COLORS = 20;

/**
 * Zusätzliche Farben aus dem Manual (ohne feste Aufgabe), geprüft.
 * Kürzel x-… ergibt die Variable --x-… und die Schriftfarbe .c-x-…
 */
function extra_colors(): array
{
    $out = [];
    foreach (array_slice((array) setting('color_extra', []), 0, MAX_EXTRA_COLORS) as $c) {
        if (is_array($c) && preg_match('/^x-[a-z0-9-]{1,40}$/', (string) ($c['key'] ?? '')) && preg_match('/^#[0-9a-f]{6}$/i', (string) ($c['hex'] ?? ''))) {
            $out[] = $c;
        }
    }
    return $out;
}

/**
 * Alle Farben in der gespeicherten Reihenfolge: Liste von Kürzeln wie 'color_bg' (feste) und 'x-salbei' (zusätzliche).
 * Fehlende kommen hinten dazu, gelöschte fallen weg.
 */
function color_order(): array
{
    $all = array_merge(array_diff(array_keys(brand_colors()), color_hidden()), array_column(extra_colors(), 'key'));
    $saved = array_values(array_intersect((array) setting('color_order', []), $all));
    return array_values(array_unique(array_merge($saved, $all)));
}

/** Hex-Wert zu einem Kürzel (feste Rolle wie «accent» oder zusätzliche Farbe wie «x-terracotta») */
function color_hex(string $key): string
{
    foreach (extra_colors() as $c) {
        if ($c['key'] === $key) {
            return $c['hex'];
        }
    }
    return brand_color('color_' . $key);
}

/** Farben für die Formatierung im Editor: [[Kürzel, «Name (Rolle)», #hex], …] */
function text_colors_for_js(): array
{
    $out = [];
    foreach (color_choices() as $key => $label) {
        $out[] = [$key, $label, color_hex($key)];
    }
    return $out;
}

/** Farben, die ein Textstil haben kann: Kürzel => «Name (Rolle)», z. B. text => «Espresso (Text)» */
function color_choices(): array
{
    $out = [];
    $roles = brand_colors();
    $extra = array_column(extra_colors(), null, 'key');
    foreach (color_order() as $k) {
        // Immer «Name (Rolle)»; ohne Name steht der Farbwert, ohne Rolle «Zusatzfarbe»
        if (isset($roles[$k])) {
            $out[substr($k, 6)] = (color_name($k) ?: brand_color($k)) . ' (' . $roles[$k] . ')';
        } else {
            $c = $extra[$k];
            $out[$k] = ((string) ($c['name'] ?? '') ?: $c['hex']) . ' (' . ((string) ($c['role'] ?? '') ?: 'Zusatzfarbe') . ')';
        }
    }
    return $out;
}

/**
 * Die sechs Grundstile (wie Text Styles in Figma). Sie gelten für h1, h2, h3, Fliesstext usw.
 * und können nicht gelöscht werden. Eigene Stile kommen im Corporate Design Manual dazu.
 *
 * size/size_m = Grösse Desktop/Mobile in pt, line_height und letter_spacing in % (wie in Figma),
 * color = Name einer Farbe aus brand_colors() ohne «color_», z. B. 'text'.
 */
function type_style_defaults(): array
{
    $style = fn (string $name, string $size, string $sizeM, int $weight, int $lh, int $ls, string $color = 'text') => [
        'name' => $name, 'font' => 'system', 'size' => $size, 'size_m' => $sizeM, 'weight' => $weight,
        'line_height' => $lh, 'letter_spacing' => $ls, 'color' => $color,
    ];
    return [
        'h1' => $style('H1', '48pt', '30pt', 600, 110, -1),
        'h2' => $style('H2', '30pt', '22.5pt', 600, 115, -1),
        'h3' => $style('H3', '21pt', '16.5pt', 600, 125, 0),
        'lead' => $style('Lead', '16.5pt', '14.25pt', 400, 145, 0),
        'body' => $style('Body', '13.5pt', '12.75pt', 400, 155, 0),
        'caption' => $style('Caption', '10.5pt', '9.75pt', 400, 140, 0, 'muted'),
    ];
}

/** Wofür die Grundstile auf der Website verwendet werden (Hinweis im Admin) */
function type_style_hints(): array
{
    return [
        'h1' => 'Überschrift gross',
        'h2' => 'Überschrift mittel',
        'h3' => 'Überschrift klein',
        'lead' => 'Einleitung',
        'body' => 'Fliesstext',
        'caption' => 'Bildunterschrift, Kleingedrucktes',
    ];
}

/**
 * Grösse prüfen: Zahl mit Einheit, z. B. «48pt». Schriften werden in pt eingegeben, Abstände in px;
 * rem ist erlaubt, damit ältere gespeicherte Werte weiter gelten.
 */
function css_size(mixed $value, string $default): string
{
    $value = str_replace(',', '.', trim((string) $value));
    return preg_match('/^\d{1,4}(\.\d{1,3})?(pt|px|rem)$/', $value) ? $value : $default;
}

/** Grösse in px umrechnen (1 pt = 1.333 px, 1 rem = 16 px), z. B. «18pt» → 24 */
function size_in_px(string $value): float
{
    return round(size_in_pt($value) * 4 / 3, 2);
}

/** Grösse in pt umrechnen (1 px = 0.75 pt, 1 rem = 16 px = 12 pt), z. B. «64px» → 48 */
function size_in_pt(string $value): float
{
    if (!preg_match('/^([\d.]+)(pt|px|rem)$/', $value, $m)) {
        return 0;
    }
    $factor = ['pt' => 1, 'px' => 0.75, 'rem' => 12][$m[2]];
    return round((float) $m[1] * $factor, 2);
}

/** Einen Textstil prüfen; fehlende oder falsche Werte durch den Standard ersetzen */
function normalize_type_style(array $in, array $def): array
{
    // Ganze Zahl zwischen $min und $max, sonst der Standardwert
    $int = function (string $k, int $min, int $max) use ($in, $def): int {
        if (!is_numeric($in[$k] ?? null)) {
            return $def[$k];
        }
        return max($min, min($max, (int) round((float) $in[$k])));
    };
    $colors = array_keys(color_choices());
    $font = (string) ($in['font'] ?? '');
    $name = mb_substr(trim(strip_tags((string) ($in['name'] ?? ''))), 0, 40);

    return [
        'name' => $name !== '' ? $name : $def['name'],
        'font' => isset(font_stacks()[$font]) || preg_match('/^media:\d+$/', $font) ? $font : $def['font'],
        'size' => css_size($in['size'] ?? '', $def['size']),
        'size_m' => css_size($in['size_m'] ?? '', $def['size_m']),
        'weight' => (int) (round($int('weight', 100, 900) / 100) * 100),
        'line_height' => $int('line_height', 50, 300),
        'letter_spacing' => $int('letter_spacing', -20, 50),
        // Farbe gelöscht: die Ersatz-Farbe nehmen (z. B. Nebentext → Text)
        'color' => in_array(visible_color_key((string) ($in['color'] ?? '')), $colors, true) ? visible_color_key((string) $in['color']) : visible_color_key($def['color']),
    ];
}

/** Kürzel für einen eigenen Stil aus dem Namen, z. B. «Nav Link» → «nav-link» (für --nav-link-size und .t-nav-link) */
function type_style_key(string $name, array $taken): string
{
    $key = slugify($name);
    if (!preg_match('/^[a-z]/', $key)) {
        $key = 'stil-' . $key; // CSS-Namen müssen mit einem Buchstaben beginnen
    }
    $key = substr($key, 0, 30);
    $try = $key;
    $n = 2;
    while (in_array($try, $taken, true)) {
        $try = $key . '-' . $n++;
    }
    return $try;
}

/** Höchstens so viele eigene Stile */
const MAX_CUSTOM_STYLES = 20;

/** Textstile als Auswahlliste für den Editor: [[kürzel, Name], …], z. B. ['lead', 'Lead'] */
function type_style_options(): array
{
    return array_map(fn ($key, $st) => [$key, $st['name']], array_keys(type_styles()), type_styles());
}

/**
 * Alle Textstile, geprüft: zuerst die sechs Grundstile, dann die eigenen.
 * Ergebnis: [kürzel => [name, font, size, …]]
 */
function type_styles(): array
{
    $saved = (array) setting('type_styles', []);
    $defaults = type_style_defaults();

    $out = [];
    foreach ($defaults as $key => $def) {
        $style = normalize_type_style((array) ($saved[$key] ?? []), $def);
        $style['name'] = $def['name']; // Grundstile behalten ihren Namen
        $out[$key] = $style;
    }

    // Eigene Stile: Standardwerte wie «Body»
    foreach ($saved as $key => $style) {
        if (isset($out[$key]) || !is_string($key) || !preg_match('/^[a-z][a-z0-9-]{0,39}$/', $key)) {
            continue;
        }
        if (count($out) >= count($defaults) + MAX_CUSTOM_STYLES) {
            break;
        }
        $out[$key] = normalize_type_style((array) $style, ['name' => $key] + $defaults['body']);
    }
    return $out;
}
