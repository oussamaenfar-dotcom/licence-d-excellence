<?php
/* ===== Configuration – XAMPP par défaut ===== */
define('DB_HOST', 'localhost');
define('DB_NAME', 'licence_excellence');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP : mot de passe vide par défaut

/* Accès à l'espace d'administration (/admin) – À CHANGER ! */
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'Licence@2026');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}
