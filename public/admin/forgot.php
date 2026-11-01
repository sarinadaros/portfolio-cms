<?php
/**
 * Passwort vergessen: E-Mail eingeben, Einmal-Link per E-Mail bekommen.
 * Die Antwort ist immer gleich (auch ohne passendes Konto), damit niemand ausprobieren kann, welche Adressen es gibt.
 */
require __DIR__ . '/_init.php';

if (is_logged_in()) {
    redirect(url('admin/'));
}

$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (too_many_attempts()) {
        $error = 'Zu viele Versuche. Bitte warte 15 Minuten.';
    } else {
        record_failed_attempt(); // zählt mit, damit niemand massenhaft E-Mails auslösen kann
        $email = trim((string) ($_POST['email'] ?? ''));
        $user = filter_var($email, FILTER_VALIDATE_EMAIL)
            ? q('SELECT * FROM users WHERE lower(email) = lower(?)', [$email])->fetch()
            : false;
        if ($user) {
            $link = mail_link('admin/reset.php?token=' . create_password_reset((int) $user['id']));
            if ($link === null) {
                error_log('Passwort vergessen: Bitte unter Einstellungen die Adresse der Website eintragen, sonst kann kein Link verschickt werden.');
            } elseif (PHP_SAPI === 'cli-server') {
                // Lokal kann der Mac keine E-Mails verschicken: Link nur im Terminal zeigen (nie auf der Website)
                error_log('Passwort-Link (nur lokal): ' . $link);
            } else {
                $host = (string) parse_url((string) setting('site_url'), PHP_URL_HOST);
                $subject = 'Neues Passwort für ' . setting('site_title');
                $body = "Hallo\r\n\r\nmit diesem Link setzt du ein neues Passwort (30 Minuten gültig, nur einmal nutzbar):\r\n\r\n"
                    . $link . "\r\n\r\nWenn du das nicht angefordert hast, kannst du diese E-Mail ignorieren.\r\n";
                $headers = 'From: ' . ($host !== '' ? 'noreply@' . $host : 'noreply@localhost') . "\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n";
                if (!mail((string) $user['email'], '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers)) {
                    error_log('Passwort vergessen: E-Mail konnte nicht verschickt werden.');
                }
            }
        }
        usleep(300000);
        $sent = true;
    }
}

admin_head('Passwort vergessen', '', ['bare' => true]);
?>
<form class="auth card-box" method="post">
  <h1>Passwort vergessen</h1>
  <?php if ($sent): ?>
    <p>Wenn zu dieser E-Mail-Adresse ein Konto gehört, ist ein Link unterwegs. Er ist 30 Minuten gültig. Schau auch im Spam-Ordner nach.</p>
  <?php else: ?>
    <p class="hint">Gib die E-Mail-Adresse deines Kontos ein. Du bekommst einen Link, mit dem du ein neues Passwort setzt.</p>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?= csrf_field() ?>
    <label>E-Mail<input type="email" name="email" required autocomplete="email" autofocus></label>
    <button class="btn btn--primary" type="submit">Link schicken</button>
  <?php endif; ?>
  <p class="hint"><a href="<?= e(url('admin/login.php')) ?>">Zurück zur Anmeldung</a></p>
</form>
<?php admin_foot();
