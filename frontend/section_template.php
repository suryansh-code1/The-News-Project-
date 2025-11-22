<?php
// frontend/section_template.php
declare(strict_types=1);

// required: $section_slug must be set by wrapper (e.g. elections.php)
if (!isset($section_slug) || empty($section_slug)) {
    http_response_code(400);
    echo "Section not specified.";
    exit;
}

// load DB config + helpers + navbar
require_once __DIR__ . '/../news-api/config.php';    // provides $pdo
require_once __DIR__ . '/php-helpers.php';
@include_once __DIR__ . '/../news-api/includes/navbar.php';

// find section id & details
$stmt = $pdo->prepare("SELECT id, name, slug FROM sections WHERE slug = :slug LIMIT 1");
$stmt->execute([':slug' => $section_slug]);
$section = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$section) {
    // if section not found, show 404-like page but keep layout
    $section = ['id' => null, 'name' => ucfirst(str_replace('-', ' ', $section_slug)), 'slug' => $section_slug];
    $articles = [];
    $total = 0;
} else {
    // pagination
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    // fetch published articles for this section (only published ones)
    $q = "
      SELECT a.*, au.name AS author_name
      FROM articles a
      LEFT JOIN authors au ON a.author_id = au.id
      WHERE a.section_id = :section_id
      ORDER BY a.published_at DESC
      LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($q);
    $stmt->bindValue(':section_id', $section['id'], PDO::PARAM_INT);
    $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // total count (for simple pagination)
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE section_id = :section_id");
    $countStmt->execute([':section_id' => $section['id']]);
    $total = (int)$countStmt->fetchColumn();
}

// simple page title
$pageTitle = e($section['name']) . ' · MyNews';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= $pageTitle ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Merriweather:wght@300;400;700&display=swap" rel="stylesheet">
  <style>
    body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#faf9f7;color:#111}
    .serif{font-family:"Merriweather",Georgia,serif}
  </style>
</head>
<body>
  <!-- Navbar: included above -->

  <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <header class="mb-6">
      <h1 class="serif text-3xl md:text-4xl font-bold"><?= e($section['name']) ?></h1>
      <p class="text-sm text-gray-600 mt-1">Latest articles in <?= e($section['name']) ?></p>
    </header>

    <?php if (empty($articles)): ?>
      <div class="bg-white p-6 rounded shadow text-gray-600">No articles yet in this section.</div>
    <?php else: ?>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ($articles as $a): ?>
          <article class="bg-white rounded shadow p-4 flex flex-col">
            <a href="article.php?id=<?= (int)$a['id'] ?>" class="block">
              <?php $img = $a['image'] ?: 'https://picsum.photos/800/500?random=' . ((int)$a['id'] ?: 1); ?>
              <img src="<?= e($img) ?>" alt="<?= e($a['title']) ?>" class="w-full h-44 object-cover rounded mb-3">
              <div class="text-xs text-gray-500 mb-1"><?= e($a['kicker'] ?? '') ?></div>
              <h2 class="serif text-lg font-semibold leading-tight"><?= e($a['title']) ?></h2>
              <p class="text-sm text-gray-700 mt-2"><?= e(short_text($a['excerpt'] ?: $a['content'], 120)) ?></p>
              <div class="mt-auto text-xs text-gray-500 mt-3">By <?= e($a['author_name'] ?? 'Unknown') ?> · <?= date('M j, Y', strtotime($a['published_at'])) ?></div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>

      <!-- Simple pagination -->
      <?php
        $pages = max(1, ceil($total / $perPage));
        if ($pages > 1):
      ?>
      <nav class="mt-6 flex justify-center">
        <ul class="inline-flex items-center gap-2">
          <?php for ($p = 1; $p <= $pages; $p++): ?>
            <li>
              <a href="?page=<?= $p ?>" class="<?= $p == $page ? 'bg-gray-900 text-white' : 'bg-white text-gray-700' ?> px-3 py-1 rounded border"><?= $p ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <footer class="bg-white border-t mt-6">
    <div class="max-w-6xl mx-auto px-4 py-6 text-sm text-gray-600">© <?= date('Y') ?> MyNews</div>
  </footer>
</body>
</html>
