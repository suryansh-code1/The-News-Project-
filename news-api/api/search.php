<?php
// api/search.php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../helpers.php';

$q = $_GET['q'] ?? '';
if (!$q) json_response(['data'=>[]]);

$stmt = $pdo->prepare("SELECT id, title, slug, excerpt, image, published_at FROM articles WHERE title LIKE :q OR excerpt LIKE :q OR content LIKE :q ORDER BY published_at DESC LIMIT 50");
$stmt->execute([':q'=>"%$q%"]);
json_response(['data'=>$stmt->fetchAll()]);
