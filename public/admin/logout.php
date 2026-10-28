<?php
/** Abmelden (nur per Formular mit CSRF-Token, damit kein fremder Link dich abmelden kann) */
require __DIR__ . '/_init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout_user();
}
redirect(url('admin/login.php'));
