<?php
require_once 'common.php';
require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$csrf = $_GET['csrf'] ?? '';

if (!$id || !verify_csrf($csrf)) {
    header('Location: articles.php');
    exit;
}

// Optionally delete attached image file (if stored locally)
$stmt = $pdo->prepare("SELECT image FROM articles WHERE id=:id LIMIT 1");
$stmt->execute([':id'=>$id]);
$row = $stmt->fetch();
if ($row && !empty($row['image'])) {
    $url = $row['image'];
    // If stored as /news-api/uploads/filename, remove it from disk
    $u = parse_url($url, PHP_URL_PATH);
    $localPath = __DIR__ . $u;
    if (file_exists($localPath)) @unlink($localPath);
}

// delete article
$pdo->prepare("DELETE FROM articles WHERE id=:id")->execute([':id'=>$id]);
header('Location: articles.php');
exit;
