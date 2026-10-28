<?php
/*
 * Grundeinstellungen der Technik.
 * Alles, was du im Alltag änderst (Texte, Farben, Schriften, Sprachen, Domain),
 * findest du im Admin unter «Einstellungen».
 *
 * Persönliche Werte nur für einen Rechner/Server gehören in config.local.php
 * (Vorlage: config.local.example.php). Diese Datei landet nicht auf GitHub.
 */
$config = [
    // null = automatisch erkennen. Nur setzen, wenn die Seite in einem Unterordner liegt, z. B. '/neu'
    'base_path' => null,

    // true = Fehler im Browser anzeigen (nur lokal sinnvoll)
    'debug' => false,

    // Grösste erlaubte Upload-Datei in MB (der Server muss das ebenfalls erlauben)
    'upload_max_mb' => 256,

    // Breiten, in denen Bilder automatisch zusätzlich gespeichert werden (schnelleres Laden)
    'image_sizes' => [800, 1600, 2400],
];

if (is_file(__DIR__ . '/config.local.php')) {
    $local = require __DIR__ . '/config.local.php';
    if (is_array($local)) {
        $config = array_replace($config, $local);
    }
}

return $config;
