<?php
// admin_create_user.php
require_once __DIR__.'/config.php';
if (php_sapi_name() !== 'cli') {
    echo "Run this script from CLI for security.";
    exit;
}
$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (:u,:p,'admin')");
$stmt->execute([':u'=>$username, ':p'=>$hash]);
echo "Created user $username\n";
