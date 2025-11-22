<?php
require_once '../news-api/config.php';
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: ../admin/list_breaking.php'); exit; }

// if admin -> can delete any
if ($role === 'admin') {
    $stmt = $pdo->prepare("DELETE FROM breaking_news WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: ../admin/list_breaking.php');
    exit;
}

// if author -> can delete only if created_by_user = self
$stmt = $pdo->prepare("SELECT created_by_user FROM breaking_news WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { header('Location: ../admin/list_breaking.php'); exit; }
if ($row['created_by_user'] != $userId) {
    http_response_code(403);
    echo "Not authorized";
    exit;
}
$stmt = $pdo->prepare("DELETE FROM breaking_news WHERE id = ?");
$stmt->execute([$id]);
header('Location: ../admin/list_breaking.php');
exit;
