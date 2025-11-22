<?php
// news-api/admin/author_dashboard.php
// Author dashboard: personal workspace. Uses your existing article_edit.php, articles.php, author_change_password.php, list_breaking.php, delete endpoints.

$possible_common = [
    __DIR__ . '/common.php',
    __DIR__ . '/../common.php',
    __DIR__ . '/../../common.php'
];
foreach ($possible_common as $p) { if (file_exists($p)) { require_once $p; break; } }

// fallback helpers
if (!function_exists('require_login')) {
    function require_login(){ session_start(); if (empty($_SESSION['user_id'])) { header('Location: ../login.php'); exit; } }
}
if (!function_exists('esc')) { function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
require_login();

$uid = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? 'author';
if ($role !== 'author' && $role !== 'admin') { header('Location: ../login.php'); exit; }

// ensure $pdo
if (!isset($pdo) && file_exists(__DIR__ . '/../config.php')) { require_once __DIR__ . '/../config.php'; }
if (!isset($pdo)) die("Database connection not found.");

// fetch this author's author_id if exists
$author_id = null;
try {
    $stmt = $pdo->prepare("SELECT id, name FROM authors WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $uid]);
    $ar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ar) { $author_id = (int)$ar['id']; $author_name = $ar['name']; }
    else { $author_name = $_SESSION['username'] ?? 'Author'; }
} catch (Exception $e) { $author_name = $_SESSION['username'] ?? 'Author'; }

// fetch this author's articles
$articles = [];
try {
    $stmt = $pdo->prepare("SELECT id, title, status, created_at FROM articles WHERE created_by_user = :uid OR author_id = :aid ORDER BY created_at DESC LIMIT 200");
    $stmt->execute([':uid'=>$uid, ':aid'=>$author_id]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// fetch this author's breakings
$breakings = [];
try {
    $stmt = $pdo->prepare("SELECT id, title, created_at FROM breaking_news WHERE created_by_user = :uid ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([':uid'=>$uid]);
    $breakings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Author Dashboard</title>
<link rel="stylesheet" href="assets/admin.css">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root{--bg:#fffaf0;--card:#ffffff;--accent:#b45309;--muted:#6b7280;--danger:#dc2626}
  body{background:var(--bg);font-family:Inter,system-ui,Segoe UI,Roboto,Arial;margin:0;color:#0f172a}
  .wrap{max-width:1100px;margin:26px auto;padding:0 18px}
  header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
  h1{margin:0;font-size:22px;color:var(--accent)}
  .sub{color:var(--muted);font-size:13px}
  .top{display:flex;gap:14px;align-items:center;margin-bottom:18px}
  .card{background:#fff;padding:14px;border-radius:12px;box-shadow:0 6px 20px rgba(14,30,37,0.06);border:1px solid rgba(15,23,42,0.03)}
  .actions{display:flex;gap:10px}
  .btn{padding:8px 12px;border-radius:10px;border:0;font-weight:700;text-decoration:none;cursor:pointer}
  .btn-primary{background:linear-gradient(90deg,#f59e0b,#d97706);color:#fff}
  .muted{color:var(--muted);font-size:13px}
  table{width:100%;border-collapse:collapse;margin-top:10px}
  th,td{padding:10px;text-align:left;border-bottom:1px solid rgba(15,23,42,0.04)}
  .small{font-size:13px;color:var(--muted)}
  @media (max-width:900px){ .top{flex-direction:column;align-items:stretch} }
</style>

<style>


/* Updated/new responsive styles */
@media (max-width: 900px) {
  .wrap { margin: 16px auto; padding: 0 12px; }
  
  header {
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
  }
  
  .actions {
    flex-wrap: wrap;
    justify-content: center;
  }
  
  /* Make the grid single column on mobile */
  div[style*="grid-template-columns"] {
    grid-template-columns: 1fr !important;
  }
  
  /* Adjust table for mobile */
  table, thead, tbody, tr, th, td {
    display: block;
  }
  
  thead tr {
    position: absolute;
    top: -9999px;
    left: -9999px;
  }
  
  tr {
    margin-bottom: 12px;
    border-bottom: 2px solid rgba(15,23,42,0.1);
  }
  
  td {
    border: none;
    position: relative;
    padding-left: 50%;
  }
  
  td:before {
    position: absolute;
    left: 10px;
    width: 45%;
    font-weight: bold;
    content: attr(data-label);
  }
  
  /* Adjust button sizes */
  .btn {
    padding: 10px 16px;
    font-size: 14px;
  }
}

@media (max-width: 480px) {
  h1 { font-size: 20px; }
  .card { padding: 12px; }
  .actions { flex-direction: column; }
  .btn { width: 100%; text-align: center; }
}
</style>

</head>
<body>
<div class="wrap">
  <header>
    <div>
      <h1>Welcome, <?= esc($author_name) ?></h1>
      <div class="sub">Your author workspace</div>
    </div>
    <div class="actions">
      <a class="btn btn-primary" href="articles.php?create=1">+ New Article</a>
      <a class="btn" style="background:#fff;border:1px solid rgba(15,23,42,0.06)" href="author_change_password.php">Change Password</a>
      <a class="btn" style="background:#fff;border:1px solid rgba(15,23,42,0.06)" href="list_breaking.php">My Breaking News</a>
      <a class="btn" style="background:#fff;border:1px solid rgba(15,23,42,0.06)" href="logout.php">Logout</a>
    </div>
  </header>

  <div style="display:grid;grid-template-columns:1fr 360px;gap:14px">
    <section class="card">
      <h3 style="margin-top:0">My Articles</h3>
      <?php if (empty($articles)): ?>
        <p class="muted">You haven't created any articles yet. Use <strong>New Article</strong> to start writing.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Title</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($articles as $it): ?>
              <tr>
                <td><?= esc($it['title']) ?></td>
                <td class="small"><?= esc($it['status']) ?></td>
                <td class="small"><?= esc($it['created_at']) ?></td>
                <td>
                  <a href="article_edit.php?id=<?= intval($it['id']) ?>" class="btn" style="background:#fff;border:1px solid rgba(15,23,42,0.05)">Edit</a>
                  <a href="../article.php?id=<?= intval($it['id']) ?>" target="_blank" class="btn" style="background:#fff;border:1px solid rgba(15,23,42,0.05)">View</a>
                  <form method="post" action="delete_article.php" style="display:inline">
                    <input type="hidden" name="id" value="<?= intval($it['id']) ?>">
                    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                    <button type="submit" onclick="return confirm('Delete this article?')" class="btn" style="background:transparent;color:var(--danger)">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <aside class="card">
      <h3 style="margin-top:0">My Breaking News</h3>
      <?php if (empty($breakings)): ?>
        <p class="muted">You haven't pushed any breaking news yet. Use <a href="list_breaking.php">Manage Breaking News</a> to create.</p>
      <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0">
          <?php foreach ($breakings as $b): ?>
            <li style="display:flex;justify-content:space-between;align-items:center;padding:8px;border-bottom:1px solid rgba(15,23,42,0.03)">
              <div style="max-width:180px"><?= esc($b['title']) ?></div>
              <div style="display:flex;gap:8px">
                <form method="post" action="delete_breaking.php" style="display:inline">
                  <input type="hidden" name="id" value="<?= intval($b['id']) ?>">
                  <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                  <button onclick="return confirm('Delete this breaking news?')" class="btn" style="background:transparent;color:var(--danger)">Delete</button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <div style="margin-top:14px">
        <a href="list_breaking.php" class="btn btn-primary">Manage Breakings</a>
      </div>
    </aside>
  </div>
</div>
<script src='assets/admin.js'></script>
</body>
</html>
