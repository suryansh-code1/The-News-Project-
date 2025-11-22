<?php
// news-api/admin/login.php
// Robust include of config.php and simple login handler.
// Put this file in news-api/admin/login.php

// Try multiple likely locations for config.php so includes don't break
$possible = [
    __DIR__ . '/../config.php',          // news-api/config.php (common when this file is in news-api/admin/)
    __DIR__ . '/../../config.php',       // one level up further (if your structure differs)
    __DIR__ . '/../includes/config.php', // alternate common folder
    __DIR__ . '/../config/config.php',   // another common pattern
    __DIR__ . '/config.php'              // config alongside this file (unlikely)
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
    // Helpful debug for local development. Replace with a friendly error page in production.
    $tried = implode("\n - ", $possible);
    header('Content-Type: text/plain; charset=utf-8');
    die("Configuration file not found. Tried these paths:\n - $tried\n\nPlease move/rename your config.php into one of those locations, or update the include path in admin/login.php.");
}

// At this point we expect $pdo (PDO instance) to be defined inside config.php.
// Minimal sanity check:
if (!isset($pdo) || !($pdo instanceof PDO)) {
    header('Content-Type: text/plain; charset=utf-8');
    die("config.php loaded but \$pdo is not defined. Ensure config.php creates a PDO instance in the \$pdo variable.");
}

// ---- LOGIN LOGIC ----
session_start();

// If already logged in, redirect according to role
if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
        exit;
    } elseif ($_SESSION['role'] === 'author') {
        header('Location: ../admin/author_dashboard.php');
        exit;
    } else {
        header('Location: ../index.php');
        exit;
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username and password required.';
    } else {
        // adjust column names if your users table differs
        $stmt = $pdo->prepare("SELECT id, password_hash, role FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && password_verify($password, $row['password_hash'])) {
            // Success
            $_SESSION['user_id'] = (int)$row['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $row['role'];

            // Redirect to role-specific page
            if ($row['role'] === 'admin') {
                header('Location: ../admin/dashboard.php');
            } elseif ($row['role'] === 'author') {
                header('Location: ../admin/author_dashboard.php');
            } else {
                header('Location: ../index.php');
            }
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Login</title>
<style>
  body{font-family:system-ui,Segoe UI,Roboto,Arial;padding:18px}
  .box{max-width:420px;margin:40px auto;background:#fff;padding:18px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.06)}
  input{width:100%;padding:10px;margin:8px 0;border:1px solid #ddd;border-radius:6px}
  button{padding:10px 14px;border:0;border-radius:6px;background:#007bff;color:#fff;cursor:pointer}
  .err{background:#ffecec;color:#900;padding:8px;border-radius:6px;margin-bottom:8px}
</style>
</head>
<body>
<div class="box">
  <h2>Login</h2>
  <?php if ($error): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post" action="">
    <label>Username
      <input type="text" name="username" required>
    </label>
    <label>Password
      <input type="password" name="password" required>
    </label>
    <div style="margin-top:10px">
      <button type="submit">Login</button>
    </div>
  </form>
</div>
</body>
</html>
