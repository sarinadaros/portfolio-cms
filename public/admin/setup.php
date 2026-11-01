<?php
/** Erster Start: Admin-Zugang anlegen. Funktioniert nur, solange noch kein Benutzer existiert. */
require __DIR__ . '/_init.php';

if (has_users()) {
    redirect(url('admin/login.php'));
}

// Auf dem Server nur, wenn in config.local.php 'allow_setup' => true steht (danach wieder entfernen)
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$isLocal && empty($GLOBALS['config']['allow_setup'])) {
    http_response_code(403);
    exit('Die Einrichtung ist gesperrt.');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string) ($_POST['email'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Bitte eine gültige E-Mail-Adresse eingeben.';
    } elseif (mb_strlen($pass) < 10) {
        $error = 'Das Passwort braucht mindestens 10 Zeichen.';
    } elseif ($pass !== $pass2) {
        $error = 'Die beiden Passwörter sind nicht gleich.';
    } else {
        // Benutzername zum schnellen Anmelden: Teil vor dem @ (änderbar unter «Profil»)
        $username = preg_replace('/[^a-z0-9._-]/', '', strtolower(strstr($email, '@', true) ?: '')) ?: 'admin';
        q('INSERT INTO users (email, username, password_hash, created_at) VALUES (?, ?, ?, ?)', [$email, $username, password_hash($pass, PASSWORD_DEFAULT), now()]);
        login_user((int) db()->lastInsertId());
        flash('Willkommen! Dein Zugang ist eingerichtet.');
        redirect(url('admin/'));
    }
}

admin_head('Einrichten', '', ['bare' => true]);
?>
<form class="auth card-box" method="post">
  <h1>Admin einrichten</h1>
  <p class="hint">Lege deinen Zugang an. Das geht nur einmal, solange noch niemand registriert ist.</p>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>E-Mail<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus></label>
  <label>Passwort (mind. 10 Zeichen)<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
  <label>Passwort wiederholen<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
  <button class="btn btn--primary" type="submit">Zugang anlegen</button>
</form>
<?php admin_foot();
