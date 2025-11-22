<?php
require_once 'common.php';
require_login();

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf'] ?? '')) {
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $stmt = $pdo->prepare("INSERT IGNORE INTO tags (name) VALUES (:n)");
        $stmt->execute([':n' => $name]);
    }
    header('Location: tags.php');
    exit;
}

// Handle delete
if (isset($_GET['delete'], $_GET['csrf']) && verify_csrf($_GET['csrf'])) {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        $pdo->prepare("DELETE FROM tags WHERE id=:id")->execute([':id' => $id]);
    }
    header('Location: tags.php');
    exit;
}

// Fetch all tags
$tags = $pdo->query("SELECT * FROM tags ORDER BY name")->fetchAll();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Tags Management</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
  <div class="max-w-4xl mx-auto p-6">
    <div class="flex justify-between items-center mb-4">
      <h1 class="text-2xl font-semibold">Tags</h1>
      <a href="dashboard.php" class="text-sm text-gray-600">← Back</a>
    </div>

    <!-- Add Tag Form -->
    <div class="bg-white p-4 rounded shadow mb-6">
      <form method="post" class="flex gap-3 items-center">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input name="name" placeholder="Tag name" class="border px-3 py-2 rounded w-full" required>
        <button class="px-4 py-2 bg-green-600 text-white rounded">Add Tag</button>
      </form>
    </div>

    <!-- Tags Table -->
    <div class="bg-white rounded shadow overflow-hidden">
      <table class="min-w-full divide-y">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left text-sm text-gray-500">Tag</th>
            <th class="px-4 py-2 text-right text-sm text-gray-500">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <?php foreach ($tags as $t): ?>
            <tr>
              <td class="px-4 py-3"><?= e($t['name']) ?></td>
              <td class="px-4 py-3 text-right">
                <a href="?delete=<?= (int)$t['id'] ?>&csrf=<?= e(csrf_token()) ?>"
                   onclick="return confirm('Delete this tag?')"
                   class="text-sm text-red-600">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($tags)): ?>
            <tr><td colspan="2" class="px-4 py-3 text-center text-gray-500">No tags yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
