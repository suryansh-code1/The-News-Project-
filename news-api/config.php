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
//$DB_PASS = 'mysql#9890'; // set your mysql password //mysql#9890
//$DB_PASS = 'mysql#9890'; // set your mysql password //mysql#9890
//$DB_USER = 'root';  // set your mysql password //mysql#9890
//$DB_PASS = 'mysql#9890';
//$DB_PASS = 'mysql#9890'; // set your mysql password //mysql#9890
//$DB_USER = 'root';  // set your mysql password //mysql#9890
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

// MAIL settings (put after DB credentials)
$MAIL_FROM = 'writingthought226@gmail.com';
$MAIL_FROM_NAME = 'Power Politics Admin';
$OTP_SUBJECT = 'Your Power Politics login code';
$OTP_EXPIRY_MINUTES = 10;       // OTP validity (minutes)
$OTP_MAX_PER_WINDOW = 3;       // max OTP requests in window
$OTP_WINDOW_MINUTES = 10;      // sliding window for request rate limit

// config.php
$SMTP_HOST = 'smtp.gmail.com';
$SMTP_PORT = 587;
$SMTP_SECURE = 'tls'; // or 'ssl'
$SMTP_USER = 'writingthoughts226@gmail.com';    // your SMTP username
$SMTP_PASS = 'inahItxmitcmvlxg'; // your SMTP password
$MAIL_FROM = 'writingthoughts226@gmail.com';    // default sender email
$MAIL_FROM_NAME = 'Power Politics Admin'; // default sender name


// Contact settings (add to news-api/config.php)
$CONTACT_RECEIVER = $CONTACT_RECEIVER ?? ($MAIL_FROM ?? 'writingthoughts226@gmail.com'); // where messages are sent
$CONTACT_RECEIVER_NAME = $CONTACT_RECEIVER_NAME ?? 'Admin mail';
$CONTACT_MAX_PER_HOUR = $CONTACT_MAX_PER_HOUR ?? 5; // simple rate limit per session/IP

