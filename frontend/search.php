<?php
// frontend/search.php
declare(strict_types=1);

// load config and helpers
require_once __DIR__ . '/../news-api/config.php';    // provides $pdo or DB vars
require_once __DIR__ . '/php-helpers.php';
@include_once __DIR__ . '/../news-api/includes/navbar.php';

// small defensive helpers (if php-helpers absent)
if (!function_exists('e')) {
    function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
if (!function_exists('short_text')) {
    function short_text($html,$len=140){ $t=trim(strip_tags($html??'')); return mb_strlen($t)<= $len ? $t : mb_substr($t,0,$len-1).'…'; }
}

// Ensure PDO exists or try to create it
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (isset($DB_HOST, $DB_NAME, $DB_USER)) {
        $opts = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
        try {
            $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS ?? '', $opts);
        } catch (Throwable $t) {
            $pdo = null;
            $pdoError = $t->getMessage();
        }
    } else {
        $pdoError = 'DB config not available';
        $pdo = null;
    }
}

// Get query and pagination
$qRaw = trim((string)($_GET['q'] ?? ''));
$q = $qRaw;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$errors = [];
$results = [];
$total = 0;

if ($q === '') {
    // nothing to search — show empty results
    $notice = 'Please enter a search term.';
} elseif (!$pdo) {
    $errors[] = 'Database connection unavailable: ' . ($pdoError ?? 'unknown');
} else {
    try {
        // We'll search across: title, excerpt, content, kicker, author name, section name, tag name
        // Use LIKE wildcards for simplicity and portability. Use fulltext indexes if you want higher quality.
        $like = '%' . str_replace(['%','_'], ['\%','\_'], $q) . '%';

        // Count distinct articles matching
        $countSql = "
            SELECT COUNT(DISTINCT a.id) AS cnt
            FROM articles a
            LEFT JOIN authors au ON a.author_id = au.id
            LEFT JOIN sections s ON a.section_id = s.id
            LEFT JOIN article_tag atc ON a.id = atc.article_id
            LEFT JOIN tags t ON atc.tag_id = t.id
            WHERE (
                a.title LIKE :like
                OR a.excerpt LIKE :like
                OR a.content LIKE :like
                OR a.kicker LIKE :like
                OR au.name LIKE :like
                OR s.name LIKE :like
                OR t.name LIKE :like
            )
        ";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute([':like'=>$like]);
        $total = (int)$stmt->fetchColumn();

        if ($total > 0) {
            // fetch distinct articles with joined info and tags aggregated
            $sql = "
                SELECT a.*, au.name AS author_name, s.name AS section_name,
                       GROUP_CONCAT(DISTINCT t.name SEPARATOR ',') AS tags
                FROM articles a
                LEFT JOIN authors au ON a.author_id = au.id
                LEFT JOIN sections s ON a.section_id = s.id
                LEFT JOIN article_tag atc ON a.id = atc.article_id
                LEFT JOIN tags t ON atc.tag_id = t.id
                WHERE (
                    a.title LIKE :like
                    OR a.excerpt LIKE :like
                    OR a.content LIKE :like
                    OR a.kicker LIKE :like
                    OR au.name LIKE :like
                    OR s.name LIKE :like
                    OR t.name LIKE :like
                )
                GROUP BY a.id
                ORDER BY a.published_at DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':like', $like, PDO::PARAM_STR);
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $results = $stmt->fetchAll();
        }
    } catch (Throwable $t) {
        $errors[] = 'Search error: ' . $t->getMessage();
    }
}

// helper: highlight matched term
function highlight($text, $term) {
    if ($term === '') return e($text);
    // safe regex: escape special chars
    $t = preg_quote($term, '/');
    // case-insensitive replace, wrap with <mark>
    return preg_replace_callback("/($t)/iu", function($m){ return '<mark>' . e($m[1]) . '</mark>'; }, e($text));
}

// build page title
$pageTitle = $q ? 'Search results for "' . e($q) . '"' : 'Search';

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= e($pageTitle) ?> — MyNews</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body { font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial; background:#faf9f7; color:#111; }
    .serif{font-family:"Merriweather",Georgia,serif}
    .card{background:#fff;border-radius:8px;box-shadow:0 6px 18px rgba(6,7,9,0.04);padding:16px}
    mark{background:#ffe69e;color:#111;padding:0 2px;border-radius:2px}
  </style>
</head>
<body>

  <!-- navbar included earlier via PHP include -->

  <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <header class="mb-6">
      <form action="/frontend/search.php" method="get" class="flex gap-3 items-center">
        <input name="q" type="search" placeholder="Search articles, authors, tags..." value="<?= e($qRaw) ?>" class="flex-1 border px-3 py-2 rounded" />
        <button class="bg-red-600 text-white px-4 py-2 rounded">Search</button>
      </form>
      <?php if ($qRaw !== ''): ?>
        <div class="mt-3 text-sm text-gray-600"><?= ($total>0) ? "<strong>".(int)$total."</strong> result(s) for <em>".e($qRaw)."</em>" : "No results for <em>".e($qRaw)."</em>"; ?></div>
      <?php else: ?>
        <div class="mt-3 text-sm text-gray-600">Search across titles, excerpts, content, authors, sections and tags.</div>
      <?php endif; ?>
    </header>

    <?php if (!empty($errors)): ?>
      <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded mb-6">
        <strong>Error</strong>
        <div class="mt-1 text-sm"><?= e(implode(' / ', $errors)) ?></div>
      </div>
    <?php endif; ?>

    <?php if ($qRaw === ''): ?>
      <div class="card">Enter a word or phrase above to search across articles.</div>
    <?php else: ?>
      <?php if (empty($results) && $total === 0): ?>
        <div class="card text-gray-600">No results found.</div>
      <?php else: ?>
        <div class="space-y-4">
          <?php foreach ($results as $r): ?>
            <article class="card">
              <div class="md:flex md:gap-4">
                <div class="md:w-1/4">
                  <?php $img = $r['image'] ?: 'https://picsum.photos/320/200?random=' . ((int)$r['id']?:1); ?>
                  <a href="article.php?id=<?= (int)$r['id'] ?>">
                    <img src="<?= e($img) ?>" alt="<?= e($r['title']) ?>" class="w-full h-40 object-cover rounded">
                  </a>
                </div>
                <div class="md:flex-1 mt-3 md:mt-0">
                  <div class="text-xs text-gray-500 mb-1">
                    <?= e($r['section_name'] ?? '') ?> · <?= date('M j, Y', strtotime($r['published_at'])) ?> · By <?= e($r['author_name'] ?? 'Unknown') ?>
                  </div>
                  <h2 class="serif text-lg font-semibold">
                    <a href="article.php?id=<?= (int)$r['id'] ?>"><?= highlight($r['title'], $qRaw) ?></a>
                  </h2>
                  <p class="text-sm text-gray-700 mt-2"><?= highlight(short_text($r['excerpt'] ?: $r['content'], 220), $qRaw) ?></p>
                  <?php if (!empty($r['tags'])): ?>
                    <div class="mt-2 text-xs text-gray-500">Tags: <?= e($r['tags']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- pagination -->
        <?php
          $pages = max(1, (int)ceil($total / $perPage));
          if ($pages > 1):
        ?>
        <nav class="mt-6 flex justify-center">
          <ul class="inline-flex items-center gap-2">
            <?php for ($p=1;$p<=$pages;$p++): ?>
              <li>
                <a href="?q=<?= urlencode($qRaw) ?>&page=<?= $p ?>" class="<?= $p==$page ? 'bg-gray-900 text-white' : 'bg-white text-gray-700' ?> px-3 py-1 rounded border"><?= $p ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
        <?php endif; ?>

      <?php endif; ?>
    <?php endif; ?>

  </main>

  <footer class="bg-white border-t">
    <div class="max-w-6xl mx-auto px-4 py-6 text-sm text-gray-600">© <?= date('Y') ?> MyNews</div>
  </footer>
</body>
</html>
