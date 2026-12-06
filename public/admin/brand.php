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
    $values['color_roles'] = [];
    foreach (brand_colors() as $k => $label) {
        // Gelöschte Zeile (nicht im Formular): bisherige Werte behalten, damit sie beim Wiederherstellen noch da sind
        if (!isset($_POST[$k])) {
            $values[$k] = (string) setting($k, $defaults[$k]);
            $values['color_names'][$k] = color_name($k);
            $values['color_roles'][$k] = (array) (((array) setting('color_roles', []))[$k] ?? []);
            continue;
        }
        $values['color_roles'][$k] = [
            'role' => mb_substr(trim(strip_tags((string) ($_POST['color_roles'][$k]['role'] ?? ''))), 0, 60),
            'usage' => mb_substr(trim(strip_tags((string) ($_POST['color_roles'][$k]['usage'] ?? ''))), 0, 60),
        ];
        $values[$k] = preg_match('/^#[0-9a-f]{6}$/i', (string) ($_POST[$k] ?? '')) ? strtolower($_POST[$k]) : brand_color($k);
        $values['color_names'][$k] = mb_substr(trim(strip_tags((string) ($_POST['color_names'][$k] ?? ''))), 0, 40);
    }

    // Zusätzliche Farben: brauchen einen Farbwert; neue bekommen ein Kürzel aus dem Namen (x-terracotta)
    $extra = [];
    $usedKeys = [];
    $clean = fn ($v, int $len) => mb_substr(trim(strip_tags((string) $v)), 0, $len);
    $extraKeyOf = []; // Formularnummer => endgültiges Kürzel, für die Reihenfolge
    foreach (array_slice((array) ($_POST['color_extra'] ?? []), 0, MAX_EXTRA_COLORS, true) as $formIndex => $in) {
        $in = (array) $in;
        $hex = strtolower(trim((string) ($in['hex'] ?? '')));
        if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) {
            continue;
        }
        $name = $clean($in['name'] ?? '', 40);
        $key = (string) ($in['key'] ?? '');
        if (!preg_match('/^x-[a-z0-9-]{1,40}$/', $key) || in_array($key, $usedKeys, true)) {
            $base = 'x-' . (substr(slugify($name), 0, 30) ?: 'farbe');
            $key = $base;
            for ($n = 2; in_array($key, $usedKeys, true); $n++) {
                $key = $base . '-' . $n;
            }
        }
        $usedKeys[] = $key;
        $extraKeyOf[(string) $formIndex] = $key;
        $extra[] = ['key' => $key, 'hex' => $hex, 'name' => $name, 'role' => $clean($in['role'] ?? '', 60), 'usage' => $clean($in['usage'] ?? '', 60)];
    }
    $values['color_extra'] = $extra;

    // Reihenfolge so, wie die Zeilen im Formular stehen (gezogen oder mit ↑ ↓ verschoben)
    $order = [];
    foreach ((array) ($_POST['color_order'] ?? []) as $item) {
        $item = (string) $item;
        if (isset(brand_colors()[$item])) {
            $order[] = $item;
        } elseif (str_starts_with($item, 'extra:') && isset($extraKeyOf[substr($item, 6)])) {
            $order[] = $extraKeyOf[substr($item, 6)];
        }
    }
    $values['color_order'] = array_values(array_unique($order));
    // Feste Farben, deren Zeile gelöscht wurde (nicht mehr im Formular). Hintergrund und Text bleiben immer.
    $values['color_hidden'] = array_values(array_diff(array_keys(color_fallback()), $order));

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

/** Zeile einer festen Farbe (Hintergrund, Text …): nicht löschbar, Rolle und Einsatz umbenennbar */
$fixedRow = function (string $k) {
    [$role, $usage] = brand_roles()[$k];
    $def = brand_role_defaults()[$k];
    ob_start(); ?>
    <div class="color-roles__row" role="row" data-color-row>
      <span role="cell" class="color-roles__move">
        <span class="handle" title="Ziehen zum Verschieben" aria-hidden="true">⋮⋮</span>
      </span>
      <span role="cell">
        <input type="hidden" name="color_order[]" value="<?= e($k) ?>">
        <input type="text" name="color_names[<?= $k ?>]" value="<?= e(color_name($k)) ?>" maxlength="40" placeholder="z. B. Creme" aria-label="Name der Farbe">
      </span>
      <span role="cell" class="color-field">
        <input type="color" value="<?= e(brand_color($k)) ?>" data-color-for="<?= $k ?>" aria-label="<?= e($role) ?>: Farbe wählen">
        <input type="text" name="<?= $k ?>" value="<?= e(brand_color($k)) ?>" pattern="#[0-9a-fA-F]{6}" required data-color="<?= $k ?>" aria-label="<?= e($role) ?>: Farbwert">
      </span>
      <span role="cell"><input type="text" name="color_roles[<?= $k ?>][role]" value="<?= e($role) ?>" maxlength="60" placeholder="<?= e($def[0]) ?>" aria-label="Rolle"></span>
      <span role="cell"><input type="text" name="color_roles[<?= $k ?>][usage]" value="<?= e($usage) ?>" maxlength="60" placeholder="<?= e($def[1]) ?>" aria-label="Einsatz"></span>
      <?php // Kontrast zum Hintergrund am Schluss; nicht bei Hintergrund, Fläche und Linie (keine Schriftfarben) ?>
      <span role="cell">
        <?php if (!in_array($k, ['color_bg', 'color_surface', 'color_line'], true)): ?>
          <output class="contrast" data-contrast-for="<?= $k ?>"></output>
        <?php endif; ?>
      </span>
      <?php // Je eine Spalte für Duplizieren und Löschen (Hintergrund und Text lassen sich nicht löschen) ?>
      <span role="cell" class="color-roles__action">
        <button type="button" class="icon-btn" data-color-duplicate title="Duplizieren" aria-label="Farbe duplizieren">⧉</button>
      </span>
      <span role="cell" class="color-roles__action">
        <?php if (isset(color_fallback()[$k])): ?>
          <button type="button" class="icon-btn icon-btn--danger" data-color-remove title="Farbe löschen" aria-label="Farbe löschen">✕</button>
        <?php endif; ?>
      </span>
    </div>
    <?php return ob_get_clean();
};

/** Zeile einer zusätzlichen Farbe (löschbar). $i = Nummer im Formular, __i__ in der Vorlage */
$extraRow = function (array $c, string $i) {
    $n = 'color_extra[' . $i . ']';
    $key = $c['key'] !== '' ? $c['key'] : 'neu-' . $i;
    ob_start(); ?>
    <div class="color-roles__row" role="row" data-extra-row data-color-row>
      <span role="cell" class="color-roles__move">
        <span class="handle" title="Ziehen zum Verschieben" aria-hidden="true">⋮⋮</span>
      </span>
      <span role="cell">
        <input type="hidden" name="color_order[]" value="extra:<?= e($i) ?>">
        <input type="hidden" name="<?= e($n) ?>[key]" value="<?= e($c['key']) ?>">
        <input type="text" name="<?= e($n) ?>[name]" value="<?= e($c['name']) ?>" maxlength="40" placeholder="z. B. Salbei" aria-label="Name der Farbe">
      </span>
      <span role="cell" class="color-field">
        <input type="color" value="<?= e($c['hex']) ?>" data-color-for="<?= e($key) ?>" aria-label="Farbe wählen">
        <input type="text" name="<?= e($n) ?>[hex]" value="<?= e($c['hex']) ?>" pattern="#[0-9a-fA-F]{6}" required data-color="<?= e($key) ?>" aria-label="Farbwert">
      </span>
      <span role="cell"><input type="text" name="<?= e($n) ?>[role]" value="<?= e($c['role']) ?>" maxlength="60" placeholder="z. B. Highlight" aria-label="Rolle"></span>
      <span role="cell"><input type="text" name="<?= e($n) ?>[usage]" value="<?= e($c['usage']) ?>" maxlength="60" placeholder="z. B. Icons, Grafiken" aria-label="Einsatz"></span>
      <span role="cell"><output class="contrast" data-contrast-for="<?= e($key) ?>"></output></span>
      <span role="cell" class="color-roles__action">
        <button type="button" class="icon-btn" data-color-duplicate title="Duplizieren" aria-label="Farbe duplizieren">⧉</button>
      </span>
      <span role="cell" class="color-roles__action">
        <button type="button" class="icon-btn icon-btn--danger" data-color-remove title="Farbe löschen" aria-label="Farbe löschen">✕</button>
      </span>
    </div>
    <?php return ob_get_clean();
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
      <span class="type-style__meta" data-style-meta></span>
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
<form method="post" id="brand-form" class="settings settings--wide" data-settings data-fonts="<?= e(json_encode($fontStacks)) ?>">
  <?= csrf_field() ?>

  <section class="panel">
    <div class="panel__head">
      <h2>Farben</h2>
      <p class="hint">Gelten für die ganze Website. Die Textstile unten wählen ihre Farbe aus dieser Liste.
        Unter jeder Schriftfarbe steht der Kontrast zum Hintergrund: mindestens 4.5 : 1, damit Text gut lesbar ist (grosse Schrift: 3 : 1).</p>
    </div>
    <?php // Liste der Farben: Name, Farbe, Rolle, Einsatz, Kontrast – alles Eingabefelder. Jede Zeile hat eine feste Aufgabe auf der Website (klein darunter). ?>
    <div class="color-roles" role="table" aria-label="Farben">
      <div class="color-roles__row color-roles__head" role="row">
        <span role="columnheader"></span><span role="columnheader">Name</span><span role="columnheader">Farbe</span><span role="columnheader">Rolle</span><span role="columnheader">Einsatz</span><span role="columnheader">Kontrast</span><span role="columnheader" class="color-roles__action"><span class="sr-only">Duplizieren</span></span><span role="columnheader" class="color-roles__action"><span class="sr-only">Löschen</span></span>
      </div>
      <div data-color-list style="display: contents">
        <?php
        $extraByKey = [];
        foreach (extra_colors() as $i => $c) {
            $extraByKey[$c['key']] = [$i, $c];
        }
        foreach (color_order() as $k) {
            if (isset($extraByKey[$k])) {
                [$i, $c] = $extraByKey[$k];
                echo $extraRow($c + ['name' => '', 'role' => '', 'usage' => ''], (string) $i);
            } else {
                echo $fixedRow($k);
            }
        }
        ?>
      </div>
    </div>
    <button type="button" class="btn btn--small" data-extra-add>+ Farbe</button>
    <template data-extra-template><?= $extraRow(['key' => '', 'hex' => '#c24d2c', 'name' => '', 'role' => '', 'usage' => ''], '__i__') ?></template>
    <p class="hint">Reihenfolge ändern: am Griff ⋮⋮ ziehen. Die sieben Farben mit fester Rolle steuern feste Stellen der Website (Hintergrund, Fläche, Text, Nebentext, Akzent, Link, Linie). Mit «+ Farbe» kommen weitere dazu: Sie stehen bei den Textstilen und unter «Farbe» im Text zur Auswahl. Rolle und Einsatz sind deine Beschreibung.</p>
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
    <?php // Als Liste: Name links, Zahlenfeld rechts, alle Felder bündig untereinander ?>
    <div class="settings-list">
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
    <div class="settings-list">
      <?= admin_media_pick('logo_id', (int) $s['logo_id'], 'Logo (statt Text)', 'image', 'SVG, PNG mit transparentem Hintergrund oder WebP. Ohne Logo erscheint der Name der Website.') ?>
      <?= admin_media_pick('favicon_id', (int) $s['favicon_id'], 'Favicon (Symbol im Browser-Tab)', 'image', 'Quadratisch, mind. 192 × 192 px, z. B. dein Logo-Zeichen ohne Schrift. SVG oder PNG.') ?>
    </div>
  </section>
</form>
<?php admin_foot(['picker.js', 'settings.js', 'brand.js']);
