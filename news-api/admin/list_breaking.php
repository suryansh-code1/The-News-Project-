<?php
// File: news-api/admin/list_breaking.php
// Single-file: display list + create + delete for breaking news.
// Put this in news-api/admin/

require_once __DIR__ . '/../config.php';
//session_start();

// ---------- ACCESS CONTROL ----------
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
$uid = intval($_SESSION['user_id']);
$role = $_SESSION['role'] ?? 'author';
if (!in_array($role, ['admin', 'author'])) {
    http_response_code(403);
    echo "Forbidden";
    exit;
}

// ---------- CSRF (simple) ----------
if (empty($_SESSION['_csrf_token'])) {
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['_csrf_token'];

// helper: set flash
function flash_set($key, $msg) { $_SESSION['flash_'.$key] = $msg; }
function flash_get($key) {
    $k = 'flash_'.$key;
    if (!empty($_SESSION[$k])) { $v = $_SESSION[$k]; unset($_SESSION[$k]); return $v; }
    return null;
}

// ---------- HANDLE POST ACTIONS (create / delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // basic CSRF check
    $tok = $_POST['_csrf_token'] ?? '';
    if (!hash_equals($_SESSION['_csrf_token'], (string)$tok)) {
        flash_set('error', 'Invalid CSRF token.');
        header('Location: ' . ($_SERVER['PHP_SELF']));
        exit;
    }

    $action = $_POST['action'] ?? 'create';
    if ($action === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        $summary = trim((string)($_POST['summary'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $article_id = isset($_POST['article_id']) && $_POST['article_id'] !== '' ? intval($_POST['article_id']) : null;
        $show_on_marquee = isset($_POST['show_on_marquee']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            flash_set('error', 'Title is required.');
            header('Location: ' . ($_SERVER['PHP_SELF']));
            exit;
        }

        // url validation: allow absolute or relative (/...)
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL) && strpos($url, '/') !== 0) {
            flash_set('error', 'Invalid URL format.');
            header('Location: ' . ($_SERVER['PHP_SELF']));
            exit;
        }

        try {
            // find optional author id for this user
            $stmt = $pdo->prepare("SELECT id FROM authors WHERE user_id = ? LIMIT 1");
            $stmt->execute([$uid]);
            $a = $stmt->fetch(PDO::FETCH_ASSOC);
            $author_id = $a ? intval($a['id']) : null;

            $ins = $pdo->prepare("INSERT INTO breaking_news
              (title, summary, url, article_id, created_by_user, created_by_author, is_active, show_on_marquee, created_at)
              VALUES (:title, :summary, :url, :article_id, :created_by_user, :created_by_author, :is_active, :show_on_marquee, NOW())");
            $ins->bindValue(':title', $title, PDO::PARAM_STR);
            $ins->bindValue(':summary', $summary ?: null, PDO::PARAM_STR);
            $ins->bindValue(':url', $url ?: null, PDO::PARAM_STR);
            if ($article_id !== null) $ins->bindValue(':article_id', $article_id, PDO::PARAM_INT);
            else $ins->bindValue(':article_id', null, PDO::PARAM_NULL);
            $ins->bindValue(':created_by_user', $uid, PDO::PARAM_INT);
            if ($author_id !== null) $ins->bindValue(':created_by_author', $author_id, PDO::PARAM_INT);
            else $ins->bindValue(':created_by_author', null, PDO::PARAM_NULL);
            $ins->bindValue(':is_active', $is_active, PDO::PARAM_INT);
            $ins->bindValue(':show_on_marquee', $show_on_marquee, PDO::PARAM_INT);

            $ins->execute();
            flash_set('success', 'Breaking news saved.');

        } catch (PDOException $e) {
            flash_set('error', 'DB error while saving breaking news.');
        }

        header('Location: ' . ($_SERVER['PHP_SELF']));
        exit;
    }

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) {
            flash_set('error', 'Invalid id for deletion.');
            header('Location: ' . ($_SERVER['PHP_SELF']));
            exit;
        }

        // check ownership: admin can delete any, author only own items
        try {
            $stmt = $pdo->prepare("SELECT created_by_user FROM breaking_news WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$r) {
                flash_set('error', 'Item not found.');
                header('Location: ' . ($_SERVER['PHP_SELF']));
                exit;
            }
            $owner = intval($r['created_by_user']);

            if ($role === 'admin' || $owner === $uid) {
                $del = $pdo->prepare("DELETE FROM breaking_news WHERE id = ?");
                $del->execute([$id]);
                flash_set('success', 'Breaking news deleted.');
            } else {
                flash_set('error', 'Not authorized to delete this item.');
            }
        } catch (PDOException $e) {
            flash_set('error', 'DB error while deleting.');
        }

        header('Location: ' . ($_SERVER['PHP_SELF']));
        exit;
    }

    // unknown action
    flash_set('error', 'Invalid action.');
    header('Location: ' . ($_SERVER['PHP_SELF']));
    exit;
}

// ---------- FETCH list of breaking news ----------
try {
    $stmt = $pdo->prepare("SELECT bn.*, u.username, a.name AS author_name
        FROM breaking_news bn
        LEFT JOIN users u ON u.id = bn.created_by_user
        LEFT JOIN authors a ON a.id = bn.created_by_author
        ORDER BY bn.created_at DESC
        LIMIT 200");
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $items = [];
    flash_set('error', 'DB error while fetching list.');
}

// ---------- RENDER HTML ----------
$flashSuccess = flash_get('success');
$flashError = flash_get('error');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Breaking News — Admin</title>
  <style>
    body{font-family:system-ui,Segoe UI,Roboto,Arial;margin:18px}
    .wrap{max-width:1100px;margin:0 auto}
    form{margin-bottom:18px;padding:12px;border:1px solid #ddd;border-radius:6px}
    input[type=text], textarea {width:100%;padding:8px;margin:6px 0;border:1px solid #ccc;border-radius:4px}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th, td{padding:8px;border:1px solid #eee;text-align:left;font-size:14px}
    .meta{font-size:12px;color:#666}
    .success{background:#e6ffed;border:1px solid #b7f0c6;padding:8px;margin-bottom:12px}
    .error{background:#ffecec;border:1px solid #f1c2c2;padding:8px;margin-bottom:12px}
    .btn{display:inline-block;padding:6px 10px;border-radius:4px;text-decoration:none;border:0;cursor:pointer}
    .btn-primary{background:#007bff;color:#fff}
    .btn-danger{background:#e63946;color:#fff}
    .small{font-size:13px;padding:4px 8px}
  </style>
  <script>
    function confirmDelete(form){
      if (confirm('Delete this breaking news? This cannot be undone.')) {
        form.submit();
      } else {
        return false;
      }
    }
  </script>
</head>
<body>
<div class="wrap">
  <h1>Breaking News — Manage</h1>

  <?php if ($flashSuccess): ?>
    <div class="success"><?= htmlspecialchars($flashSuccess) ?></div>
  <?php endif; ?>
  <?php if ($flashError): ?>
    <div class="error"><?= htmlspecialchars($flashError) ?></div>
  <?php endif; ?>

  <!-- Create Form -->
  <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
    <input type="hidden" name="action" value="create">
    <label><strong>Title</strong><br>
      <input type="text" name="title" maxlength="255" required placeholder="Short headline for breaking news">
    </label>
    <label><strong>URL (optional)</strong><br>
      <input type="text" name="url" placeholder="https:// or /path/to/article">
    </label>
    <label><strong>Summary (optional)</strong><br>
      <textarea name="summary" rows="3" placeholder="Short summary (optional)"></textarea>
    </label>
    <label><strong>Article ID (optional)</strong><br>
      <input type="text" name="article_id" placeholder="Numeric article ID if linking to internal article">
    </label>
    <label style="display:block;margin-top:6px">
      <label><input type="checkbox" name="show_on_marquee" checked> Show on marquee</label>
      &nbsp;&nbsp;
      <label><input type="checkbox" name="is_active" checked> Active</label>
    </label>
    <div style="margin-top:8px">
      <button class="btn btn-primary">Publish Breaking</button>
    </div>
  </form>

  <!-- List -->
  <h2>Existing Breaking News (latest first)</h2>
  <?php if (empty($items)): ?>
    <p>No breaking news items yet.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Title</th>
          <th>Summary</th>
          <th>Link / Article</th>
          <th>Meta</th>
          <th>Flags</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($items as $it): 
        $canDelete = ($role === 'admin' || intval($it['created_by_user']) === $uid);
        $url = $it['url'] ? htmlspecialchars($it['url']) : '';
        $titleEsc = htmlspecialchars($it['title']);
        $summaryEsc = htmlspecialchars($it['summary']);
        $meta = [];
        if (!empty($it['username'])) $meta[] = 'user: ' . htmlspecialchars($it['username']);
        if (!empty($it['author_name'])) $meta[] = 'author: ' . htmlspecialchars($it['author_name']);
        $meta[] = 'created: ' . htmlspecialchars($it['created_at']);
      ?>
        <tr>
          <td><?= $titleEsc ?></td>
          <td style="max-width:320px"><?= nl2br($summaryEsc) ?></td>
          <td>
            <?php if ($url): ?>
              <a href="<?= $url ?>" target="_blank" rel="noopener"><?= $url ?></a>
            <?php elseif (!empty($it['article_id'])): ?>
              <a href="../article.php?id=<?= intval($it['article_id']) ?>" target="_blank">Article #<?= intval($it['article_id']) ?></a>
            <?php else: ?>
              &mdash;
            <?php endif; ?>
          </td>
          <td class="meta"><?= implode(' · ', $meta) ?></td>
          <td>
            <?= $it['is_active'] ? 'Active' : 'Inactive' ?> 
            <?= $it['show_on_marquee'] ? ' · Marquee' : '' ?>
          </td>
          <td>
            <?php if ($canDelete): ?>
              <form method="post" style="display:inline" onsubmit="event.preventDefault(); confirmDelete(this);">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($CSRF) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= intval($it['id']) ?>">
                <button class="btn btn-danger small" type="submit">Delete</button>
              </form>
            <?php else: ?>
              <span class="small meta">No actions</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <p style="margin-top:18px"><a href="../admin/">Back to admin</a></p>
</div>
</body>
</html>
