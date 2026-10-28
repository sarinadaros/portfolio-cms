<?php
declare(strict_types=1);

/*
 * Login für den Admin: angemeldete Person, Anmelden/Abmelden, Sperre nach Fehlversuchen,
 * CSRF-Schutz für Formulare und kurze Meldungen («Gespeichert»).
 */

/** Angemeldete Person oder null */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $row = q('SELECT id, email, name FROM users WHERE id = ?', [$id])->fetch();
    return $user = ($row ?: null);
}

function is_logged_in(): bool
{
    return session_status() === PHP_SESSION_ACTIVE && current_user() !== null;
}

/** Gibt es schon einen Admin-Zugang? (sonst zuerst setup.php) */
function has_users(): bool
{
    return (int) q('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
}

/** Am Anfang jeder Admin-Seite: ohne Login zur Anmeldung weiterleiten */
function require_login(): void
{
    if (!has_users()) {
        redirect(url('admin/setup.php'));
    }
    if (!is_logged_in()) {
        redirect(url('admin/login.php'));
    }
}

function login_user(int $id): void
{
    session_regenerate_id(true); // neue Sitzungs-ID, damit eine alte nicht weiterverwendet werden kann
    $_SESSION['user_id'] = $id;
    $_SESSION['last_seen'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- Schutz vor zu vielen Login-Versuchen ---------- */

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/** Mehr als 5 Fehlversuche in 15 Minuten von derselben Adresse? */
function too_many_attempts(): bool
{
    q('DELETE FROM login_attempts WHERE attempted_at < ?', [time() - 900]);
    $count = (int) q('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [client_ip()])->fetchColumn();
    return $count >= 5;
}

function record_failed_attempt(): void
{
    q('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)', [client_ip(), time()]);
}

function clear_attempts(): void
{
    q('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
}

/* ---------- CSRF-Schutz für alle Formulare ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Bei jeder POST-Verarbeitung: stimmt das Token aus dem Formular? Sonst abbrechen. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Sicherheitsprüfung fehlgeschlagen. Bitte Seite neu laden und nochmals versuchen.');
    }
}

/* ---------- Kurze Meldungen nach dem Speichern ---------- */

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $list = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $list;
}
