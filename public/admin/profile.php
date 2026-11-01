<?php
/**
 * Profil: Angaben über dich (für Google: Name, Beruf, Ort, Profile)
 * und Login-Daten (E-Mail und Passwort ändern).
 */
require __DIR__ . '/_init.php';
require_login();

$user = q('SELECT * FROM users WHERE id = ?', [current_user()['id']])->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $text = fn (string $k, int $max) => mb_substr(trim(strip_tags((string) ($_POST[$k] ?? ''))), 0, $max);

    if ($action === 'profile') {
        $links = [];
        foreach ((array) ($_POST['links'] ?? []) as $row) {
            $url = clean_url(((array) $row)['url'] ?? '');
            if ($url !== '' && count($links) < 8) {
                $links[] = ['label' => mb_substr(trim(strip_tags((string) (((array) $row)['label'] ?? ''))), 0, 40), 'url' => $url];
            }
        }
        save_settings(['profile' => [
            'name' => $text('name', 80),
            'job_title' => $text('job_title', 120),
            'location' => $text('location', 80),
            'links' => $links,
        ]]);
        flash('Profil gespeichert.');
        redirect(url('admin/profile.php'));
    }

    // E-Mail und Passwort ändern: immer mit dem aktuellen Passwort bestätigen
    if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
        flash('Das aktuelle Passwort stimmt nicht.', 'error');
        redirect(url('admin/profile.php#login'));
    }

    if ($action === 'username') {
        $name = strtolower(trim((string) ($_POST['username'] ?? '')));
        if (!valid_username($name)) {
            flash('Benutzername: 3 bis 40 Zeichen, nur Kleinbuchstaben, Ziffern, Punkt, Bindestrich oder Unterstrich.', 'error');
        } elseif ((int) q('SELECT COUNT(*) FROM users WHERE username = ? AND id != ?', [$name, $user['id']])->fetchColumn() > 0) {
            flash('Dieser Benutzername wird schon verwendet.', 'error');
        } else {
            q('UPDATE users SET username = ? WHERE id = ?', [$name, $user['id']]);
            flash('Benutzername geändert.');
        }
    }

    if ($action === 'email') {
        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Bitte eine gültige E-Mail-Adresse eingeben.', 'error');
        } elseif ((int) q('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?', [$email, $user['id']])->fetchColumn() > 0) {
            flash('Diese E-Mail-Adresse wird schon verwendet.', 'error');
        } else {
            q('UPDATE users SET email = ? WHERE id = ?', [$email, $user['id']]);
            session_regenerate_id(true);
            flash('E-Mail geändert. Melde dich künftig mit der neuen Adresse an.');
        }
    }

    if ($action === 'password') {
        $new = (string) ($_POST['new_password'] ?? '');
        if (mb_strlen($new) < 10) {
            flash('Das neue Passwort braucht mindestens 10 Zeichen.', 'error');
        } elseif ($new !== (string) ($_POST['new_password2'] ?? '')) {
            flash('Die neuen Passwörter sind nicht gleich.', 'error');
        } else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Passwort geändert.');
        }
    }
    redirect(url('admin/profile.php#login'));
}

$profile = (array) setting('profile', []) + ['name' => '', 'job_title' => '', 'location' => '', 'links' => []];
$links = array_pad((array) $profile['links'], max(3, count((array) $profile['links']) + 1), ['label' => '', 'url' => '']);

$actions = '<button class="btn btn--primary" type="submit" form="profile-form" data-save>Speichern</button>';
admin_head('Profil', 'profile', ['actions' => $actions]);
?>
<div class="settings">
  <form method="post" id="profile-form" class="panel" data-unsaved>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <div class="panel__head">
      <h2>Angaben über dich</h2>
      <p class="hint">Google nutzt diese Angaben, um dich als Person mit Portfolio zu erkennen (strukturierte Daten). Sie erscheinen nicht direkt auf der Website.</p>
    </div>
    <div class="settings-grid">
      <label class="field">
        <span class="field__label">Name</span>
        <input type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="80" placeholder="Sarina Daros">
      </label>
      <label class="field">
        <span class="field__label">Berufsbezeichnung</span>
        <input type="text" name="job_title" value="<?= e($profile['job_title']) ?>" maxlength="120" placeholder="z. B. Grafik- und Motion-Designerin">
      </label>
      <label class="field">
        <span class="field__label">Ort</span>
        <input type="text" name="location" value="<?= e($profile['location']) ?>" maxlength="80" placeholder="z. B. Chur, Schweiz">
      </label>
    </div>
    <span class="field__label">Profile (z. B. Instagram, LinkedIn, Behance)</span>
    <?php foreach ($links as $i => $row): ?>
      <div class="profile-link">
        <input type="text" name="links[<?= $i ?>][label]" value="<?= e($row['label'] ?? '') ?>" maxlength="40" placeholder="Name, z. B. LinkedIn" aria-label="Name des Profils">
        <input type="text" name="links[<?= $i ?>][url]" value="<?= e($row['url'] ?? '') ?>" placeholder="https://…" aria-label="Adresse des Profils">
      </div>
    <?php endforeach; ?>
    <p class="hint">Leere Zeilen werden ignoriert. Nach dem Speichern kommt eine neue leere Zeile dazu (höchstens 8).</p>
  </form>

  <section class="panel" id="login">
    <div class="panel__head"><h2>Login</h2><p class="hint">Angemeldet als <?= e($user['username'] ?: $user['email']) ?>. Anmelden kannst du mit Benutzername oder E-Mail; «Passwort vergessen» schickt den Link an die E-Mail.</p></div>

    <form method="post" class="settings-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="username">
      <label class="field">
        <span class="field__label">Benutzername</span>
        <input type="text" name="username" value="<?= e($user['username']) ?>" required pattern="[a-z0-9._\-]{3,40}" autocapitalize="none" spellcheck="false" autocomplete="username">
      </label>
      <label class="field">
        <span class="field__label">Aktuelles Passwort (zur Bestätigung)</span>
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <div class="field" style="align-self:end"><button class="btn" type="submit">Benutzername ändern</button></div>
    </form>

    <form method="post" class="settings-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="email">
      <label class="field">
        <span class="field__label">Neue E-Mail-Adresse</span>
        <input type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="username">
      </label>
      <label class="field">
        <span class="field__label">Aktuelles Passwort (zur Bestätigung)</span>
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <div class="field" style="align-self:end"><button class="btn" type="submit">E-Mail ändern</button></div>
    </form>

    <form method="post" class="settings-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <label class="field">
        <span class="field__label">Aktuelles Passwort</span>
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <label class="field">
        <span class="field__label">Neues Passwort (mind. 10 Zeichen)</span>
        <input type="password" name="new_password" minlength="10" required autocomplete="new-password">
      </label>
      <label class="field">
        <span class="field__label">Neues Passwort wiederholen</span>
        <input type="password" name="new_password2" minlength="10" required autocomplete="new-password">
      </label>
      <div class="field" style="align-self:end"><button class="btn" type="submit">Passwort ändern</button></div>
    </form>
  </section>
</div>
<?php admin_foot();
