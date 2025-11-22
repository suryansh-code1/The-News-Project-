<?php
// api/article.php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../helpers.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) json_response(['error'=>'Missing article id'], 400);

if ($method === 'GET') {
    $sql = "SELECT a.*, au.name as author_name, JSON_ARRAYAGG(t.name) AS tags
            FROM articles a
            LEFT JOIN authors au ON a.author_id = au.id
            LEFT JOIN article_tag at ON a.id = at.article_id
            LEFT JOIN tags t ON at.tag_id = t.id
            WHERE a.id = :id
            GROUP BY a.id
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id'=>$id]);
    $article = $stmt->fetch();
    if (!$article) json_response(['error'=>'Not found'], 404);
    json_response($article);
}

if ($method === 'PUT' || ($method === 'POST' && ($_POST['_method'] ?? '') === 'PUT')) {
    $in = get_json_input();
    $sql = "UPDATE articles SET title=:title, slug=:slug, kicker=:kicker, excerpt=:excerpt, content=:content, image=:image, author_id=:author_id, published_at=:published_at WHERE id=:id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':title'=>$in['title'] ?? '',
        ':slug'=>$in['slug'] ?? preg_replace('/[^a-z0-9\-]/','',strtolower(str_replace(' ','-',$in['title'] ?? ''))),
        ':kicker'=>$in['kicker'] ?? null,
        ':excerpt'=>$in['excerpt'] ?? null,
        ':content'=>$in['content'] ?? null,
        ':image'=>$in['image'] ?? null,
        ':author_id'=>$in['author_id'] ?? null,
        ':published_at'=>$in['published_at'] ?? date('Y-m-d H:i:s'),
        ':id'=>$id,
    ]);
    json_response(['updated'=>true]);
}

if ($method === 'DELETE') {
    $stmt = $pdo->prepare("DELETE FROM articles WHERE id=:id");
    $stmt->execute([':id'=>$id]);
    json_response(['deleted'=>true]);
}

json_response(['error'=>'Unsupported method'], 405);
