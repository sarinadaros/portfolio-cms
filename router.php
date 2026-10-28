<?php
/*
 * Nur für die lokale Entwicklung (php -S). Auf dem Server übernimmt .htaccess diese Aufgabe.
 * Start: in VS Code «Terminal → Run Task… → CMS starten»
 */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// Geschützte Ordner und Dateien wie auf dem Server sperren
if (preg_match('~^/(data|inc)(/|$)|^/(config(\.local)?\.php|config\.local\.example\.php|router\.php|\.user\.ini)$|/\.|^/admin/_|\.(md|sqlite|sqlite3|db|sql|log|bak|ini|json|lock|sh)$~i', $path)) {
    http_response_code(403);
    exit('Kein Zugriff');
}
// In uploads/ wird nie PHP ausgeführt
if (str_starts_with($path, '/uploads/') && preg_match('~\.(php\d?|phps|pht|phtm|phtml|phar|pl|py|cgi|sh|shtml|asp|aspx|jsp|htm|html|svg|js)$~i', $path)) {
    http_response_code(403);
    exit('Kein Zugriff');
}

$file = __DIR__ . $path;
if ($path !== '/' && (is_file($file) || is_dir($file))) {
    return false; // Datei direkt ausliefern (oder PHP-Datei ausführen)
}

require __DIR__ . '/index.php';
