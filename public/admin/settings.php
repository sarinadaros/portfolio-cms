<?php
/** Einstellungen: Texte, Darstellung, Sprachen, Footer, Suchmaschinen, Konto, Backup (Design: brand.php) */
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
        'favicon_id' => (int) ($_POST['favicon_id'] ?? 0),
        'share_image_id' => (int) ($_POST['share_image_id'] ?? 0),
        'english_enabled' => !empty($_POST['english_enabled']),
        'noindex' => !empty($_POST['noindex']),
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
    <div class="panel__head"><h2>Icons</h2><p class="hint">Das Logo stellst du unter <a href="<?= e(url('admin/brand.php')) ?>">Brand Guidelines</a> ein.</p></div>
    <div class="settings-grid">
      <?= $mediaPick('favicon_id', 'Favicon (Browser-Tab)', 'image', 'Quadratisch, mind. 192 × 192 px.') ?>
      <?= $mediaPick('share_image_id', 'Bild beim Teilen', 'image', 'Wird verwendet, wenn eine Seite kein Titelbild hat. Ideal 1200 × 630 px.') ?>
    </div>
  </section>

  <section class="panel" id="darstellung">
    <div class="panel__head"><h2>Darstellung</h2><p class="hint">Farben, Schriften, Abstände und Breiten stellst du unter <a href="<?= e(url('admin/brand.php')) ?>">Brand Guidelines</a> ein.</p></div>

    <h3 class="field__label">Projektliste</h3>
    <div class="settings-grid">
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
    <span class="hint" style="margin:0">Enthält alle Texte und Einstellungen. Bilder und Videos liegen im Ordner <code>public/uploads/</code> – diesen separat sichern.</span>
  </form>
</section>
</div>
<?php admin_foot(['picker.js', 'settings.js']);
