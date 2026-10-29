<?php
declare(strict_types=1);

/*
 * Wird von jeder Seite zuerst geladen (public/index.php und public/admin/_init.php):
 * Einstellungen, Sicherheits-Header, alle Funktionen aus inc/ und die Sitzung für den Admin.
 */

define('ROOT', dirname(__DIR__));          // Projektordner (Code, Datenbank, Config)
define('PUBLIC_ROOT', ROOT . '/public');    // öffentlicher Ordner (per URL erreichbar)
$GLOBALS['config'] = require ROOT . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', $GLOBALS['config']['debug'] ? '1' : '0');
date_default_timezone_set('Europe/Zurich');
mb_internal_encoding('UTF-8');

// Content-Security-Policy: Der Browser lädt Skripte nur von dieser Website, Einbettungen nur von YouTube/Vimeo/Figma.
// So können eingeschleuste Skripte nicht ausgeführt werden.
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data: blob:; media-src 'self' https: blob:; font-src 'self'; connect-src 'self' https://formspree.io; "
    . "frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://www.figma.com https://embed.figma.com; "
    . "object-src 'none'; base-uri 'self'; form-action 'self' https://formspree.io; frame-ancestors 'self'");

require ROOT . '/inc/helpers.php';
require ROOT . '/inc/db.php';
require ROOT . '/inc/settings.php';
require ROOT . '/inc/auth.php';
require ROOT . '/inc/sanitize.php';
require ROOT . '/inc/media.php';
require ROOT . '/inc/content.php';
require ROOT . '/inc/blocks.php';

// Nur selbst erzeugte Sitzungs-IDs annehmen, nur über Cookies
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
// Sitzungsdaten so lange aufbewahren wie die automatische Abmeldung unten (4 Stunden)
ini_set('session.gc_maxlifetime', '14400');

session_name('cms_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => base() . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => is_https(),
]);

// Besucher bekommen kein Cookie. Eine Sitzung gibt es nur im Admin oder wenn schon eine besteht.
if (defined('ADMIN') || isset($_COOKIE[session_name()])) {
    session_start();

    // Nach 4 Stunden ohne Aktivität automatisch abmelden
    if (isset($_SESSION['user_id'])) {
        if (time() - (int) ($_SESSION['last_seen'] ?? 0) > 14400) {
            $_SESSION = [];
            session_regenerate_id(true);
        } else {
            $_SESSION['last_seen'] = time();
        }
    }
}
