<?php
/*
 * Nur für die lokale Entwicklung (php -S). Auf dem Server übernimmt public/.htaccess diese Aufgabe.
 * Start: in VS Code «Terminal → Run Task… → CMS starten»
 * Öffentlich ist nur der Ordner public/. Code (inc/), Datenbank (data/) und Config liegen ausserhalb.
 */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// Gleiche Sperren wie auf dem Server
if (preg_match('~/\.|^/admin/_|\.(md|sqlite|sqlite3|db|sql|log|bak|ini|json|lock|sh)$~i', $path)) {
    http_response_code(403);
    exit('Kein Zugriff');
}
// Originale zugeschnittener Bilder: nur über das Admin (wie uploads/originals/.htaccess auf dem Server)
if (str_starts_with($path, '/uploads/originals/')) {
    http_response_code(403);
    exit('Kein Zugriff');
}
// In uploads/ wird nie PHP ausgeführt
if (str_starts_with($path, '/uploads/') && preg_match('~\.(php\d?|phps|pht|phtm|phtml|phar|pl|py|cgi|sh|shtml|asp|aspx|jsp|htm|html|js)$~i', $path)) {
    http_response_code(403);
    exit('Kein Zugriff');
}
// SVG wie auf dem Server mit strenger Sicherheitsregel ausliefern (kein Code im Browser)
if (str_starts_with($path, '/uploads/') && str_ends_with(strtolower($path), '.svg') && is_file(__DIR__ . '/public' . $path)) {
    header('Content-Type: image/svg+xml');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:");
    header('X-Content-Type-Options: nosniff');
    readfile(__DIR__ . '/public' . $path);
    exit;
}

$file = __DIR__ . '/public' . $path;
if ($path !== '/' && (is_file($file) || is_dir($file))) {
    return false; // Datei direkt ausliefern (oder PHP-Datei ausführen)
}

require __DIR__ . '/public/index.php';
