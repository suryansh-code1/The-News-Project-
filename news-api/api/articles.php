<?php
// api/articles.php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../helpers.php';

// Simple router by method
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // list with pagination and optional tag filter / search
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['perPage'] ?? 10);
    $offset = ($page - 1) * $perPage;
    $tag = $_GET['tag'] ?? null;
    $q = $_GET['q'] ?? null;

    $params = [];
    $where = "WHERE 1=1";

    if ($q) {
        $where .= " AND (a.title LIKE :q OR a.excerpt LIKE :q OR a.content LIKE :q)";
        $params[':q'] = "%$q%";
    }

    if ($tag) {
        // join through tags
        $sql = "SELECT SQL_CALC_FOUND_ROWS a.*,
                JSON_ARRAYAGG(t.name) AS tags,
                au.name as author_name
            FROM articles a
            LEFT JOIN article_tag at ON a.id = at.article_id
            LEFT JOIN tags t ON at.tag_id = t.id
            LEFT JOIN authors au ON a.author_id = au.id
            $where AND a.id IN (SELECT article_id FROM article_tag WHERE tag_id = (SELECT id FROM tags WHERE name = :tag LIMIT 1))
            GROUP BY a.id
            ORDER BY published_at DESC
            LIMIT :offset, :perpage";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':tag', $tag);
    } else {
        $sql = "SELECT SQL_CALC_FOUND_ROWS a.*,
                JSON_ARRAYAGG(t.name) AS tags,
                au.name as author_name
            FROM articles a
            LEFT JOIN article_tag at ON a.id = at.article_id
            LEFT JOIN tags t ON at.tag_id = t.id
            LEFT JOIN authors au ON a.author_id = au.id
            $where
            GROUP BY a.id
            ORDER BY published_at DESC
            LIMIT :offset, :perpage";
        $stmt = $pdo->prepare($sql);
    }

    foreach ($params as $k=>$v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':perpage', $perPage, PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll();

    // total rows
    $total = intval($pdo->query("SELECT FOUND_ROWS()")->fetchColumn() ?? 0);

    json_response(['page'=>$page,'perPage'=>$perPage,'total'=>$total,'data'=>$items]);
}

if ($method === 'POST') {
    // create article — in production, require auth
    $in = get_json_input();
    $sql = "INSERT INTO articles (title, slug, kicker, excerpt, content, image, author_id, published_at)
            VALUES (:title,:slug,:kicker,:excerpt,:content,:image,:author_id,:published_at)";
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
    ]);
    $id = intval($pdo->lastInsertId());
    json_response(['id'=>$id], 201);
}

json_response(['error'=>'Unsupported method'], 405);
