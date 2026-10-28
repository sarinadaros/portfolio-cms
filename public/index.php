<?php
/*
 * Eingang für alle öffentlichen Seiten.
 * Adressen:
 *   /                 Startseite (Seite mit Kürzel «home»)
 *   /projekt/kuerzel  Projekt
 *   /kuerzel          Seite
 *   /en/...           dasselbe auf Englisch (wenn eingeschaltet)
 */
require dirname(__DIR__) . '/inc/bootstrap.php';

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = rawurldecode($path);
if (base() !== '' && str_starts_with($path, base())) {
    $path = substr($path, strlen(base()));
}
$parts = array_values(array_filter(explode('/', trim($path, '/')), fn ($p) => $p !== ''));

$lang = 'de';
if (($parts[0] ?? '') === 'en') {
    if (!en_enabled()) {
        redirect(url(implode('/', array_slice($parts, 1))));
    }
    $lang = 'en';
    array_shift($parts);
}
set_lang($lang);

$admin = is_logged_in();

// Technische Dateien
if ($parts === ['robots.txt']) {
    header('Content-Type: text/plain; charset=utf-8');
    if (setting('noindex')) {
        echo "User-agent: *\nDisallow: /\n";
    } else {
        echo "User-agent: *\nDisallow: /admin/\nSitemap: " . absolute_url('sitemap.xml') . "\n";
    }
    exit;
}
if ($parts === ['sitemap.xml']) {
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach (array_merge(entries('page'), entries('project')) as $entry) {
        if (!empty($entry['seo']['noindex'])) {
            continue; // «Nicht bei Google anzeigen»
        }
        // Titelbild mitgeben, damit Google es in der Bildersuche zeigen kann
        $cover = entry_cover($entry);
        $image = $cover ? '<image:image><image:loc>' . e(full_url(media_src($cover, 1600))) . '</image:loc></image:image>' : '';
        foreach (en_enabled() ? ['de', 'en'] : ['de'] as $l) {
            $loc = full_url(entry_url($entry, $l));
            echo '  <url><loc>' . e($loc) . '</loc><lastmod>' . e(substr($entry['updated_at'], 0, 10)) . '</lastmod>' . $image . '</url>' . "\n";
        }
    }
    echo '</urlset>';
    exit;
}

$entry = null;
if ($parts === []) {
    $entry = entry_by_slug('page', 'home', $admin);
} elseif (count($parts) === 1 && $parts[0] === 'home') {
    redirect(lurl(''), 301);
} elseif (count($parts) === 2 && in_array($parts[0], ['projekt', 'project'], true)) {
    $entry = entry_by_slug('project', $parts[1], $admin);
} elseif (count($parts) === 1) {
    $entry = entry_by_slug('page', $parts[0], $admin);
}

if (!$entry) {
    http_response_code(404);
    $view = 'notfound';
} else {
    $view = $entry['type'] === 'project' ? 'project' : 'page';
}

require ROOT . '/inc/views/layout.php';
