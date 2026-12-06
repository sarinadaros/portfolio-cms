<?php
/**
 * Profil: Angaben über dich (für Google: Name, Beruf, Ort, Profile),
 * Login-Daten (Benutzername, E-Mail, Passwort) und – nur für Admins – weitere Nutzer anlegen.
 * «Nur ansehen» sieht hier nur das Ändern des eigenen Passworts.
 */
require __DIR__ . '/_init.php';
require_login();

$user = q('SELECT * FROM users WHERE id = ?', [current_user()['id']])->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $text = fn (string $k, int $max) => mb_substr(trim(strip_tags((string) ($_POST[$k] ?? ''))), 0, $max);

    /* ---------- Nutzer verwalten (nur Admins; «Nur ansehen» wird schon in _init.php gesperrt) ---------- */
    if (in_array($action, ['user_add', 'user_name', 'user_role', 'user_delete'], true)) {
        if (is_viewer()) {
            http_response_code(403);
            exit('Kein Zugriff.');
        }
        $roles = user_roles();
        $adminCount = fn () => (int) q("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

        if ($action === 'user_add') {
            // Neuen Zugang anlegen: mit dem eigenen Passwort bestätigen
            $name = $text('name', 80);
            $username = trim((string) ($_POST['username'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $role = isset($roles[$_POST['role'] ?? '']) ? (string) $_POST['role'] : 'viewer';
            $password = (string) ($_POST['password'] ?? '');
            if (!password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
                flash('Dein aktuelles Passwort stimmt nicht.', 'error');
            } elseif (!valid_username($username)) {
                flash('Benutzername: 3 bis 40 Zeichen, nur Buchstaben (gross oder klein), Ziffern, Punkt, Bindestrich oder Unterstrich.', 'error');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('Bitte eine gültige E-Mail-Adresse eingeben.', 'error');
            } elseif (mb_strlen($password) < 10) {
                flash('Das Startpasswort braucht mindestens 10 Zeichen.', 'error');
            } elseif ((int) q('SELECT COUNT(*) FROM users WHERE lower(username) = lower(?) OR lower(email) = lower(?)', [$username, $email])->fetchColumn() > 0) {
                flash('Benutzername oder E-Mail wird schon verwendet.', 'error');
            } else {
                q('INSERT INTO users (email, name, username, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                    [$email, $name, $username, password_hash($password, PASSWORD_DEFAULT), $role, now()]);
                flash('Nutzer «' . $username . '» angelegt (' . $roles[$role] . ').');
            }
        }

        $target = q('SELECT id, username, role FROM users WHERE id = ?', [(int) ($_POST['user_id'] ?? 0)])->fetch();
        if ($action === 'user_name' && $target) {
            // Name eines Nutzers ändern (auch der eigene); leer ist erlaubt
            q('UPDATE users SET name = ? WHERE id = ?', [$text('name', 80), $target['id']]);
            flash('Name von «' . $target['username'] . '» gespeichert.');
        }
        if ($action === 'user_role' && $target) {
            $role = isset($roles[$_POST['role'] ?? '']) ? (string) $_POST['role'] : $target['role'];
            if ((int) $target['id'] === (int) $user['id']) {
                flash('Deine eigene Rolle kannst du nicht ändern.', 'error');
            } elseif ($target['role'] === 'admin' && $role !== 'admin' && $adminCount() <= 1) {
                flash('Es braucht mindestens einen Admin.', 'error');
            } else {
                q('UPDATE users SET role = ? WHERE id = ?', [$role, $target['id']]);
                flash('Rolle von «' . $target['username'] . '» geändert: ' . $roles[$role] . '.');
            }
        }
        if ($action === 'user_delete' && $target) {
            if ((int) $target['id'] === (int) $user['id']) {
                flash('Dein eigenes Konto kannst du nicht löschen.', 'error');
            } elseif ($target['role'] === 'admin' && $adminCount() <= 1) {
                flash('Es braucht mindestens einen Admin.', 'error');
            } else {
                q('DELETE FROM users WHERE id = ?', [$target['id']]); // offene Sitzung dieser Person endet beim nächsten Klick
                flash('Nutzer «' . $target['username'] . '» gelöscht.');
            }
        }
        redirect(url('admin/profile.php#users'));
    }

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
        $name = trim((string) ($_POST['username'] ?? ''));
        if (!valid_username($name)) {
            flash('Benutzername: 3 bis 40 Zeichen, nur Buchstaben (gross oder klein), Ziffern, Punkt, Bindestrich oder Unterstrich.', 'error');
        } elseif ((int) q('SELECT COUNT(*) FROM users WHERE lower(username) = lower(?) AND id != ?', [$name, $user['id']])->fetchColumn() > 0) {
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

$viewer = is_viewer();
$users = $viewer ? [] : q('SELECT id, name, username, email, role, created_at FROM users ORDER BY id')->fetchAll();
$actions = $viewer ? '' : '<button class="btn btn--primary" type="submit" form="profile-form" data-save>Speichern</button>';
admin_head('Profil', 'profile', ['actions' => $actions]);
?>
<div class="settings">
  <?php if (!$viewer): ?>
  <form method="post" id="profile-form" class="panel" data-unsaved data-open>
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
  </form>
  <?php endif; ?>

  <section class="panel" id="login" data-open>
    <div class="panel__head"><h2>Login</h2></div>

    <?php
    // Login als Liste: Benutzername, E-Mail, Passwort. «Bearbeiten» klappt nur diese Zeile auf,
    // darunter einmal «Aktuelles Passwort» zur Bestätigung. «Nur ansehen» darf nur das eigene Passwort ändern.
    $pwField = '<label class="field"><span class="field__label">Aktuelles Passwort (zur Bestätigung)</span>'
        . '<input type="password" name="current_password" required autocomplete="current-password"></label>';
    $buttons = fn (string $label) => '<div class="login-row__actions"><button class="btn btn--primary btn--small" type="submit">' . e($label) . '</button>'
        . '<button class="linkbtn" type="button" data-details-close>Abbrechen</button></div>';
    ?>
    <div class="login-list">
      <?php if ($viewer): ?>
        <div class="login-row login-row--static"><span class="login-row__label">Benutzername</span><span class="login-row__value"><?= e($user['username']) ?></span></div>
        <div class="login-row login-row--static"><span class="login-row__label">E-Mail</span><span class="login-row__value"><?= e($user['email']) ?></span></div>
      <?php else: ?>
        <details class="login-row">
          <summary><span class="login-row__label">Benutzername</span><span class="login-row__value"><?= e($user['username']) ?></span><span class="login-row__edit">Bearbeiten</span></summary>
          <form method="post" class="login-row__form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="username">
            <label class="field">
              <span class="field__label">Neuer Benutzername</span>
              <input type="text" name="username" value="<?= e($user['username']) ?>" required pattern="[A-Za-z0-9._\-]{3,40}" autocapitalize="none" spellcheck="false" autocomplete="username">
            </label>
            <?= $pwField ?>
            <?= $buttons('Benutzername speichern') ?>
          </form>
        </details>

        <details class="login-row">
          <summary><span class="login-row__label">E-Mail</span><span class="login-row__value"><?= e($user['email']) ?></span><span class="login-row__edit">Bearbeiten</span></summary>
          <form method="post" class="login-row__form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="email">
            <label class="field">
              <span class="field__label">Neue E-Mail-Adresse</span>
              <input type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="username">
            </label>
            <?= $pwField ?>
            <?= $buttons('E-Mail speichern') ?>
          </form>
        </details>
      <?php endif; ?>

      <?php // Eigenes Passwort: dürfen alle ändern, auch «Nur ansehen» (data-viewer-ok: Knopf bleibt aktiv) ?>
      <details class="login-row">
        <summary><span class="login-row__label">Passwort</span><span class="login-row__value">••••••••</span><span class="login-row__edit">Bearbeiten</span></summary>
        <form method="post" class="login-row__form" data-viewer-ok>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="password">
          <label class="field">
            <span class="field__label">Neues Passwort (mind. 10 Zeichen)</span>
            <input type="password" name="new_password" minlength="10" required autocomplete="new-password">
          </label>
          <label class="field">
            <span class="field__label">Neues Passwort wiederholen</span>
            <input type="password" name="new_password2" minlength="10" required autocomplete="new-password">
          </label>
          <?= $pwField ?>
          <?= $buttons('Passwort speichern') ?>
        </form>
      </details>
    </div>
  </section>

  <?php if (!$viewer): ?>
  <?php // Weitere Nutzer: «Admin» darf alles, «Nur ansehen» sieht alles und kann nur das eigene Passwort ändern ?>
  <section class="panel" id="users" data-open>
    <div class="panel__head">
      <h2>Nutzer</h2>
      <p class="hint">«Admin» darf alles. «Nur ansehen» sieht das ganze Admin, kann aber nichts ändern, nur das eigene Passwort (z. B. für die Bewertung). Gib das Startpasswort persönlich weiter und lösche den Zugang, wenn er nicht mehr gebraucht wird.</p>
    </div>
    <table class="users-table">
      <thead><tr><th>Name</th><th>Benutzername</th><th>E-Mail</th><th>Rolle</th><th><span class="sr-only">Löschen</span></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $user['id']; ?>
        <tr>
          <td>
            <?php // Name direkt in der Liste ändern: Enter oder Klick daneben speichert (admin.js, data-autosubmit) ?>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="user_name">
              <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
              <input type="text" class="input-quiet" name="name" value="<?= e($u['name']) ?>" maxlength="80" placeholder="Name ergänzen" aria-label="Name von <?= e($u['username']) ?>" data-autosubmit>
            </form>
          </td>
          <td><?= e($u['username']) ?><?= $self ? ' <span class="hint">(du)</span>' : '' ?></td>
          <td><?= e($u['email']) ?></td>
          <td>
            <?php if ($self): ?>
              <?= e(user_roles()[$u['role']] ?? $u['role']) ?>
            <?php else: ?>
              <form method="post" class="users-table__role">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="user_role">
                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                <select name="role" aria-label="Rolle von <?= e($u['username']) ?>" data-autosubmit>
                  <?php foreach (user_roles() as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $u['role'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            <?php endif; ?>
          </td>
          <td>
            <?php if (!$self): ?>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="user_delete">
                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                <button type="submit" class="icon-btn icon-btn--danger" title="Nutzer löschen" aria-label="Nutzer <?= e($u['username']) ?> löschen" data-confirm="Nutzer «<?= e($u['username']) ?>» löschen? Die Person kann sich danach nicht mehr anmelden.">✕</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <h3 class="users-new__title">Neuen Nutzer anlegen</h3>
    <form method="post" class="settings-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="user_add">
      <label class="field">
        <span class="field__label">Name</span>
        <input type="text" name="name" maxlength="80" placeholder="z. B. Vorname Nachname">
      </label>
      <label class="field">
        <span class="field__label">Benutzername</span>
        <input type="text" name="username" required pattern="[A-Za-z0-9._\-]{3,40}" autocapitalize="none" spellcheck="false" autocomplete="off" placeholder="z. B. bewertung">
      </label>
      <label class="field">
        <span class="field__label">E-Mail (für «Passwort vergessen»)</span>
        <input type="email" name="email" required autocomplete="off">
      </label>
      <label class="field">
        <span class="field__label">Rolle</span>
        <select name="role">
          <option value="viewer" selected>Nur ansehen</option>
          <option value="admin">Admin</option>
        </select>
      </label>
      <label class="field">
        <span class="field__label">Startpasswort (mind. 10 Zeichen)</span>
        <input type="text" name="password" minlength="10" required autocomplete="new-password" spellcheck="false">
      </label>
      <label class="field">
        <span class="field__label">Dein aktuelles Passwort (zur Bestätigung)</span>
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <div class="field" style="align-self:end"><button class="btn" type="submit">Nutzer anlegen</button></div>
    </form>
  </section>
  <?php endif; ?>
</div>
<?php admin_foot();
