<?php
/** Einstellungen: Texte, Darstellung, Suchmaschinen, Backup (Design: brand.php, Footer: footer.php, Login: profile.php) */
require __DIR__ . '/_init.php';
require_login();

$defaults = setting_defaults();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? 'save');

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

    $siteUrl = trim((string) ($_POST['site_url'] ?? ''));
    if ($siteUrl !== '' && !preg_match('~^https?://[^\s/]+~i', $siteUrl)) {
        $siteUrl = 'https://' . ltrim($siteUrl, '/');
    }

    save_settings([
        'site_title' => $str('site_title', 80) ?: $defaults['site_title'],
        'site_url' => rtrim($siteUrl, '/'),
        'tagline' => clean_tr($_POST['tagline'] ?? []),
        'meta_description' => clean_tr($_POST['meta_description'] ?? []),
        'share_image_id' => (int) ($_POST['share_image_id'] ?? 0),
        'noindex' => !empty($_POST['noindex']),
        'float_contact' => !empty($_POST['float_contact']),
        'animations' => !empty($_POST['animations']),
    ]);
    flash('Einstellungen gespeichert.');
    redirect(url('admin/settings.php'));
}

$s = settings_all();
$v = fn (string $k) => e(is_array($s[$k]) ? '' : (string) $s[$k]);
$vt = fn (string $k, string $l) => e($s[$k][$l] ?? '');
$chk = fn (string $k) => $s[$k] ? 'checked' : '';

// Speichern oben rechts, wie auf allen Seiten (gehört zum Formular «settings-form»)
$actions = '<button class="btn btn--primary" type="submit" form="settings-form" data-save>Speichern</button>';
admin_head('Einstellungen', 'settings', ['actions' => $actions]);
?>
<div class="settings">
<form method="post" id="settings-form" class="settings" data-settings data-unsaved>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <section class="panel">
    <div class="panel__head"><h2>Allgemein</h2></div>
    <div class="settings-grid">
      <label class="field">
        <span class="field__label">Name der Website (auch Logo-Text)</span>
        <input type="text" name="site_title" value="<?= $v('site_title') ?>" required>
      </label>
      <label class="field">
        <span class="field__label">Untertitel</span>
        <input type="text" name="tagline[de]" value="<?= $vt('tagline', 'de') ?>">
      </label>
      <label class="field only-en">
        <span class="field__label">Untertitel (EN)</span>
        <input type="text" name="tagline[en]" value="<?= $vt('tagline', 'en') ?>">
      </label>
    </div>
    <label class="field">
      <span class="field__label">Beschreibung für Google (wenn eine Seite keine eigene hat)</span>
      <textarea name="meta_description[de]" rows="2" maxlength="300"><?= $vt('meta_description', 'de') ?></textarea>
    </label>
    <label class="field only-en">
      <span class="field__label">Beschreibung (EN)</span>
      <textarea name="meta_description[en]" rows="2" maxlength="300"><?= $vt('meta_description', 'en') ?></textarea>
    </label>
    <label class="field">
      <span class="field__label">Adresse der Website</span>
      <input type="url" name="site_url" value="<?= $v('site_url') ?>" placeholder="leer = automatisch (z. B. lokal)">
      <p class="hint">Erst eintragen, wenn die Seite online ist: zuerst z. B. <code>https://neu.sarinadaros.ch</code>, später <code>https://sarinadaros.ch</code>. Wird für Teilen-Vorschauen und die Sitemap gebraucht.</p>
    </label>
    <p class="hint">E-Mail und Passwort änderst du im <a href="<?= e(url('admin/profile.php')) ?>">Profil</a>.</p>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Teilen</h2><p class="hint">Logo und Favicon stellst du unter <a href="<?= e(url('admin/brand.php')) ?>">Corporate Design Manual</a> ein.</p></div>
    <div class="settings-grid">
      <?= admin_media_pick('share_image_id', (int) $s['share_image_id'], 'Bild beim Teilen', 'image', 'Wird verwendet, wenn eine Seite kein Titelbild hat. Ideal 1200 × 630 px.') ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Kontakt-Knopf</h2></div>
    <label class="check"><input type="checkbox" name="float_contact" value="1" <?= $chk('float_contact') ?>> Kleinen Knopf «Kontakt» unten rechts zeigen</label>
    <p class="hint">Erscheint beim ersten Scrollen auf allen Seiten und Projekten und verschwindet wieder beim Footer. Nicht auf der Kontaktseite selbst. Führt zur Seite mit dem Kontaktformular.</p>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Animationen</h2></div>
    <label class="check"><input type="checkbox" name="animations" value="1" <?= $chk('animations') ?>> Beim Scrollen sanft einblenden, feine Linien zeichnen sich, weiche Übergänge zwischen den Seiten</label>
    <p class="hint">Gilt für die ganze Website. Einzelne Blöcke kannst du in ihren Einstellungen ausnehmen («Keine Animation»). Wer auf dem Computer «Bewegung reduzieren» eingestellt hat, sieht keine Animationen.</p>
  </section>

  <?php /* Englisch ist ausgeblendet (nicht gebraucht). Zum Einschalten: 'english_enabled' in inc/settings.php auf true setzen. */ ?>


  <section class="panel">
    <div class="panel__head"><h2>Suchmaschinen</h2></div>
    <label class="check"><input type="checkbox" name="noindex" value="1" <?= $chk('noindex') ?>> Website vor Google verstecken (noindex)</label>
    <p class="hint">Eingeschaltet lassen, solange du testest oder die Seite nur auf der Subdomain läuft. Erst ausschalten, wenn sie offiziell live ist.</p>
  </section>

  <?php // Backup steht mit in der Box; der Knopf gehört zum eigenen Formular «backup-form» unten (Formulare dürfen nicht ineinander) ?>
  <section class="panel">
    <div class="panel__head"><h2>Backup</h2></div>
    <button class="btn" type="submit" form="backup-form">Datenbank herunterladen</button>
    <p class="hint">Enthält alle Texte und Einstellungen. Bilder und Videos liegen im Ordner <code>public/uploads/</code> – diesen separat sichern.</p>
  </section>
</form>

<form method="post" id="backup-form" hidden>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="backup">
</form>
</div>
<?php admin_foot(['picker.js', 'settings.js']);
