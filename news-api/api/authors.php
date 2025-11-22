<?php
// api/authors.php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../helpers.php';

$stmt = $pdo->query("SELECT id, name, slug, bio, avatar FROM authors ORDER BY name");
$authors = $stmt->fetchAll();
json_response($authors);
