<?php
// frontend/article.php

declare(strict_types=1);

// Include the database connection and configuration
require_once __DIR__ . '/../news-api/config.php'; // must set $pdo

// --- Helper Functions (from index.php) ---
function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// --- Data Fetching ---
$errors = [];
$article = null;
$trending = [];

// 1. Get and Validate Article ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $errors[] = 'Invalid or missing article ID.';
} else {
    try {
        // 2. Fetch the specific article
        $stmt = $pdo->prepare("
            SELECT a.*, au.name AS author_name
            FROM articles a
            LEFT JOIN authors au ON a.author_id = au.id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$article) {
            $errors[] = 'Article not found.';
        }

        // 3. Fetch Trending articles for the sidebar (same as index.php)
        $stmt = $pdo->prepare("SELECT id, title, published_at FROM articles ORDER BY published_at DESC LIMIT 5");
        $stmt->execute();
        $trending = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (Throwable $ex) {
        $errors[] = 'Database error: ' . $ex->getMessage();
    }
}

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= e($article['title'] ?? 'Article') ?> — MyNews</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Merriweather:wght@300;400;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial; background: #faf9f7; color: #111; }
    .serif { font-family: "Merriweather", Georgia, serif; }
    /* Style for the main article body text for readability */
    .prose-body { font-family: "Merriweather", Georgia, serif; font-size: 1.125rem; line-height: 1.75; }
    .prose-body p, .prose-body ul, .prose-body ol { margin-bottom: 1.25em; }
    .prose-body h2 { font-size: 1.5em; margin-top: 2em; margin-bottom: 1em; font-weight: 700; }
    .prose-body h3 { font-size: 1.25em; margin-top: 1.5em; margin-bottom: 1em; font-weight: 600; }
  </style>
</head>
<body class="bg-gray-50">
  
  <?php
    // Include the shared navigation bar
    @include_once __DIR__ . '/../news-api/includes/navbar.php';
  ?>

  <main class="max-w-7xl mx-auto p-6">
    <?php if (!empty($errors)): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
        <strong class="font-bold">Error:</strong>
        <span class="block sm:inline"><?= e(implode(' ', $errors)) ?></span>
      </div>
    <?php elseif ($article): ?>
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <article class="lg:col-span-2">
          <div class="bg-white p-6 md:p-8 rounded-lg shadow">
            <?php if (!empty($article['kicker'])): ?>
              <p class="text-sm font-semibold text-red-600 uppercase tracking-wider"><?= e($article['kicker']) ?></p>
            <?php endif; ?>

            <h1 class="serif text-3xl md:text-4xl font-bold mt-2 mb-4"><?= e($article['title']) ?></h1>
            
            <div class="text-sm text-gray-600 mb-6">
              By <span class="font-semibold"><?= e($article['author_name'] ?? 'Unknown') ?></span>
              <span class="mx-2">·</span>
              <span><?= date('F j, Y', strtotime($article['published_at'])) ?></span>
            </div>
            
            <?php if (!empty($article['image'])): ?>
              <img src="<?= e($article['image']) ?>" alt="<?= e($article['title']) ?>" class="w-full rounded-md mb-8">
            <?php endif; ?>

            <div class="prose-body text-gray-800">
              <?= html_entity_decode($article['content']) ?>
            </div>
          </div>
        </article>

        <aside class="space-y-6">
          <?php if (!empty($article['author_name'])): ?>
            <div class="bg-white p-4 rounded shadow-sm">
              <h3 class="font-semibold text-lg border-b pb-2 mb-3">About the Author</h3>
              <p class="font-medium text-gray-900"><?= e($article['author_name']) ?></p>
              </div>
          <?php endif; ?>

          <div class="bg-white p-4 rounded shadow-sm">
            <h3 class="font-semibold text-lg border-b pb-2 mb-3">Trending</h3>
            <ol class="list-decimal list-inside space-y-3">
              <?php if (!empty($trending)): foreach($trending as $t): ?>
                <li>
                  <a href="article.php?id=<?= (int)$t['id'] ?>" class="font-medium text-gray-800 hover:text-red-600"><?= e($t['title']) ?></a>
                  <div class="text-xs text-gray-500"><?= date('M j, Y', strtotime($t['published_at'])) ?></div>
                </li>
              <?php endforeach; else: ?>
                <li class="text-gray-500">No trending articles.</li>
              <?php endif; ?>
            </ol>
          </div>
        </aside>

      </div>
    <?php endif; ?>
  </main>

  <!-- <footer class="bg-white border-t mt-6">
    <div class="max-w-7xl mx-auto px-4 py-8 text-sm text-gray-600">© <?= date('Y') ?> MyNews</div>
  </footer> -->
  <?php include_once __DIR__ . '/../news-api/includes/footer.php'; ?>

</body>

</html>