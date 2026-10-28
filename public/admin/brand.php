<?php
/** Brand Guidelines: Farben, Textstile, Abstände, Breiten, Logo – gelten für die ganze Website */
require __DIR__ . '/_init.php';
require_login();

$defaults = setting_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $int = fn (string $k, int $min, int $max) => max($min, min($max, (int) ($_POST[$k] ?? $defaults[$k])));
    // Grösse aus Zahl + Einheit zusammensetzen, z. B. [num => 64, unit => px] → «64px»
    $size = fn (mixed $in, string $default) => css_size(
        trim((string) (((array) $in)['num'] ?? '')) . ((((array) $in)['unit'] ?? '') === 'rem' ? 'rem' : 'px'),
        $default
    );

    $values = [];
    foreach (brand_colors() as $k => $label) {
        $values[$k] = preg_match('/^#[0-9a-f]{6}$/i', (string) ($_POST[$k] ?? '')) ? strtolower($_POST[$k]) : $defaults[$k];
    }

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
        $values[$k] = $size($_POST[$k] ?? [], $defaults[$k]);
    }
    $values['content_width'] = $int('content_width', 600, 2400);
    $values['text_width'] = $int('text_width', 400, 1200);
    $values['radius'] = $int('radius', 0, 40);
    $values['mobile_breakpoint'] = $int('mobile_breakpoint', 320, 1400);
    $values['logo_id'] = (int) ($_POST['logo_id'] ?? 0);

    save_settings($values);
    flash('Brand Guidelines gespeichert.');
    redirect(url('admin/brand.php'));
}

$s = settings_all();
$styles = type_styles();
$fonts = font_choices();
$colorNames = [];
foreach (brand_colors() as $k => $label) {
    $colorNames[substr($k, 6)] = $label;
}

/** Eingabe für eine Grösse: Zahl + px/rem, daneben die Umrechnung in pt */
$sizeField = function (string $name, string $value, string $label) {
    preg_match('/^([\d.]+)(px|rem)$/', $value, $m);
    $num = $m[1] ?? '';
    $unit = $m[2] ?? 'px';
    ob_start(); ?>
    <div class="field">
      <span class="field__label"><?= e($label) ?></span>
      <span class="size-field" data-size-field>
        <input type="number" name="<?= e($name) ?>[num]" value="<?= e($num) ?>" min="0" max="2000" step="any" required aria-label="<?= e($label) ?>">
        <select name="<?= e($name) ?>[unit]" aria-label="Einheit">
          <option value="px" <?= $unit === 'px' ? 'selected' : '' ?>>px</option>
          <option value="rem" <?= $unit === 'rem' ? 'selected' : '' ?>>rem</option>
        </select>
        <output class="size-field__pt" data-pt></output>
      </span>
    </div>
    <?php return ob_get_clean();
};

/** Ein Textstil mit allen Feldern und Vorschau. $i = Platz im Formular (bei neuen Stilen «__i__») */
$styleFieldset = function (string $key, array $st, string $i) use ($fonts, $colorNames, $sizeField) {
    $isBase = isset(type_style_defaults()[$key]);
    $hint = type_style_hints()[$key] ?? '';
    $n = 'type_styles[' . $i . ']';
    ob_start(); ?>
    <fieldset class="type-style" data-style>
      <input type="hidden" name="<?= $n ?>[key]" value="<?= e($key) ?>">
      <?php if ($isBase): ?>
        <legend><?= e($st['name']) ?> <span class="hint"><?= e($hint) ?></span></legend>
      <?php else: ?>
        <legend class="type-style__head">
          <input type="text" name="<?= $n ?>[name]" value="<?= e($st['name']) ?>" maxlength="40" required aria-label="Name des Stils" data-style-name>
          <?php if ($key !== ''): ?><code class="hint">.t-<?= e($key) ?></code><?php endif; ?>
          <button type="button" class="btn btn--small btn--ghost" data-style-remove>Löschen</button>
        </legend>
      <?php endif; ?>

      <p class="type-style__preview" data-style-preview><?= e($st['name'] . ($hint !== '' ? ' – ' . $hint : '')) ?></p>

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

$logo = media_get((int) $s['logo_id']);

// Speichern-Button oben rechts (gehört zum Formular «brand-form»)
$actions = '<button class="btn btn--primary" type="submit" form="brand-form" data-save>Speichern</button>';
admin_head('Brand Guidelines', 'brand', ['actions' => $actions]);
?>
<?php if ($fontFaces !== ''): ?><style><?= $fontFaces ?></style><?php endif; ?>
<form method="post" id="brand-form" class="settings" data-settings data-fonts="<?= e(json_encode($fontStacks)) ?>">
  <?= csrf_field() ?>

  <section class="panel">
    <div class="panel__head">
      <h2>Farben</h2>
      <p class="hint">Gelten für die ganze Website. Die Textstile unten wählen ihre Farbe aus dieser Liste.</p>
    </div>
    <div class="settings-grid">
      <?php foreach (brand_colors() as $k => $label): ?>
        <label class="field">
          <span class="field__label"><?= e($label) ?></span>
          <span class="color-field">
            <input type="color" value="<?= e($s[$k]) ?>" data-color-for="<?= $k ?>" aria-label="<?= e($label) ?> wählen">
            <input type="text" name="<?= $k ?>" value="<?= e($s[$k]) ?>" pattern="#[0-9a-fA-F]{6}" data-color="<?= $k ?>">
          </span>
        </label>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel__head">
      <h2>Textstile</h2>
      <p class="hint">Wie Text Styles in Figma. 1 rem = 16 px. Die Angabe in pt dient nur zur Orientierung (1 px = 0.75 pt). Zeilenhöhe und Laufweite in %, wie in Figma.</p>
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
      <?= $sizeField('space_s', (string) $s['space_s'], 'Abstand klein') ?>
      <?= $sizeField('space_m', (string) $s['space_m'], 'Abstand mittel') ?>
      <?= $sizeField('space_l', (string) $s['space_l'], 'Abstand gross (zwischen Blöcken)') ?>
      <label class="field"><span class="field__label">Maximale Inhaltsbreite (px)</span><input type="number" name="content_width" value="<?= (int) $s['content_width'] ?>" min="600" max="2400" step="10"></label>
      <label class="field"><span class="field__label">Maximale Textbreite (px)</span><input type="number" name="text_width" value="<?= (int) $s['text_width'] ?>" min="400" max="1200" step="10"></label>
      <label class="field"><span class="field__label">Ecken-Rundung (px)</span><input type="number" name="radius" value="<?= (int) $s['radius'] ?>" min="0" max="40" step="1"></label>
      <label class="field">
        <span class="field__label">Mobile bis Breite (px)</span>
        <input type="number" name="mobile_breakpoint" value="<?= (int) $s['mobile_breakpoint'] ?>" min="320" max="1400" step="1">
        <p class="hint">Bis zu dieser Fensterbreite gelten die Mobile-Grössen der Textstile.</p>
      </label>
    </div>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Logo</h2></div>
    <div class="settings-grid">
      <div class="field" data-media-pick data-kind="image">
        <span class="field__label">Logo (statt Text)</span>
        <div class="media-pick">
          <span class="media-pick__img" data-preview><?= $logo ? '<img src="' . e($logo['thumb']) . '" alt="">' : '–' ?></span>
          <input type="hidden" name="logo_id" value="<?= (int) $s['logo_id'] ?>">
          <div class="row">
            <button type="button" class="btn btn--small" data-pick>Wählen</button>
            <button type="button" class="btn btn--small btn--ghost" data-clear <?= $logo ? '' : 'hidden' ?>>Entfernen</button>
          </div>
        </div>
        <p class="hint">PNG mit transparentem Hintergrund oder WebP. Ohne Logo erscheint der Name der Website.</p>
      </div>
    </div>
  </section>

  <div class="sticky-save">
    <button class="btn btn--primary" type="submit">Brand Guidelines speichern</button>
    <span class="hint" style="margin:0">Änderungen siehst du nach dem Speichern auf der Website. Tipp: <kbd>Cmd</kbd>+<kbd>S</kbd> speichert auch.</span>
  </div>
</form>
<?php admin_foot(['picker.js', 'settings.js', 'brand.js']);
