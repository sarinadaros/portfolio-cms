<?php
/** Corporate Design Manual: Farben, Textstile, Abstände, Breiten, Logo – gelten für die ganze Website */
require __DIR__ . '/_init.php';
require_login();

$defaults = setting_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $int = fn (string $k, int $min, int $max) => max($min, min($max, (int) ($_POST[$k] ?? $defaults[$k])));
    // Grösse mit Einheit, z. B. 48 → «48pt» (Schriften) oder 24 → «24px» (Abstände)
    $size = fn (mixed $in, string $default, string $unit = 'pt') => css_size(trim((string) $in) . $unit, $default);

    $values = [];
    $values['color_names'] = [];
    foreach (brand_colors() as $k => $label) {
        $values[$k] = preg_match('/^#[0-9a-f]{6}$/i', (string) ($_POST[$k] ?? '')) ? strtolower($_POST[$k]) : $defaults[$k];
        $values['color_names'][$k] = mb_substr(trim(strip_tags((string) ($_POST['color_names'][$k] ?? ''))), 0, 40);
    }

    // Primär- und Sekundärfarben: Name und Farbe; neue bekommen ein Kürzel aus dem Namen (z. B. c-terracotta)
    $palette = [];
    $usedKeys = [];
    foreach (array_slice((array) ($_POST['palette'] ?? []), 0, MAX_PALETTE_COLORS) as $in) {
        $in = (array) $in;
        $name = mb_substr(trim(strip_tags((string) ($in['name'] ?? ''))), 0, 40);
        $hex = strtolower(trim((string) ($in['hex'] ?? '')));
        if ($name === '' || !preg_match('/^#[0-9a-f]{6}$/', $hex)) {
            continue;
        }
        $key = (string) ($in['key'] ?? '');
        if (!preg_match('/^(primary|secondary|c-[a-z0-9-]{1,40})$/', $key) || in_array($key, $usedKeys, true)) {
            $base = 'c-' . (substr(slugify($name), 0, 30) ?: 'farbe');
            $key = $base;
            for ($n = 2; in_array($key, $usedKeys, true); $n++) {
                $key = $base . '-' . $n;
            }
        }
        $usedKeys[] = $key;
        $palette[] = ['key' => $key, 'name' => $name, 'group' => ($in['group'] ?? '') === 'secondary' ? 'secondary' : 'primary', 'hex' => $hex];
    }
    $values['palette'] = $palette;

    // Textstile: Grundstile (h1 … caption) und eigene Stile, in der Reihenfolge des Formulars
    $baseStyles = type_style_defaults();
    $taken = array_keys($baseStyles);
    $styles = [];
    $customCount = 0;
    foreach ((array) ($_POST['type_styles'] ?? []) as $in) {
        $in = (array) $in;
        $key = (string) ($in['key'] ?? '');

        if (isset($baseStyles[$key])) {
            $def = $baseStyles[$key];
        } else {
            // Eigener Stil: braucht einen Namen; neue Stile bekommen ein Kürzel aus dem Namen
            $name = trim(strip_tags((string) ($in['name'] ?? '')));
            if ($name === '' || $customCount >= MAX_CUSTOM_STYLES) {
                continue;
            }
            if (!preg_match('/^[a-z][a-z0-9-]{0,39}$/', $key) || in_array($key, $taken, true)) {
                $key = type_style_key($name, $taken);
            }
            $taken[] = $key;
            $customCount++;
            $def = ['name' => $name] + $baseStyles['body'];
        }

        $in['size'] = $size($in['size'] ?? [], $def['size']);
        $in['size_m'] = $size($in['size_m'] ?? [], $def['size_m']);
        $styles[$key] = normalize_type_style($in, $def);
    }
    $values['type_styles'] = $styles;

    foreach (['space_s', 'space_m', 'space_l'] as $k) {
        $values[$k] = $size($_POST[$k] ?? '', $defaults[$k], 'px');
    }
    $values['content_width'] = $int('content_width', 600, 2400);
    $values['text_width'] = $int('text_width', 400, 1200);
    $values['radius'] = $int('radius', 0, 40);
    $values['mobile_breakpoint'] = $int('mobile_breakpoint', 320, 1400);
    $values['logo_id'] = (int) ($_POST['logo_id'] ?? 0);
    $values['favicon_id'] = (int) ($_POST['favicon_id'] ?? 0);

    save_settings($values);
    flash('Corporate Design Manual gespeichert.');
    redirect(url('admin/brand.php'));
}

$s = settings_all();
$styles = type_styles();
$fonts = font_choices();
$colorNames = color_choices();
$palette = palette();

/**
 * Eine Farbe als kleine Kachel: oben der Zweck (Primär, Sekundär, Hintergrund …), darunter Name, Farbe, Kontrast.
 * $c = ['key', 'name', 'group', 'hex']; $n = Feldname-Anfang. Primär-/Sekundärfarben lassen sich löschen, Grundfarben nicht.
 */
$colorTile = function (string $caption, string $key, string $nameField, string $name, string $hexField, string $hex, bool $removable, bool $contrast, string $placeholder) {
    ob_start(); ?>
    <div class="color-tile"<?= $removable ? ' data-palette-row' : '' ?>>
      <span class="color-tile__caption"><?= e($caption) ?></span>
      <input type="text" class="color-tile__name" name="<?= e($nameField) ?>" value="<?= e($name) ?>" maxlength="40" placeholder="<?= e($placeholder) ?>" aria-label="Name der Farbe"<?= $removable ? ' required' : '' ?>>
      <span class="color-field">
        <input type="color" value="<?= e($hex) ?>" data-color-for="<?= e($key) ?>" aria-label="Farbe wählen">
        <input type="text" name="<?= e($hexField) ?>" value="<?= e($hex) ?>" pattern="#[0-9a-fA-F]{6}" required data-color="<?= e($key) ?>" aria-label="Farbwert">
      </span>
      <?php if ($contrast): ?><output class="contrast" data-contrast-for="<?= e($key) ?>"></output><?php endif; ?>
      <?php if ($removable): ?>
        <button type="button" class="icon-btn icon-btn--danger color-tile__remove" data-palette-remove title="Farbe löschen" aria-label="Farbe löschen">✕</button>
      <?php endif; ?>
    </div>
    <?php return ob_get_clean();
};
$paletteRow = function (array $c, string $i) use ($colorTile) {
    $n = 'palette[' . $i . ']';
    $caption = $c['group'] === 'secondary' ? 'Sekundär' : ($c['group'] === 'primary' ? 'Primär' : '__grouplabel__');
    return '<input type="hidden" name="' . e($n) . '[key]" value="' . e($c['key']) . '" data-palette-meta>'
        . '<input type="hidden" name="' . e($n) . '[group]" value="' . e($c['group']) . '" data-palette-meta>'
        . $colorTile($caption, $c['key'], $n . '[name]', $c['name'], $n . '[hex]', $c['hex'], true, true, 'Name, z. B. Terracotta');
};

/** Eingabe für eine Schriftgrösse in pt, daneben grau die Umrechnung in px */
$sizeField = function (string $name, string $value, string $label) {
    ob_start(); ?>
    <div class="field">
      <span class="field__label"><?= e($label) ?></span>
      <span class="size-field" data-size-field>
        <input type="number" name="<?= e($name) ?>" value="<?= e((string) size_in_pt($value)) ?>" min="0" max="1500" step="any" required aria-label="<?= e($label) ?> in pt">
        <span class="size-field__unit">pt</span>
        <output class="size-field__px" data-px></output>
      </span>
    </div>
    <?php return ob_get_clean();
};

/** Eingabe für einen Abstand in px */
$spaceField = fn (string $name, string $label) => '<label class="field"><span class="field__label">' . e($label) . ' (px)</span>'
    . '<input type="number" name="' . e($name) . '" value="' . e((string) size_in_px((string) setting($name))) . '" min="0" max="2000" step="1" required></label>';

/** Ein Textstil mit allen Feldern und Vorschau. $i = Platz im Formular (bei neuen Stilen «__i__») */
$styleFieldset = function (string $key, array $st, string $i) use ($fonts, $colorNames, $sizeField) {
    $isBase = isset(type_style_defaults()[$key]);
    $hint = type_style_hints()[$key] ?? '';
    $n = 'type_styles[' . $i . ']';
    ob_start(); ?>
    <fieldset class="type-style" data-style>
      <input type="hidden" name="<?= $n ?>[key]" value="<?= e($key) ?>">
      <?php // Zuklappbar: zu sind nur Name, Vorschau und Kontrast sichtbar (brand.js) ?>
      <?php if ($isBase): ?>
        <legend class="type-style__head">
          <button type="button" class="type-style__toggle" data-style-toggle aria-expanded="false"><?= e($st['name']) ?> <span class="hint"><?= e($hint) ?></span></button>
        </legend>
      <?php else: ?>
        <legend class="type-style__head">
          <button type="button" class="type-style__toggle" data-style-toggle aria-expanded="false" aria-label="Stil auf- oder zuklappen"></button>
          <input type="text" name="<?= $n ?>[name]" value="<?= e($st['name']) ?>" maxlength="40" required aria-label="Name des Stils" data-style-name>
          <?php if ($key !== ''): ?><code class="hint">.t-<?= e($key) ?></code><?php endif; ?>
          <button type="button" class="btn btn--small btn--ghost" data-style-remove>Löschen</button>
        </legend>
      <?php endif; ?>

      <p class="type-style__preview" data-style-preview><?= e($st['name'] . ($hint !== '' ? ' – ' . $hint : '')) ?></p>
      <p class="contrast" data-style-contrast></p>

      <div class="type-style__grid">
        <label class="field">
          <span class="field__label">Schrift</span>
          <select name="<?= $n ?>[font]" data-prop="font">
            <?php foreach ($fonts as $fk => $fl): ?><option value="<?= e($fk) ?>" <?= $st['font'] === $fk ? 'selected' : '' ?>><?= e($fl) ?></option><?php endforeach; ?>
          </select>
        </label>
        <?= $sizeField($n . '[size]', $st['size'], 'Grösse Desktop') ?>
        <?= $sizeField($n . '[size_m]', $st['size_m'], 'Grösse Mobile') ?>
        <label class="field">
          <span class="field__label">Schriftschnitt</span>
          <select name="<?= $n ?>[weight]" data-prop="weight">
            <?php foreach ([100 => 'Thin', 200 => 'Extra Light', 300 => 'Light', 400 => 'Regular', 500 => 'Medium', 600 => 'Semibold', 700 => 'Bold', 800 => 'Extra Bold', 900 => 'Black'] as $w => $wl): ?>
              <option value="<?= $w ?>" <?= $st['weight'] === $w ? 'selected' : '' ?>><?= $w ?> · <?= $wl ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span class="field__label">Zeilenhöhe (%)</span>
          <input type="number" name="<?= $n ?>[line_height]" value="<?= (int) $st['line_height'] ?>" min="50" max="300" step="1" data-prop="line_height">
        </label>
        <label class="field">
          <span class="field__label">Laufweite (%)</span>
          <input type="number" name="<?= $n ?>[letter_spacing]" value="<?= (int) $st['letter_spacing'] ?>" min="-20" max="50" step="1" data-prop="letter_spacing">
        </label>
        <label class="field">
          <span class="field__label">Farbe</span>
          <select name="<?= $n ?>[color]" data-prop="color">
            <?php foreach ($colorNames as $ck => $cl): ?><option value="<?= e($ck) ?>" <?= $st['color'] === $ck ? 'selected' : '' ?>><?= e($cl) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
    </fieldset>
    <?php return ob_get_clean();
};

// Für die Vorschau: CSS-Schriftstapel jeder Schrift und @font-face der hochgeladenen Schriften
$fontStacks = [];
$fontFaces = '';
foreach ($fonts as $fk => $fl) {
    $fontStacks[$fk] = font_css($fk);
    $fontFaces .= font_face_css($fk);
}


// Speichern-Button oben rechts (gehört zum Formular «brand-form»)
$actions = '<button class="btn btn--primary" type="submit" form="brand-form" data-save>Speichern</button>';
admin_head('Corporate Design Manual', 'brand', ['actions' => $actions]);
?>
<?php if ($fontFaces !== ''): ?><style><?= $fontFaces ?></style><?php endif; ?>
<form method="post" id="brand-form" class="settings" data-settings data-fonts="<?= e(json_encode($fontStacks)) ?>">
  <?= csrf_field() ?>

  <section class="panel">
    <div class="panel__head">
      <h2>Farben</h2>
      <p class="hint">Gelten für die ganze Website. Die Textstile unten wählen ihre Farbe aus dieser Liste.
        Unter jeder Schriftfarbe steht der Kontrast zum Hintergrund: mindestens 4.5 : 1, damit Text gut lesbar ist (grosse Schrift: 3 : 1).</p>
    </div>
    <?php // Alle Farben auf einen Blick: Primär, Sekundär (beide erweiterbar, Skript in brand.js), dann die Grundfarben ?>
    <div class="color-grid">
      <?php foreach (['primary' => 'Primärfarbe', 'secondary' => 'Sekundärfarbe'] as $group => $addLabel): ?>
        <div class="palette" data-palette="<?= e($group) ?>">
          <?php foreach ($palette as $i => $c): ?>
            <?php if ($c['group'] === $group) echo $paletteRow($c, (string) $i); ?>
          <?php endforeach; ?>
        </div>
        <button type="button" class="color-tile color-tile--add" data-palette-add="<?= e($group) ?>">+ <?= e($addLabel) ?></button>
      <?php endforeach; ?>
      <?php foreach (brand_colors() as $k => $label): ?>
        <?php // Kontrast zum Hintergrund nicht bei Hintergrund und Fläche, die sind keine Schriftfarben ?>
        <?= $colorTile($label, $k, 'color_names[' . $k . ']', color_name($k), $k, $s[$k], false, !in_array($k, ['color_bg', 'color_surface'], true), 'Name (optional)') ?>
      <?php endforeach; ?>
    </div>
    <template data-palette-template><?= $paletteRow(['key' => '', 'name' => '', 'group' => '__group__', 'hex' => '#c24d2c'], '__i__') ?></template>
    <p class="hint">Neue Farben stehen nach dem Speichern bei den Textstilen unter «Farbe» zur Auswahl. Im CSS heissen sie z. B. <code>--c-terracotta</code>.</p>
  </section>

  <section class="panel">
    <div class="panel__head">
      <h2>Textstile</h2>
      <p class="hint">Speichern oben rechts oder mit <kbd>Cmd</kbd>+<kbd>S</kbd>. Wie Text Styles in Figma. Grössen in pt (1 pt = 1.333 px, der px-Wert steht grau daneben). Zeilenhöhe und Laufweite in %, wie in Figma.</p>
    </div>
    <div data-styles>
      <?php foreach ($styles as $key => $st) echo $styleFieldset($key, $st, $key); ?>
    </div>
    <button type="button" class="btn btn--small" data-style-add>+ Stil hinzufügen</button>
    <template data-style-template>
      <?= $styleFieldset('', ['name' => 'Neuer Stil'] + type_style_defaults()['body'], '__i__') ?>
    </template>
    <p class="hint">Eigene Stile erhalten automatisch eine CSS-Klasse, z. B. <code>.t-button</code>, und Variablen wie <code>--button-size</code>.
      Die Vorschau zeigt die Grösse Desktop.</p>
    <p class="hint">Eigene Schriften (.woff2) lädst du in der Mediathek hoch. Danach erscheinen sie hier in der Auswahl. Achte auf die Lizenz für Websites.</p>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Abstände und Breiten</h2></div>
    <div class="settings-grid">
      <?= $spaceField('space_s', 'Abstand klein') ?>
      <?= $spaceField('space_m', 'Abstand mittel') ?>
      <?= $spaceField('space_l', 'Abstand gross (zwischen Blöcken)') ?>
      <label class="field">
        <span class="field__label">Maximale Inhaltsbreite (px)</span>
        <input type="number" name="content_width" value="<?= (int) $s['content_width'] ?>" min="600" max="2400" step="10">
      </label>
      <label class="field">
        <span class="field__label">Maximale Textbreite (px)</span>
        <input type="number" name="text_width" value="<?= (int) $s['text_width'] ?>" min="400" max="1200" step="10">
      </label>
      <label class="field">
        <span class="field__label">Ecken-Rundung (px)</span>
        <input type="number" name="radius" value="<?= (int) $s['radius'] ?>" min="0" max="40" step="1">
      </label>
      <label class="field">
        <span class="field__label">Mobile bis Breite (px)</span>
        <input type="number" name="mobile_breakpoint" value="<?= (int) $s['mobile_breakpoint'] ?>" min="320" max="1400" step="1">
        <p class="hint">Bis zu dieser Fensterbreite stehen Blöcke untereinander. Schriften werden fliessend kleiner: Desktop-Grösse bei voller Inhaltsbreite, Mobile-Grösse auf dem Handy.</p>
      </label>
    </div>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Logo und Favicon</h2></div>
    <div class="settings-grid">
      <?= admin_media_pick('logo_id', (int) $s['logo_id'], 'Logo (statt Text)', 'image', 'SVG, PNG mit transparentem Hintergrund oder WebP. Ohne Logo erscheint der Name der Website.') ?>
      <?= admin_media_pick('favicon_id', (int) $s['favicon_id'], 'Favicon (Symbol im Browser-Tab)', 'image', 'Quadratisch, mind. 192 × 192 px, z. B. dein Logo-Zeichen ohne Schrift. SVG oder PNG.') ?>
    </div>
  </section>
</form>
<?php admin_foot(['picker.js', 'settings.js', 'brand.js']);
