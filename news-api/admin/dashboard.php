<?php
// news-api/admin/dashboard.php
// Admin dashboard (colorful + clean). Links to existing files (authors.php, articles.php, article_edit.php, list_breaking.php, delete_*.php).

// --- include project common (try a few likely locations so include errors don't happen) ---
$possible_common = [
    __DIR__ . '/common.php',
    __DIR__ . '/../common.php',
    __DIR__ . '/../../common.php'
];
$common_loaded = false;
foreach ($possible_common as $p) {
    if (file_exists($p)) { require_once $p; $common_loaded = true; break; }
}

// fallback minimal helpers when common.php not available
if (!function_exists('require_login')) {
    function require_login() {
        session_start();
        if (empty($_SESSION['user_id'])) {
            header('Location: ../login.php'); exit;
        }
    }
}
if (!function_exists('is_admin')) {
    function is_admin() { return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'); }
}
if (!function_exists('csrf_token')) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    function csrf_token() { return $_SESSION['csrf']; }
}
if (!function_exists('esc')) {
    function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

require_login(); // ensure logged in
if (!is_admin()) { header('Location: author_dashboard.php'); exit; }

// ensure $pdo exists from common.php
if (!isset($pdo)) {
    // try config.php fallback
    $cfg = __DIR__ . '/../config.php';
    if (file_exists($cfg)) { require_once $cfg; }
}
if (!isset($pdo)) die("Database connection not found. Make sure common.php or config.php defines \$pdo.");

// --- Fetch stats and recent rows ---
try {
    $totalArticles = (int)$pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
} catch (Exception $e) { $totalArticles = 0; }
try {
    $totalAuthors = (int)$pdo->query("SELECT COUNT(*) FROM authors")->fetchColumn();
} catch (Exception $e) { $totalAuthors = 0; }
try {
    $totalBreakings = (int)$pdo->query("SELECT COUNT(*) FROM breaking_news")->fetchColumn();
} catch (Exception $e) { $totalBreakings = 0; }

// recent articles
$articles = [];
try {
    $stmt = $pdo->prepare("SELECT ar.id, ar.title, ar.status, ar.created_at, ar.author_id, a.name AS author_name FROM articles ar LEFT JOIN authors a ON a.id = ar.author_id ORDER BY ar.created_at DESC LIMIT 10");
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// recent authors
$authors = [];
try {
    $stmt = $pdo->prepare("SELECT a.id, a.name, a.slug, u.username FROM authors a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 10");
    $stmt->execute();
    $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// recent breaking news
$breakings = [];
try {
    $stmt = $pdo->prepare("SELECT id, title, url, created_at, created_by_user FROM breaking_news WHERE is_active = 1 ORDER BY created_at DESC LIMIT 8");
    $stmt->execute();
    $breakings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="assets/admin.css">
<style>
  :root{
    --bg:#f4f7fb; --card:#ffffff; --accent:#0066cc; --accent-2:#f28b30; --muted:#6b7280;
    --success:#16a34a; --danger:#ef4444;
  }
  body{margin:0;font-family:Inter,Ui-sans-serif,system-ui,Segoe UI,Roboto,Helvetica,Arial;background:var(--bg);color:#0f172a}
  .wrap{max-width:1150px;margin:28px auto;padding:0 20px}
  header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
  h1{margin:0;font-size:22px}
  .sub{color:var(--muted);font-size:13px}
  .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}
  .card{background:var(--card);padding:16px;border-radius:12px;box-shadow:0 6px 18px rgba(14,30,37,0.06);border:1px solid rgba(15,23,42,0.03)}
  .stat-value{font-size:20px;font-weight:700;color:var(--accent)}
  .stat-label{font-size:13px;color:var(--muted)}
  .actions{display:flex;gap:10px;align-items:center}
  .btn{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;border:0;cursor:pointer;text-decoration:none;font-weight:600}
  .btn-primary{background:linear-gradient(90deg,var(--accent),#1e88ff);color:#fff;box-shadow:0 6px 14px rgba(2,132,199,0.12)}
  .btn-outline{background:transparent;border:1px solid rgba(15,23,42,0.06);color:#0f172a}
  .panel{margin-bottom:14px}
  .list{list-style:none;padding:0;margin:0}
  .list li{padding:10px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;border:1px solid rgba(15,23,42,0.03);margin-bottom:8px}
  .muted{color:var(--muted);font-size:13px}
  .tags{display:flex;gap:8px;flex-wrap:wrap}
  .tag{background:rgba(2,132,199,0.08);color:var(--accent);padding:4px 8px;border-radius:999px;font-weight:600;font-size:12px}
  table{width:100%;border-collapse:collapse}
  th,td{padding:10px;text-align:left;border-bottom:1px solid rgba(15,23,42,0.04)}
  td .small{font-size:13px;color:var(--muted)}
  .danger{color:var(--danger)}
  .success{color:var(--success)}
  @media (max-width:900px){ .grid{grid-template-columns:repeat(1,1fr)} }


/* Responsive Styles */
@media (max-width: 1024px) {
  .wrap { 
    margin: 20px auto;
    padding: 0 16px;
  }
  
  header {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }
  
  .actions {
    width: 100%;
    flex-wrap: wrap;
  }
  
  .btn {
    flex: 1;
    justify-content: center;
    min-width: 140px;
  }
  
  /* Convert grid layouts to single column */
  .grid {
    grid-template-columns: 1fr;
  }
  
  div[style*="grid-template-columns"] {
    grid-template-columns: 1fr !important;
  }
}

@media (max-width: 768px) {
  /* Make tables responsive */
  table, thead, tbody, tr, th, td {
    display: block;
  }
  
  thead tr {
    position: absolute;
    top: -9999px;
    left: -9999px;
  }
  
  tr {
    margin-bottom: 16px;
    border-bottom: 2px solid rgba(15,23,42,0.1);
  }
  
  td {
    border: none;
    position: relative;
    padding-left: 50%;
    display: flex;
    align-items: center;
    min-height: 40px;
  }
  
  td:before {
    content: attr(data-label);
    position: absolute;
    left: 10px;
    width: 45%;
    font-weight: 600;
    text-align: left;
  }
  
  /* Adjust list items */
  .list li {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  
  .list li > div {
    width: 100%;
  }
  
  .tags {
    justify-content: flex-start;
    width: 100%;
  }
}

@media (max-width: 480px) {
  h1 { font-size: 20px; }
  
  .card { 
    padding: 12px;
    border-radius: 8px;
  }
  
  .actions {
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
    min-width: unset;
  }
  
  .stat-value {
    font-size: 18px;
  }
}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <div>
      <h1>Admin Dashboard</h1>
      <div class="sub">Overview and quick actions</div>
    </div>
    <div class="actions">
      <a href="authors.php?create=1" class="btn btn-primary">+ Create Author</a>
      <a href="articles.php?create=1" class="btn btn-outline">+ New Article</a>
      <a href="list_breaking.php" class="btn btn-outline">Manage Breakings</a>
      <a href="logout.php" class="btn btn-outline">Logout</a>
    </div>
  </header>

  <section class="grid" aria-label="top statistics">
    <div class="card">
      <div class="stat-value"><?= esc($totalArticles) ?></div>
      <div class="stat-label">Articles</div>
      <div class="muted" style="margin-top:8px">Recent &mdash; <a href="articles.php" class="muted">manage</a></div>
    </div>
    <div class="card">
      <div class="stat-value"><?= esc($totalAuthors) ?></div>
      <div class="stat-label">Authors</div>
      <div class="muted" style="margin-top:8px">View &mdash; <a href="authors.php" class="muted">authors list</a></div>
    </div>
    <div class="card">
      <div class="stat-value"><?= esc($totalBreakings) ?></div>
      <div class="stat-label">Breaking items</div>
      <div class="muted" style="margin-top:8px">Quick publish &mdash; <a href="list_breaking.php" class="muted">manage</a></div>
    </div>
  </section>

  <section class="panel card" aria-label="recent articles">
    <h3 style="margin-top:0">Recent Articles</h3>
    <?php if (empty($articles)): ?>
      <p class="muted">No articles yet. <a href="articles.php?create=1">Create one</a>.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>Title</th><th>Author</th><th>Status</th><th>Created</th><th style="width:170px">Actions</th></tr>
        </thead>
        <tbody>
  <?php foreach ($articles as $a): ?>
    <tr>
      <td data-label="Title"><?= esc($a['title']) ?></td>
      <td data-label="Author" class="small"><?= esc($a['author_name'] ?? '—') ?></td>
      <td data-label="Status" class="small"><?= esc($a['status']) ?></td>
      <td data-label="Created" class="small"><?= esc($a['created_at']) ?></td>
      <td data-label="Actions">
        <a href="../article.php?id=<?= intval($a['id']) ?>" class="btn btn-outline" target="_blank">View</a>
        <a href="article_edit.php?id=<?= intval($a['id']) ?>" class="btn btn-outline">Edit</a>
        <form method="post" action="delete_article.php" style="display:inline">
          <input type="hidden" name="id" value="<?= intval($a['id']) ?>">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
          <button type="submit" class="btn" style="background:transparent;color:var(--danger);border-radius:8px;padding:6px 10px;border:1px solid rgba(239,68,68,0.08)" onclick="return confirm('Delete this article?')">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</tbody>
      </table>
    <?php endif; ?>
  </section>

  <div style="display:grid;grid-template-columns:1fr 360px;gap:14px;margin-top:14px">
    <section class="card">
      <h3 style="margin-top:0">Recent Authors</h3>
      <?php if (empty($authors)): ?>
        <p class="muted">No authors yet.</p>
      <?php else: ?>
        <ul class="list">
          <?php foreach ($authors as $au): ?>
            <li>
              <div>
                <div style="font-weight:700"><?= esc($au['name'] ?? '—') ?></div>
                <div class="muted"><?= esc($au['username'] ?? '—') ?> · <span class="small"><?= esc($au['slug'] ?? '') ?></span></div>
              </div>
              <div class="tags">
                <a class="tag" href="edit_author.php?id=<?= intval($au['id']) ?>">Edit</a>
                <a class="tag" href="authors.php?delete=<?= intval($au['id']) ?>" onclick="return confirm('Delete author?');">Delete</a>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <aside class="card">
      <h3 style="margin-top:0">Breaking News (recent)</h3>
      <?php if (empty($breakings)): ?>
        <p class="muted">No active breaking news. <a href="list_breaking.php">Manage</a></p>
      <?php else: ?>
        <ul class="list">
          <?php foreach ($breakings as $b): ?>
            <li>
              <div style="max-width:220px"><?= esc($b['title']) ?></div>
              <div style="display:flex;gap:8px;align-items:center">
                <a class="btn btn-outline" href="<?= $b['url'] ? esc($b['url']) : ('../article.php?id=' . intval($b['id'])) ?>" target="_blank">Open</a>
                <form method="post" action="delete_breaking.php" style="display:inline">
                  <input type="hidden" name="id" value="<?= intval($b['id']) ?>">
                  <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                  <button class="btn" style="background:transparent;color:var(--danger)" onclick="return confirm('Delete breaking news?')">Delete</button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div style="margin-top:12px"><a class="btn btn-primary" href="list_breaking.php">Manage Breaking News</a></div>
    </aside>
  </div>

</div>
<script src='assets/admin.js'></script>
</body>
</html>
