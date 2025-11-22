<?php
require_once '../news-api/config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $new2 = $_POST['new2'] ?? '';

    if ($new !== $new2) {
        $msg = "New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $msg = "New password must be at least 6 characters.";
    } else {
        // fetch current hash
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            $msg = "Current password incorrect.";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $userId]);
            $msg = "Password changed.";
        }
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Change Password</title></head><body>
<h2>Change Password</h2>
<?php if (!empty($msg)) echo "<p>$msg</p>"; ?>
<form method="post">
  <label>Current password: <input type="password" name="current" required></label><br>
  <label>New password: <input type="password" name="new" required></label><br>
  <label>Repeat new: <input type="password" name="new2" required></label><br>
  <button>Change</button>
</form>
</body></html>
