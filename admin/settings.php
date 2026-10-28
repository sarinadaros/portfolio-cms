<?php
/** Einstellungen: Texte, Design, Sprachen, Footer, Suchmaschinen, Konto, Backup */
require __DIR__ . '/_init.php';
require_login();

$defaults = setting_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'password') {
        $user = q('SELECT * FROM users WHERE id = ?', [current_user()['id']])->fetch();
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
            flash('Das aktuelle Passwort stimmt nicht.', 'error');
        } elseif (mb_strlen($new) < 10) {
            flash('Das neue Passwort braucht mindestens 10 Zeichen.', 'error');
        } elseif ($new !== (string) ($_POST['new_password2'] ?? '')) {
            flash('Die neuen Passwörter sind nicht gleich.', 'error');
        } else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Passwort geändert.');
        }
        redirect(url('admin/settings.php#konto'));
    }

    if ($action === 'backup') {
        // Sichere Kopie der Datenbank erstellen und herunterladen
        $tmp = tempnam(sys_get_temp_dir(), 'cms');
        @unlink($tmp);
        db()->exec('VACUUM INTO ' . db()->quote($tmp));
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="cms-backup-' . date('Y-m-d') . '.sqlite"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    $str = fn (string $k, int $max = 200) => mb_substr(trim(strip_tags((string) ($_POST[$k] ?? ''))), 0, $max);
    $int = fn (string $k, int $min, int $max) => max($min, min($max, (int) ($_POST[$k] ?? $defaults[$k])));
    $color = fn (string $k) => preg_match('/^#[0-9a-f]{6}$/i', (string) ($_POST[$k] ?? '')) ? strtolower($_POST[$k]) : $defaults[$k];
    $choice = fn (string $k, array $allowed) => in_array((string) ($_POST[$k] ?? ''), $allowed, true) ? (string) $_POST[$k] : $defaults[$k];

    $siteUrl = trim((string) ($_POST['site_url'] ?? ''));
    if ($siteUrl !== '' && !preg_match('~^https?://[^\s/]+~i', $siteUrl)) {
        $siteUrl = 'https://' . ltrim($siteUrl, '/');
    }
    $email = trim((string) ($_POST['contact_email'] ?? ''));

    $socials = [];
    foreach ((array) ($_POST['socials'] ?? []) as $row) {
        $u = trim((string) ($row['url'] ?? ''));
        if ($u === '') {
            continue;
        }
        if (!preg_match('~^(https?://|mailto:)~i', $u)) {
            $u = 'https://' . $u;
        }
        $socials[] = ['label' => mb_substr(trim(strip_tags((string) ($row['label'] ?? ''))), 0, 40), 'url' => $u];
    }

    save_settings([
        'site_title' => $str('site_title', 80) ?: $defaults['site_title'],
        'site_url' => rtrim($siteUrl, '/'),
        'tagline' => clean_tr($_POST['tagline'] ?? []),
        'meta_description' => clean_tr($_POST['meta_description'] ?? []),
        'contact_email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '',
        'logo_id' => (int) ($_POST['logo_id'] ?? 0),
        'favicon_id' => (int) ($_POST['favicon_id'] ?? 0),
        'share_image_id' => (int) ($_POST['share_image_id'] ?? 0),
        'english_enabled' => !empty($_POST['english_enabled']),
        'noindex' => !empty($_POST['noindex']),
        'color_bg' => $color('color_bg'),
        'color_surface' => $color('color_surface'),
        'color_text' => $color('color_text'),
        'color_muted' => $color('color_muted'),
        'color_accent' => $color('color_accent'),
        'font_body' => $choice('font_body', array_keys(font_stacks())),
        'font_heading' => $choice('font_heading', array_keys(font_stacks())),
        'font_body_id' => (int) ($_POST['font_body_id'] ?? 0),
        'font_heading_id' => (int) ($_POST['font_heading_id'] ?? 0),
        'font_size' => $int('font_size', 14, 24),
        'heading_scale' => $choice('heading_scale', ['small', 'medium', 'large']),
        'heading_weight' => $int('heading_weight', 300, 900),
        'radius' => $int('radius', 0, 40),
        'content_width' => $int('content_width', 800, 2400),
        'text_width' => $int('text_width', 400, 1000),
        'spacing' => $choice('spacing', ['small', 'medium', 'large']),
        'grid_columns' => $int('grid_columns', 1, 4),
        'card_ratio' => $choice('card_ratio', ['4/3', '3/2', '16/9', '1/1', '3/4']),
        'header_sticky' => !empty($_POST['header_sticky']),
        'animations' => !empty($_POST['animations']),
        'smooth_scroll' => !empty($_POST['smooth_scroll']),
        'footer_text' => clean_tr($_POST['footer_text'] ?? []),
        'socials' => array_slice($socials, 0, 8),
    ]);
    flash('Einstellungen gespeichert.');
    redirect(url('admin/settings.php'));
}

$s = settings_all();
$en = (bool) $s['english_enabled'];
$v = fn (string $k) => e(is_array($s[$k]) ? '' : (string) $s[$k]);
$vt = fn (string $k, string $l) => e($s[$k][$l] ?? '');
$sel = fn (string $k, $val) => (string) $s[$k] === (string) $val ? 'selected' : '';
$chk = fn (string $k) => $s[$k] ? 'checked' : '';

$mediaPick = function (string $key, string $label, string $kind, string $hint = '') use ($s) {
    $m = media_get((int) $s[$key]);
    ob_start(); ?>
    <div class="field" data-media-pick data-kind="<?= e($kind) ?>">
      <span class="field__label"><?= e($label) ?></span>
      <div class="media-pick">
        <span class="media-pick__img" data-preview><?= $m ? ($m['kind'] === 'image' ? '<img src="' . e($m['thumb']) . '" alt="">' : e($m['original_name'])) : '–' ?></span>
        <input type="hidden" name="<?= e($key) ?>" value="<?= (int) $s[$key] ?>">
        <div class="row">
          <button type="button" class="btn btn--small" data-pick>Wählen</button>
          <button type="button" class="btn btn--small btn--ghost" data-clear <?= $m ? '' : 'hidden' ?>>Entfernen</button>
        </div>
      </div>
      <?php if ($hint): ?><p class="hint"><?= e($hint) ?></p><?php endif; ?>
    </div>
    <?php return ob_get_clean();
};

admin_head('Einstellungen', 'settings');
?>
<div class="settings">
<form method="post" id="settings-form" class="settings" data-settings>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <section class="panel">
    <div class="panel__head"><h2>Allgemein</h2></div>
    <div class="settings-grid">
      <label class="field"><span class="field__label">Name der Website (auch Logo-Text)</span><input type="text" name="site_title" value="<?= $v('site_title') ?>" required></label>
      <label class="field"><span class="field__label">Kontakt-E-Mail (im Footer)</span><input type="email" name="contact_email" value="<?= $v('contact_email') ?>" placeholder="name@beispiel.ch"></label>
      <label class="field"><span class="field__label">Untertitel</span><input type="text" name="tagline[de]" value="<?= $vt('tagline', 'de') ?>"></label>
      <label class="field only-en"><span class="field__label">Untertitel (EN)</span><input type="text" name="tagline[en]" value="<?= $vt('tagline', 'en') ?>"></label>
    </div>
    <label class="field"><span class="field__label">Beschreibung für Google (wenn eine Seite keine eigene hat)</span><textarea name="meta_description[de]" rows="2" maxlength="300"><?= $vt('meta_description', 'de') ?></textarea></label>
    <label class="field only-en"><span class="field__label">Beschreibung (EN)</span><textarea name="meta_description[en]" rows="2" maxlength="300"><?= $vt('meta_description', 'en') ?></textarea></label>
    <label class="field">
      <span class="field__label">Adresse der Website</span>
      <input type="url" name="site_url" value="<?= $v('site_url') ?>" placeholder="leer = automatisch (z. B. lokal)">
      <p class="hint">Erst eintragen, wenn die Seite online ist: zuerst z. B. <code>https://neu.sarinadaros.ch</code>, später <code>https://sarinadaros.ch</code>. Wird für Teilen-Vorschauen und die Sitemap gebraucht.</p>
    </label>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Logo und Icons</h2></div>
    <div class="settings-grid">
      <?= $mediaPick('logo_id', 'Logo (statt Text)', 'image', 'PNG mit transparentem Hintergrund oder WebP.') ?>
      <?= $mediaPick('favicon_id', 'Favicon (Browser-Tab)', 'image', 'Quadratisch, mind. 192 × 192 px.') ?>
      <?= $mediaPick('share_image_id', 'Bild beim Teilen', 'image', 'Wird verwendet, wenn eine Seite kein Titelbild hat. Ideal 1200 × 630 px.') ?>
    </div>
  </section>

  <section class="panel" id="design">
    <div class="panel__head">
      <h2>Design</h2>
      <div class="row">
        <span class="hint" style="margin:0">Vorlagen:</span>
        <button type="button" class="btn btn--small" data-preset='{"color_bg":"#f4f2ee","color_surface":"#e9e6e0","color_text":"#1c1c1c","color_muted":"#6b6b6b","color_accent":"#c24d2c"}'>Hell</button>
        <button type="button" class="btn btn--small" data-preset='{"color_bg":"#2a2e37","color_surface":"#343944","color_text":"#f4efe6","color_muted":"#a9a59c","color_accent":"#f2daac"}'>Dunkel / Sand</button>
        <button type="button" class="btn btn--small" data-preset='{"color_bg":"#ffffff","color_surface":"#f0f0f0","color_text":"#000000","color_muted":"#6f6f6f","color_accent":"#0040ff"}'>Kontrast</button>
      </div>
    </div>

    <h3 class="field__label">Farben</h3>
    <div class="settings-grid">
      <?php foreach (['color_bg' => 'Hintergrund', 'color_surface' => 'Flächen (Platzhalter hinter Bildern)', 'color_text' => 'Text', 'color_muted' => 'Nebentext', 'color_accent' => 'Akzent (Links, Hover)'] as $k => $l): ?>
        <label class="field">
          <span class="field__label"><?= e($l) ?></span>
          <span class="color-field">
            <input type="color" value="<?= $v($k) ?>" data-color-for="<?= $k ?>" aria-label="<?= e($l) ?> wählen">
            <input type="text" name="<?= $k ?>" value="<?= $v($k) ?>" pattern="#[0-9a-fA-F]{6}" data-color="<?= $k ?>">
          </span>
        </label>
      <?php endforeach; ?>
    </div>

    <h3 class="field__label" style="margin-top:.5rem">Schrift</h3>
    <div class="settings-grid">
      <?php foreach (['body' => 'Fliesstext', 'heading' => 'Überschriften'] as $k => $l): ?>
        <div>
          <label class="field"><span class="field__label">Schrift <?= e($l) ?></span>
            <select name="font_<?= $k ?>" data-font-select="<?= $k ?>">
              <?php foreach (font_stacks() as $fk => $f): ?><option value="<?= $fk ?>" <?= $sel('font_' . $k, $fk) ?>><?= e($f['label']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <div data-font-custom="<?= $k ?>" <?= $s['font_' . $k] === 'custom' ? '' : 'hidden' ?>>
            <?= $mediaPick('font_' . $k . '_id', 'Schriftdatei (.woff2)', 'font', 'Lade die Datei in der Mediathek hoch. Achte auf die Lizenz für Websites.') ?>
          </div>
        </div>
      <?php endforeach; ?>
      <label class="field"><span class="field__label">Textgrösse: <output data-out="font_size"><?= (int) $s['font_size'] ?></output> px</span><input type="range" name="font_size" min="14" max="24" value="<?= (int) $s['font_size'] ?>" data-range="font_size"></label>
      <label class="field"><span class="field__label">Grösse der Überschriften</span>
        <select name="heading_scale"><option value="small" <?= $sel('heading_scale', 'small') ?>>Zurückhaltend</option><option value="medium" <?= $sel('heading_scale', 'medium') ?>>Mittel</option><option value="large" <?= $sel('heading_scale', 'large') ?>>Gross</option></select>
      </label>
      <label class="field"><span class="field__label">Stärke der Überschriften</span>
        <select name="heading_weight"><?php foreach ([300 => 'Leicht', 400 => 'Normal', 500 => 'Medium', 600 => 'Halbfett', 700 => 'Fett', 800 => 'Extrafett'] as $w => $l): ?><option value="<?= $w ?>" <?= $sel('heading_weight', $w) ?>><?= $l ?></option><?php endforeach; ?></select>
      </label>
    </div>

    <h3 class="field__label" style="margin-top:.5rem">Layout</h3>
    <div class="settings-grid">
      <label class="field"><span class="field__label">Maximale Breite: <output data-out="content_width"><?= (int) $s['content_width'] ?></output> px</span><input type="range" name="content_width" min="900" max="2000" step="20" value="<?= (int) $s['content_width'] ?>" data-range="content_width"></label>
      <label class="field"><span class="field__label">Textbreite: <output data-out="text_width"><?= (int) $s['text_width'] ?></output> px</span><input type="range" name="text_width" min="480" max="900" step="10" value="<?= (int) $s['text_width'] ?>" data-range="text_width"></label>
      <label class="field"><span class="field__label">Ecken-Rundung: <output data-out="radius"><?= (int) $s['radius'] ?></output> px</span><input type="range" name="radius" min="0" max="32" value="<?= (int) $s['radius'] ?>" data-range="radius"></label>
      <label class="field"><span class="field__label">Abstand zwischen Blöcken</span>
        <select name="spacing"><option value="small" <?= $sel('spacing', 'small') ?>>Kompakt</option><option value="medium" <?= $sel('spacing', 'medium') ?>>Mittel</option><option value="large" <?= $sel('spacing', 'large') ?>>Grosszügig</option></select>
      </label>
      <label class="field"><span class="field__label">Projektliste: Spalten</span>
        <select name="grid_columns"><?php foreach ([1, 2, 3, 4] as $n): ?><option value="<?= $n ?>" <?= $sel('grid_columns', $n) ?>><?= $n ?></option><?php endforeach; ?></select>
      </label>
      <label class="field"><span class="field__label">Projektliste: Bildformat</span>
        <select name="card_ratio"><?php foreach (['4/3' => 'Quer 4:3', '3/2' => 'Quer 3:2', '16/9' => 'Breit 16:9', '1/1' => 'Quadrat', '3/4' => 'Hoch 3:4'] as $r => $l): ?><option value="<?= $r ?>" <?= $sel('card_ratio', $r) ?>><?= $l ?></option><?php endforeach; ?></select>
      </label>
    </div>

    <h3 class="field__label" style="margin-top:.5rem">Bewegung</h3>
    <label class="check"><input type="checkbox" name="smooth_scroll" value="1" <?= $chk('smooth_scroll') ?>> Weiches Scrollen (Lenis)</label>
    <label class="check"><input type="checkbox" name="animations" value="1" <?= $chk('animations') ?>> Inhalte beim Scrollen sanft einblenden</label>
    <label class="check"><input type="checkbox" name="header_sticky" value="1" <?= $chk('header_sticky') ?>> Kopfzeile bleibt oben (verschwindet beim Runterscrollen)</label>
    <p class="hint">Wer im Betriebssystem «Bewegung reduzieren» eingestellt hat, sieht automatisch keine Animationen.</p>

    <div class="preview-swatch" data-preview-box>
      <h3 data-pv-heading>Vorschau Überschrift</h3>
      <p>Fliesstext in der gewählten Schrift mit einem <a href="#" onclick="return false">Link</a>.</p>
      <p data-pv-muted>Nebentext, z. B. Kategorien und Jahr</p>
    </div>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Sprachen</h2></div>
    <label class="check"><input type="checkbox" name="english_enabled" value="1" <?= $chk('english_enabled') ?>> Englisch einschalten</label>
    <p class="hint">Dann gibt es auf der Website einen DE/EN-Umschalter und im Editor englische Felder. Fehlt eine Übersetzung, erscheint der deutsche Text. Ausschalten löscht keine englischen Texte.</p>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Footer</h2></div>
    <div class="settings-grid">
      <label class="field"><span class="field__label">Footer-Text</span><input type="text" name="footer_text[de]" value="<?= $vt('footer_text', 'de') ?>"></label>
      <label class="field only-en"><span class="field__label">Footer-Text (EN)</span><input type="text" name="footer_text[en]" value="<?= $vt('footer_text', 'en') ?>"></label>
    </div>
    <span class="field__label">Links (z. B. Instagram, LinkedIn, Behance, Vimeo)</span>
    <div data-socials>
      <?php $socials = array_pad((array) $s['socials'], max(3, count((array) $s['socials']) + 1), ['label' => '', 'url' => '']); ?>
      <?php foreach ($socials as $i => $row): ?>
        <div class="social-row">
          <input type="text" name="socials[<?= $i ?>][label]" value="<?= e($row['label'] ?? '') ?>" placeholder="Name, z. B. Instagram" aria-label="Name des Links">
          <input type="text" name="socials[<?= $i ?>][url]" value="<?= e($row['url'] ?? '') ?>" placeholder="https://…" aria-label="Adresse des Links">
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn--small btn--ghost" data-social-add>+ Weiterer Link</button>
    <p class="hint">Impressum und Datenschutz erscheinen im Footer, wenn du bei der Seite «Im Footer» anhakst.</p>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Suchmaschinen</h2></div>
    <label class="check"><input type="checkbox" name="noindex" value="1" <?= $chk('noindex') ?>> Website vor Google verstecken (noindex)</label>
    <p class="hint">Eingeschaltet lassen, solange du testest oder die Seite nur auf der Subdomain läuft. Erst ausschalten, wenn sie offiziell live ist.</p>
  </section>

  <div class="sticky-save">
    <button class="btn btn--primary" type="submit">Einstellungen speichern</button>
    <span class="hint" style="margin:0">Änderungen am Design siehst du nach dem Speichern auf der Website.</span>
  </div>
</form>

<section class="panel" id="konto">
  <div class="panel__head"><h2>Konto</h2><p class="hint">Angemeldet als <?= e(current_user()['email']) ?></p></div>
  <form method="post" class="settings-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <label class="field"><span class="field__label">Aktuelles Passwort</span><input type="password" name="current_password" required autocomplete="current-password"></label>
    <label class="field"><span class="field__label">Neues Passwort (mind. 10 Zeichen)</span><input type="password" name="new_password" minlength="10" required autocomplete="new-password"></label>
    <label class="field"><span class="field__label">Neues Passwort wiederholen</span><input type="password" name="new_password2" minlength="10" required autocomplete="new-password"></label>
    <div class="field" style="align-self:end"><button class="btn" type="submit">Passwort ändern</button></div>
  </form>
</section>

<section class="panel">
  <div class="panel__head"><h2>Backup</h2></div>
  <form method="post" class="row">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="backup">
    <button class="btn" type="submit">Datenbank herunterladen</button>
    <span class="hint" style="margin:0">Enthält alle Texte und Einstellungen. Bilder und Videos liegen im Ordner <code>uploads/</code> – diesen separat sichern.</span>
  </form>
</section>
</div>
<?php admin_foot(['picker.js', 'settings.js']);
