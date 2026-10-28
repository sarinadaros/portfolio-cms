<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$GLOBALS['config'] = require ROOT . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', $GLOBALS['config']['debug'] ? '1' : '0');
date_default_timezone_set('Europe/Zurich');
mb_internal_encoding('UTF-8');

require ROOT . '/inc/helpers.php';
require ROOT . '/inc/db.php';
require ROOT . '/inc/settings.php';
require ROOT . '/inc/auth.php';
require ROOT . '/inc/sanitize.php';
require ROOT . '/inc/media.php';
require ROOT . '/inc/content.php';
require ROOT . '/inc/blocks.php';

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
}
