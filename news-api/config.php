<?php
declare(strict_types=1);

/**
 * news-api/config.php
 * Database configuration and PDO bootstrap.
 *
 * Notes:
 * - Keep this file saved without BOM and with PHP as the very first bytes.
 * - If you get "could not find driver" later, enable the pdo_mysql extension in php.ini.
 */

// debug flag (safe default)
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', false); // set true during development if you want DB error details
}

// --- Database credentials (edit as needed) ---
$DB_HOST = '127.0.0.1';
$DB_NAME = 'news_site';
$DB_USER = 'root';
$DB_PASS = 'admin';

// --- quick sanity check for PDO MySQL driver ---
if (!extension_loaded('pdo') || !extension_loaded('pdo_mysql')) {
    http_response_code(500);
    $msg = 'PDO or PDO MySQL extension not enabled. Enable pdo_mysql in php.ini (e.g. extension=pdo_mysql).';
    if (APP_DEBUG) {
        // provide more detail in dev
        echo $msg;
    } else {
        echo 'Server configuration error: database driver not available.';
    }
    exit;
}

//PDO options
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    if (defined('APP_DEBUG') && APP_DEBUG) {
        // In development show the real error (helps debugging)
        echo 'DB connection failed: ' . $e->getMessage();
    } else {
        // In production, show a generic message
        echo 'DB connection failed. Please check server configuration.';
    }
    exit;
}



