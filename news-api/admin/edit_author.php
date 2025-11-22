<?php
// File: news-api/admin/edit_author.php
// Drop-in ready file to edit an author profile and (if admin) update linked user account.
// Place at: news-api/admin/edit_author.php

// ----------------- Robust includes -----------------
$possible = [
    __DIR__ . '/common.php',
    __DIR__ . '/../common.php',
    __DIR__ . '/../../common.php',
    __DIR__ . '/../config.php',
    __DIR__ . '/config.php'
];
$included = false;
foreach ($possible as $p) {
    if (file_exists($p)) {
        require_once $p;
        $included = true;
        break;
    }
}

// Minimal fallbacks for helpers if common.php wasn't present
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if (!function_exists('require_login')) {
    function require_login() {
        if (empty($_SESSION['user_id'])) {
            header('Location: ../login.php');
            exit;
        }
    }
}

if (!function_exists('is_admin')) {
    function is_admin() {
        return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
    }
}

if (!function_exists('csrf_token')) {
    if (empty($_SESSION['_csrf_token'])) $_SESSION['_csrf_token'] = bin2hex(random_bytes(16));
    function csrf_token() { return $_SESSION['_csrf_token']; }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf($t) {
        if (empty($_SESSION['_csrf_token'])) return false;
        return hash_equals($_SESSION['_csrf_token'], (string)$t);
    }
}

if (!function_exists('esc')) {
    function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

// Ensure login
require_login();

// Ensure DB connection ($pdo) exists
if (!isset($pdo) || !($pdo instanceof PDO)) {
    // try to require config if available
    $cfg = __DIR__ . '/../config.php';
    if (file_exists($cfg)) require_once $cfg;
}
if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    echo "Database connection not found. Make sure common.php or config.php defines \$pdo.";
    exit;
}

// Flash helpers
function flash_set($k, $v){ $_SESSION['flash_'.$k] = $v; }
function flash_get($k){ $key = 'flash_'.$k; if (!empty($_SESSION[$key])) { $v = $_SESSION[$key]; unset($_SESSION[$key]); return $v; } return null; }

// ----------------- Get author id -----------------
$author_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['author_id']) ? intval($_POST['author_id']) : 0);
if ($author_id <= 0) {
    flash_set('error', 'Missing author id.');
    header('Location: authors.php');
    exit;
}

// Fetch author row and linked user info
try {
    $stmt = $pdo->prepare("SELECT a.*, u.id AS user_id, u.username FROM authors a LEFT JOIN users u ON u.id = a.user_id WHERE a.id = ? LIMIT 1");
    $stmt->execute([$author_id]);
    $author = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$author) {
        flash_set('error', 'Author not found.');
        header('Location: authors.php');
        exit;
    }
} catch (PDOException $e) {
    flash_set('error', 'DB error fetching author.');
    header('Location: authors.php');
    exit;
}

// Permission: admin can edit any author; an author can edit their own profile (if linked to their user)
$currentUserId = intval($_SESSION['user_id']);
$linkedUserId = isset($author['user_id']) ? intval($author['user_id']) : 0;
$canEdit = is_admin() || ($linkedUserId !== 0 && $linkedUserId === $currentUserId);
if (!$canEdit) {
    flash_set('error', 'You do not have permission to edit this author.');
    header('Location: authors.php');
    exit;
}

// Handle POST (update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? ($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($token)) {
        flash_set('error', 'Invalid CSRF token.');
        header('Location: edit_author.php?id=' . $author_id);
        exit;
    }

    // Gather inputs
    $name = trim((string)($_POST['name'] ?? ''));
    $slug = trim((string)($_POST['slug'] ?? ''));
    $bio = trim((string)($_POST['bio'] ?? ''));
    $website = trim((string)($_POST['website'] ?? ''));
    // admin-only fields
    $new_username = trim((string)($_POST['username'] ?? ''));
    $set_password = isset($_POST['set_password']) && $_POST['set_password'] === '1';
    $new_password = $_POST['new_password'] ?? '';
    $new_password2 = $_POST['new_password2'] ?? '';

    // validation
    if ($name === '') {
        flash_set('error', 'Name is required.');
        header('Location: edit_author.php?id=' . $author_id);
        exit;
    }
    // slug generation if empty
    if ($slug === '') {
        $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower(trim($name)));
        $slug = trim($slug, '-');
        if ($slug === '') $slug = 'author-' . $author_id;
    } else {
        // sanitize slug
        $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($slug));
        $slug = trim($slug, '-');
    }

    // If admin trying to change username, ensure uniqueness
    if (is_admin() && $new_username !== '') {
        try {
            $q = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
            $q->execute([$new_username, $linkedUserId ?: 0]);
            $exists = $q->fetch();
            if ($exists) {
                flash_set('error', 'Username already taken by another user.');
                header('Location: edit_author.php?id=' . $author_id);
                exit;
            }
        } catch (PDOException $e) {
            flash_set('error', 'DB error checking username.');
            header('Location: edit_author.php?id=' . $author_id);
            exit;
        }
    }

    // If admin wants to set password, validate length + match
    if (is_admin() && $set_password) {
        if (strlen($new_password) < 6) {
            flash_set('error', 'New password must be at least 6 characters.');
            header('Location: edit_author.php?id=' . $author_id);
            exit;
        }
        if ($new_password !== $new_password2) {
            flash_set('error', 'New passwords do not match.');
            header('Location: edit_author.php?id=' . $author_id);
            exit;
        }
    }

    // Begin transaction
    try {
        $pdo->beginTransaction();

        // Update authors table
        $u = $pdo->prepare("UPDATE authors SET name = :name, slug = :slug, bio = :bio, website = :website WHERE id = :aid");
        $u->execute([
            ':name' => $name,
            ':slug' => $slug,
            ':bio' => $bio ?: null,
            ':website' => $website ?: null,
            ':aid' => $author_id
        ]);

        // If admin and user exists or admin provided username: update/create users row
        if (is_admin()) {
            if ($linkedUserId) {
                // update username if provided (or keep same)
                if ($new_username !== '') {
                    $up = $pdo->prepare("UPDATE users SET username = :username WHERE id = :uid");
                    $up->execute([':username' => $new_username, ':uid' => $linkedUserId]);
                }
                // update password if requested
                if ($set_password && $new_password !== '') {
                    $pwHash = password_hash($new_password, PASSWORD_DEFAULT);
                    $pp = $pdo->prepare("UPDATE users SET password_hash = :ph WHERE id = :uid");
                    $pp->execute([':ph' => $pwHash, ':uid' => $linkedUserId]);
                }
            } else {
                // No linked user - admin may create a linked user by providing username+password
                if ($new_username !== '') {
                    // create user
                    $pwHash = null;
                    if ($set_password && $new_password !== '') $pwHash = password_hash($new_password, PASSWORD_DEFAULT);
                    else {
                        // set a random password (admin should instruct author to change later) - but better require password
                        $pwHash = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                    }
                    $ins = $pdo->prepare("INSERT INTO users (username, password_hash, role, created_at) VALUES (:username, :ph, 'author', NOW())");
                    $ins->execute([':username' => $new_username, ':ph' => $pwHash]);
                    $newUserId = $pdo->lastInsertId();

                    // link author row to newly created user
                    $upd = $pdo->prepare("UPDATE authors SET user_id = :uid WHERE id = :aid");
                    $upd->execute([':uid' => $newUserId, ':aid' => $author_id]);
                }
            }
        }

        $pdo->commit();
        flash_set('success', 'Author updated successfully.');
        header('Location: authors.php');
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        flash_set('error', 'DB error while updating: ' . $e->getMessage());
        header('Location: edit_author.php?id=' . $author_id);
        exit;
    }
}

// Render form populated with existing values
$flashSuccess = flash_get('success');
$flashError = flash_get('error');

$linkedUsername = $author['username'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Author</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  body{font-family:system-ui,Segoe UI,Roboto,Arial;margin:18px;background:#f7f8fb;color:#111}
  .wrap{max-width:900px;margin:0 auto}
  .card{background:#fff;padding:16px;border-radius:10px;box-shadow:0 6px 18px rgba(14,30,37,0.06);border:1px solid rgba(15,23,42,0.03)}
  input,textarea{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:8px}
  label{font-weight:700;font-size:14px}
  .row{display:flex;gap:12px}
  .col{flex:1}
  .actions{display:flex;gap:8px;align-items:center}
  .btn{padding:8px 12px;border-radius:8px;border:0;cursor:pointer;font-weight:700}
  .btn-primary{background:#0ea5e9;color:#fff}
  .btn-muted{background:#eef2ff;color:#111}
  .note{font-size:13px;color:#6b7280}
  .success{background:#e6ffed;border:1px solid #b7f0c6;padding:8px;border-radius:6px;margin-bottom:10px}
  .error{background:#ffecec;border:1px solid #f1c2c2;padding:8px;border-radius:6px;margin-bottom:10px}
  @media (max-width:720px){ .row{flex-direction:column} }
</style>
</head>
<body>
<div class="wrap">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <h1 style="margin:0">Edit Author</h1>
    <div class="actions">
      <a class="btn btn-muted" href="authors.php">Back to authors</a>
      <a class="btn btn-muted" href="dashboard.php">Dashboard</a>
    </div>
  </div>

  <?php if ($flashSuccess): ?><div class="success"><?= esc($flashSuccess) ?></div><?php endif; ?>
  <?php if ($flashError): ?><div class="error"><?= esc($flashError) ?></div><?php endif; ?>

  <div class="card">
    <form method="post" action="edit_author.php?id=<?= intval($author_id) ?>">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="author_id" value="<?= intval($author_id) ?>">

      <label>Full name</label>
      <input type="text" name="name" value="<?= esc($author['name'] ?? '') ?>" required>

      <label>Slug (optional)</label>
      <input type="text" name="slug" value="<?= esc($author['slug'] ?? '') ?>" placeholder="leave empty to auto-generate">

      <label>Website (optional)</label>
      <input type="url" name="website" value="<?= esc($author['website'] ?? '') ?>">

      <label>Bio (optional)</label>
      <textarea name="bio" rows="4"><?= esc($author['bio'] ?? '') ?></textarea>

      <?php if (is_admin()): ?>
        <hr>
        <h3 style="margin:8px 0">Linked user account (admin only)</h3>
        <div class="note">You can update the username or set a new password for the user's login.</div>
        <label>Username (leave blank to keep <?= $linkedUsername ? 'current username: ' . esc($linkedUsername) : 'no linked user' ?>)</label>
        <input type="text" name="username" value="<?= esc($linkedUsername) ?>">

        <label style="margin-top:6px">Set new password?</label>
        <div style="display:flex;gap:8px;align-items:center">
          <label style="font-weight:600"><input type="checkbox" name="set_password" value="1"> Yes, change password</label>
        </div>
        <div style="display:flex;gap:8px;margin-top:8px">
          <input type="password" name="new_password" placeholder="New password (min 6 chars)">
          <input type="password" name="new_password2" placeholder="Repeat new password">
        </div>
      <?php endif; ?>

      <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a href="authors.php" class="btn btn-muted">Cancel</a>
        <?php if (is_admin()): ?>
          <a href="authors.php?delete=<?= intval($author_id) ?>" class="btn" style="background:#fee2e2;color:#b91c1c;padding:8px 12px;border-radius:8px;text-decoration:none" onclick="return confirm('Delete this author? This action will remove the author profile. It will not delete the linked user account.');">Delete author</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>
</body>
</html>
