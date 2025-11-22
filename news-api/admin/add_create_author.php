<?php
// File: news-api/admin/add_create_author.php
// Purpose: Admin-only page to create an author (creates users row and authors row).
// Place this file in: news-api/admin/add_create_author.php

// --- robust include for config.php ---
$possible = [
    __DIR__ . '/../config.php',          // news-api/config.php  <- most likely
    __DIR__ . '/../../config.php',       // project-root/config.php
    __DIR__ . '/../includes/config.php', // alternate folder
    __DIR__ . '/../config/config.php',   // alternate folder
    __DIR__ . '/config.php'              // alongside this file (unlikely)
];

$loaded = false;
foreach ($possible as $p) {
    if (file_exists($p)) {
        require_once $p;
        $loaded = true;
        break;
    }
}

if (!$loaded) {
    header('Content-Type: text/plain; charset=utf-8');
    die("config.php not found. Tried:\n - " . implode("\n - ", $possible) . "\n\nPlace config.php in one of these locations or edit the include paths in add_create_author.php.\n");
}

// sanity: expect $pdo
if (!isset($pdo) || !($pdo instanceof PDO)) {
    header('Content-Type: text/plain; charset=utf-8');
    die("config.php loaded but \$pdo is not defined (must be a PDO instance in \$pdo).");
}

// --- session + role check ---
session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    // not logged in as admin -> redirect to login
    header('Location: ../login.php');
    exit;
}

// CSRF simple token
if (empty($_SESSION['_csrf_token'])) {
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['_csrf_token'];

$flash = '';
$error = '';

// handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = $_POST['_csrf_token'] ?? '';
    if (!hash_equals($_SESSION['_csrf_token'], (string)$tok)) {
        $error = "Invalid CSRF token.";
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = $_POST['password'] ?? '';
        $bio = trim((string)($_POST['bio'] ?? ''));
        $website = trim((string)($_POST['website'] ?? ''));

        // basic validation
        if ($name === '' || $username === '' || strlen($password) < 6) {
            $error = "Name, username and password (min 6 chars) are required.";
        } else {
            try {
                // check username unique
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $error = "Username already taken.";
                } else {
                    // create user
                    $pwHash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = $pdo->prepare("INSERT INTO users (username, password_hash, role, created_at) VALUES (:username, :pw, 'author', NOW())");
                    $ins->execute([':username' => $username, ':pw' => $pwHash]);
                    $userId = $pdo->lastInsertId();

                    // create author profile
                    // create slug from name and ensure minimal uniqueness with user id
                    $slugBase = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($name));
                    $slug = $slugBase . '-' . $userId;

                    $ins2 = $pdo->prepare("INSERT INTO authors (user_id, name, slug, bio, website, created_at) VALUES (:uid, :name, :slug, :bio, :website, NOW())");
                    $ins2->execute([
                        ':uid' => $userId,
                        ':name' => $name,
                        ':slug' => $slug,
                        ':bio' => $bio ?: null,
                        ':website' => $website ?: null
                    ]);

                    $flash = "Author created successfully. Username: " . htmlspecialchars($username);
                    // clear POST values to avoid re-posting on refresh
                    $_POST = [];
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// helper to show any flash or error
function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Create Author — Admin</title>
  <link rel="stylesheet" href="assets/admin.css">
  <style>
    body{font-family:system-ui,Segoe UI,Roboto,Arial;padding:18px;background:#f5f7fb}
    .box{max-width:700px;margin:20px auto;background:#fff;padding:16px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.06)}
    input, textarea {width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:6px}
    button{padding:10px 14px;border-radius:6px;border:0;background:#007bff;color:#fff;cursor:pointer}
    .success{background:#e6ffed;border:1px solid #b7f0c6;padding:8px;border-radius:6px;margin-bottom:10px}
    .err{background:#ffecec;border:1px solid #f1c2c2;padding:8px;border-radius:6px;margin-bottom:10px}
    label{font-weight:600}
  </style>
</head>
<body>
<div class="box">
  <h2>Create Author</h2>

  <?php if ($flash): ?><div class="success"><?= esc($flash) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="err"><?= esc($error) ?></div><?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="_csrf_token" value="<?= esc($CSRF) ?>">

    <label>Full name</label>
    <input type="text" name="name" value="<?= esc($_POST['name'] ?? '') ?>" required>

    <label>Username</label>
    <input type="text" name="username" value="<?= esc($_POST['username'] ?? '') ?>" required>

    <label>Password (min 6 chars)</label>
    <input type="password" name="password" required>

    <label>Bio (optional)</label>
    <textarea name="bio" rows="3"><?= esc($_POST['bio'] ?? '') ?></textarea>

    <label>Website (optional)</label>
    <input type="url" name="website" value="<?= esc($_POST['website'] ?? '') ?>">

    <div style="margin-top:12px">
      <button type="submit">Create Author</button>
      &nbsp; <a href="dashboard.php">Back to admin</a>
    </div>
  </form>
</div>
<script src="assets/admin.js"></script>
</body>
</html>
