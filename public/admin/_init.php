<?php
/** Wird von jeder Admin-Seite zuerst geladen */
const ADMIN = true;
require dirname(__DIR__, 2) . '/inc/bootstrap.php';
require __DIR__ . '/_layout.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

// «Nur ansehen»: nichts speichern lassen (siehe block_viewer_changes in inc/auth.php)
block_viewer_changes();
