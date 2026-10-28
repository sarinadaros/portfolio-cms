<?php
/** Anmelden: E-Mail und Passwort, nach 5 Fehlversuchen 15 Minuten gesperrt */
require __DIR__ . '/_init.php';

if (!has_users()) {
    redirect(url('admin/setup.php'));
}
if (is_logged_in()) {
    redirect(url('admin/'));
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string) ($_POST['email'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    if (too_many_attempts()) {
        $error = 'Zu viele Versuche. Bitte warte 15 Minuten.';
    } else {
        $user = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        // Auch ohne passenden Benutzer ein Passwort prüfen (Platzhalter), damit die Antwortzeit nichts verrät
        $hash = $user ? $user['password_hash'] : '$2y$12$utci9WT6qCFTjkNzY7m5buOr63e2BmnujIECQ189xnFWEprAb82UO';
        if (password_verify($pass, $hash) && $user) {
            clear_attempts();
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
            }
            login_user((int) $user['id']);
            redirect(url('admin/'));
        }
        record_failed_attempt();
        usleep(400000);
        $error = 'E-Mail oder Passwort stimmt nicht.';
    }
}

admin_head('Anmelden', '', ['bare' => true]);
?>
<form class="auth card-box" method="post">
  <h1><?= e(setting('site_title')) ?></h1>
  <p class="hint">Admin-Bereich</p>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>E-Mail<input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus></label>
  <label>Passwort<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn--primary" type="submit">Anmelden</button>
</form>
<?php admin_foot();
