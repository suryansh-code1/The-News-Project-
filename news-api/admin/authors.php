<?php
require_once 'common.php';
require_login();

// helpers
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$admin = function_exists('is_admin') ? is_admin() : (($_SESSION['role'] ?? '') === 'admin');

// flash helper (simple)
if (!isset($_SESSION['flash'])) $_SESSION['flash'] = [];
function flash_set($k,$v){ $_SESSION['flash'][$k] = $v; }
function flash_get($k){ $v = $_SESSION['flash'][$k] ?? null; if(isset($_SESSION['flash'][$k])) unset($_SESSION['flash'][$k]); return $v; }

// CREATE handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? '')) {
    // If admin and username/password provided -> create a user + author
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $bio = $_POST['bio'] ?? '';
    $website = $_POST['website'] ?? '';

    // If admin posted username/password, create user account then author linking user_id
    if ($admin && $username !== '' && strlen($password) >= 6) {
        // validate unique username
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            flash_set('error','Username already exists.');
            header('Location: authors.php?create=1');
            exit;
        }

        try {
            $pwHash = password_hash($password, PASSWORD_DEFAULT);
            $insU = $pdo->prepare("INSERT INTO users (username, password_hash, role, created_at) VALUES (:username, :pw, 'author', NOW())");
            $insU->execute([':username'=>$username, ':pw'=>$pwHash]);
            $userId = $pdo->lastInsertId();

            // slug
            $slug = trim($_POST['slug'] ?? '');
            if ($slug === '') {
                $slug = preg_replace('/[^a-z0-9\-]+/i','-', strtolower(str_replace(' ','-',$name)));
                $slug = trim($slug,'-') . '-' . $userId;
            }

            $insA = $pdo->prepare("INSERT INTO authors (user_id, name, slug, bio, website, created_at) VALUES (:uid, :name, :slug, :bio, :website, NOW())");
            $insA->execute([
                ':uid'=>$userId,
                ':name'=>$name,
                ':slug'=>$slug,
                ':bio'=>$bio ?: null,
                ':website'=>$website ?: null
            ]);

            flash_set('success','Author and user account created.');
            header('Location: authors.php');
            exit;
        } catch (PDOException $e) {
            flash_set('error','DB error: '.$e->getMessage());
            header('Location: authors.php?create=1');
            exit;
        }
    }

    // Fallback: create author row only (existing behavior)
    if ($name !== '') {
        $slug = trim($_POST['slug'] ?? '') ?: preg_replace('/[^a-z0-9\-]/','',strtolower(str_replace(' ','-',$name)));
        $stmt = $pdo->prepare("INSERT INTO authors (name, slug, bio, website, created_at) VALUES (:n,:s,:b,:w,NOW())");
        $stmt->execute([':n'=>$name,':s'=>$slug,':b'=>$bio, ':w'=>($website?:null)]);
        flash_set('success','Author created.');
        header('Location: authors.php');
        exit;
    }
}

// handle delete (admin only)
if (isset($_GET['delete']) && $admin) {
    $id = intval($_GET['delete']);
    if ($id) {
        // delete authors row (be careful if you want to remove users too)
        $del = $pdo->prepare("DELETE FROM authors WHERE id = ?");
        $del->execute([$id]);
        flash_set('success','Author removed.');
    }
    header('Location: authors.php');
    exit;
}

// fetch authors list
$authors = $pdo->query("SELECT a.*, u.username AS linked_username, u.id AS linked_user_id FROM authors a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// load flash
$flashSuccess = flash_get('success');
$flashError = flash_get('error');
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Authors</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body{font-family:system-ui,Segoe UI,Roboto,Arial;margin:18px;background:#f7f8fb;color:#111}
    .wrap{max-width:1100px;margin:0 auto}
    .card{background:#fff;padding:14px;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);margin-bottom:16px}
    input,textarea{width:100%;padding:8px;margin:6px 0;border:1px solid #ddd;border-radius:6px}
    .btn{display:inline-block;padding:8px 12px;border-radius:6px;text-decoration:none;border:0;cursor:pointer}
    .btn-primary{background:#007bff;color:#fff}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
    .meta{font-size:12px;color:#666}
    .success{background:#e6ffed;border:1px solid #b7f0c6;padding:8px;margin-bottom:12px}
    .error{background:#ffecec;border:1px solid #f1c2c2;padding:8px;margin-bottom:12px}
  </style>
</head>
<body>
  <div class="wrap">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
      <h1 style="margin:0">Authors</h1>
      <div>
        <a href="dashboard.php" class="btn btn-muted">Back to Dashboard</a>
        <?php if ($admin): ?>
          <a href="authors.php?create=1" class="btn btn-primary">+ New Author</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($flashSuccess): ?><div class="success"><?= esc($flashSuccess) ?></div><?php endif; ?>
    <?php if ($flashError): ?><div class="error"><?= esc($flashError) ?></div><?php endif; ?>

    <?php if (isset($_GET['create']) && $admin): ?>
      <div class="card">
        <h2>Create Author & User Account</h2>
        <form method="post" action="authors.php">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
          <label>Full name</label>
          <input name="name" required>

          <label>Username (for login) — only for admin-created accounts</label>
          <input name="username" placeholder="username">

          <label>Password (min 6 chars)</label>
          <input name="password" type="password" placeholder="leave empty to skip creating user">

          <label>Website (optional)</label>
          <input name="website" type="url">

          <label>Bio (optional)</label>
          <textarea name="bio" rows="3"></textarea>

          <div style="margin-top:8px">
            <button class="btn btn-primary" type="submit">Create Author</button>
            <a href="authors.php" style="margin-left:8px" class="btn btn-muted">Cancel</a>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <div class="card">
      <h2>All authors</h2>
      <?php if (empty($authors)): ?>
        <p class="meta">No authors found.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Name</th><th>Username</th><th>Website</th><th>Bio</th><th>Created</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach($authors as $au): ?>
              <tr>
                <td><?= esc($au['name']) ?></td>
                <td><?= esc($au['linked_username'] ?? '—') ?></td>
                <td><?php if (!empty($au['website'])): ?><a href="<?= esc($au['website']) ?>" target="_blank"><?= esc($au['website']) ?></a><?php else: ?>&mdash;<?php endif; ?></td>
                <td><?= esc($au['bio']) ?></td>
                <td class="meta"><?= esc($au['created_at'] ?? '') ?></td>
                <td>
                  <a class="btn btn-muted" href="edit_author.php?id=<?= intval($au['id']) ?>">Edit</a>
                  <?php if ($admin): ?>
                    <a class="btn btn-muted" href="authors.php?delete=<?= intval($au['id']) ?>" onclick="return confirm('Delete this author?');">Delete</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
