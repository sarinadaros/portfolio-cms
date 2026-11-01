<?php
/** Neues Passwort setzen über den Einmal-Link aus der E-Mail (30 Minuten gültig, nur einmal nutzbar) */
require __DIR__ . '/_init.php';

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$reset = find_password_reset($token);
$error = '';

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = (string) ($_POST['new_password'] ?? '');
    if (mb_strlen($new) < 10) {
        $error = 'Das neue Passwort braucht mindestens 10 Zeichen.';
    } elseif ($new !== (string) ($_POST['new_password2'] ?? '')) {
        $error = 'Die beiden Passwörter sind nicht gleich.';
    } else {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $reset['user_id']]);
        q('DELETE FROM password_resets WHERE user_id = ?', [$reset['user_id']]); // Link ist damit verbraucht
        clear_attempts();
        flash('Passwort geändert. Du kannst dich jetzt anmelden.');
        redirect(url('admin/login.php'));
    }
}

admin_head('Neues Passwort', '', ['bare' => true]);
?>
<form class="auth card-box" method="post">
  <h1>Neues Passwort</h1>
  <?php if (!$reset): ?>
    <p class="error" role="alert">Dieser Link ist ungültig oder abgelaufen.</p>
    <p class="hint"><a href="<?= e(url('admin/forgot.php')) ?>">Neuen Link anfordern</a></p>
  <?php else: ?>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>Neues Passwort (mind. 10 Zeichen)<input type="password" name="new_password" minlength="10" required autocomplete="new-password" autofocus></label>
    <label>Neues Passwort wiederholen<input type="password" name="new_password2" minlength="10" required autocomplete="new-password"></label>
    <button class="btn btn--primary" type="submit">Passwort speichern</button>
  <?php endif; ?>
</form>
<?php admin_foot();
