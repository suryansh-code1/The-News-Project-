<?php
require_once 'common.php';
require_login();

// pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT a.id, a.title, a.slug, a.published_at, au.name as author_name 
                       FROM articles a LEFT JOIN authors au ON a.author_id = au.id
                       ORDER BY a.published_at DESC LIMIT :offset, :perpage");
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':perpage', $perPage, PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll();

$total = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
$pages = ceil($total / $perPage);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Manage Articles</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
  <div class="max-w-6xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-semibold">Articles</h1>
      <div>
        <a href="article_edit.php" class="px-4 py-2 bg-green-600 text-white rounded">New Article</a>
        <a href="dashboard.php" class="ml-3 text-sm text-gray-600">← Back</a>
      </div>
    </div>

    <div class="bg-white rounded shadow overflow-hidden">
      <table class="min-w-full divide-y">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-3 text-left text-sm text-gray-500">Title</th>
            <th class="px-4 py-3 text-left text-sm text-gray-500">Author</th>
            <th class="px-4 py-3 text-left text-sm text-gray-500">Published</th>
            <th class="px-4 py-3"></th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y">
          <?php foreach($articles as $a): ?>
            <tr>
              <td class="px-4 py-3"><a href="article_edit.php?id=<?= (int)$a['id'] ?>" class="text-amber-600 font-medium"><?= e($a['title']) ?></a></td>
              <td class="px-4 py-3 text-sm text-gray-600"><?= e($a['author_name']) ?></td>
              <td class="px-4 py-3 text-sm text-gray-600"><?= e($a['published_at']) ?></td>
              <td class="px-4 py-3 text-right">
                <a class="text-sm text-red-600" href="delete_article.php?id=<?= (int)$a['id'] ?>&csrf=<?= e(csrf_token()) ?>" onclick="return confirm('Delete this article?')">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="mt-4">
      <?php if($pages > 1): ?>
        <div class="flex gap-2">
          <?php for($p=1;$p<=$pages;$p++): ?>
            <a href="?page=<?= $p ?>" class="px-3 py-1 border rounded <?= $p==$page ? 'bg-gray-800 text-white' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
