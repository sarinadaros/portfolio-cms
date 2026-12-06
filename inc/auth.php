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
    $row = q('SELECT id, email, username, name, role FROM users WHERE id = ?', [$id])->fetch();
    return $user = ($row ?: null);
}

function is_logged_in(): bool
{
    return session_status() === PHP_SESSION_ACTIVE && current_user() !== null;
}

/** Rollen: «admin» darf alles, «viewer» darf nur ansehen (z. B. für die Bewertung) */
function user_roles(): array
{
    return ['admin' => 'Admin', 'viewer' => 'Nur ansehen'];
}

/** Ist die angemeldete Person nur zum Ansehen da? */
function is_viewer(): bool
{
    return (current_user()['role'] ?? 'admin') === 'viewer';
}

/**
 * Sperre für «Nur ansehen», auf dem Server (nicht nur ausgegraute Knöpfe): jede Anfrage, die etwas
 * speichern würde (POST), wird abgelehnt. Erlaubt sind nur Abmelden, die Vorschau (speichert nichts)
 * und das eigene Passwort im Profil. Wird von _init.php für jede Admin-Seite und die Schnittstelle aufgerufen.
 */
function block_viewer_changes(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || session_status() !== PHP_SESSION_ACTIVE || !current_user() || !is_viewer()) {
        return;
    }
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array($script, ['logout.php', 'preview.php'], true)
        || ($script === 'profile.php' && ($_POST['action'] ?? '') === 'password')) {
        return;
    }
    $message = 'Nur Ansicht: Mit diesem Zugang kannst du nichts ändern.';
    if ($script === 'api.php') {
        json_out(['error' => $message], 403);
    }
    http_response_code(403);
    exit($message);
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

/* ---------- Benutzername und «Passwort vergessen» ---------- */

/** Erlaubter Benutzername: 3–40 Zeichen, Kleinbuchstaben, Ziffern, Punkt, Bindestrich, Unterstrich */
function valid_username(string $name): bool
{
    // Gross- und Kleinbuchstaben erlaubt; gespeichert wird so, wie man es tippt
    return (bool) preg_match('/^[A-Za-z0-9._-]{3,40}$/', $name);
}

/** Konto zum Anmelden suchen: Benutzername oder E-Mail (Gross-/Kleinschreibung egal) */
function find_login_user(string $login): ?array
{
    $login = trim($login);
    if ($login === '') {
        return null;
    }
    // Benutzername und E-Mail: Gross-/Kleinschreibung egal («Sarina» = «sarina»)
    $row = q('SELECT * FROM users WHERE lower(email) = lower(?) OR lower(username) = lower(?)', [$login, $login])->fetch();
    return $row ?: null;
}

/**
 * Einmal-Link zum neuen Passwort: 30 Minuten gültig, nur einmal nutzbar.
 * Gespeichert wird nur ein Hash des Codes; der Code selbst steht nur im Link.
 */
function create_password_reset(int $userId): string
{
    q('DELETE FROM password_resets WHERE user_id = ? OR expires_at < ?', [$userId, time()]);
    $token = bin2hex(random_bytes(32));
    q('INSERT INTO password_resets (token_hash, user_id, expires_at) VALUES (?, ?, ?)', [hash('sha256', $token), $userId, time() + 1800]);
    return $token;
}

/** Konto zu einem gültigen Einmal-Link oder null */
function find_password_reset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $row = q('SELECT * FROM password_resets WHERE token_hash = ? AND expires_at >= ?', [hash('sha256', $token), time()])->fetch();
    return $row ?: null;
}

/**
 * Adresse für Links in E-Mails. Nur die eingestellte Website-Adresse, nie die Adresse aus der Anfrage
 * (sonst könnte jemand mit einer gefälschten Anfrage einen Link auf eine fremde Seite schicken lassen).
 * Lokal (Test-Server auf dem Mac) geht es auch ohne Einstellung.
 */
function mail_link(string $path): ?string
{
    if ((string) setting('site_url') !== '' || PHP_SAPI === 'cli-server') {
        return absolute_url($path);
    }
    return null;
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
